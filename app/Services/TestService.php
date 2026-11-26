<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Validator;
use App\Core\ValidationException;

/** Test catalogue management: tests, parameters and reference ranges (all data-driven). */
final class TestService
{
    public const RESULT_TYPES = [
        'numeric' => 'Numeric', 'text' => 'Text (single line)', 'textarea' => 'Text (paragraph)', 'select' => 'Dropdown',
        'posneg' => 'Positive / Negative', 'calculated' => 'Calculated (formula)',
    ];

    public function __construct(private ?Database $db = null)
    {
        $this->db ??= Database::instance();
    }

    public function saveTest(array $data, int $userId, ?int $id = null): int
    {
        $v = Validator::validate($data, [
            'category_id' => 'required|integer', 'code' => 'required|max:30|regex:/^[A-Za-z0-9_-]+$/', 'name' => 'required|max:190',
            'department' => 'nullable|max:120', 'sample_type' => 'nullable|max:80', 'container_type' => 'nullable|max:80',
            'sample_requirements' => 'nullable|max:500', 'method' => 'nullable|max:190', 'processing_time' => 'nullable|max:60',
            'tat_hours' => 'nullable|integer|between:0,2000', 'price' => 'required|numeric|between:0,9999999', 'description' => 'nullable|max:5000',
            'default_interpretation' => 'nullable|max:5000', 'report_template_id' => 'nullable|integer', 'print_new_page' => 'nullable|in:0,1',
            'sort_order' => 'nullable|integer', 'is_active' => 'nullable|in:0,1',
        ], ['category_id' => 'Category', 'tat_hours' => 'TAT (hours)']);
        $v['code'] = strtoupper($v['code']);
        $dupe = $this->db->value('SELECT id FROM tests WHERE code = ? AND id <> ?', [$v['code'], (int) $id]);
        if ($dupe) {
            throw new ValidationException('Test code "' . $v['code'] . '" is already used.');
        }
        if (!$this->db->value('SELECT id FROM test_categories WHERE id = ?', [(int) $v['category_id']])) {
            throw new ValidationException('Please choose a valid category.');
        }
        $row = [
            'category_id' => (int) $v['category_id'], 'code' => $v['code'], 'name' => $v['name'], 'department' => $v['department'],
            'sample_type' => $v['sample_type'], 'container_type' => $v['container_type'], 'sample_requirements' => $v['sample_requirements'],
            'method' => $v['method'], 'processing_time' => $v['processing_time'], 'tat_hours' => $v['tat_hours'] !== null ? (int) $v['tat_hours'] : null,
            'price' => round((float) $v['price'], 2), 'description' => $v['description'], 'default_interpretation' => $v['default_interpretation'],
            'report_template_id' => $v['report_template_id'] ? (int) $v['report_template_id'] : null, 'print_new_page' => (int) ($v['print_new_page'] ?? 0),
            'sort_order' => (int) ($v['sort_order'] ?? 0), 'is_active' => (int) ($v['is_active'] ?? 1),
        ];
        if ($id) {
            $old = $this->db->fetch('SELECT * FROM tests WHERE id = ?', [$id]);
            $this->db->update('tests', $row, 'id = :id', ['id' => $id]);
            [$o, $n] = AuditService::diff($old, $row);
            AuditService::log('test.update', 'test', $id, 'Test updated ' . $row['code'], $o, $n, $userId);
            return $id;
        }
        $id = $this->db->insert('tests', $row);
        AuditService::log('test.create', 'test', $id, 'Test created ' . $row['code'], null, $row, $userId);
        return $id;
    }

    public function toggleTest(int $id, int $userId): int
    {
        $this->db->query('UPDATE tests SET is_active = 1 - is_active WHERE id = ?', [$id]);
        $active = (int) $this->db->value('SELECT is_active FROM tests WHERE id = ?', [$id]);
        AuditService::log('test.toggle', 'test', $id, $active ? 'Test activated' : 'Test deactivated', null, null, $userId);
        return $active;
    }

    /** Soft delete: keeps history intact for previously issued reports. */
    public function deleteTest(int $id, int $userId): void
    {
        $this->db->query("UPDATE tests SET deleted_at = NOW(), is_active = 0, code = LEFT(CONCAT('DEL', id, '-', code), 30) WHERE id = ? AND deleted_at IS NULL", [$id]);
        AuditService::log('test.delete', 'test', $id, 'Test deleted (soft)', null, null, $userId);
    }

