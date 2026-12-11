<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Support\TaskRepository;
use PDO;
use Throwable;

final class PdoTaskRepository implements TaskRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function interns(): array
    {
        return array_map(static fn (array $row): array => ['id' => (int) $row['id'], 'name' => $row['name']],
            $this->pdo->query("SELECT u.id, u.full_name AS name FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = 'intern' AND u.is_active = TRUE ORDER BY u.full_name")->fetchAll());
    }

    public function technicians(): array
    {
        return array_map(static fn (array $row): array => ['id' => (int) $row['id'], 'name' => $row['name']],
            $this->pdo->query("SELECT u.id, u.full_name AS name FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = 'technician' AND u.is_active = TRUE ORDER BY u.full_name")->fetchAll());
    }

    public function internsForSupervisor(int $technicianId): array
    {
        $query = $this->pdo->prepare("SELECT u.id, u.full_name AS name FROM intern_supervision s JOIN users u ON u.id = s.intern_id
            JOIN roles r ON r.id = u.role_id WHERE s.technician_id = :technician AND s.ended_at IS NULL
            AND u.is_active = TRUE AND r.code = 'intern' ORDER BY u.full_name, u.id");
        $query->execute(['technician' => $technicianId]);
        return array_map(static fn (array $row): array => ['id' => (int) $row['id'], 'name' => $row['name']], $query->fetchAll());
    }

    public function supervision(): array
    {
        return $this->pdo->query("SELECT s.technician_id, s.intern_id, t.full_name AS technician_name, i.full_name AS intern_name
            FROM intern_supervision s JOIN users t ON t.id = s.technician_id JOIN users i ON i.id = s.intern_id
            WHERE s.ended_at IS NULL ORDER BY t.full_name, i.full_name")->fetchAll();
    }

    public function changeSupervision(int $managerId, int $technicianId, int $internId, bool $grant): bool
    {
        $this->pdo->beginTransaction();
        try {
            $users = $this->pdo->prepare("SELECT u.id, r.code FROM users u JOIN roles r ON r.id = u.role_id
                WHERE u.id IN (:technician, :intern) AND u.is_active = TRUE FOR UPDATE OF u");
            $users->execute(['technician' => $technicianId, 'intern' => $internId]);
            $roles = array_column($users->fetchAll(), 'code', 'id');
            if (($roles[$technicianId] ?? null) !== 'technician' || ($roles[$internId] ?? null) !== 'intern') {
                $this->pdo->rollBack(); return false;
            }
            if ($grant) {
                $query = $this->pdo->prepare('INSERT INTO intern_supervision (technician_id, intern_id, assigned_by)
                    SELECT :technician, :intern, :manager WHERE NOT EXISTS
                    (SELECT 1 FROM intern_supervision WHERE technician_id = :technician2 AND intern_id = :intern2 AND ended_at IS NULL)');
                $query->execute(['technician' => $technicianId, 'intern' => $internId, 'manager' => $managerId,
                    'technician2' => $technicianId, 'intern2' => $internId]);
            } else {
                $pending = $this->pdo->prepare("SELECT COUNT(*) FROM request_tasks WHERE responsible_id = :technician AND intern_id = :intern AND state IN ('assigned', 'submitted', 'returned')");
                $pending->execute(['technician' => $technicianId, 'intern' => $internId]);
                if ((int) $pending->fetchColumn() > 0) {
                    $this->pdo->rollBack();
                    return false;
                }
                $query = $this->pdo->prepare('UPDATE intern_supervision SET ended_at = NOW() WHERE technician_id = :technician AND intern_id = :intern AND ended_at IS NULL');
                $query->execute(['technician' => $technicianId, 'intern' => $internId]);
            }
            $changed = $query->rowCount() > 0;
            $this->pdo->commit(); return $changed;
        } catch (Throwable $exception) { if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); } throw $exception; }
    }

    public function pendingValidationFor(int $technicianId): array
    {
        $query = $this->pdo->prepare("SELECT t.id, t.instructions, t.work_note, t.created_at, r.public_code, r.title,
            intern.full_name AS intern_name FROM request_tasks t JOIN requests r ON r.id = t.request_id
            JOIN users intern ON intern.id = t.intern_id
            JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL AND ra.technician_id = :technician
            JOIN intern_supervision supervision ON supervision.intern_id = t.intern_id AND supervision.technician_id = :supervisor AND supervision.ended_at IS NULL
            WHERE t.state = 'submitted' AND t.responsible_id = :responsible ORDER BY t.submitted_at ASC, t.id ASC");
        $query->execute(['technician' => $technicianId, 'supervisor' => $technicianId, 'responsible' => $technicianId]);
        return $query->fetchAll();
    }

    public function pendingValidationGlobal(): array
    {
        return $this->pdo->query("SELECT t.id, t.instructions, t.work_note, t.created_at, t.submitted_at,
                r.public_code, r.title, intern.full_name AS intern_name, resp.full_name AS responsible_name
            FROM request_tasks t
            JOIN requests r ON r.id = t.request_id
            JOIN users intern ON intern.id = t.intern_id
            JOIN users resp ON resp.id = t.responsible_id
            WHERE t.state = 'submitted'
            ORDER BY t.submitted_at ASC, t.id ASC")->fetchAll();
    }

    public function allTasksForManager(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->taskWhere($filters);
        $query = $this->pdo->prepare("SELECT t.id, t.state, t.instructions, t.work_note, t.review_note, t.created_at, t.submitted_at, t.approved_at, t.cancelled_at,
                r.public_code, r.title, intern.full_name AS intern_name, resp.full_name AS responsible_name
            FROM request_tasks t
            JOIN requests r ON r.id = t.request_id
            JOIN users intern ON intern.id = t.intern_id
            JOIN users resp ON resp.id = t.responsible_id" . $where . "
            ORDER BY t.created_at DESC, t.id DESC LIMIT :limit OFFSET :offset");
        foreach ($params as $k => $v) { $query->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR); }
        $query->bindValue('limit', $limit, PDO::PARAM_INT);
        $query->bindValue('offset', $offset, PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    public function countTasksForManager(array $filters): int
    {
        [$where, $params] = $this->taskWhere($filters);
        $query = $this->pdo->prepare('SELECT COUNT(*) FROM request_tasks t' . $where);
        $query->execute($params);
        return (int) $query->fetchColumn();
    }

    /** @param array{state?:string,intern?:int,supervisor?:int,from?:string,to?:string} $filters @return array{string,array<string,mixed>} */
    private function taskWhere(array $filters): array
    {
        $clauses = [];
        $params = [];
        if (($filters['state'] ?? '') !== '' && in_array($filters['state'], ['assigned', 'submitted', 'returned', 'approved', 'cancelled'], true)) {
            $clauses[] = 't.state = :state';
            $params['state'] = $filters['state'];
        }
        if (($filters['intern'] ?? 0) > 0) {
            $clauses[] = 't.intern_id = :intern';
            $params['intern'] = (int) $filters['intern'];
        }
        if (($filters['supervisor'] ?? 0) > 0) {
            $clauses[] = 't.responsible_id = :supervisor';
            $params['supervisor'] = (int) $filters['supervisor'];
        }
        if (($filters['from'] ?? '') !== '') {
            $clauses[] = "t.created_at >= (CAST(:from_date AS DATE) AT TIME ZONE 'America/Lima')";
            $params['from_date'] = $filters['from'];
        }
        if (($filters['to'] ?? '') !== '') {
            $clauses[] = "t.created_at < ((CAST(:to_date AS DATE) + INTERVAL '1 day') AT TIME ZONE 'America/Lima')";
            $params['to_date'] = $filters['to'];
        }
        return [$clauses === [] ? '' : ' WHERE ' . implode(' AND ', $clauses), $params];
    }

    public function listForIntern(int $internId): array
    {
        $query = $this->pdo->prepare('SELECT t.id, t.instructions, t.work_note, t.review_note, t.state, t.created_at, t.submitted_at, t.approved_at, t.returned_at, r.public_code, r.title, s.name AS status_name, responsible.full_name AS responsible_name FROM request_tasks t JOIN requests r ON r.id = t.request_id JOIN statuses s ON s.id = r.status_id JOIN users responsible ON responsible.id = t.responsible_id WHERE t.intern_id = :intern ORDER BY t.created_at DESC, t.id DESC');
        $query->execute(['intern' => $internId]);
        return $query->fetchAll();
    }

    public function summaryForIntern(int $internId): array
    {
        $query = $this->pdo->prepare("SELECT COUNT(*) FILTER (WHERE state = 'assigned') AS assigned,
            COUNT(*) FILTER (WHERE state = 'returned') AS returned,
            COUNT(*) FILTER (WHERE state = 'submitted') AS submitted,
            COUNT(*) FILTER (WHERE state = 'approved') AS approved FROM request_tasks WHERE intern_id = :intern");
        $query->execute(['intern' => $internId]);
        $row = $query->fetch() ?: [];
        return ['assigned' => (int) ($row['assigned'] ?? 0), 'returned' => (int) ($row['returned'] ?? 0),
            'submitted' => (int) ($row['submitted'] ?? 0), 'approved' => (int) ($row['approved'] ?? 0)];
    }

    public function activityForIntern(int $internId, int $limit): array
    {
        $limit = max(1, min(100, $limit));
        $query = $this->pdo->prepare("SELECT h.action, h.details, h.created_at, actor.full_name AS actor_name,
            t.id AS task_id, t.intern_id, t.state AS task_state, r.public_code, r.title
            FROM request_history h JOIN request_tasks t ON t.id = NULLIF(h.details->>'task_id', '')::BIGINT
            JOIN requests r ON r.id = t.request_id JOIN users actor ON actor.id = h.actor_id
            WHERE t.intern_id = :intern AND h.action IN ('task_delegated', 'task_submitted', 'task_approved', 'task_returned', 'task_resubmitted', 'task_cancelled')
            ORDER BY h.created_at DESC, h.id DESC LIMIT :limit");
        $query->bindValue('intern', $internId, PDO::PARAM_INT);
        $query->bindValue('limit', $limit, PDO::PARAM_INT);
        $query->execute();
        $events = $query->fetchAll();
        foreach ($events as &$event) { $event['details'] = json_decode((string) $event['details'], true, 512, JSON_THROW_ON_ERROR); }
        unset($event);
        return $events;
    }

    public function findForIntern(int $taskId, int $internId): ?array
    {
        $query = $this->pdo->prepare("SELECT t.id, t.instructions, t.work_note, t.review_note, t.state, t.created_at, t.submitted_at, t.approved_at,
            EXISTS (SELECT 1 FROM request_history h WHERE h.action = 'task_approved' AND h.details->>'task_id' = t.id::TEXT AND h.details->>'recording_mode' = 'supervisor_verified') AS supervisor_recorded,
            r.public_code, r.title, r.description, s.name AS status_name, responsible.full_name AS responsible_name FROM request_tasks t JOIN requests r ON r.id = t.request_id JOIN statuses s ON s.id = r.status_id JOIN users responsible ON responsible.id = t.responsible_id WHERE t.id = :id AND t.intern_id = :intern");
        $query->execute(['id' => $taskId, 'intern' => $internId]);
        $row = $query->fetch();
        if ($row !== false) { $row['supervisor_recorded'] = filter_var($row['supervisor_recorded'], FILTER_VALIDATE_BOOLEAN); }
        return $row === false ? null : $row;
    }

    public function attachmentsForIntern(int $taskId, int $internId): array
    {
        $query = $this->pdo->prepare("SELECT att.id, att.original_name, att.size_bytes FROM request_attachments att JOIN request_tasks t ON t.request_id = att.request_id WHERE t.id = :task AND t.intern_id = :intern AND t.state <> 'cancelled' ORDER BY att.id");
        $query->execute(['task' => $taskId, 'intern' => $internId]);
        return $query->fetchAll();
    }

    public function attachmentForIntern(int $attachmentId, int $internId): ?array
    {
        $query = $this->pdo->prepare("SELECT att.storage_key, att.original_name, att.mime_type, att.size_bytes FROM request_attachments att JOIN request_tasks t ON t.request_id = att.request_id WHERE att.id = :id AND t.intern_id = :intern AND t.state <> 'cancelled' ORDER BY t.id DESC LIMIT 1");
        $query->execute(['id' => $attachmentId, 'intern' => $internId]);
        $row = $query->fetch();
        return $row === false ? null : $row;
    }

    public function tasksForRequest(string $code): array
    {
        $query = $this->pdo->prepare("SELECT t.id, t.instructions, t.work_note, t.review_note, t.state, t.created_at, t.submitted_at, t.approved_at,
            EXISTS (SELECT 1 FROM request_history h WHERE h.action = 'task_approved' AND h.details->>'task_id' = t.id::TEXT AND h.details->>'recording_mode' = 'supervisor_verified') AS supervisor_recorded,
            intern.full_name AS intern_name, responsible.full_name AS responsible_name, validator.full_name AS validator_name FROM request_tasks t JOIN requests r ON r.id = t.request_id JOIN users intern ON intern.id = t.intern_id JOIN users responsible ON responsible.id = t.responsible_id LEFT JOIN users validator ON validator.id = t.approved_by WHERE r.public_code = :code ORDER BY t.id DESC");
        $query->execute(['code' => $code]);
        $tasks = $query->fetchAll();
        foreach ($tasks as &$task) { $task['supervisor_recorded'] = filter_var($task['supervisor_recorded'], FILTER_VALIDATE_BOOLEAN); }
        unset($task);
        return $tasks;
    }

    public function delegate(string $code, int $actorId, int $internId, string $instructions, bool $manager): bool
    {
        $this->pdo->beginTransaction();
        try {
            $request = $this->pdo->prepare('SELECT r.id, s.code AS status_code FROM requests r JOIN statuses s ON s.id = r.status_id WHERE r.public_code = :code FOR UPDATE OF r');
            $request->execute(['code' => $code]);
            $row = $request->fetch();
            if ($row === false || !in_array($row['status_code'], ['pending', 'in_progress'], true)) { $this->pdo->rollBack(); return false; }
            $assignment = $this->pdo->prepare('SELECT technician_id FROM request_assignments WHERE request_id = :request AND ended_at IS NULL');
            $assignment->execute(['request' => $row['id']]);
            $responsibleId = $assignment->fetchColumn();
            if ($responsibleId === false || (!$manager && (int) $responsibleId !== $actorId)) { $this->pdo->rollBack(); return false; }
            $intern = $this->pdo->prepare("SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id AND u.is_active = TRUE AND r.code = 'intern' FOR SHARE OF u");
            $intern->execute(['id' => $internId]);
            if ($intern->fetchColumn() === false) { $this->pdo->rollBack(); return false; }
            if (!$manager) {
                $relation = $this->pdo->prepare('SELECT 1 FROM intern_supervision WHERE technician_id = :technician AND intern_id = :intern AND ended_at IS NULL');
                $relation->execute(['technician' => $actorId, 'intern' => $internId]);
                if ($relation->fetchColumn() === false) { $this->pdo->rollBack(); return false; }
            }
            $existing = $this->pdo->prepare("SELECT 1 FROM request_tasks WHERE request_id = :request AND intern_id = :intern AND state IN ('assigned', 'submitted', 'returned')");
            $existing->execute(['request' => $row['id'], 'intern' => $internId]);
            if ($existing->fetchColumn() !== false) { $this->pdo->rollBack(); return false; }
            $insert = $this->pdo->prepare('INSERT INTO request_tasks (request_id, intern_id, responsible_id, delegated_by, instructions) VALUES (:request, :intern, :responsible, :actor, :instructions) RETURNING id');
            $insert->execute(['request' => $row['id'], 'intern' => $internId, 'responsible' => $responsibleId, 'actor' => $actorId, 'instructions' => $instructions]);
            $taskId = (int) $insert->fetchColumn();
            $this->history((int) $row['id'], $actorId, 'task_delegated', ['task_id' => $taskId, 'intern_id' => $internId]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function recordSupervisedParticipation(string $code, int $actorId, int $internId, string $note, bool $manager): bool
    {
        $this->pdo->beginTransaction();
        try {
            $request = $this->pdo->prepare('SELECT r.id, s.code AS status_code FROM requests r JOIN statuses s ON s.id = r.status_id WHERE r.public_code = :code FOR UPDATE OF r');
            $request->execute(['code' => $code]);
            $case = $request->fetch();
            if ($case === false || !in_array($case['status_code'], ['pending', 'in_progress'], true)) { $this->pdo->rollBack(); return false; }

            $actor = $this->pdo->prepare("SELECT role.code FROM users JOIN roles role ON role.id = users.role_id
                WHERE users.id = :actor AND users.is_active = TRUE AND EXISTS (
                    SELECT 1 FROM permissions p WHERE p.code = 'request.delegate' AND (
                        EXISTS (SELECT 1 FROM role_permission rp WHERE rp.role_id = role.id AND rp.permission_id = p.id)
                        OR EXISTS (SELECT 1 FROM user_permissions up WHERE up.user_id = users.id AND up.permission_id = p.id)))
                FOR SHARE OF users");
            $actor->execute(['actor' => $actorId]);
            $actorRole = $actor->fetchColumn();
            if (($manager && $actorRole !== 'csi_manager') || (!$manager && $actorRole !== 'technician')) { $this->pdo->rollBack(); return false; }

            $assignment = $this->pdo->prepare('SELECT technician_id FROM request_assignments WHERE request_id = :request AND ended_at IS NULL FOR SHARE');
            $assignment->execute(['request' => $case['id']]);
            $responsibleId = $assignment->fetchColumn();
            if ($responsibleId === false || (!$manager && (int) $responsibleId !== $actorId)) { $this->pdo->rollBack(); return false; }

            $supervision = $this->pdo->prepare('SELECT 1 FROM intern_supervision s JOIN users intern ON intern.id = s.intern_id JOIN roles role ON role.id = intern.role_id
                WHERE s.technician_id = :responsible AND s.intern_id = :intern AND s.ended_at IS NULL AND intern.is_active = TRUE AND role.code = \'intern\' FOR SHARE OF s, intern');
            $supervision->execute(['responsible' => $responsibleId, 'intern' => $internId]);
            if ($supervision->fetchColumn() === false) { $this->pdo->rollBack(); return false; }

            $duplicate = $this->pdo->prepare("SELECT 1 FROM request_tasks t WHERE t.request_id = :request AND t.intern_id = :intern
                AND (t.state IN ('assigned', 'submitted', 'returned', 'approved') OR EXISTS (
                    SELECT 1 FROM request_history h WHERE h.request_id = t.request_id AND h.details->>'task_id' = t.id::TEXT
                    AND h.action = 'task_approved' AND h.details->>'recording_mode' = 'supervisor_verified')) LIMIT 1");
            $duplicate->execute(['request' => $case['id'], 'intern' => $internId]);
            if ($duplicate->fetchColumn() !== false) { $this->pdo->rollBack(); return false; }

            $insert = $this->pdo->prepare("INSERT INTO request_tasks (request_id, intern_id, responsible_id, delegated_by, instructions, work_note, state, approved_at, approved_by)
                VALUES (:request, :intern, :responsible, :delegator, 'Participación comunicada verbalmente y verificada por el supervisor.', :note, 'approved', NOW(), :validator) RETURNING id");
            $insert->execute(['request' => $case['id'], 'intern' => $internId, 'responsible' => $responsibleId, 'delegator' => $actorId, 'validator' => $actorId, 'note' => $note]);
            $taskId = (int) $insert->fetchColumn();
            $this->history((int) $case['id'], $actorId, 'task_approved', [
                'task_id' => $taskId,
                'recording_mode' => 'supervisor_verified',
                'observation' => $note,
            ]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function submit(int $taskId, int $internId, string $note): bool
    {
        $this->pdo->beginTransaction();
        try {
            $requestId = $this->taskRequestId($taskId);
            if ($requestId === null) { $this->pdo->rollBack(); return false; }
            if (!$this->lockOpenRequest($requestId)) { $this->pdo->rollBack(); return false; }
            $task = $this->pdo->prepare("SELECT state, intern_id FROM request_tasks WHERE id = :id FOR UPDATE");
            $task->execute(['id' => $taskId]);
            $row = $task->fetch();
            if ($row === false || !in_array($row['state'], ['assigned', 'returned'], true) || (int) $row['intern_id'] !== $internId) { $this->pdo->rollBack(); return false; }
            $update = $this->pdo->prepare("UPDATE request_tasks SET work_note = :note, review_note = NULL, state = 'submitted', submitted_at = NOW() WHERE id = :id");
            $update->execute(['note' => $note, 'id' => $taskId]);
            $this->history($requestId, $internId, 'task_submitted', ['task_id' => $taskId, 'observation' => $note]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function approve(int $taskId, int $actorId, bool $manager): bool
    {
        $this->pdo->beginTransaction();
        try {
            $requestId = $this->taskRequestId($taskId);
            if ($requestId === null) { $this->pdo->rollBack(); return false; }
            if (!$this->lockOpenRequest($requestId)) { $this->pdo->rollBack(); return false; }
            $task = $this->pdo->prepare('SELECT state, responsible_id FROM request_tasks WHERE id = :id FOR UPDATE');
            $task->execute(['id' => $taskId]);
            $row = $task->fetch();
            $assignment = $this->pdo->prepare('SELECT technician_id FROM request_assignments WHERE request_id = :id AND ended_at IS NULL');
            $assignment->execute(['id' => $requestId]);
            $currentResponsible = $assignment->fetchColumn();
            if ($row === false || $row['state'] !== 'submitted' || $currentResponsible === false || (int) $row['responsible_id'] !== (int) $currentResponsible || (!$manager && ((int) $currentResponsible !== $actorId || !$this->supervisesTask($actorId, $taskId)))) {
                $this->pdo->rollBack();
                return false;
            }
            $update = $this->pdo->prepare("UPDATE request_tasks SET state = 'approved', approved_at = NOW(), approved_by = :actor WHERE id = :id");
            $update->execute(['actor' => $actorId, 'id' => $taskId]);
            $this->history($requestId, $actorId, 'task_approved', ['task_id' => $taskId]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function returnForCorrection(int $taskId, int $actorId, bool $manager, string $reason): bool
    {
        $this->pdo->beginTransaction();
        try {
            $requestId = $this->taskRequestId($taskId);
            if ($requestId === null || !$this->lockOpenRequest($requestId)) { $this->pdo->rollBack(); return false; }
            $task = $this->pdo->prepare('SELECT state, responsible_id FROM request_tasks WHERE id = :id FOR UPDATE');
            $task->execute(['id' => $taskId]); $row = $task->fetch();
            $assignment = $this->pdo->prepare('SELECT technician_id FROM request_assignments WHERE request_id = :id AND ended_at IS NULL');
            $assignment->execute(['id' => $requestId]); $responsible = $assignment->fetchColumn();
            if ($row === false || $row['state'] !== 'submitted' || $responsible === false || (int) $row['responsible_id'] !== (int) $responsible || (!$manager && ((int) $responsible !== $actorId || !$this->supervisesTask($actorId, $taskId)))) {
                $this->pdo->rollBack(); return false;
            }
            $this->pdo->prepare("UPDATE request_tasks SET state = 'returned', review_note = :reason, returned_at = NOW() WHERE id = :id")
                ->execute(['reason' => $reason, 'id' => $taskId]);
            $this->history($requestId, $actorId, 'task_returned', ['task_id' => $taskId, 'observation' => $reason]);
            $this->pdo->commit(); return true;
        } catch (Throwable $exception) { if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); } throw $exception; }
    }

    private function supervisesTask(int $technicianId, int $taskId): bool
    {
        $query = $this->pdo->prepare('SELECT 1 FROM intern_supervision s JOIN request_tasks t ON t.intern_id = s.intern_id
            WHERE t.id = :task AND s.technician_id = :technician AND s.ended_at IS NULL');
        $query->execute(['task' => $taskId, 'technician' => $technicianId]);
        return $query->fetchColumn() !== false;
    }

    public function cancel(int $taskId, int $actorId, bool $manager): bool
    {
        $this->pdo->beginTransaction();
        try {
            $requestId = $this->taskRequestId($taskId);
            if ($requestId === null) { $this->pdo->rollBack(); return false; }
            if (!$this->lockOpenRequest($requestId)) { $this->pdo->rollBack(); return false; }
            $task = $this->pdo->prepare('SELECT state, responsible_id FROM request_tasks WHERE id = :id FOR UPDATE');
            $task->execute(['id' => $taskId]);
            $row = $task->fetch();
            $assignment = $this->pdo->prepare('SELECT technician_id FROM request_assignments WHERE request_id = :id AND ended_at IS NULL');
            $assignment->execute(['id' => $requestId]);
            $currentResponsible = $assignment->fetchColumn();
            if ($row === false || !in_array($row['state'], ['assigned', 'submitted', 'returned'], true) || $currentResponsible === false || (int) $row['responsible_id'] !== (int) $currentResponsible || (!$manager && ((int) $currentResponsible !== $actorId || !$this->supervisesTask($actorId, $taskId)))) {
                $this->pdo->rollBack(); return false;
            }
            $update = $this->pdo->prepare("UPDATE request_tasks SET state = 'cancelled', cancelled_at = NOW() WHERE id = :id");
            $update->execute(['id' => $taskId]);
            $this->history($requestId, $actorId, 'task_cancelled', ['task_id' => $taskId]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    private function taskRequestId(int $taskId): ?int
    {
        $query = $this->pdo->prepare('SELECT request_id FROM request_tasks WHERE id = :id');
        $query->execute(['id' => $taskId]);
        $id = $query->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    private function lockOpenRequest(int $requestId): bool
    {
        $query = $this->pdo->prepare('SELECT CASE WHEN s.is_terminal THEN 0 ELSE 1 END AS open
            FROM requests r JOIN statuses s ON s.id = r.status_id WHERE r.id = :id FOR UPDATE OF r');
        $query->execute(['id' => $requestId]);
        return (int) $query->fetchColumn() === 1;
    }

    /** @param array<string,int|string> $details */
    private function history(int $requestId, int $actorId, string $action, array $details): void
    {
        $query = $this->pdo->prepare('INSERT INTO request_history (request_id, actor_id, action, details) VALUES (:request, :actor, :action, CAST(:details AS JSONB))');
        $query->execute(['request' => $requestId, 'actor' => $actorId, 'action' => $action, 'details' => json_encode($details, JSON_THROW_ON_ERROR)]);
    }
}
