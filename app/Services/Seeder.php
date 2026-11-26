<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Installs schema and default data (roles, permissions, settings, templates, test catalogue). */
final class Seeder
{
    public const LIMS_TABLES = ['report_access_logs', 'download_tokens', 'notification_logs', 'notifications', 'notification_templates',
        'payments', 'invoice_items', 'samples', 'report_versions', 'report_results', 'report_tests', 'reports', 'invoices',
        'test_package_items', 'test_packages', 'reference_ranges', 'test_parameters', 'tests', 'test_categories', 'report_templates',
        'otp_codes', 'password_resets', 'login_logs', 'audit_logs', 'role_permissions', 'permissions', 'users', 'patients', 'doctors',
        'roles', 'laboratory_settings', 'sequences'];

    public function __construct(private Database $db)
    {
    }

    public function dropAll(): void
    {
        $this->db->pdo()->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach (self::LIMS_TABLES as $t) {
            $this->db->pdo()->exec("DROP TABLE IF EXISTS `{$t}`");
        }
        $this->db->pdo()->exec('SET FOREIGN_KEY_CHECKS=1');
    }

    public function installSchema(string $schemaFile): void
    {
        $sql = (string) file_get_contents($schemaFile);
        foreach (self::splitSql($sql) as $statement) {
            $this->db->pdo()->exec($statement);
        }
    }

    /** Split a SQL file into statements (handles quotes and -- comments). */
    public static function splitSql(string $sql): array
    {
        $out = [];
        $buf = '';
        $inStr = false;
        $quote = '';
        $len = strlen($sql);
        for ($i = 0; $i < $len; $i++) {
            $c = $sql[$i];
            if (!$inStr && $c === '-' && ($sql[$i + 1] ?? '') === '-') {
                $nl = strpos($sql, "\n", $i);
                $i = $nl === false ? $len : $nl;
                $buf .= "\n";
                continue;
            }
            if ($inStr) {
                $buf .= $c;
                if ($c === '\\') {
                    $buf .= $sql[++$i] ?? '';
                    continue;
                }
                if ($c === $quote) {
                    $inStr = false;
                }
                continue;
            }
            if ($c === "'" || $c === '"' || $c === '`') {
                $inStr = true;
                $quote = $c;
                $buf .= $c;
                continue;
            }
            if ($c === ';') {
                if (trim($buf) !== '') {
                    $out[] = trim($buf);
                }
                $buf = '';
                continue;
            }
            $buf .= $c;
        }
        if (trim($buf) !== '') {
            $out[] = trim($buf);
        }
        return $out;
    }

    public function seedBase(array $base): void
    {
        $db = $this->db;
        $permIds = [];
        foreach ($base['permissions'] as $module => $perms) {
            foreach ($perms as $slug => $name) {
                $permIds[$slug] = $db->insert('permissions', ['slug' => $slug, 'name' => $name, 'module' => $module]);
            }
        }
        foreach ($base['roles'] as $slug => $role) {
            $roleId = $db->insert('roles', ['name' => $role['name'], 'slug' => $slug, 'description' => $role['description'], 'is_system' => 1]);
            foreach ($role['permissions'] as $p) {
                $db->insert('role_permissions', ['role_id' => $roleId, 'permission_id' => $permIds[$p]]);
            }
        }
        foreach ($base['settings'] as [$group, $key, $value, $enc]) {
            $db->insert('laboratory_settings', ['setting_group' => $group, 'setting_key' => $key, 'setting_value' => $value, 'is_encrypted' => $enc]);
        }
        foreach ($base['templates'] as $t) {
            $db->insert('report_templates', ['name' => $t['name'], 'description' => $t['description'], 'is_default' => $t['is_default'], 'layout' => json_encode($t['layout'])]);
        }
        foreach ($base['notificationTemplates'] as [$channel, $event, $name, $subject, $body, $waName, $waLang, $waParams, $dlt]) {
            $db->insert('notification_templates', [
                'channel' => $channel, 'event' => $event, 'name' => $name, 'subject' => $subject, 'body' => $body,
                'wa_template_name' => $waName, 'wa_language' => $waLang, 'wa_params' => $waParams ? json_encode($waParams) : null, 'dlt_template_id' => $dlt,
            ]);
        }
        Settings::flush();
    }