    public function saveParameter(int $testId, array $data, int $userId, ?int $id = null): int
    {
        $v = Validator::validate($data, [
            'code' => 'required|max:40|regex:/^[A-Za-z0-9_]+$/', 'name' => 'required|max:190', 'section_heading' => 'nullable|max:120',
            'result_type' => 'required|in:' . implode(',', array_keys(self::RESULT_TYPES)), 'unit' => 'nullable|max:40', 'options' => 'nullable|max:2000',
            'default_value' => 'nullable|max:255', 'decimal_places' => 'nullable|integer|between:0,4', 'formula' => 'nullable|max:255',
            'method' => 'nullable|max:190', 'is_required' => 'nullable|in:0,1', 'is_bold' => 'nullable|in:0,1', 'sort_order' => 'nullable|integer', 'is_active' => 'nullable|in:0,1',
        ]);
        $v['code'] = strtoupper($v['code']);
        if ($this->db->value('SELECT id FROM test_parameters WHERE test_id = ? AND code = ? AND id <> ?', [$testId, $v['code'], (int) $id])) {
            throw new ValidationException('Parameter code "' . $v['code'] . '" already exists in this test.');
        }
        $options = null;
        if (in_array($v['result_type'], ['select', 'posneg'], true)) {
            $list = array_values(array_filter(array_map('trim', preg_split('/[\r\n,|]+/', (string) $v['options']))));
            if ($v['result_type'] === 'posneg' && !$list) {
                $list = ['Negative', 'Positive'];
            }
            if (count($list) < 2) {
                throw new ValidationException('Dropdown parameters need at least two options (one per line).');
            }
            $options = json_encode($list, JSON_UNESCAPED_UNICODE);
        }
        if ($v['result_type'] === 'calculated') {
            if (!$v['formula'] || !FormulaEvaluator::isValid($v['formula'])) {
                throw new ValidationException('Enter a valid formula, e.g. {WBC} * {NEUT} / 100');
            }
            $codes = array_map('strtoupper', $this->db->column('SELECT code FROM test_parameters WHERE test_id = ?', [$testId]));
            foreach (FormulaEvaluator::variables($v['formula']) as $var) {
                if (!in_array(strtoupper($var), $codes, true) || strtoupper($var) === $v['code']) {
                    throw new ValidationException('Formula refers to unknown parameter code {' . $var . '}.');
                }
            }
        }
        $row = [
            'test_id' => $testId, 'code' => $v['code'], 'name' => $v['name'], 'section_heading' => $v['section_heading'], 'result_type' => $v['result_type'],
            'unit' => $v['unit'], 'options' => $options, 'default_value' => $v['default_value'], 'decimal_places' => (int) ($v['decimal_places'] ?? 2),
            'formula' => $v['result_type'] === 'calculated' ? $v['formula'] : null, 'method' => $v['method'], 'is_required' => (int) ($v['is_required'] ?? 0),
            'is_bold' => (int) ($v['is_bold'] ?? 0), 'sort_order' => (int) ($v['sort_order'] ?? 0), 'is_active' => (int) ($v['is_active'] ?? 1),
        ];
        if ($id) {
            $old = $this->db->fetch('SELECT * FROM test_parameters WHERE id = ? AND test_id = ?', [$id, $testId]);
            if (!$old) {
                throw new ValidationException('Parameter not found.');
            }
            $this->db->update('test_parameters', $row, 'id = :id', ['id' => $id]);
            [$o, $n] = AuditService::diff($old, $row);
            AuditService::log('parameter.update', 'test', $testId, 'Parameter updated ' . $row['code'], $o, $n, $userId);
            return $id;
        }
        if (!$row['sort_order']) {
            $row['sort_order'] = (int) $this->db->value('SELECT COALESCE(MAX(sort_order),0) + 10 FROM test_parameters WHERE test_id = ?', [$testId]);
        }
        $id = $this->db->insert('test_parameters', $row);
        AuditService::log('parameter.create', 'test', $testId, 'Parameter added ' . $row['code'], null, $row, $userId);
        return $id;
    }

    public function deleteParameter(int $testId, int $paramId, int $userId): void
    {
        $p = $this->db->fetch('SELECT * FROM test_parameters WHERE id = ? AND test_id = ?', [$paramId, $testId]);
        if (!$p) {
            throw new ValidationException('Parameter not found.');
        }
        // report_results keep their snapshot (FK sets parameter_id NULL)
        $this->db->query('DELETE FROM test_parameters WHERE id = ?', [$paramId]);
        AuditService::log('parameter.delete', 'test', $testId, 'Parameter deleted ' . $p['code'], $p, null, $userId);
    }

