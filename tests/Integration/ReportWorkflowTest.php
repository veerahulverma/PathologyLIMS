<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\ValidationException;
use App\Services\PdfService;
use App\Services\ReportService;
use App\Services\TestService;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

final class ReportWorkflowTest extends TestCase
{
    #[TestDox('8. CBC report creation snapshots all 20 parameters with gender-specific ranges and creates the EDTA sample')]
    public function testCbcCreation(): void
    {
        $female = $this->makePatient(['gender' => 'female', 'age_years' => '30']);
        $rid = $this->makeReport(['CBC'], $female);
        $r = $this->db->fetch('SELECT * FROM reports WHERE id = ?', [$rid]);
        self::assertMatchesRegularExpression('/^RPT-\d{4}-\d{6}$/', $r['report_number']);
        self::assertSame(32, strlen($r['public_uid']));
        self::assertSame('draft', $r['status']);
        self::assertSame(20, (int) $this->db->value('SELECT COUNT(*) FROM report_results WHERE report_id = ?', [$rid]));
        $hb = $this->resultRow($rid, 'HB');
        self::assertSame('12.0 - 15.0', $hb['reference_text'], 'female adult Hb range');
        self::assertSame('g/dL', $hb['unit']);
        $sample = $this->db->fetch('SELECT * FROM samples WHERE report_id = ?', [$rid]);
        self::assertSame('Whole Blood', $sample['sample_type']);
        self::assertSame('collected', $sample['status']);
        $male = $this->makeReport(['CBC'], $this->makePatient(['gender' => 'male']));
        self::assertSame('13.0 - 17.0', $this->resultRow($male, 'HB')['reference_text']);
    }

    #[TestDox('9. Multiple-test report (CBC + LFT + Lipid + TSH) groups samples by type and keeps test order')]
    public function testMultiTest(): void
    {
        $rid = $this->makeReport(['CBC', 'LFT', 'LIPID', 'TSH']);
        $codes = $this->db->column('SELECT test_code FROM report_tests WHERE report_id = ? ORDER BY sort_order', [$rid]);
        self::assertSame(['CBC', 'LFT', 'LIPID', 'TSH'], $codes);
        $types = $this->db->column('SELECT sample_type FROM samples WHERE report_id = ? ORDER BY id', [$rid]);
        self::assertSame(['Whole Blood', 'Serum'], $types, 'serum tests share one tube');
        self::assertCount(4, (new ReportService())->testsWithResults($rid));
    }

    #[TestDox('10. Draft saving stores values, computes calculated parameters and H/L flags, and audits changes')]
    public function testDraftSave(): void
    {
        $rid = $this->makeReport(['CBC', 'LIPID']);
        $ids = $this->resultIds($rid);
        $svc = new ReportService();
        $res = $svc->saveResults($rid, ['results' => [$ids['HB'] => '11.0', $ids['WBC'] => '8', $ids['NEUT'] => '70', $ids['CHOL'] => '240', $ids['HDL'] => '40', $ids['TG'] => '200'],
            'clinical_notes' => 'Fatigue'], $this->adminId());
        self::assertGreaterThan(3, $res['changed']);
        self::assertSame('L', $this->resultRow($rid, 'HB')['flag']);
        self::assertSame('5.60', $this->resultRow($rid, 'ANC')['value'], 'ANC = 8 * 70 / 100');
        self::assertSame('160', $this->resultRow($rid, 'LDL')['value'], 'Friedewald 240 - 40 - 200/5');
        self::assertSame('H', $this->resultRow($rid, 'LDL')['flag']);
        self::assertSame('draft', $this->db->value('SELECT status FROM reports WHERE id = ?', [$rid]));
        self::assertSame('Fatigue', $this->db->value('SELECT clinical_notes FROM reports WHERE id = ?', [$rid]));
        self::assertNotNull($this->db->value("SELECT id FROM audit_logs WHERE action='report.results_saved' AND entity_id = ?", [$rid]));
        $this->expectException(ValidationException::class);
        $svc->saveResults($rid, ['results' => [$ids['HB'] => 'abc']], $this->adminId());
    }

