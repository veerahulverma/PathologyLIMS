<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Validator;
use App\Core\ValidationException;

final class PatientService
{
    public const TITLES = ['', 'Mr.', 'Mrs.', 'Ms.', 'Miss', 'Master', 'Baby', 'Dr.'];

    public function __construct(private ?Database $db = null)
    {
        $this->db ??= Database::instance();
    }

    public static function rules(): array
    {
        return [
            'title'               => 'nullable|in:' . implode(',', array_filter(self::TITLES)),
            'name'                => 'required|max:150',
            'gender'              => 'required|in:male,female,other',
            'dob'                 => 'nullable|date',
            'age_years'           => 'nullable|integer|between:0,130',
            'age_months'          => 'nullable|integer|between:0,11',
            'age_days'            => 'nullable|integer|between:0,31',
            'mobile'              => 'required|mobile',
            'whatsapp'            => 'nullable|mobile',
            'email'               => 'nullable|email',
            'address'             => 'nullable|max:500',
            'city'                => 'nullable|max:100',
            'referring_doctor_id' => 'nullable|integer',
            'medical_history'     => 'nullable|max:5000',
            'consent_given'       => 'nullable|in:0,1',
            'notify_whatsapp'     => 'nullable|in:0,1',
            'notify_sms'          => 'nullable|in:0,1',
            'notify_email'        => 'nullable|in:0,1',
        ];
    }

    private function normalize(array $data): array
    {
        $v = Validator::validate($data, self::rules(), ['dob' => 'Date of birth', 'referring_doctor_id' => 'Referring doctor', 'age_years' => 'Age']);
        if (empty($v['dob']) && (int) $v['age_years'] === 0 && (int) $v['age_months'] === 0 && (int) $v['age_days'] === 0 && ($data['age_years'] ?? '') === '') {
            throw new ValidationException('Please enter either the date of birth or the age.');
        }
        if (!empty($v['dob'])) {
            if (strtotime($v['dob']) > time()) {
                throw new ValidationException('Date of birth cannot be in the future.');
            }
            $diff = (new \DateTimeImmutable($v['dob']))->diff(new \DateTimeImmutable('today'));
            [$v['age_years'], $v['age_months'], $v['age_days']] = [$diff->y, $diff->m, $diff->d];
        }
        if (!empty($v['referring_doctor_id']) && !$this->db->value('SELECT id FROM doctors WHERE id = ?', [(int) $v['referring_doctor_id']])) {
            throw new ValidationException('Selected doctor does not exist.');
        }
        $clean = fn ($m) => $m ? preg_replace('/[^\d+]/', '', $m) : null;
        return [
            'title'               => $v['title'] ?: null,
            'name'                => trim(preg_replace('/\s+/', ' ', (string) $v['name'])),
            'gender'              => $v['gender'],
            'dob'                 => $v['dob'] ?: null,
            'age_years'           => (int) $v['age_years'],
            'age_months'          => (int) $v['age_months'],
            'age_days'            => (int) $v['age_days'],
            'mobile'              => $clean($v['mobile']),
            'whatsapp'            => $clean($v['whatsapp']) ?: $clean($v['mobile']),
            'email'               => $v['email'] ? mb_strtolower($v['email']) : null,
            'address'             => $v['address'],
            'city'                => $v['city'],
            'referring_doctor_id' => $v['referring_doctor_id'] ? (int) $v['referring_doctor_id'] : null,
            'medical_history'     => $v['medical_history'],
            'notify_whatsapp'     => (int) ($v['notify_whatsapp'] ?? 1),
            'notify_sms'          => (int) ($v['notify_sms'] ?? 1),
            'notify_email'        => (int) ($v['notify_email'] ?? 1),
        ];
    }

    public function create(array $data, int $userId): int
    {
        $row = $this->normalize($data);
        if (empty($data['consent_given'])) {
            throw new ValidationException('Patient consent for data processing (DPDP Act, 2023) must be recorded before registration.');
        }
        return $this->db->transaction(function () use ($row, $userId) {
            $row['patient_code'] = NumberGenerator::patient();
            $row['consent_given'] = 1;
            $row['consent_at'] = date('Y-m-d H:i:s');
            $row['consent_version'] = (string) Settings::get('consent_version', 'v1');
            $row['created_by'] = $userId;
            $id = $this->db->insert('patients', $row);
            AuditService::log('patient.create', 'patient', $id, 'Patient registered ' . $row['patient_code'], null, ['name' => $row['name'], 'mobile' => mask_mobile($row['mobile'])], $userId);
            return $id;
        });
    }

    public function update(int $id, array $data, int $userId): void
    {
        $old = $this->db->fetch('SELECT * FROM patients WHERE id = ?', [$id]);
        if (!$old || $old['anonymized_at']) {
            throw new ValidationException('Patient not found or anonymized.');
        }
        $row = $this->normalize($data);
        if (!empty($data['consent_given']) && !(int) $old['consent_given']) {
            $row += ['consent_given' => 1, 'consent_at' => date('Y-m-d H:i:s'), 'consent_version' => (string) Settings::get('consent_version', 'v1')];
        }
        $this->db->update('patients', $row, 'id = :id', ['id' => $id]);
        // keep portal account contact in sync
        $this->db->query('UPDATE users SET name = ?, mobile = ? WHERE patient_id = ?', [$row['name'], $row['mobile'], $id]);
        [$o, $n] = AuditService::diff($old, $row);
        if ($n) {
            AuditService::log('patient.update', 'patient', $id, 'Patient updated', $o, $n, $userId);
        }
    }

