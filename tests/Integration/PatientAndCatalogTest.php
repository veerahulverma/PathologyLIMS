<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\ValidationException;
use App\Services\PatientService;
use App\Services\ReferenceRangeService;
use App\Services\TestService;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

final class PatientAndCatalogTest extends TestCase
{
    #[TestDox('4. Patient registration creates a unique PT-YYYY-NNNNNN ID and records DPDP consent')]
    public function testRegistration(): void
    {
        $a = $this->makePatient();
        $b = $this->makePatient();
        $pa = $this->db->fetch('SELECT * FROM patients WHERE id = ?', [$a]);
        $pb = $this->db->fetch('SELECT * FROM patients WHERE id = ?', [$b]);
        self::assertMatchesRegularExpression('/^PT-\d{4}-\d{6}$/', $pa['patient_code']);
        self::assertNotSame($pa['patient_code'], $pb['patient_code']);
        self::assertSame(1, (int) $pa['consent_given']);
        self::assertNotNull($pa['consent_at']);
        self::assertSame($pa['mobile'], $pa['whatsapp'], 'WhatsApp defaults to mobile');
    }

    #[TestDox('Registration is refused without consent, invalid mobile, or missing age/DOB')]
    public function testRegistrationValidation(): void
    {
        $svc = new PatientService();
        foreach ([
            ['name' => 'X', 'gender' => 'male', 'age_years' => '30', 'mobile' => '9876543210'],                        // no consent
            ['name' => 'X', 'gender' => 'male', 'age_years' => '30', 'mobile' => '12', 'consent_given' => '1'],        // bad mobile
            ['name' => 'X', 'gender' => 'male', 'mobile' => '9876543210', 'consent_given' => '1'],                     // no age
            ['name' => '', 'gender' => 'male', 'age_years' => '30', 'mobile' => '9876543210', 'consent_given' => '1'], // no name
        ] as $data) {
            try {
                $svc->create($data, $this->adminId());
                self::fail('expected validation failure');
            } catch (ValidationException $e) {
                self::assertNotSame('', $e->getMessage());
            }
        }
    }

    #[TestDox('5. Patient editing updates the record, derives age from DOB and writes an audit diff')]
    public function testEdit(): void
    {
        $id = $this->makePatient(['name' => 'Before Edit']);
        (new PatientService())->update($id, ['name' => 'After Edit', 'gender' => 'female', 'dob' => date('Y-m-d', strtotime('-40 years -2 months')),
            'mobile' => '9000000001', 'consent_given' => '1'], $this->adminId());
        $p = $this->db->fetch('SELECT * FROM patients WHERE id = ?', [$id]);
        self::assertSame('After Edit', $p['name']);
        self::assertSame(40, (int) $p['age_years']);
        $audit = $this->db->fetch("SELECT * FROM audit_logs WHERE action='patient.update' AND entity_id = ? ORDER BY id DESC", [$id]);
        self::assertStringContainsString('Before Edit', (string) $audit['old_values']);
        self::assertStringContainsString('After Edit', (string) $audit['new_values']);
    }

    #[TestDox('Archive hides patient and disables portal; anonymize erases identifiers irreversibly')]
    public function testArchiveAnonymize(): void
    {
        $svc = new PatientService();
        $id = $this->makePatient(['name' => 'Ravi Kumar Sharma', 'email' => 'ravi@example.com']);
        $svc->enablePortal($id, 'Portal123', $this->adminId());
        $svc->archive($id, $this->adminId());
        self::assertNotNull($this->db->value('SELECT archived_at FROM patients WHERE id = ?', [$id]));
        self::assertSame(0, (int) $this->db->value('SELECT is_active FROM users WHERE patient_id = ?', [$id]));
        self::assertSame([], array_filter($svc->search('Ravi Kumar'), fn ($r) => (int) $r['id'] === $id));
        $svc->anonymize($id, $this->adminId());
        $p = $this->db->fetch('SELECT * FROM patients WHERE id = ?', [$id]);
        self::assertSame('Anonymized RKS', $p['name']);
        self::assertNull($p['email']);
        self::assertNull($this->db->value('SELECT id FROM users WHERE patient_id = ?', [$id]));
    }

