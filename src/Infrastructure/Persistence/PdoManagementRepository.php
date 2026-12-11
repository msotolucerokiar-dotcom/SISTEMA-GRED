<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Support\ManagementRepository;
use App\Domain\Support\FinishedRequest;
use PDO;
use Throwable;

final class PdoManagementRepository implements ManagementRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function listAll(int $limit, int $offset): array
    {
        $query = $this->pdo->prepare(
            'SELECT r.public_code, r.title, r.created_at, s.name AS status_name, a.name AS area_name,
                    u.full_name AS requester_name, c.name AS category_name, p.name AS priority_name,
                    tech.full_name AS technician_name
             FROM requests r JOIN statuses s ON s.id = r.status_id JOIN areas a ON a.id = r.area_id
             JOIN users u ON u.id = r.requester_id LEFT JOIN categories c ON c.id = r.category_id
             LEFT JOIN priorities p ON p.id = r.priority_id
             LEFT JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL
             LEFT JOIN users tech ON tech.id = ra.technician_id
             ORDER BY r.created_at DESC, r.id DESC LIMIT :limit OFFSET :offset'
        );
        $query->bindValue('limit', $limit, PDO::PARAM_INT);
        $query->bindValue('offset', $offset, PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    public function countAll(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM requests')->fetchColumn();
    }

    public function find(string $code): ?array
    {
        $query = $this->pdo->prepare(
            'SELECT r.public_code, r.title, r.description, r.created_at, r.updated_at, r.category_id, r.priority_id, r.request_type,
                    r.origin_channel, r.asset_code, r.service_mode, r.effective_at, r.registered_by,
                    reg.full_name AS registered_by_name,
                    s.name AS status_name, s.code AS status_code, a.name AS area_name, u.full_name AS requester_name,
                    u.email AS requester_email, c.name AS category_name, p.name AS priority_name,
                    tech.id AS technician_id, tech.full_name AS technician_name,
                    sol.solution, sol.created_at AS solved_at
             FROM requests r JOIN statuses s ON s.id = r.status_id JOIN areas a ON a.id = r.area_id
             JOIN users u ON u.id = r.requester_id
             LEFT JOIN users reg ON reg.id = r.registered_by
             LEFT JOIN categories c ON c.id = r.category_id
             LEFT JOIN priorities p ON p.id = r.priority_id
             LEFT JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL
             LEFT JOIN users tech ON tech.id = ra.technician_id
             LEFT JOIN LATERAL (SELECT solution, created_at FROM request_solutions WHERE request_id = r.id ORDER BY id DESC LIMIT 1) sol ON TRUE
             WHERE r.public_code = :code'
        );
        $query->execute(['code' => $code]);
        $row = $query->fetch();
        return $row === false ? null : $row;
    }

    public function attachments(string $code): array
    {
        $query = $this->pdo->prepare(
            'SELECT ra.id, ra.original_name, ra.mime_type, ra.size_bytes
             FROM request_attachments ra JOIN requests r ON r.id = ra.request_id
             WHERE r.public_code = :code ORDER BY ra.id'
        );
        $query->execute(['code' => $code]);
        return $query->fetchAll();
    }

    public function attachment(int $id): ?array
    {
        $query = $this->pdo->prepare('SELECT storage_key, original_name, mime_type, size_bytes FROM request_attachments WHERE id = :id');
        $query->execute(['id' => $id]);
        $row = $query->fetch();
        return $row === false ? null : $row;
    }

    public function categories(): array
    {
        return $this->options('SELECT id, name FROM categories WHERE is_active = TRUE ORDER BY name');
    }

    public function priorities(): array
    {
        return $this->options('SELECT id, name FROM priorities ORDER BY sort_order');
    }

    public function technicians(): array
    {
        return $this->options("SELECT u.id, u.full_name AS name FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code IN ('technician', 'csi_manager') AND u.is_active = TRUE AND u.is_available = TRUE ORDER BY u.full_name");
    }

    public function classify(string $code, int $categoryId, int $priorityId, int $actorId): bool
    {
        $this->pdo->beginTransaction();
        try {
            if (!$this->actorCan($actorId, 'request.classify')) { $this->pdo->rollBack(); return false; }
            $requestId = $this->lockRequest($code);
            if ($requestId === null) {
                $this->pdo->rollBack();
                return false;
            }
            $update = $this->pdo->prepare('UPDATE requests SET category_id = :category, priority_id = :priority, updated_at = NOW() WHERE id = :id');
            $update->execute(['category' => $categoryId, 'priority' => $priorityId, 'id' => $requestId]);
            $this->history($requestId, $actorId, 'classified', ['category_id' => $categoryId, 'priority_id' => $priorityId]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function classifyPartial(string $code, ?int $categoryId, ?int $priorityId, int $actorId): bool
    {
        $this->pdo->beginTransaction();
        try {
            if (!$this->actorCan($actorId, 'request.classify')) { $this->pdo->rollBack(); return false; }
            $requestId = $this->lockRequest($code);
            if ($requestId === null) {
                $this->pdo->rollBack();
                return false;
            }
            $update = $this->pdo->prepare('UPDATE requests SET category_id = COALESCE(:category, category_id), priority_id = COALESCE(:priority, priority_id), updated_at = NOW() WHERE id = :id');
            $update->execute(['category' => $categoryId, 'priority' => $priorityId, 'id' => $requestId]);
            $this->history($requestId, $actorId, 'classified', array_filter(['category_id' => $categoryId, 'priority_id' => $priorityId], static fn (?int $id): bool => $id !== null));
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function classifyType(string $code, string $type, int $actorId): bool
    {
        $this->pdo->beginTransaction();
        try {
            if (!$this->actorCan($actorId, 'request.classify')) { $this->pdo->rollBack(); return false; }
            $requestId = $this->lockRequest($code);
            if ($requestId === null) { $this->pdo->rollBack(); return false; }
            $update = $this->pdo->prepare('UPDATE requests SET request_type = :type, updated_at = NOW() WHERE id = :id');
            $update->execute(['type' => $type, 'id' => $requestId]);
            $this->history($requestId, $actorId, 'classified', ['request_type' => $type]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function assign(string $code, int $technicianId, int $actorId, string $reason = '', array $taskPolicies = []): bool
    {
        $this->pdo->beginTransaction();
        try {
            if (!$this->actorCan($actorId, 'request.assign')) { $this->pdo->rollBack(); return false; }
            $requestId = $this->lockRequest($code);
            if ($requestId === null) {
                $this->pdo->rollBack();
                return false;
            }
            $technician = $this->pdo->prepare(
                "SELECT u.id, u.is_available, r.code FROM users u JOIN roles r ON r.id = u.role_id
                 WHERE u.id = :id AND u.is_active = TRUE AND r.code IN ('technician', 'csi_manager') FOR SHARE OF u"
            );
            $technician->execute(['id' => $technicianId]);
            $techRow = $technician->fetch();
            if ($techRow === false || !(bool) $techRow['is_available']) {
                $this->pdo->rollBack();
                return false;
            }
            $previous = $this->pdo->prepare('SELECT technician_id FROM request_assignments WHERE request_id = :id AND ended_at IS NULL');
            $previous->execute(['id' => $requestId]);
            $previousId = $previous->fetchColumn();
            if ($previousId !== false && (int) $previousId === $technicianId) {
                $this->pdo->commit();
                return true;
            }
            if ($previousId !== false && !$this->applyTaskTransferPolicy($requestId, $technicianId, (string) $techRow['code'], $actorId, $reason, $taskPolicies)) {
                $this->pdo->rollBack();
                return false;
            }
            $end = $this->pdo->prepare('UPDATE request_assignments SET ended_at = NOW() WHERE request_id = :id AND ended_at IS NULL');
            $end->execute(['id' => $requestId]);
            $insert = $this->pdo->prepare('INSERT INTO request_assignments (request_id, technician_id, assigned_by) VALUES (:request, :technician, :actor)');
            $insert->execute(['request' => $requestId, 'technician' => $technicianId, 'actor' => $actorId]);
            $details = [
                'technician_id' => $technicianId,
                'previous_technician_id' => $previousId === false ? null : (int) $previousId,
            ];
            if (trim($reason) !== '') {
                $details['reason'] = trim($reason);
            }
            $this->history($requestId, $actorId, $previousId === false ? 'assigned' : 'reassigned', $details);
            $this->syncWorkerCommunicationNotifications($requestId, $code, $previousId === false ? null : (int) $previousId, $technicianId);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function manage(string $code, int $actorId, ?string $type, ?int $categoryId, ?int $priorityId, ?int $technicianId, string $reason = '', array $taskPolicies = []): bool
    {
        $this->pdo->beginTransaction();
        try {
            if (($type !== null || $categoryId !== null || $priorityId !== null) && !$this->actorCan($actorId, 'request.classify')) { $this->pdo->rollBack(); return false; }
            if ($technicianId !== null && !$this->actorCan($actorId, 'request.assign')) { $this->pdo->rollBack(); return false; }
            $requestId = $this->lockRequest($code);
            if ($requestId === null) {
                $this->pdo->rollBack();
                return false;
            }
            if ($type !== null || $categoryId !== null || $priorityId !== null) {
                $update = $this->pdo->prepare('UPDATE requests SET request_type = COALESCE(:type, request_type), category_id = COALESCE(:category, category_id), priority_id = COALESCE(:priority, priority_id), updated_at = NOW() WHERE id = :id');
                $update->execute(['type' => $type, 'category' => $categoryId, 'priority' => $priorityId, 'id' => $requestId]);
                $this->history($requestId, $actorId, 'classified', array_filter([
                    'request_type' => $type,
                    'category_id' => $categoryId,
                    'priority_id' => $priorityId,
                ], static fn (mixed $v): bool => $v !== null));
            }
            if ($technicianId !== null) {
                $technician = $this->pdo->prepare(
                    "SELECT u.id, u.is_available, r.code FROM users u JOIN roles r ON r.id = u.role_id
                     WHERE u.id = :id AND u.is_active = TRUE AND r.code IN ('technician', 'csi_manager') FOR SHARE OF u"
                );
                $technician->execute(['id' => $technicianId]);
                $techRow = $technician->fetch();
                if ($techRow === false || !(bool) $techRow['is_available']) {
                    $this->pdo->rollBack();
                    return false;
                }
                $previous = $this->pdo->prepare('SELECT technician_id FROM request_assignments WHERE request_id = :id AND ended_at IS NULL');
                $previous->execute(['id' => $requestId]);
                $previousId = $previous->fetchColumn();
                if ($previousId === false || (int) $previousId !== $technicianId) {
                    if ($previousId !== false && !$this->applyTaskTransferPolicy($requestId, $technicianId, (string) $techRow['code'], $actorId, $reason, $taskPolicies)) {
                        $this->pdo->rollBack();
                        return false;
                    }
                    $this->pdo->prepare('UPDATE request_assignments SET ended_at = NOW() WHERE request_id = :id AND ended_at IS NULL')
                        ->execute(['id' => $requestId]);
                    $this->pdo->prepare('INSERT INTO request_assignments (request_id, technician_id, assigned_by) VALUES (:request, :technician, :actor)')
                        ->execute(['request' => $requestId, 'technician' => $technicianId, 'actor' => $actorId]);
                    $details = [
                        'technician_id' => $technicianId,
                        'previous_technician_id' => $previousId === false ? null : (int) $previousId,
                    ];
                    if (trim($reason) !== '') {
                        $details['reason'] = trim($reason);
                    }
                    $this->history($requestId, $actorId, $previousId === false ? 'assigned' : 'reassigned', $details);
                    $this->syncWorkerCommunicationNotifications($requestId, $code, $previousId === false ? null : (int) $previousId, $technicianId);
                }
            }
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    private function syncWorkerCommunicationNotifications(int $requestId, string $code, ?int $previousTechnicianId, int $technicianId): void
    {
        if ($previousTechnicianId !== null && $previousTechnicianId !== $technicianId) {
            $retarget = $this->pdo->prepare("UPDATE notifications n SET target_url = '/dashboard'
                FROM request_history communication
                WHERE n.history_id = communication.id AND n.recipient_id = :previous
                  AND communication.request_id = :request AND communication.action = 'worker_communication'");
            $retarget->execute(['previous' => $previousTechnicianId, 'request' => $requestId]);
        }

        $message = $this->pdo->prepare("INSERT INTO notifications (recipient_id, history_id, title, message, target_url)
            SELECT u.id, communication.id, 'Mensaje de trabajador', 'Hay una comunicación pendiente en una solicitud asignada.',
                CASE WHEN role.code = 'csi_manager' THEN :manager_target ELSE :technician_target END
            FROM request_history communication
            JOIN users u ON u.id = :technician AND u.is_active = TRUE
            JOIN roles role ON role.id = u.role_id AND role.code IN ('technician', 'csi_manager')
            WHERE communication.request_id = :request AND communication.action = 'worker_communication'
              AND NOT EXISTS (SELECT 1 FROM request_history review
                WHERE review.request_id = communication.request_id
                  AND review.action = 'worker_communication_reviewed'
                  AND review.details->>'communication_id' = communication.id::text)
            ON CONFLICT (recipient_id, history_id) DO UPDATE SET title = EXCLUDED.title,
                message = EXCLUDED.message, target_url = EXCLUDED.target_url, read_at = NULL");
        $message->execute([
            'manager_target' => '/csi/requests/' . rawurlencode($code) . '#comunicaciones-trabajador',
            'technician_target' => '/technician/requests/' . rawurlencode($code) . '#comunicaciones-trabajador',
            'technician' => $technicianId,
            'request' => $requestId,
        ]);
    }

    private function applyTaskTransferPolicy(int $requestId, int $toTechnicianId, string $targetRoleCode, int $actorId, string $reason, array $taskPolicies): bool
    {
        $openTasks = $this->pdo->prepare("SELECT id, intern_id, responsible_id FROM request_tasks WHERE request_id = :request AND state IN ('assigned', 'submitted', 'returned') FOR UPDATE");
        $openTasks->execute(['request' => $requestId]);
        $tasks = $openTasks->fetchAll();
        if ($tasks === []) {
            return true;
        }
        $taskIds = array_map(static fn (array $task): int => (int) $task['id'], $tasks);
        $submittedIds = array_map('intval', array_keys($taskPolicies));
        sort($taskIds);
        sort($submittedIds);
        if ($taskIds !== $submittedIds) {
            return false;
        }
        $cleanReason = trim($reason);
        foreach ($tasks as $t) {
            $decision = $taskPolicies[(string) $t['id']] ?? $taskPolicies[(int) $t['id']] ?? null;
            $policy = is_array($decision) ? ($decision['policy'] ?? '') : $decision;
            $taskReason = is_array($decision) ? trim((string) ($decision['reason'] ?? '')) : $cleanReason;
            if (!in_array($policy, ['keep_if_valid', 'transfer_supervisor', 'cancel_with_reason'], true)) {
                return false;
            }
            if ($policy === 'keep_if_valid') {
                $sup = $this->pdo->prepare('SELECT 1 FROM intern_supervision s JOIN users u ON u.id = s.technician_id WHERE s.technician_id = :tech AND s.intern_id = :intern AND s.ended_at IS NULL AND u.is_active = TRUE');
                $sup->execute(['tech' => $t['responsible_id'], 'intern' => $t['intern_id']]);
                if ($sup->fetchColumn() === false) {
                    return false;
                }
            } elseif ($policy === 'transfer_supervisor') {
                if ($targetRoleCode !== 'csi_manager') {
                    $sup = $this->pdo->prepare('SELECT 1 FROM intern_supervision s JOIN users u ON u.id = s.technician_id WHERE s.technician_id = :tech AND s.intern_id = :intern AND s.ended_at IS NULL AND u.is_active = TRUE');
                    $sup->execute(['tech' => $toTechnicianId, 'intern' => $t['intern_id']]);
                    if ($sup->fetchColumn() === false) {
                        return false;
                    }
                }
                $this->pdo->prepare('UPDATE request_tasks SET responsible_id = :resp WHERE id = :id AND request_id = :request')
                    ->execute(['resp' => $toTechnicianId, 'id' => $t['id'], 'request' => $requestId]);
            } elseif (mb_strlen($taskReason) >= 5) {
                $this->pdo->prepare("UPDATE request_tasks SET state = 'cancelled', cancelled_at = NOW() WHERE id = :id AND request_id = :request")
                    ->execute(['id' => $t['id'], 'request' => $requestId]);
            } else {
                return false;
            }
            $this->history($requestId, $actorId, 'task_transfer_decided', [
                'task_id' => (int) $t['id'], 'policy' => $policy,
                'technician_id' => $policy === 'transfer_supervisor' ? $toTechnicianId : (int) $t['responsible_id'],
                'reason' => $taskReason !== '' ? $taskReason : null,
            ]);
        }
        return true;
    }

    public function recordSupportNote(string $code, int $actorId, string $note, ?string $supportMode = null, string $supportType = 'guidance', array $recommendation = []): bool
    {
        $this->pdo->beginTransaction();
        try {
            $requestId = $this->lockRequest($code);
            if ($requestId === null) {
                $this->pdo->rollBack();
                return false;
            }
            $this->pdo->prepare('UPDATE requests SET updated_at = NOW() WHERE id = :id')->execute(['id' => $requestId]);
            $details = ['observation' => $note, 'visibility' => 'internal'];
            if (!in_array($supportType, ['guidance', 'additional_instruction', 'technical_support', 'coordination', 'technical_recommendation'], true)) { $this->pdo->rollBack(); return false; }
            $details['support_type'] = $supportType;
            if ($supportMode !== null) {
                $details['support_mode'] = $supportMode;
            }
            if ($supportType === 'technical_recommendation') {
                foreach (['asset_or_service', 'diagnosis', 'technical_limit', 'actions_taken', 'recommendation', 'continuation_condition'] as $field) {
                    $value = trim((string) ($recommendation[$field] ?? ''));
                    if ($value === '' || mb_strlen($value) > 2000) { $this->pdo->rollBack(); return false; }
                    $details[$field] = $value;
                }
                $assetCode = trim((string) ($recommendation['asset_code'] ?? ''));
                if (mb_strlen($assetCode) > 80) { $this->pdo->rollBack(); return false; }
                $details['asset_code'] = $assetCode !== '' ? $assetCode : null;
            }
            $this->history($requestId, $actorId, 'support_note', $details);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function resumeWaitingAsManager(string $code, int $actorId, string $note): bool
    {
        $this->pdo->beginTransaction();
        try {
            $query = $this->pdo->prepare("SELECT r.id FROM requests r JOIN statuses s ON s.id = r.status_id WHERE r.public_code = :code AND s.code = 'waiting' FOR UPDATE OF r");
            $query->execute(['code' => $code]);
            $requestId = $query->fetchColumn();
            if ($requestId === false) {
                $this->pdo->rollBack();
                return false;
            }
            $this->pdo->prepare("UPDATE requests SET status_id = (SELECT id FROM statuses WHERE code = 'in_progress'), updated_at = NOW() WHERE id = :id")
                ->execute(['id' => $requestId]);
            $this->history((int) $requestId, $actorId, 'resume', ['from' => 'waiting', 'to' => 'in_progress', 'observation' => $note, 'manager_coordinated' => '1']);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function setAvailability(int $userId, bool $available, ?string $note = null): bool
    {
        $query = $this->pdo->prepare("UPDATE users SET is_available = :available, availability_note = :note, updated_at = NOW()
            WHERE id = :id AND is_active = TRUE AND role_id IN (SELECT id FROM roles WHERE code IN ('technician', 'csi_manager'))");
        $query->bindValue('available', $available, PDO::PARAM_BOOL);
        $query->bindValue('note', $note, $note === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $query->bindValue('id', $userId, PDO::PARAM_INT);
        $query->execute();
        return $query->rowCount() > 0;
    }

    public function listAvailableForSelfAssign(int $limit = 30): array
    {
        $query = $this->pdo->prepare("SELECT r.public_code, r.title, r.created_at, a.name AS area_name, p.name AS priority_name, p.code AS priority_code
            FROM requests r
            JOIN statuses s ON s.id = r.status_id
            JOIN areas a ON a.id = r.area_id
            LEFT JOIN priorities p ON p.id = r.priority_id
            LEFT JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL
            WHERE s.is_terminal = FALSE AND ra.id IS NULL
            ORDER BY p.sort_order DESC NULLS LAST, r.created_at ASC, r.id ASC
            LIMIT :limit");
        $query->bindValue('limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    public function selfAssign(string $code, int $technicianId): bool
    {
        $this->pdo->beginTransaction();
        try {
            if ($technicianId < 1 || !$this->actorCanSelfAssign($technicianId)) { $this->pdo->rollBack(); return false; }
            $requestQuery = $this->pdo->prepare('SELECT r.id, s.is_terminal FROM requests r JOIN statuses s ON s.id = r.status_id WHERE r.public_code = :code FOR UPDATE OF r');
            $requestQuery->execute(['code' => $code]);
            $request = $requestQuery->fetch();
            if ($request === false || (bool) $request['is_terminal']) {
                $this->pdo->rollBack();
                return false;
            }
            $existing = $this->pdo->prepare('SELECT 1 FROM request_assignments WHERE request_id = :id AND ended_at IS NULL FOR UPDATE');
            $existing->execute(['id' => $request['id']]);
            if ($existing->fetchColumn() !== false) {
                $this->pdo->rollBack();
                return false;
            }
            $userCheck = $this->pdo->prepare("SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id AND u.is_active = TRUE AND u.is_available = TRUE AND r.code IN ('technician', 'csi_manager') FOR SHARE OF u");
            $userCheck->execute(['id' => $technicianId]);
            if ($userCheck->fetchColumn() === false) {
                $this->pdo->rollBack();
                return false;
            }
            $this->pdo->prepare('INSERT INTO request_assignments (request_id, technician_id, assigned_by) VALUES (:request, :technician, :actor)')
                ->execute(['request' => $request['id'], 'technician' => $technicianId, 'actor' => $technicianId]);
            $this->history((int) $request['id'], $technicianId, 'self_assigned', ['technician_id' => $technicianId]);
            $this->syncWorkerCommunicationNotifications((int) $request['id'], $code, null, $technicianId);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function transferRequest(string $code, int $toTechnicianId, int $actorId, string $reason, array $taskPolicies): string
    {
        $this->pdo->beginTransaction();
        try {
            if (!$this->actorCan($actorId, 'request.assign')) { $this->pdo->rollBack(); return 'invalid_actor'; }
            $requestId = $this->lockRequest($code);
            if ($requestId === null) { $this->pdo->rollBack(); return 'not_found'; }
            $target = $this->pdo->prepare("SELECT u.id, u.is_available, r.code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id AND u.is_active = TRUE AND r.code IN ('technician', 'csi_manager') FOR SHARE OF u");
            $target->execute(['id' => $toTechnicianId]);
            $targetRow = $target->fetch();
            if ($targetRow === false || !(bool) $targetRow['is_available']) { $this->pdo->rollBack(); return 'invalid_target'; }

            $openTasks = $this->pdo->prepare("SELECT id, intern_id, responsible_id FROM request_tasks WHERE request_id = :request AND state IN ('assigned', 'submitted', 'returned') FOR UPDATE");
            $openTasks->execute(['request' => $requestId]);
            $tasks = $openTasks->fetchAll();
            if ($tasks !== []) {
                $taskIds = array_map(static fn (array $task): int => (int) $task['id'], $tasks);
                $submittedIds = array_map('intval', array_keys($taskPolicies));
                sort($taskIds);
                sort($submittedIds);
                if ($taskIds !== $submittedIds) {
                    $this->pdo->rollBack();
                    return 'needs_task_policy';
                }
                foreach ($tasks as $t) {
                    $decision = $taskPolicies[(string) $t['id']] ?? $taskPolicies[(int) $t['id']] ?? null;
                    $policy = is_array($decision) ? ($decision['policy'] ?? '') : $decision;
                    $taskReason = is_array($decision) ? trim((string) ($decision['reason'] ?? '')) : trim($reason);
                    if (!in_array($policy, ['keep_if_valid', 'transfer_supervisor', 'cancel_with_reason'], true)) {
                        $this->pdo->rollBack();
                        return 'needs_task_policy';
                    }
                    if ($policy === 'keep_if_valid') {
                        $sup = $this->pdo->prepare('SELECT 1 FROM intern_supervision s JOIN users u ON u.id = s.technician_id WHERE s.technician_id = :tech AND s.intern_id = :intern AND s.ended_at IS NULL AND u.is_active = TRUE');
                        $sup->execute(['tech' => $t['responsible_id'], 'intern' => $t['intern_id']]);
                        if ($sup->fetchColumn() === false) {
                            $this->pdo->rollBack();
                            return 'invalid_supervisor';
                        }
                    } elseif ($policy === 'transfer_supervisor') {
                        if ($targetRow['code'] !== 'csi_manager') {
                            $sup = $this->pdo->prepare('SELECT 1 FROM intern_supervision s JOIN users u ON u.id = s.technician_id WHERE s.technician_id = :tech AND s.intern_id = :intern AND s.ended_at IS NULL AND u.is_active = TRUE');
                            $sup->execute(['tech' => $toTechnicianId, 'intern' => $t['intern_id']]);
                            if ($sup->fetchColumn() === false) {
                                $this->pdo->rollBack();
                                return 'invalid_supervisor';
                            }
                        }
                        $this->pdo->prepare('UPDATE request_tasks SET responsible_id = :resp WHERE id = :id AND request_id = :request')
                            ->execute(['resp' => $toTechnicianId, 'id' => $t['id'], 'request' => $requestId]);
                    } else {
                        if (mb_strlen($taskReason) < 5) {
                            $this->pdo->rollBack();
                            return 'needs_task_policy';
                        }
                        $this->pdo->prepare("UPDATE request_tasks SET state = 'cancelled', cancelled_at = NOW() WHERE id = :id AND request_id = :request")
                            ->execute(['id' => $t['id'], 'request' => $requestId]);
                    }
                    $this->history($requestId, $actorId, 'task_transfer_decided', [
                        'task_id' => (int) $t['id'], 'policy' => $policy,
                        'technician_id' => $policy === 'transfer_supervisor' ? $toTechnicianId : (int) $t['responsible_id'],
                        'reason' => $taskReason !== '' ? $taskReason : null,
                    ]);
                }
            }

            $previous = $this->pdo->prepare('SELECT technician_id FROM request_assignments WHERE request_id = :id AND ended_at IS NULL');
            $previous->execute(['id' => $requestId]);
            $previousId = $previous->fetchColumn();
            $this->pdo->prepare('UPDATE request_assignments SET ended_at = NOW() WHERE request_id = :id AND ended_at IS NULL')->execute(['id' => $requestId]);
            $this->pdo->prepare('INSERT INTO request_assignments (request_id, technician_id, assigned_by) VALUES (:request, :technician, :actor)')
                ->execute(['request' => $requestId, 'technician' => $toTechnicianId, 'actor' => $actorId]);
            $this->history($requestId, $actorId, $previousId === false ? 'assigned' : 'reassigned', [
                'technician_id' => $toTechnicianId,
                'previous_technician_id' => $previousId === false ? null : (int) $previousId,
                'reason' => $reason,
            ]);
            $this->syncWorkerCommunicationNotifications($requestId, $code, $previousId === false ? null : (int) $previousId, $toTechnicianId);
            $this->pdo->commit();
            return 'transferred';
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function transferRequests(array $codes, int $toTechnicianId, int $actorId, string $reason, array $taskPolicies): string
    {
        $submittedCodes = $codes;
        if (array_filter($codes, static fn (mixed $code): bool => !is_string($code) || !preg_match('/^(?:SOL|CSI)-[0-9]{4}-[0-9]+$/D', $code)) !== []) { return 'invalid_selection'; }
        $codes = array_values(array_unique($codes));
        if (count($codes) !== count($submittedCodes)) { return 'invalid_selection'; }
        sort($codes, SORT_STRING);
        if ($codes === [] || count($codes) > 50 || mb_strlen(trim($reason)) < 5) { return 'invalid_selection'; }
        $policyCodes = array_keys($taskPolicies);
        sort($policyCodes, SORT_STRING);
        $expectedPolicyCodes = array_keys(array_filter($taskPolicies, static fn (mixed $value): bool => is_array($value)));
        sort($expectedPolicyCodes, SORT_STRING);
        if ($policyCodes !== $expectedPolicyCodes) { return 'invalid_policy'; }

        $this->pdo->beginTransaction();
        try {
            if (!$this->actorCan($actorId, 'request.assign')) { $this->pdo->rollBack(); return 'invalid_actor'; }
            $target = $this->pdo->prepare("SELECT u.id, u.is_available, r.code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id AND u.is_active = TRUE AND r.code IN ('technician', 'csi_manager') FOR SHARE OF u");
            $target->execute(['id' => $toTechnicianId]);
            $targetRow = $target->fetch();
            if ($targetRow === false || !(bool) $targetRow['is_available']) { $this->pdo->rollBack(); return 'invalid_target'; }

            foreach ($codes as $code) {
                $requestId = $this->lockRequest($code);
                if ($requestId === null) { $this->pdo->rollBack(); return 'not_found'; }
                $tasksByRequest = $taskPolicies[$code] ?? [];
                if (!is_array($tasksByRequest)) { $this->pdo->rollBack(); return 'invalid_policy'; }
                if (!$this->applyTaskTransferPolicy($requestId, $toTechnicianId, (string) $targetRow['code'], $actorId, $reason, $tasksByRequest)) {
                    $this->pdo->rollBack(); return 'invalid_task_policy';
                }
                $previous = $this->pdo->prepare('SELECT technician_id FROM request_assignments WHERE request_id = :id AND ended_at IS NULL FOR UPDATE');
                $previous->execute(['id' => $requestId]);
                $previousId = $previous->fetchColumn();
                if ($previousId !== false && (int) $previousId === $toTechnicianId) { $this->pdo->rollBack(); return 'same_target'; }
                $this->pdo->prepare('UPDATE request_assignments SET ended_at = NOW() WHERE request_id = :id AND ended_at IS NULL')->execute(['id' => $requestId]);
                $this->pdo->prepare('INSERT INTO request_assignments (request_id, technician_id, assigned_by) VALUES (:request, :technician, :actor)')
                    ->execute(['request' => $requestId, 'technician' => $toTechnicianId, 'actor' => $actorId]);
                $this->history($requestId, $actorId, $previousId === false ? 'assigned' : 'reassigned', [
                    'technician_id' => $toTechnicianId,
                    'previous_technician_id' => $previousId === false ? null : (int) $previousId,
                    'reason' => trim($reason),
                    'transfer_batch' => '1',
                    'batch_size' => (string) count($codes),
                ]);
                $this->syncWorkerCommunicationNotifications($requestId, $code, $previousId === false ? null : (int) $previousId, $toTechnicianId);
            }
            $this->pdo->commit();
            return 'transferred';
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function allAreas(): array
    {
        return array_map(static fn (array $r): array => ['id' => (int) $r['id'], 'name' => $r['name'], 'is_active' => (bool) $r['is_active']],
            $this->pdo->query('SELECT id, name, is_active FROM areas ORDER BY name')->fetchAll());
    }

    public function createArea(string $name): bool
    {
        try {
            $q = $this->pdo->prepare('INSERT INTO areas (name, is_active) VALUES (:name, TRUE)');
            $q->execute(['name' => $name]);
            return true;
        } catch (Throwable) { return false; }
    }

    public function updateArea(int $id, string $name): bool
    {
        try {
            $q = $this->pdo->prepare('UPDATE areas SET name = :name WHERE id = :id');
            $q->execute(['name' => $name, 'id' => $id]);
            return $q->rowCount() > 0;
        } catch (Throwable) { return false; }
    }

    public function setAreaActive(int $id, bool $active): bool
    {
        $q = $this->pdo->prepare('UPDATE areas SET is_active = :active WHERE id = :id');
        $q->bindValue('active', $active, PDO::PARAM_BOOL);
        $q->bindValue('id', $id, PDO::PARAM_INT);
        $q->execute();
        return $q->rowCount() > 0;
    }

    public function allCategories(): array
    {
        return array_map(static fn (array $r): array => ['id' => (int) $r['id'], 'name' => $r['name'], 'is_active' => (bool) $r['is_active']],
            $this->pdo->query('SELECT id, name, is_active FROM categories ORDER BY name')->fetchAll());
    }

    public function createCategory(string $name): bool
    {
        try {
            $q = $this->pdo->prepare('INSERT INTO categories (name, is_active) VALUES (:name, TRUE)');
            $q->execute(['name' => $name]);
            return true;
        } catch (Throwable) { return false; }
    }

    public function updateCategory(int $id, string $name): bool
    {
        try {
            $q = $this->pdo->prepare('UPDATE categories SET name = :name WHERE id = :id');
            $q->execute(['name' => $name, 'id' => $id]);
            return $q->rowCount() > 0;
        } catch (Throwable) { return false; }
    }

    public function setCategoryActive(int $id, bool $active): bool
    {
        $q = $this->pdo->prepare('UPDATE categories SET is_active = :active WHERE id = :id');
        $q->bindValue('active', $active, PDO::PARAM_BOOL);
        $q->bindValue('id', $id, PDO::PARAM_INT);
        $q->execute();
        return $q->rowCount() > 0;
    }

    /** @return list<array{id:int,name:string}> */
    private function options(string $sql): array
    {
        return array_map(static fn (array $row): array => ['id' => (int) $row['id'], 'name' => $row['name']], $this->pdo->query($sql)->fetchAll());
    }

    private function lockRequest(string $code): ?int
    {
        $query = $this->pdo->prepare('SELECT r.id, CASE WHEN s.is_terminal THEN 1 ELSE 0 END AS terminal
            FROM requests r JOIN statuses s ON s.id = r.status_id
            WHERE r.public_code = :code FOR UPDATE OF r');
        $query->execute(['code' => $code]);
        $row = $query->fetch();
        if ($row === false) { return null; }
        if ((int) $row['terminal'] === 1) { throw new FinishedRequest(); }
        return (int) $row['id'];
    }

    private function actorCan(int $actorId, string $permission): bool
    {
        $technicianClause = $permission === 'request.classify'
            ? " OR (r.code = 'technician' AND EXISTS (SELECT 1 FROM user_permissions up JOIN permissions p ON p.id = up.permission_id WHERE up.user_id = u.id AND p.code = :technician_permission))"
            : '';
        $query = $this->pdo->prepare("SELECT 1
            FROM users u JOIN roles r ON r.id = u.role_id
            WHERE u.id = :actor AND u.is_active = TRUE
              AND ((r.code = 'csi_manager' AND EXISTS (SELECT 1 FROM role_permission rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = r.id AND p.code = :manager_permission))
                " . $technicianClause . ")
            FOR SHARE OF u");
        $params = ['actor' => $actorId, 'manager_permission' => $permission];
        if ($permission === 'request.classify') { $params['technician_permission'] = $permission; }
        $query->execute($params);
        return $query->fetchColumn() !== false;
    }

    private function actorCanSelfAssign(int $actorId): bool
    {
        $query = $this->pdo->prepare("SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id
            WHERE u.id = :actor AND u.is_active = TRUE
              AND ((r.code = 'csi_manager' AND EXISTS (SELECT 1 FROM role_permission rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = r.id AND p.code = 'request.self_assign'))
                OR (r.code = 'technician' AND EXISTS (SELECT 1 FROM user_permissions up JOIN permissions p ON p.id = up.permission_id WHERE up.user_id = u.id AND p.code = 'request.self_assign')))
            FOR SHARE OF u");
        $query->execute(['actor' => $actorId]);
        return $query->fetchColumn() !== false;
    }

    /** @param array<string,int|string|null> $details */
    private function history(int $requestId, int $actorId, string $action, array $details): void
    {
        $query = $this->pdo->prepare('INSERT INTO request_history (request_id, actor_id, action, details) VALUES (:request, :actor, :action, CAST(:details AS JSONB))');
        $query->execute(['request' => $requestId, 'actor' => $actorId, 'action' => $action, 'details' => json_encode($details, JSON_THROW_ON_ERROR)]);
    }
}