    public function archive(int $id, int $userId): void
    {
        $this->db->query('UPDATE patients SET archived_at = NOW() WHERE id = ? AND archived_at IS NULL', [$id]);
        $this->db->query('UPDATE users SET is_active = 0 WHERE patient_id = ?', [$id]);
        AuditService::log('patient.archive', 'patient', $id, 'Patient archived', null, null, $userId);
    }

    public function restore(int $id, int $userId): void
    {
        $this->db->query('UPDATE patients SET archived_at = NULL WHERE id = ? AND anonymized_at IS NULL', [$id]);
        AuditService::log('patient.restore', 'patient', $id, 'Patient restored', null, null, $userId);
    }

    /**
     * DPDP right-to-erasure aid: removes direct identifiers while keeping anonymous statistics.
     * Report snapshots keep only initials. Irreversible.
     */
    public function anonymize(int $id, int $userId): void
    {
        $this->db->transaction(function () use ($id, $userId) {
            $p = $this->db->fetch('SELECT * FROM patients WHERE id = ? FOR UPDATE', [$id]);
            if (!$p || $p['anonymized_at']) {
                throw new ValidationException('Patient not found or already anonymized.');
            }
            $initials = implode('', array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_filter(explode(' ', $p['name']))));
            $this->db->update('patients', [
                'name' => 'Anonymized ' . $initials, 'title' => null, 'dob' => null, 'mobile' => '0000000000', 'whatsapp' => null, 'email' => null,
                'address' => null, 'city' => null, 'medical_history' => null, 'anonymized_at' => date('Y-m-d H:i:s'),
                'archived_at' => $p['archived_at'] ?: date('Y-m-d H:i:s'), 'notify_whatsapp' => 0, 'notify_sms' => 0, 'notify_email' => 0,
            ], 'id = :id', ['id' => $id]);
            $this->db->query('UPDATE reports SET patient_name = ? WHERE patient_id = ?', ['Anonymized ' . $initials, $id]);
            $this->db->query('DELETE FROM users WHERE patient_id = ?', [$id]);
            $this->db->query("UPDATE notifications SET recipient = '[erased]', body = NULL, payload = NULL WHERE patient_id = ?", [$id]);
            AuditService::log('patient.anonymize', 'patient', $id, 'Patient personal data anonymized (DPDP erasure request)', null, null, $userId);
        });
    }

    /** Export of the patient's personal data (DPDP right of access). */
    public function export(int $id): array
    {
        $p = $this->db->fetch('SELECT * FROM patients WHERE id = ?', [$id]);
        return [
            'patient'  => $p,
            'reports'  => $this->db->fetchAll('SELECT report_number, status, created_at, finalized_at FROM reports WHERE patient_id = ?', [$id]),
            'invoices' => $this->db->fetchAll('SELECT invoice_number, total, paid_amount, status, invoice_date FROM invoices WHERE patient_id = ?', [$id]),
            'notifications' => $this->db->fetchAll('SELECT channel, event, status, created_at FROM notifications WHERE patient_id = ?', [$id]),
            'exported_at' => date('c'),
        ];
    }

    /** Create or update the portal login for a patient. Returns the plain password (show once). */
    public function enablePortal(int $patientId, ?string $password, int $userId): string
    {
        $p = $this->db->fetch('SELECT * FROM patients WHERE id = ? AND archived_at IS NULL', [$patientId]);
        if (!$p) {
            throw new ValidationException('Patient not found.');
        }
        $password = $password ?: self::generatePassword();
        if (mb_strlen($password) < Settings::int('password_min_length', 8) || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            throw new ValidationException('Password must be at least ' . Settings::int('password_min_length', 8) . ' characters with letters and numbers.');
        }
        $roleId = (int) $this->db->value("SELECT id FROM roles WHERE slug = 'patient'");
        $existing = $this->db->value('SELECT id FROM users WHERE patient_id = ?', [$patientId]);
        $fields = ['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'is_active' => 1, 'must_change_password' => 1,
                   'name' => $p['name'], 'mobile' => $p['mobile'], 'password_changed_at' => date('Y-m-d H:i:s')];
        if ($existing) {
            $this->db->update('users', $fields, 'id = :id', ['id' => $existing]);
        } else {
            $this->db->insert('users', $fields + ['role_id' => $roleId, 'patient_id' => $patientId, 'email' => null, 'created_by' => $userId]);
        }
        AuditService::log('patient.portal_enabled', 'patient', $patientId, 'Patient portal access enabled / password reset', null, null, $userId);
        return $password;
    }

    public function disablePortal(int $patientId, int $userId): void
    {
        $this->db->query('UPDATE users SET is_active = 0 WHERE patient_id = ?', [$patientId]);
        AuditService::log('patient.portal_disabled', 'patient', $patientId, 'Patient portal access disabled', null, null, $userId);
    }

    public static function generatePassword(int $length = 10): string
    {
        $alpha = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $digits = '23456789';
        $all = $alpha . $digits;
        $p = $alpha[random_int(0, strlen($alpha) - 1)] . $digits[random_int(0, strlen($digits) - 1)];
        for ($i = 2; $i < $length; $i++) {
            $p .= $all[random_int(0, strlen($all) - 1)];
        }
        return str_shuffle($p);
    }

    public function search(string $q, int $limit = 10): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }
        $like = '%' . addcslashes($q, '%_\\') . '%';
        return $this->db->fetchAll(
            "SELECT id, patient_code, title, name, gender, age_years, age_months, age_days, dob, mobile, referring_doctor_id
             FROM patients WHERE archived_at IS NULL AND (name LIKE ? OR mobile LIKE ? OR patient_code LIKE ?)
             ORDER BY id DESC LIMIT " . max(1, min(50, $limit)),
            [$like, $like, $like]
        );
    }
}