    #[TestDox('Select / Positive-Negative results only accept configured options; qualitative abnormal is flagged')]
    public function testQualitative(): void
    {
        $rid = $this->makeReport(['HBSAG', 'URM']);
        $ids = $this->resultIds($rid);
        $svc = new ReportService();
        $svc->saveResults($rid, ['results' => [$ids['HBSAG'] => 'Reactive', $ids['UPRO'] => 'Trace']], $this->adminId());
        self::assertSame('A', $this->resultRow($rid, 'HBSAG')['flag']);
        self::assertSame('A', $this->resultRow($rid, 'UPRO')['flag']);
        self::assertNull($this->resultRow($rid, 'UCOL')['flag'], 'default Pale Yellow is normal');
        $this->expectException(ValidationException::class);
        $svc->saveResults($rid, ['results' => [$ids['HBSAG'] => 'Maybe']], $this->adminId());
    }

    #[TestDox('11. Submission requires mandatory results; verification moves report to "verified"')]
    public function testSubmitVerify(): void
    {
        $rid = $this->makeReport(['CBC']);
        $svc = new ReportService();
        try {
            $svc->submit($rid, $this->adminId());
            self::fail('submit without required results must fail');
        } catch (ValidationException $e) {
            self::assertStringContainsString('Hemoglobin', $e->getMessage());
        }
        try {
            $svc->verify($rid, $this->adminId());
            self::fail('cannot verify a draft');
        } catch (ValidationException) {
        }
        $ids = $this->resultIds($rid);
        $svc->saveResults($rid, ['results' => [$ids['HB'] => '14', $ids['WBC'] => '7', $ids['PLT'] => '250']], $this->adminId());
        $svc->submit($rid, $this->adminId());
        self::assertSame('pending_verification', $this->db->value('SELECT status FROM reports WHERE id = ?', [$rid]));
        self::assertSame('processing', $this->db->value('SELECT status FROM samples WHERE report_id = ?', [$rid]));
        $path = $this->makeUser('pathologist');
        $svc->verify($rid, $path['id']);
        $r = $this->db->fetch('SELECT * FROM reports WHERE id = ?', [$rid]);
        self::assertSame('verified', $r['status']);
        self::assertSame($path['id'], (int) $r['verified_by']);
    }

    #[TestDox('12. Finalization locks results, stores an immutable version snapshot + archived PDF (SHA-256)')]
    public function testFinalizeAndLock(): void
    {
        $rid = $this->finalizedCbcReport();
        $r = $this->db->fetch('SELECT * FROM reports WHERE id = ?', [$rid]);
        self::assertSame('finalized', $r['status']);
        self::assertNotNull($r['finalized_at']);
        $v = $this->db->fetch('SELECT * FROM report_versions WHERE report_id = ?', [$rid]);
        self::assertSame(1, (int) $v['version_no']);
        $file = storage_path($v['pdf_path']);
        self::assertFileExists($file);
        self::assertSame($v['pdf_sha256'], hash_file('sha256', $file));
        self::assertSame('14.2', json_decode($v['snapshot'], true)['tests'][0]['results'][0]['value']);
        self::assertSame('completed', $this->db->value('SELECT status FROM samples WHERE report_id = ?', [$rid]));

        $ids = $this->resultIds($rid);
        try {
            (new ReportService())->saveResults($rid, ['results' => [$ids['HB'] => '9.9']], $this->adminId());
            self::fail('finalized report must not be editable');
        } catch (ValidationException $e) {
            self::assertStringContainsString('finalized and locked', $e->getMessage());
        }
        self::assertSame('14.2', $this->resultRow($rid, 'HB')['value'], 'value unchanged - no silent edits');
    }

