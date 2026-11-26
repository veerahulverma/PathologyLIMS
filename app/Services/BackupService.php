<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Database backup (pure PHP, gzip) and restore. Works on shared hosting without mysqldump.
 * Backups are stored in storage/backups (not web accessible).
 */
final class BackupService
{
    public function __construct(private ?Database $db = null)
    {
        $this->db ??= Database::instance();
    }

    public static function dir(): string
    {
        $d = storage_path('backups');
        if (!is_dir($d)) {
            mkdir($d, 0750, true);
        }
        return $d;
    }

    public function create(?int $userId = null): string
    {
        $name = 'lims-backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.sql.gz';
        $path = self::dir() . '/' . $name;
        $gz = gzopen($path, 'wb6');
        if (!$gz) {
            throw new \RuntimeException('Cannot write backup file');
        }
        $pdo = $this->db->pdo();
        gzwrite($gz, "-- Pathology LIMS backup\n-- Created: " . date('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(\PDO::FETCH_NUM);
        foreach ($tables as [$table]) {
            if (!in_array($table, Seeder::LIMS_TABLES, true)) {
                continue;
            }
            $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_NUM)[1];
            gzwrite($gz, "DROP TABLE IF EXISTS `{$table}`;\n{$create};\n\n");
            $stmt = $pdo->query("SELECT * FROM `{$table}`", \PDO::FETCH_ASSOC);
            $batch = [];
            $cols = null;
            while ($row = $stmt->fetch()) {
                $cols ??= '`' . implode('`,`', array_keys($row)) . '`';
                $batch[] = '(' . implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
                if (count($batch) >= 200) {
                    gzwrite($gz, "INSERT INTO `{$table}` ({$cols}) VALUES\n" . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                gzwrite($gz, "INSERT INTO `{$table}` ({$cols}) VALUES\n" . implode(",\n", $batch) . ";\n");
            }
            gzwrite($gz, "\n");
        }
        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        gzclose($gz);
        $this->prune(Settings::int('backup_keep_count', 10));
        AuditService::log('backup.create', 'backup', null, 'Database backup created: ' . $name, null, null, $userId);
        return $name;
    }

    public function list(): array
    {
        $files = glob(self::dir() . '/*.sql.gz') ?: [];
        rsort($files);
        return array_map(fn ($f) => ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)], $files);
    }

    public function path(string $name): ?string
    {
        if (!preg_match('/^lims-backup-[0-9]{8}-[0-9]{6}-[a-f0-9]{6}\.sql\.gz$/', $name)) {
            return null;
        }
        $p = self::dir() . '/' . $name;
        return is_file($p) ? $p : null;
    }

    public function delete(string $name, ?int $userId = null): bool
    {
        $p = $this->path($name);
        if ($p && unlink($p)) {
            AuditService::log('backup.delete', 'backup', null, 'Backup deleted: ' . $name, null, null, $userId);
            return true;
        }
        return false;
    }

    public function restore(string $file): int
    {
        $sql = str_ends_with($file, '.gz') ? (string) gzdecode((string) file_get_contents($file)) : (string) file_get_contents($file);
        $count = 0;
        foreach (Seeder::splitSql($sql) as $stmt) {
            $this->db->pdo()->exec($stmt);
            $count++;
        }
        return $count;
    }

    private function prune(int $keep): void
    {
        $files = $this->list();
        foreach (array_slice($files, max(1, $keep)) as $f) {
            @unlink(self::dir() . '/' . $f['name']);
        }
    }
}
