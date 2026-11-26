<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;

/**
 * Report lifecycle:
 *   draft -> pending_verification -> verified -> finalized
 *   finalized --amend--> draft (version + 1, previous version preserved immutably in report_versions)
 *   any (not cancelled) --cancel--> cancelled
 * Results can only change while the report is draft / pending_verification.
 */
final class ReportService
{
    public const EDITABLE = ['draft', 'pending_verification'];

    public function __construct(private ?Database $db = null)
    {
        $this->db ??= Database::instance();
    }

    // ------------------------------------------------------------------ create
    public function create(array $data, int $userId): int
    {
        $patient = $this->db->fetch('SELECT * FROM patients WHERE id = ? AND archived_at IS NULL', [(int) ($data['patient_id'] ?? 0)]);
        if (!$patient) {
            throw new ValidationException('Please select a valid (non-archived) patient.');
        }
        $tests = $this->resolveTests($data['test_ids'] ?? [], $data['package_ids'] ?? []);
        if (!$tests) {
            throw new ValidationException('Please select at least one active test.');
        }

        return $this->db->transaction(function () use ($data, $userId, $patient, $tests) {
            $ageDays = ReferenceRangeService::ageInDays($patient['dob'], (int) $patient['age_years'], (int) $patient['age_months'], (int) $patient['age_days']);
            $ageText = ReferenceRangeService::ageText($patient['dob'], (int) $patient['age_years'], (int) $patient['age_months'], (int) $patient['age_days']);
            $templateId = !empty($data['template_id']) ? (int) $data['template_id'] : $this->defaultTemplateFor($tests[0]);
            $collected = !empty($data['sample_collected_at']) ? date('Y-m-d H:i:s', strtotime((string) $data['sample_collected_at'])) : null;

            $reportId = $this->db->insert('reports', [
                'report_number'       => NumberGenerator::report(),
                'public_uid'          => bin2hex(random_bytes(16)),
                'patient_id'          => (int) $patient['id'],
                'doctor_id'           => !empty($data['doctor_id']) ? (int) $data['doctor_id'] : ($patient['referring_doctor_id'] ?: null),
                'invoice_id'          => !empty($data['invoice_id']) ? (int) $data['invoice_id'] : null,
                'template_id'         => $templateId,
                'status'              => 'draft',
                'patient_name'        => trim(($patient['title'] ? $patient['title'] . ' ' : '') . $patient['name']),
                'patient_gender'      => $patient['gender'],
                'patient_age_days'    => $ageDays,
                'patient_age_text'    => $ageText,
                'sample_collected_at' => $collected,
                'clinical_notes'      => $data['clinical_notes'] ?? null,
                'technician_id'       => !empty($data['technician_id']) ? (int) $data['technician_id'] : null,
                'created_by'          => $userId,
            ]);
            $order = 0;
            foreach ($tests as $test) {
                $this->addTestRows($reportId, $test, $patient['gender'], $ageDays, ++$order);
            }
            (new SampleService($this->db))->createForReport($reportId, (int) $patient['id'], $tests, $collected, $userId);
            AuditService::log('report.create', 'report', $reportId, 'Report created with ' . count($tests) . ' test(s)', null,
                ['tests' => array_column($tests, 'code')], $userId);
            return $reportId;
        });
    }