    #[TestDox('Amendment creates version 2, preserves v1 (snapshot + PDF) and requires re-verification')]
    public function testAmendment(): void
    {
        $rid = $this->finalizedCbcReport();
        $svc = new ReportService();
        try {
            $svc->amend($rid, '', $this->adminId());
            self::fail('reason required');
        } catch (ValidationException) {
        }
        self::assertSame(2, $svc->amend($rid, 'Hemoglobin transcription error', $this->adminId()));
        self::assertSame('draft', $this->db->value('SELECT status FROM reports WHERE id = ?', [$rid]));
        $ids = $this->resultIds($rid);
        $svc->saveResults($rid, ['results' => [$ids['HB'] => '12.4']], $this->adminId());
        $svc->submit($rid, $this->adminId());
        $svc->approve($rid, $this->adminId(), false);
        $versions = $this->db->fetchAll('SELECT * FROM report_versions WHERE report_id = ? ORDER BY version_no', [$rid]);
        self::assertCount(2, $versions);
        self::assertNotNull($versions[0]['superseded_at']);
        self::assertSame('14.2', json_decode($versions[0]['snapshot'], true)['tests'][0]['results'][0]['value'], 'v1 preserved');
        self::assertSame('12.4', json_decode($versions[1]['snapshot'], true)['tests'][0]['results'][0]['value']);
        self::assertSame('Hemoglobin transcription error', $versions[1]['change_reason']);
        self::assertFileExists(storage_path($versions[0]['pdf_path']));
        self::assertNotSame($versions[0]['pdf_sha256'], $versions[1]['pdf_sha256']);
        self::assertStringStartsWith('%PDF', (new PdfService())->finalizedPdf($rid, 1));
    }

    #[TestDox('Report cancellation requires a reason, is audited, and blocks further edits')]
    public function testCancel(): void
    {
        $rid = $this->makeReport(['FBS']);
        $svc = new ReportService();
        $svc->cancel($rid, 'Duplicate registration', $this->adminId());
        self::assertSame('cancelled', $this->db->value('SELECT status FROM reports WHERE id = ?', [$rid]));
        self::assertNotNull($this->db->value("SELECT id FROM audit_logs WHERE action = 'report.cancelled' AND entity_id = ?", [$rid]));
        $this->expectException(ValidationException::class);
        $svc->saveResults($rid, ['results' => []], $this->adminId());
    }

    #[TestDox('Draft reports allow adding/removing tests; config changes never alter existing report ranges')]
    public function testEditDraftAndSnapshotIsolation(): void
    {
        $rid = $this->makeReport(['FBS']);
        $svc = new ReportService();
        $svc->addTests($rid, [$this->testId('PPBS')], $this->adminId());
        self::assertSame(2, (int) $this->db->value('SELECT COUNT(*) FROM report_tests WHERE report_id = ?', [$rid]));
        $rt = (int) $this->db->value("SELECT id FROM report_tests WHERE report_id = ? AND test_code = 'PPBS'", [$rid]);
        $svc->removeTest($rid, $rt, $this->adminId());
        self::assertSame(1, (int) $this->db->value('SELECT COUNT(*) FROM report_tests WHERE report_id = ?', [$rid]));

        $before = $this->resultRow($rid, 'GLUF')['reference_text'];
        $pid = (int) $this->db->value("SELECT p.id FROM test_parameters p JOIN tests t ON t.id=p.test_id WHERE t.code='FBS' AND p.code='GLUF'");
        $old = (new TestService())->ranges($pid);
        (new TestService())->saveRanges($pid, [['gender' => 'any', 'age_unit' => 'years', 'min_value' => '60', 'max_value' => '99']], $this->adminId());
        self::assertSame($before, $this->resultRow($rid, 'GLUF')['reference_text'], 'existing report keeps its snapshot');
        (new TestService())->saveRanges($pid, array_map(fn ($r) => ['gender' => $r['gender'], 'age_unit' => $r['age_unit'], 'min_value' => $r['min_value'],
            'max_value' => $r['max_value'], 'critical_min' => $r['critical_min'], 'critical_max' => $r['critical_max']], $old), $this->adminId());
    }
}
