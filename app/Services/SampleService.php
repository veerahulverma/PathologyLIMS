<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;

/** Sample tracking: one sample per (sample type, container) needed by a report. */
final class SampleService
{
    public const STATUSES = [
        'pending_collection' => 'Pending Collection', 'collected' => 'Collected', 'received' => 'Received',
        'processing' => 'Processing', 'completed' => 'Completed', 'rejected' => 'Rejected',
    ];

    /** Allowed forward transitions. */
    private const FLOW = [
        'pending_collection' => ['collected', 'rejected'],
        'collected'          => ['received', 'rejected'],
        'received'           => ['processing', 'rejected'],
        'processing'         => ['completed', 'rejected'],
        'completed'          => [],
        'rejected'           => ['pending_collection'],
    ];

    public function __construct(private ?Database $db = null)
    {
        $this->db ??= Database::instance();
    }

    public function createForReport(int $reportId, int $patientId, array $tests, ?string $collectedAt, int $userId): array
    {
        $groups = [];
        foreach ($tests as $t) {
            $type = trim((string) ($t['sample_type'] ?? '')) ?: 'Unspecified';
            $key = mb_strtolower($type . '|' . ($t['container_type'] ?? ''));
            $groups[$key]['type'] = $type;
            $groups[$key]['container'] = $t['container_type'] ?? null;
            $groups[$key]['tests'][] = $t['code'];
        }
        $ids = [];
        foreach ($groups as $key => $g) {
            // Re-use an existing open sample of the same type for this report (when tests are added later)
            $existing = $this->db->fetch(
                "SELECT id, tests_summary FROM samples WHERE report_id = ? AND sample_type = ? AND COALESCE(container_type,'') = ? AND status <> 'rejected' LIMIT 1",
                [$reportId, $g['type'], (string) $g['container']]
            );
            if ($existing) {
                $summary = trim($existing['tests_summary'] . ', ' . implode(', ', $g['tests']), ', ');
                $this->db->update('samples', ['tests_summary' => mb_substr($summary, 0, 500)], 'id = :id', ['id' => $existing['id']]);
                $ids[] = (int) $existing['id'];
                continue;
            }
            $ids[] = $this->db->insert('samples', [
                'sample_code'    => NumberGenerator::sample(),
                'patient_id'     => $patientId,
                'report_id'      => $reportId,
                'sample_type'    => $g['type'],
                'container_type' => $g['container'],
                'tests_summary'  => mb_substr(implode(', ', $g['tests']), 0, 500),
                'status'         => $collectedAt ? 'collected' : 'pending_collection',
                'collected_at'   => $collectedAt,
                'collected_by'   => $collectedAt ? $userId : null,
            ]);
        }
        return $ids;
    }

    public function transition(int $sampleId, string $to, int $userId, array $data = []): void
    {
        if (!isset(self::STATUSES[$to])) {
            throw new ValidationException('Invalid sample status.');
        }
        $this->db->transaction(function () use ($sampleId, $to, $userId, $data) {
            $s = $this->db->fetch('SELECT * FROM samples WHERE id = ? FOR UPDATE', [$sampleId]);
            if (!$s) {
                throw new ValidationException('Sample not found.');
            }
            if (!in_array($to, self::FLOW[$s['status']], true)) {
                throw new ValidationException(sprintf('Cannot change sample from "%s" to "%s".', self::STATUSES[$s['status']], self::STATUSES[$to]));
            }
            $now = !empty($data['at']) ? date('Y-m-d H:i:s', strtotime((string) $data['at'])) : date('Y-m-d H:i:s');
            $upd = ['status' => $to];
            switch ($to) {
                case 'collected':
                    $upd += ['collected_at' => $now, 'collected_by' => $userId];
                    break;
                case 'received':
                    $upd += ['received_at' => $now, 'received_by' => $userId];
                    break;
                case 'processing':
                    $upd += ['processing_at' => $now];
                    break;
                case 'completed':
                    $upd += ['completed_at' => $now];
                    break;
                case 'rejected':
                    $reason = trim((string) ($data['reason'] ?? ''));
                    if ($reason === '') {
                        throw new ValidationException('A rejection reason is required.');
                    }
                    $upd += ['rejected_at' => $now, 'rejection_reason' => mb_substr($reason, 0, 255)];
                    break;
                case 'pending_collection':
                    $upd += ['collected_at' => null, 'collected_by' => null, 'received_at' => null, 'received_by' => null, 'rejected_at' => null];
                    break;
            }
            if (isset($data['notes'])) {
                $upd['notes'] = mb_substr((string) $data['notes'], 0, 500);
            }
            $this->db->update('samples', $upd, 'id = :id', ['id' => $sampleId]);
            // Keep report header times in sync with the first sample events
            if ($s['report_id'] && $to === 'collected') {
                $this->db->query('UPDATE reports SET sample_collected_at = COALESCE(sample_collected_at, ?) WHERE id = ?', [$now, $s['report_id']]);
            }
            if ($s['report_id'] && $to === 'received') {
                $this->db->query('UPDATE reports SET sample_received_at = COALESCE(sample_received_at, ?) WHERE id = ?', [$now, $s['report_id']]);
            }
            AuditService::log('sample.' . $to, 'sample', $sampleId, 'Sample ' . $s['sample_code'] . ' -> ' . self::STATUSES[$to] . (!empty($data['reason']) ? ': ' . $data['reason'] : ''),
                ['status' => $s['status']], ['status' => $to], $userId);
        });
    }

    /** Move all non-rejected samples of a report forward to $status where the flow allows it. */
    public function markForReport(int $reportId, string $status, int $userId): void
    {
        $now = date('Y-m-d H:i:s');
        if ($status === 'processing') {
            $this->db->query("UPDATE samples SET status='processing', processing_at=COALESCE(processing_at, ?),
                received_at = COALESCE(received_at, ?), collected_at = COALESCE(collected_at, ?)
                WHERE report_id = ? AND status IN ('pending_collection','collected','received')", [$now, $now, $now, $reportId]);
        } elseif ($status === 'completed') {
            $this->db->query("UPDATE samples SET status='completed', completed_at=?, processing_at=COALESCE(processing_at, ?),
                received_at = COALESCE(received_at, ?), collected_at = COALESCE(collected_at, ?)
                WHERE report_id = ? AND status <> 'rejected'", [$now, $now, $now, $now, $reportId]);
        }
    }

    public static function nextActions(string $status): array
    {
        return self::FLOW[$status] ?? [];
    }
}