    /** Expand test and package ids into a unique, ordered list of active tests. */
    public function resolveTests(array $testIds, array $packageIds = []): array
    {
        $ids = array_map('intval', $testIds);
        foreach (array_map('intval', $packageIds) as $pkgId) {
            foreach ($this->db->column('SELECT i.test_id FROM test_package_items i JOIN test_packages p ON p.id=i.package_id AND p.is_active=1 WHERE i.package_id = ?', [$pkgId]) as $tid) {
                $ids[] = (int) $tid;
            }
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->db->fetchAll(
            "SELECT t.*, c.name AS category_name, c.report_template_id AS category_template_id
             FROM tests t JOIN test_categories c ON c.id = t.category_id
             WHERE t.id IN ({$in}) AND t.is_active = 1 AND t.deleted_at IS NULL",
            $ids
        );
        $byId = array_column($rows, null, 'id');
        $out = [];
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $out[] = $byId[$id];
            }
        }
        return $out;
    }

    private function defaultTemplateFor(array $test): ?int
    {
        $id = $test['report_template_id'] ?: $test['category_template_id'] ?: Settings::int('default_template_id', 0);
        if (!$id || !$this->db->value('SELECT id FROM report_templates WHERE id = ?', [(int) $id])) {
            $id = $this->db->value('SELECT id FROM report_templates ORDER BY is_default DESC, id LIMIT 1');
        }
        return $id ? (int) $id : null;
    }

    private function addTestRows(int $reportId, array $test, string $gender, int $ageDays, int $sortOrder): int
    {
        $rtId = $this->db->insert('report_tests', [
            'report_id'      => $reportId,
            'test_id'        => (int) $test['id'],
            'test_code'      => $test['code'],
            'test_name'      => $test['name'],
            'category_name'  => $test['category_name'] ?? null,
            'sample_type'    => $test['sample_type'],
            'method'         => $test['method'],
            'price'          => $test['price'],
            'interpretation' => $test['default_interpretation'],
            'print_new_page' => (int) $test['print_new_page'],
            'sort_order'     => $sortOrder,
        ]);
        $params = $this->db->fetchAll('SELECT * FROM test_parameters WHERE test_id = ? AND is_active = 1 ORDER BY sort_order, id', [(int) $test['id']]);
        foreach ($params as $p) {
            $range = ReferenceRangeService::resolve((int) $p['id'], $gender, $ageDays);
            $default = $p['result_type'] === 'calculated' ? null : $p['default_value'];
            $this->db->insert('report_results', [
                'report_id'       => $reportId,
                'report_test_id'  => $rtId,
                'parameter_id'    => (int) $p['id'],
                'parameter_code'  => $p['code'],
                'parameter_name'  => $p['name'],
                'section_heading' => $p['section_heading'],
                'result_type'     => $p['result_type'],
                'options'         => $p['options'],
                'formula'         => $p['formula'],
                'decimal_places'  => (int) $p['decimal_places'],
                'value'           => $default,
                'numeric_value'   => $default !== null && is_numeric($default) ? (float) $default : null,
                'unit'            => $p['unit'],
                'reference_text'  => ReferenceRangeService::displayText($range, (int) $p['decimal_places']),
                'ref_min'         => $range['min_value'] ?? null,
                'ref_max'         => $range['max_value'] ?? null,
                'critical_min'    => $range['critical_min'] ?? null,
                'critical_max'    => $range['critical_max'] ?? null,
                'normal_text'     => $range['normal_text'] ?? null,
                'flag'            => ReferenceRangeService::flag($p['result_type'], $default, $range),
                'is_bold'         => (int) $p['is_bold'],
                'is_required'     => (int) $p['is_required'],
                'sort_order'      => (int) $p['sort_order'],
            ]);
        }
        return $rtId;
    }

    // ------------------------------------------------------------- edit draft
    public function addTests(int $reportId, array $testIds, int $userId): void
    {
        $this->db->transaction(function () use ($reportId, $testIds, $userId) {
            $report = $this->lock($reportId);
            $this->assertEditable($report);
            $existing = array_map('intval', $this->db->column('SELECT test_id FROM report_tests WHERE report_id = ?', [$reportId]));
            $tests = array_filter($this->resolveTests($testIds), fn ($t) => !in_array((int) $t['id'], $existing, true));
            if (!$tests) {
                throw new ValidationException('The selected tests are already part of this report.');
            }
            $order = (int) $this->db->value('SELECT COALESCE(MAX(sort_order),0) FROM report_tests WHERE report_id = ?', [$reportId]);
            foreach ($tests as $t) {
                $this->addTestRows($reportId, $t, $report['patient_gender'], (int) $report['patient_age_days'], ++$order);
            }
            (new SampleService($this->db))->createForReport($reportId, (int) $report['patient_id'], array_values($tests), $report['sample_collected_at'], $userId);
            AuditService::log('report.tests_added', 'report', $reportId, 'Tests added: ' . implode(', ', array_column($tests, 'code')), null, null, $userId);
        });
    }

    public function removeTest(int $reportId, int $reportTestId, int $userId): void
    {
        $this->db->transaction(function () use ($reportId, $reportTestId, $userId) {
            $report = $this->lock($reportId);
            $this->assertEditable($report);
            $rt = $this->db->fetch('SELECT * FROM report_tests WHERE id = ? AND report_id = ?', [$reportTestId, $reportId]);
            if (!$rt) {
                throw new ValidationException('Test not found on this report.');
            }
            if ((int) $this->db->value('SELECT COUNT(*) FROM report_tests WHERE report_id = ?', [$reportId]) <= 1) {
                throw new ValidationException('A report must contain at least one test. Cancel the report instead.');
            }
            $this->db->query('DELETE FROM report_tests WHERE id = ?', [$reportTestId]);
            AuditService::log('report.test_removed', 'report', $reportId, 'Test removed: ' . $rt['test_code'], ['test' => $rt['test_name']], null, $userId);
        });
    }

    /**
     * Save results and report-level fields.
     * $input = [
     *   'results' => [result_id => value], 'tests' => [report_test_id => ['remarks'=>..,'interpretation'=>..]],
     *   'clinical_notes', 'remarks', 'interpretation', 'sample_collected_at', 'sample_received_at', 'technician_id', 'template_id'
     * ]
     */
    public function saveResults(int $reportId, array $input, int $userId): array
    {
        return $this->db->transaction(function () use ($reportId, $input, $userId) {
            $report = $this->lock($reportId);
            $this->assertEditable($report);

            $rows = $this->db->fetchAll('SELECT * FROM report_results WHERE report_id = ? ORDER BY report_test_id, sort_order, id', [$reportId]);
            $byId = array_column($rows, null, 'id');
            $values = [];
            $errors = [];
            foreach ($rows as $r) {
                $values[(int) $r['id']] = $r['value'];
            }
            foreach (($input['results'] ?? []) as $id => $raw) {
                $id = (int) $id;
                if (!isset($byId[$id]) || $byId[$id]['result_type'] === 'calculated') {
                    continue;
                }
                $r = $byId[$id];
                $value = is_scalar($raw) ? trim((string) $raw) : '';
                if (mb_strlen($value) > 5000) {
                    $value = mb_substr($value, 0, 5000);
                }
                if ($value !== '' && $r['result_type'] === 'numeric') {
                    $value = str_replace(',', '.', $value);
                    if (!is_numeric($value)) {
                        $errors["results[{$id}]"][] = $r['parameter_name'] . ' must be a number.';
                        continue;
                    }
                }
                if ($value !== '' && in_array($r['result_type'], ['select', 'posneg'], true)) {
                    $opts = json_decode((string) $r['options'], true) ?: ($r['result_type'] === 'posneg' ? ['Negative', 'Positive'] : []);
                    if ($opts && !in_array($value, $opts, true)) {
                        $errors["results[{$id}]"][] = $r['parameter_name'] . ' has an invalid option.';
                        continue;
                    }
                }
                $values[$id] = $value === '' ? null : $value;
            }
            if ($errors) {
                throw new ValidationException(reset($errors)[0], $errors);
            }

            // Calculated parameters, per test (variables are parameter codes within the same test)
            $byTest = [];
            foreach ($rows as $r) {
                $byTest[(int) $r['report_test_id']][] = $r;
            }
            foreach ($byTest as $testRows) {
                $vars = [];
                foreach ($testRows as $r) {
                    $vars[$r['parameter_code']] = $values[(int) $r['id']];
                }
                foreach ($testRows as $r) {
                    if ($r['result_type'] === 'calculated' && $r['formula']) {
                        $calc = FormulaEvaluator::evaluate($r['formula'], $vars);
                        $values[(int) $r['id']] = $calc === null ? null : number_format($calc, (int) $r['decimal_places'], '.', '');
                        $vars[$r['parameter_code']] = $values[(int) $r['id']];
                    }
                }
            }

            $changes = ['old' => [], 'new' => []];
            foreach ($rows as $r) {
                $id = (int) $r['id'];
                $new = $values[$id];
                if ((string) $new === (string) $r['value']) {
                    continue;
                }
                $numeric = $new !== null && is_numeric($new) ? (float) $new : null;
                $this->db->update('report_results', [
                    'value'         => $new,
                    'numeric_value' => $numeric,
                    'flag'          => ReferenceRangeService::flag($r['result_type'], $new, $r),
                    'updated_by'    => $userId,
                ], 'id = :id', ['id' => $id]);
                $label = $r['parameter_code'] . ' (' . $r['parameter_name'] . ')';
                $changes['old'][$label] = $r['value'];
                $changes['new'][$label] = $new;
            }

            foreach (($input['tests'] ?? []) as $rtId => $fields) {
                $upd = array_intersect_key(is_array($fields) ? $fields : [], array_flip(['remarks', 'interpretation']));
                if ($upd) {
                    $this->db->update('report_tests', array_map(fn ($v) => $v === '' ? null : $v, $upd), 'id = :id AND report_id = :rid', ['id' => (int) $rtId, 'rid' => $reportId]);
                }
            }

            $reportFields = [];
            foreach (['clinical_notes', 'remarks', 'interpretation'] as $f) {
                if (array_key_exists($f, $input)) {
                    $reportFields[$f] = $input[$f] === '' ? null : $input[$f];
                }
            }
            foreach (['sample_collected_at', 'sample_received_at'] as $f) {
                if (array_key_exists($f, $input)) {
                    $reportFields[$f] = $input[$f] ? date('Y-m-d H:i:s', strtotime((string) $input[$f])) : null;
                }
            }
            if (array_key_exists('technician_id', $input)) {
                $reportFields['technician_id'] = $input['technician_id'] ? (int) $input['technician_id'] : null;
            }
            if (!empty($input['template_id'])) {
                $reportFields['template_id'] = (int) $input['template_id'];
            }
            if (!$report['technician_id'] && !array_key_exists('technician_id', $input)) {
                $reportFields['technician_id'] = $userId;
            }
            if ($reportFields) {
                $this->db->update('reports', $reportFields, 'id = :id', ['id' => $reportId]);
            }
            if ($changes['new']) {
                AuditService::log('report.results_saved', 'report', $reportId, count($changes['new']) . ' result(s) changed', $changes['old'], $changes['new'], $userId);
            }
            return ['changed' => count($changes['new'])];
        });
    }

    // --------------------------------------------------------------- workflow
    public function submit(int $reportId, int $userId): void
    {
        $this->db->transaction(function () use ($reportId, $userId) {
            $report = $this->lock($reportId);
            $this->assertStatus($report, ['draft'], 'Only draft reports can be submitted for verification.');
            $missing = $this->db->column(
                "SELECT parameter_name FROM report_results WHERE report_id = ? AND is_required = 1 AND (value IS NULL OR value = '')", [$reportId]);
            if ($missing) {
                throw new ValidationException('Please enter the required results: ' . implode(', ', array_slice($missing, 0, 8)));
            }
            $filled = (int) $this->db->value("SELECT COUNT(*) FROM report_results WHERE report_id = ? AND value IS NOT NULL AND value <> ''", [$reportId]);
            if ($filled === 0) {
                throw new ValidationException('Enter at least one result before submitting.');
            }
            $this->db->update('reports', ['status' => 'pending_verification', 'submitted_at' => date('Y-m-d H:i:s'),
                'technician_id' => $report['technician_id'] ?: $userId], 'id = :id', ['id' => $reportId]);
            (new SampleService($this->db))->markForReport($reportId, 'processing', $userId);
            AuditService::log('report.submitted', 'report', $reportId, 'Submitted for verification', ['status' => $report['status']], ['status' => 'pending_verification'], $userId);
        });
    }

    public function verify(int $reportId, int $userId): void
    {
        $this->db->transaction(function () use ($reportId, $userId) {
            $report = $this->lock($reportId);
            $this->assertStatus($report, ['pending_verification'], 'Only reports pending verification can be verified.');
            $this->db->update('reports', ['status' => 'verified', 'verified_by' => $userId, 'verified_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $reportId]);
            AuditService::log('report.verified', 'report', $reportId, 'Report verified', ['status' => $report['status']], ['status' => 'verified'], $userId);
        });
    }

    /** Send back to draft for correction. */
    public function reject(int $reportId, string $reason, int $userId): void
    {
        if (trim($reason) === '') {
            throw new ValidationException('Please enter a reason for sending the report back.');
        }
        $this->db->transaction(function () use ($reportId, $reason, $userId) {
            $report = $this->lock($reportId);
            $this->assertStatus($report, ['pending_verification', 'verified'], 'Only reports under verification can be sent back.');
            $this->db->update('reports', ['status' => 'draft', 'verified_by' => null, 'verified_at' => null], 'id = :id', ['id' => $reportId]);
            AuditService::log('report.sent_back', 'report', $reportId, 'Sent back to draft: ' . $reason, ['status' => $report['status']], ['status' => 'draft'], $userId);
        });
    }

    /** Finalize: creates an immutable version snapshot and archives the PDF. Returns version number. */
    public function finalize(int $reportId, int $userId, bool $notify = true): int
    {
        $version = $this->db->transaction(function () use ($reportId, $userId) {
            $report = $this->lock($reportId);
            $this->assertStatus($report, ['verified'], 'Only verified reports can be finalized.');
            $now = date('Y-m-d H:i:s');
            $this->db->update('reports', ['status' => 'finalized', 'finalized_by' => $userId, 'finalized_at' => $now, 'reported_at' => $now], 'id = :id', ['id' => $reportId]);
            $version = (int) $report['current_version'];
            $snapshot = $this->snapshot($reportId);
            $versionId = $this->db->insert('report_versions', [
                'report_id'     => $reportId,
                'version_no'    => $version,
                'snapshot'      => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
                'change_reason' => $version > 1 ? $report['amendment_reason'] : null,
                'finalized_by'  => $userId,
                'finalized_at'  => $now,
            ]);
            [$path, $hash] = (new PdfService($this->db))->storeVersion($reportId, $version);
            $this->db->update('report_versions', ['pdf_path' => $path, 'pdf_sha256' => $hash], 'id = :id', ['id' => $versionId]);
            (new SampleService($this->db))->markForReport($reportId, 'completed', $userId);
            AuditService::log('report.finalized', 'report', $reportId, 'Report finalized (version ' . $version . ')', ['status' => $report['status']], ['status' => 'finalized', 'version' => $version], $userId);
            return $version;
        });
        if ($notify && Settings::bool('auto_notify_on_finalize', true)) {
            try {
                (new \App\Services\Notifications\NotificationService($this->db))->sendReportReady($reportId, null, $userId);
            } catch (\Throwable $e) {
                \App\Core\Logger::error('Auto notification failed for report ' . $reportId . ': ' . $e->getMessage());
            }
        }
        return $version;
    }

    /** Verify (if needed) and finalize in one step - "Approve & Finalize". */
    public function approve(int $reportId, int $userId, bool $notify = true): int
    {
        $status = $this->db->value('SELECT status FROM reports WHERE id = ?', [$reportId]);
        if ($status === 'pending_verification') {
            $this->verify($reportId, $userId);
        }
        return $this->finalize($reportId, $userId, $notify);
    }

    /** Re-open a finalized report for correction. Previous version stays preserved in report_versions. */
    public function amend(int $reportId, string $reason, int $userId): int
    {
        if (mb_strlen(trim($reason)) < 5) {
            throw new ValidationException('Please give a meaningful reason for the amendment (min 5 characters).');
        }
        return $this->db->transaction(function () use ($reportId, $reason, $userId) {
            $report = $this->lock($reportId);
            $this->assertStatus($report, ['finalized'], 'Only finalized reports can be amended.');
            $newVersion = (int) $report['current_version'] + 1;
            $this->db->query('UPDATE report_versions SET superseded_at = NOW(), superseded_by = ? WHERE report_id = ? AND version_no = ?',
                [$userId, $reportId, (int) $report['current_version']]);
            $this->db->update('reports', [
                'status' => 'draft', 'current_version' => $newVersion, 'amendment_reason' => trim($reason),
                'verified_by' => null, 'verified_at' => null, 'finalized_by' => null, 'finalized_at' => null, 'submitted_at' => null,
            ], 'id = :id', ['id' => $reportId]);
            (new DownloadTokenService($this->db))->revokeForReport($reportId);
            AuditService::log('report.amended', 'report', $reportId, 'Amendment started (v' . $report['current_version'] . ' -> v' . $newVersion . '): ' . $reason,
                ['status' => 'finalized', 'version' => (int) $report['current_version']], ['status' => 'draft', 'version' => $newVersion], $userId);
            return $newVersion;
        });
    }

    public function cancel(int $reportId, string $reason, int $userId): void
    {
        if (mb_strlen(trim($reason)) < 3) {
            throw new ValidationException('A cancellation reason is required.');
        }
        $this->db->transaction(function () use ($reportId, $reason, $userId) {
            $report = $this->lock($reportId);
            if ($report['status'] === 'cancelled') {
                throw new ValidationException('Report is already cancelled.');
            }
            $this->db->update('reports', ['status' => 'cancelled', 'cancelled_by' => $userId, 'cancelled_at' => date('Y-m-d H:i:s'), 'cancel_reason' => trim($reason)],
                'id = :id', ['id' => $reportId]);
            (new DownloadTokenService($this->db))->revokeForReport($reportId);
            AuditService::log('report.cancelled', 'report', $reportId, 'Report cancelled: ' . $reason, ['status' => $report['status']], ['status' => 'cancelled'], $userId);
        });
    }

    public function markDelivered(int $reportId): void
    {
        $this->db->query('UPDATE reports SET delivered_at = COALESCE(delivered_at, NOW()) WHERE id = ? AND status = ?', [$reportId, 'finalized']);
    }

    // ---------------------------------------------------------------- reading
    public function find(int $reportId): ?array
    {
        return $this->db->fetch(
            "SELECT r.*, p.patient_code, p.mobile, p.whatsapp, p.email, p.address, p.dob,
                    d.name AS doctor_name, d.qualification AS doctor_qualification,
                    t.name AS technician_name, v.name AS verifier_name, v.qualification AS verifier_qualification,
                    v.designation AS verifier_designation, v.registration_no AS verifier_registration_no, v.signature_path AS verifier_signature,
                    f.name AS finalizer_name, f.qualification AS finalizer_qualification, f.designation AS finalizer_designation,
                    f.registration_no AS finalizer_registration_no, f.signature_path AS finalizer_signature,
                    c.name AS creator_name, i.invoice_number, i.status AS invoice_status, i.due_amount
             FROM reports r
             JOIN patients p ON p.id = r.patient_id
             LEFT JOIN doctors d ON d.id = r.doctor_id
             LEFT JOIN users t ON t.id = r.technician_id
             LEFT JOIN users v ON v.id = r.verified_by
             LEFT JOIN users f ON f.id = r.finalized_by
             LEFT JOIN users c ON c.id = r.created_by
             LEFT JOIN invoices i ON i.id = r.invoice_id
             WHERE r.id = ?",
            [$reportId]
        );
    }

    /** Tests with their result rows. Optionally limit to specific report_test ids. */
    public function testsWithResults(int $reportId, ?array $onlyTestIds = null): array
    {
        $tests = $this->db->fetchAll('SELECT * FROM report_tests WHERE report_id = ? ORDER BY sort_order, id', [$reportId]);
        if ($onlyTestIds) {
            $tests = array_values(array_filter($tests, fn ($t) => in_array((int) $t['id'], array_map('intval', $onlyTestIds), true)));
        }
        $results = $this->db->fetchAll('SELECT * FROM report_results WHERE report_id = ? ORDER BY sort_order, id', [$reportId]);
        $grouped = [];
        foreach ($results as $r) {
            $r['options_list'] = json_decode((string) $r['options'], true) ?: ($r['result_type'] === 'posneg' ? ['Negative', 'Positive'] : []);
            $grouped[(int) $r['report_test_id']][] = $r;
        }
        foreach ($tests as &$t) {
            $t['results'] = $grouped[(int) $t['id']] ?? [];
        }
        return $tests;
    }

    public function snapshot(int $reportId): array
    {
        $report = $this->find($reportId);
        unset($report['public_uid']);
        return ['report' => $report, 'tests' => $this->testsWithResults($reportId), 'captured_at' => date('c')];
    }

    // ---------------------------------------------------------------- helpers
    private function lock(int $reportId): array
    {
        $r = $this->db->fetch('SELECT * FROM reports WHERE id = ? FOR UPDATE', [$reportId]);
        if (!$r) {
            throw new ValidationException('Report not found.');
        }
        return $r;
    }

    private function assertEditable(array $report): void
    {
        if (!in_array($report['status'], self::EDITABLE, true)) {
            throw new ValidationException(match ($report['status']) {
                'finalized' => 'This report is finalized and locked. Use "Amend" to create an auditable new version.',
                'cancelled' => 'This report is cancelled and cannot be edited.',
                default     => 'This report has been verified. Send it back to draft before editing.',
            });
        }
    }

    private function assertStatus(array $report, array $allowed, string $message): void
    {
        if (!in_array($report['status'], $allowed, true)) {
            throw new ValidationException($message);
        }
    }
}
