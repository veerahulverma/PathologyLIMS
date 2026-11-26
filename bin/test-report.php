<?php
declare(strict_types=1);

/**
 * Runs the PHPUnit suite and writes TEST_REPORT.md from the real JUnit results.
 *   php bin/test-report.php
 * "Expected result" = the #[TestDox] description of each test; "Actual" = what PHPUnit recorded.
 */
if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
$root = dirname(__DIR__);
chdir($root);
require $root . '/vendor/autoload.php';
\App\Core\Env::load($root . '/.env');
date_default_timezone_set((string) (\App\Core\Env::get('APP_TIMEZONE') ?: 'Asia/Kolkata'));

$junit = $root . '/storage/logs/junit.xml';
@unlink($junit);
$cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/vendor/phpunit/phpunit/phpunit') . ' --log-junit ' . escapeshellarg($junit);
$start = microtime(true);
passthru($cmd, $exit);
$duration = microtime(true) - $start;
if (!is_file($junit)) {
    exit("JUnit log not produced - PHPUnit could not run.\n");
}

$xml = simplexml_load_file($junit);
$rows = [];
$totals = ['tests' => 0, 'passed' => 0, 'failed' => 0, 'errors' => 0, 'skipped' => 0, 'assertions' => 0];
foreach ($xml->xpath('//testcase') as $tc) {
    $class = (string) $tc['class'];
    $method = (string) $tc['name'];
    $expected = $method;
    try {
        $ref = new ReflectionMethod($class, $method);
        foreach ($ref->getAttributes(PHPUnit\Framework\Attributes\TestDox::class) as $attr) {
            $expected = (string) $attr->getArguments()[0];
        }
    } catch (Throwable) {
    }
    $status = 'PASS';
    $detail = '';
    if (isset($tc->failure)) {
        $status = 'FAIL';
        $detail = trim((string) $tc->failure);
        $totals['failed']++;
    } elseif (isset($tc->error)) {
        $status = 'ERROR';
        $detail = trim((string) $tc->error);
        $totals['errors']++;
    } elseif (isset($tc->skipped)) {
        $status = 'SKIPPED';
        $totals['skipped']++;
    } else {
        $totals['passed']++;
    }
    $totals['tests']++;
    $totals['assertions'] += (int) $tc['assertions'];
    $short = substr($class, strrpos($class, '\\') + 1);
    $rows[] = [
        'suite' => str_contains($class, '\\Unit\\') ? 'Unit' : (str_contains($class, '\\Feature\\') ? 'Feature (HTTP)' : 'Integration'),
        'test' => $short . '::' . $method, 'expected' => $expected,
        'actual' => $status === 'PASS' ? 'Behaved as expected (' . (int) $tc['assertions'] . ' assertions, ' . number_format((float) $tc['time'], 2) . ' s)' : 'See error details',
        'status' => $status, 'detail' => $detail,
    ];
}

$esc = fn (string $s) => str_replace(['|', "\r", "\n"], ['\\|', ' ', '<br>'], $s);
$md = "# Automated Test Report - Pathology LIMS\n\n";
$md .= '- Generated: ' . date('Y-m-d H:i:s T') . "\n";
$md .= '- Runner: PHPUnit ' . PHPUnit\Runner\Version::id() . ' on PHP ' . PHP_VERSION . ', MySQL test database `pathology_lims_test` (dropped and re-created for every run)' . "\n";
$md .= '- External integrations (WhatsApp Cloud API, SMS gateways, SMTP) were exercised against in-memory mocks - no real messages were sent and only synthetic data was used.' . "\n";
$md .= sprintf("- Result: **%d tests, %d passed, %d failed, %d errors, %d skipped, %d assertions** in %.1f s (exit code %d)\n\n",
    $totals['tests'], $totals['passed'], $totals['failed'], $totals['errors'], $totals['skipped'], $totals['assertions'], $duration, $exit);
$md .= "| # | Suite | Test | Expected result | Actual result | Pass/Fail | Error details |\n|---|---|---|---|---|---|---|\n";
foreach ($rows as $i => $r) {
    $md .= sprintf("| %d | %s | `%s` | %s | %s | %s | %s |\n", $i + 1, $r['suite'], $r['test'], $esc($r['expected']), $esc($r['actual']),
        $r['status'] === 'PASS' ? 'PASS' : '**' . $r['status'] . '**', $r['detail'] === '' ? '-' : $esc(mb_substr($r['detail'], 0, 600)));
}
$manual = $root . '/docs/MANUAL_TESTS.md';
if (is_file($manual)) {
    $md .= "\n" . file_get_contents($manual);
}
file_put_contents($root . '/TEST_REPORT.md', $md);
echo PHP_EOL . 'TEST_REPORT.md written: ' . $totals['passed'] . '/' . $totals['tests'] . " passed\n";
exit($exit);