    public function seedCatalog(array $catalog, array $packages = []): void
    {
        $db = $this->db;
        $templateIds = [];
        foreach ($db->fetchAll('SELECT id, name FROM report_templates') as $t) {
            $templateIds[$t['name']] = (int) $t['id'];
        }
        $testIds = [];
        $catOrder = 0;
        foreach ($catalog as $cat) {
            $catId = $db->insert('test_categories', [
                'name' => $cat['category'], 'department' => $cat['department'], 'sort_order' => ++$catOrder,
                'report_template_id' => $templateIds[$cat['template'] ?? ''] ?? null,
            ]);
            $testOrder = 0;
            foreach ($cat['tests'] as $t) {
                $testId = $db->insert('tests', [
                    'category_id' => $catId, 'code' => $t['code'], 'name' => $t['name'], 'department' => $cat['department'],
                    'sample_type' => $t['sample'] ?? null, 'container_type' => $t['container'] ?? null, 'sample_requirements' => $t['req'] ?? null,
                    'method' => $t['method'] ?? null, 'processing_time' => $t['tat'] ?? null, 'tat_hours' => $t['tat_hours'] ?? null,
                    'price' => $t['price'] ?? 0, 'description' => $t['description'] ?? null, 'print_new_page' => $t['new_page'] ?? 0,
                    'sort_order' => ++$testOrder,
                ]);
                $testIds[$t['code']] = $testId;
                $pOrder = 0;
                foreach ($t['params'] as $p) {
                    $paramId = $db->insert('test_parameters', [
                        'test_id' => $testId, 'code' => $p['code'], 'name' => $p['name'], 'section_heading' => $p['section'] ?? null,
                        'result_type' => $p['type'] ?? 'numeric', 'unit' => $p['unit'] ?? null,
                        'options' => isset($p['options']) ? json_encode($p['options'], JSON_UNESCAPED_UNICODE) : null,
                        'default_value' => $p['default'] ?? null, 'decimal_places' => $p['dp'] ?? 2, 'formula' => $p['formula'] ?? null,
                        'is_required' => $p['required'] ?? 0, 'is_bold' => $p['bold'] ?? 0, 'sort_order' => ($pOrder += 10),
                    ]);
                    $rOrder = 0;
                    foreach ($p['ranges'] ?? [] as $r) {
                        $unit = $r['a'][2] ?? 'years';
                        $db->insert('reference_ranges', [
                            'parameter_id' => $paramId, 'gender' => $r['g'] ?? 'any',
                            'age_min_days' => isset($r['a']) ? ReferenceRangeService::toDays($r['a'][0], $unit) : null,
                            'age_max_days' => isset($r['a'][1]) ? ReferenceRangeService::toDays($r['a'][1], $unit) : null,
                            'age_unit' => $unit,
                            'min_value' => $r['min'] ?? null, 'max_value' => $r['max'] ?? null,
                            'critical_min' => $r['cmin'] ?? null, 'critical_max' => $r['cmax'] ?? null,
                            'normal_text' => $r['text'] ?? null, 'display_text' => $r['display'] ?? null, 'sort_order' => ++$rOrder,
                        ]);
                    }
                }
            }
        }
        foreach ($packages as $pkg) {
            $pkgId = $db->insert('test_packages', ['code' => $pkg['code'], 'name' => $pkg['name'], 'description' => $pkg['description'], 'price' => $pkg['price']]);
            foreach ($pkg['tests'] as $code) {
                if (isset($testIds[$code])) {
                    $db->insert('test_package_items', ['package_id' => $pkgId, 'test_id' => $testIds[$code]]);
                }
            }
        }
    }

    public function createAdmin(string $name, string $email, string $password, bool $mustChange = false): int
    {
        $roleId = (int) $this->db->value("SELECT id FROM roles WHERE slug = 'super_admin'");
        return $this->db->insert('users', [
            'role_id' => $roleId, 'name' => $name, 'email' => mb_strtolower($email), 'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'designation' => 'System Administrator', 'is_active' => 1, 'must_change_password' => $mustChange ? 1 : 0, 'password_changed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** Full install: schema + base + catalogue. */
    public function install(string $basePath, bool $fresh = false): void
    {
        if ($fresh) {
            $this->dropAll();
        }
        $this->installSchema($basePath . '/database/schema.sql');
        $base = require $basePath . '/database/seeds/base.php';
        $this->seedBase($base);
        $this->seedCatalog(require $basePath . '/database/seeds/catalog.php', $base['packages']);
    }
}