    /** Replace all reference ranges of a parameter with the submitted rows. */
    public function saveRanges(int $paramId, array $rows, int $userId): void
    {
        $param = $this->db->fetch('SELECT * FROM test_parameters WHERE id = ?', [$paramId]);
        if (!$param) {
            throw new ValidationException('Parameter not found.');
        }
        $clean = [];
        foreach ($rows as $i => $r) {
            if (!is_array($r)) {
                continue;
            }
            $vals = array_map(fn ($x) => is_string($x) ? trim($x) : $x, $r);
            $hasAny = array_filter([$vals['min_value'] ?? '', $vals['max_value'] ?? '', $vals['normal_text'] ?? '', $vals['display_text'] ?? '', $vals['critical_min'] ?? '', $vals['critical_max'] ?? ''], fn ($x) => $x !== '' && $x !== null);
            if (!$hasAny) {
                continue;
            }
            $v = Validator::validate($vals, [
                'gender' => 'required|in:any,male,female,other', 'age_min' => 'nullable|numeric|min:0', 'age_max' => 'nullable|numeric|min:0',
                'age_unit' => 'required|in:days,months,years', 'min_value' => 'nullable|numeric', 'max_value' => 'nullable|numeric',
                'critical_min' => 'nullable|numeric', 'critical_max' => 'nullable|numeric', 'normal_text' => 'nullable|max:190', 'display_text' => 'nullable|max:255',
            ], ['age_min' => 'Age from (row ' . ($i + 1) . ')', 'age_max' => 'Age to (row ' . ($i + 1) . ')', 'min_value' => 'Min (row ' . ($i + 1) . ')', 'max_value' => 'Max (row ' . ($i + 1) . ')']);
            if ($v['min_value'] !== null && $v['max_value'] !== null && (float) $v['min_value'] > (float) $v['max_value']) {
                throw new ValidationException('Row ' . ($i + 1) . ': minimum cannot be greater than maximum.');
            }
            if ($v['age_min'] !== null && $v['age_max'] !== null && (float) $v['age_min'] >= (float) $v['age_max']) {
                throw new ValidationException('Row ' . ($i + 1) . ': "age from" must be less than "age to".');
            }
            $clean[] = [
                'parameter_id' => $paramId, 'gender' => $v['gender'],
                'age_min_days' => $v['age_min'] !== null ? ReferenceRangeService::toDays((float) $v['age_min'], $v['age_unit']) : null,
                'age_max_days' => $v['age_max'] !== null ? ReferenceRangeService::toDays((float) $v['age_max'], $v['age_unit']) : null,
                'age_unit' => $v['age_unit'], 'min_value' => $v['min_value'], 'max_value' => $v['max_value'],
                'critical_min' => $v['critical_min'], 'critical_max' => $v['critical_max'],
                'normal_text' => $v['normal_text'], 'display_text' => $v['display_text'], 'sort_order' => count($clean) + 1,
            ];
        }
        $this->db->transaction(function () use ($paramId, $clean, $userId, $param) {
            $old = $this->db->fetchAll('SELECT gender, age_min_days, age_max_days, min_value, max_value, critical_min, critical_max, normal_text, display_text FROM reference_ranges WHERE parameter_id = ?', [$paramId]);
            $this->db->query('DELETE FROM reference_ranges WHERE parameter_id = ?', [$paramId]);
            foreach ($clean as $row) {
                $this->db->insert('reference_ranges', $row);
            }
            AuditService::log('reference_range.update', 'test', (int) $param['test_id'], 'Reference ranges updated for ' . $param['code'], ['ranges' => $old], ['ranges' => $clean], $userId);
        });
    }

    public function ranges(int $paramId): array
    {
        $rows = $this->db->fetchAll('SELECT * FROM reference_ranges WHERE parameter_id = ? ORDER BY sort_order, id', [$paramId]);
        foreach ($rows as &$r) {
            $r['age_min'] = ReferenceRangeService::fromDays($r['age_min_days'] !== null ? (int) $r['age_min_days'] : null, $r['age_unit']);
            $r['age_max'] = ReferenceRangeService::fromDays($r['age_max_days'] !== null ? (int) $r['age_max_days'] : null, $r['age_unit']);
            $r['summary'] = ReferenceRangeService::displayText($r);
        }
        return $rows;
    }

    public function parameters(int $testId): array
    {
        $params = $this->db->fetchAll('SELECT * FROM test_parameters WHERE test_id = ? ORDER BY sort_order, id', [$testId]);
        foreach ($params as &$p) {
            $p['ranges'] = $this->ranges((int) $p['id']);
            $p['options_list'] = json_decode((string) $p['options'], true) ?: [];
        }
        return $params;
    }

    public function searchActive(string $q, int $limit = 20): array
    {
        $like = '%' . addcslashes(trim($q), '%_\\') . '%';
        return $this->db->fetchAll(
            'SELECT t.id, t.code, t.name, t.price, t.sample_type, c.name AS category FROM tests t JOIN test_categories c ON c.id = t.category_id
             WHERE t.is_active = 1 AND t.deleted_at IS NULL AND (t.name LIKE ? OR t.code LIKE ?) ORDER BY c.sort_order, t.sort_order LIMIT ' . max(1, min(100, $limit)),
            [$like, $like]);
    }
}