    #[TestDox('6. Test creation via catalogue service (no PHP changes) with unique code validation')]
    public function testCreateTest(): void
    {
        $svc = new TestService();
        $cat = (int) $this->db->value("SELECT id FROM test_categories WHERE name='Biochemistry'");
        $code = 'TST' . self::uniq();
        $id = $svc->saveTest(['category_id' => $cat, 'code' => $code, 'name' => 'Serum Magnesium', 'price' => '350', 'sample_type' => 'Serum'], $this->adminId());
        self::assertSame('Serum Magnesium', $this->db->value('SELECT name FROM tests WHERE id = ?', [$id]));
        $this->expectException(ValidationException::class);
        $svc->saveTest(['category_id' => $cat, 'code' => $code, 'name' => 'Duplicate', 'price' => '1'], $this->adminId());
    }

    #[TestDox('7. Test parameters & reference ranges are configurable; ranges resolve by gender/age')]
    public function testParametersAndRanges(): void
    {
        $svc = new TestService();
        $cat = (int) $this->db->value("SELECT id FROM test_categories WHERE name='Biochemistry'");
        $tid = $svc->saveTest(['category_id' => $cat, 'code' => 'MG' . self::uniq(), 'name' => 'Magnesium', 'price' => '300'], $this->adminId());
        $pid = $svc->saveParameter($tid, ['code' => 'MG', 'name' => 'Magnesium', 'result_type' => 'numeric', 'unit' => 'mg/dL', 'decimal_places' => '1'], $this->adminId());
        $svc->saveRanges($pid, [
            ['gender' => 'male', 'age_unit' => 'years', 'age_min' => '18', 'age_max' => '', 'min_value' => '1.8', 'max_value' => '2.6'],
            ['gender' => 'any', 'age_unit' => 'years', 'age_min' => '', 'age_max' => '', 'min_value' => '1.7', 'max_value' => '2.4', 'critical_min' => '1.0'],
        ], $this->adminId());
        self::assertSame('1.80', number_format((float) ReferenceRangeService::resolve($pid, 'male', 30 * 365)['min_value'], 2));
        self::assertSame('1.70', number_format((float) ReferenceRangeService::resolve($pid, 'female', 30 * 365)['min_value'], 2));
        self::assertSame('1.70', number_format((float) ReferenceRangeService::resolve($pid, 'male', 10 * 365)['min_value'], 2));

        // dropdown needs options; calculated needs a valid formula on known codes
        try {
            $svc->saveParameter($tid, ['code' => 'X1', 'name' => 'Bad select', 'result_type' => 'select', 'options' => 'OnlyOne'], $this->adminId());
            self::fail('select with one option must fail');
        } catch (ValidationException) {
        }
        try {
            $svc->saveParameter($tid, ['code' => 'X2', 'name' => 'Bad calc', 'result_type' => 'calculated', 'formula' => '{NOPE} * 2'], $this->adminId());
            self::fail('unknown variable must fail');
        } catch (ValidationException) {
        }
        $svc->saveParameter($tid, ['code' => 'MGX', 'name' => 'Mg x2', 'result_type' => 'calculated', 'formula' => '{MG} * 2'], $this->adminId());
        try {
            $svc->saveRanges($pid, [['gender' => 'any', 'age_unit' => 'years', 'min_value' => '5', 'max_value' => '1']], $this->adminId());
            self::fail('min > max must fail');
        } catch (ValidationException) {
        }
        self::assertSame(2, (int) $this->db->value('SELECT COUNT(*) FROM reference_ranges WHERE parameter_id = ?', [$pid]), 'failed save keeps previous ranges');
        self::assertSame(0, $svc->toggleTest($tid, $this->adminId()));
    }
}
