<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Support\AssignedRequestRepository;
use PDO;
use Throwable;

final class PdoAssignedRequestRepository implements AssignedRequestRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function listAssigned(int $technicianId, int $limit, int $offset): array
    {
        $query = $this->pdo->prepare(
            'SELECT r.public_code, r.title, r.created_at, s.name AS status_name, s.code AS status_code,
                    a.name AS area_name, u.full_name AS requester_name, p.name AS priority_name
             FROM requests r JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL
             JOIN statuses s ON s.id = r.status_id JOIN areas a ON a.id = r.area_id
             JOIN users u ON u.id = r.requester_id LEFT JOIN priorities p ON p.id = r.priority_id
             WHERE ra.technician_id = :technician
             ORDER BY r.updated_at DESC, r.id DESC LIMIT :limit OFFSET :offset'
        );
        $query->bindValue('technician', $technicianId, PDO::PARAM_INT);
        $query->bindValue('limit', $limit, PDO::PARAM_INT);
        $query->bindValue('offset', $offset, PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    public function countAssigned(int $technicianId): int
    {
        $query = $this->pdo->prepare('SELECT COUNT(*) FROM request_assignments WHERE technician_id = :id AND ended_at IS NULL');
        $query->execute(['id' => $technicianId]);
        return (int) $query->fetchColumn();
    }

    public function personalActivity(int $technicianId, int $limit): array
    {
        $query = $this->pdo->prepare('SELECT h.action, h.created_at, r.public_code, r.title,
            EXISTS (SELECT 1 FROM request_assignments a WHERE a.request_id = r.id AND a.technician_id = :owner AND a.ended_at IS NULL) AS can_open
            FROM request_history h JOIN requests r ON r.id = h.request_id
            WHERE h.actor_id = :actor ORDER BY h.created_at DESC, h.id DESC LIMIT :limit');
        $query->bindValue('owner', $technicianId, PDO::PARAM_INT);
        $query->bindValue('actor', $technicianId, PDO::PARAM_INT);
        $query->bindValue('limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    public function personalReport(int $technicianId, array $filters, int $page): array
    {
        $from = is_string($filters['from'] ?? null) && preg_match('/^\\d{4}-\\d{2}-\\d{2}$/D', $filters['from']) ? $filters['from'] : '';
        $to = is_string($filters['to'] ?? null) && preg_match('/^\\d{4}-\\d{2}-\\d{2}$/D', $filters['to']) ? $filters['to'] : '';
        $category = filter_var($filters['category'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $area = filter_var($filters['area'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $status = is_string($filters['status'] ?? null) ? $filters['status'] : '';
        $where = ' WHERE h.actor_id = :actor';
        $params = ['actor' => $technicianId];
        if (($filters['include_all'] ?? false) !== true) {
            $where .= " AND h.action IN ('started', 'resolved', 'quick_started', 'note', 'wait', 'resume', 'impediment', 'retroactive', 'asset_recorded', 'internal_note', 'cancel', 'reopen', 'close')";
        }
        if ($from !== '') { $where .= " AND (COALESCE(h.occurred_at, h.created_at) AT TIME ZONE 'America/Lima')::date >= CAST(:from AS DATE)"; $params['from'] = $from; }
        if ($to !== '') { $where .= " AND (COALESCE(h.occurred_at, h.created_at) AT TIME ZONE 'America/Lima')::date <= CAST(:to AS DATE)"; $params['to'] = $to; }
        if ($category > 0) { $where .= ' AND h.category_id_snapshot = :category'; $params['category'] = $category; }
        if ($area > 0) { $where .= ' AND h.area_id_snapshot = :area'; $params['area'] = $area; }
        if (in_array($status, ['pending', 'in_progress', 'waiting', 'resolved', 'closed', 'cancelled'], true)) { $where .= ' AND COALESCE(NULLIF(h.details->>\'to\', \'\'), h.status_code_snapshot) = :status'; $params['status'] = $status; }
        $joins = ' FROM request_history h JOIN requests r ON r.id = h.request_id LEFT JOIN areas a ON a.id = h.area_id_snapshot LEFT JOIN categories c ON c.id = h.category_id_snapshot';
        $count = $this->pdo->prepare('SELECT COUNT(*)' . $joins . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $distinct = $this->pdo->prepare('SELECT COUNT(DISTINCT h.request_id)' . $joins . $where);
        $distinct->execute($params);
        $requestsTotal = (int) $distinct->fetchColumn();
        $pages = max(1, (int) ceil($total / 20));
        $page = min(max(1, $page), $pages);
        $list = $this->pdo->prepare("SELECT h.action, h.details, h.created_at, h.occurred_at, COALESCE(h.occurred_at, h.created_at) AS event_at, r.public_code, r.title, a.name AS area_name, c.name AS category_name, CASE COALESCE(NULLIF(h.details->>'to', ''), h.status_code_snapshot) WHEN 'pending' THEN 'Pendiente' WHEN 'in_progress' THEN 'En atención' WHEN 'waiting' THEN 'En espera' WHEN 'resolved' THEN 'Solucionada' WHEN 'closed' THEN 'Cerrada' WHEN 'cancelled' THEN 'Cancelada' ELSE 'Sin registro' END AS status_name, COALESCE(NULLIF(h.details->>'to', ''), h.status_code_snapshot) AS status_code, EXISTS (SELECT 1 FROM request_assignments active WHERE active.request_id = r.id AND active.technician_id = h.actor_id AND active.ended_at IS NULL) AS can_open" . $joins . $where . ' ORDER BY COALESCE(h.occurred_at, h.created_at) DESC, h.id DESC LIMIT 20 OFFSET :offset');
        foreach ($params as $key => $value) { $list->bindValue($key, $value); }
        $list->bindValue('offset', ($page - 1) * 20, PDO::PARAM_INT);
        $list->execute();
        return ['items' => $list->fetchAll(), 'total' => $total, 'requests_total' => $requestsTotal, 'page' => $page, 'pages' => $pages, 'filters' => ['from' => $from, 'to' => $to, 'category' => $category, 'area' => $area, 'status' => $status]];
    }

    public function personalActivityPaginated(int $technicianId, array $filters, int $page, int $limit = 20): array
    {
        $where = ' WHERE h.actor_id = :actor';
        $params = ['actor' => $technicianId];
        $search = is_string($filters['search'] ?? null) ? trim($filters['search']) : '';
        if ($search !== '') {
            $where .= ' AND (r.public_code ILIKE :search_code OR r.title ILIKE :search_title)';
            $term = '%' . $search . '%';
            $params['search_code'] = $term;
            $params['search_title'] = $term;
        }
        $type = is_string($filters['type'] ?? null) ? trim($filters['type']) : '';
        if ($type !== '') {
            $where .= ' AND h.action = :action';
            $params['action'] = $type;
        }
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM request_history h JOIN requests r ON r.id = h.request_id' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $limit));
        $page = min(max(1, $page), $pages);
        $query = $this->pdo->prepare('SELECT h.action, h.created_at, h.occurred_at, COALESCE(h.occurred_at, h.created_at) AS event_at, r.public_code, r.title,
            EXISTS (SELECT 1 FROM request_assignments a WHERE a.request_id = r.id AND a.technician_id = :owner AND a.ended_at IS NULL) AS can_open
            FROM request_history h JOIN requests r ON r.id = h.request_id' . $where .
            ' ORDER BY COALESCE(h.occurred_at, h.created_at) DESC, h.id DESC LIMIT :limit OFFSET :offset');
        $query->bindValue('owner', $technicianId, PDO::PARAM_INT);
        foreach ($params as $k => $v) { $query->bindValue($k, $v); }
        $query->bindValue('limit', $limit, PDO::PARAM_INT);
        $query->bindValue('offset', ($page - 1) * $limit, PDO::PARAM_INT);
        $query->execute();
        return ['items' => $query->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function workspace(int $technicianId, string $tab, string $search, string $sort, int $page): array
    {
        $base = ' FROM requests r JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL
            JOIN statuses s ON s.id = r.status_id JOIN areas a ON a.id = r.area_id
            JOIN users u ON u.id = r.requester_id
            LEFT JOIN priorities p ON p.id = r.priority_id WHERE ra.technician_id = :technician';
        $summary = $this->pdo->prepare("SELECT
            COUNT(*) FILTER (WHERE s.code = 'pending') AS pending,
            COUNT(*) FILTER (WHERE s.code = 'in_progress') AS in_progress,
            COUNT(*) FILTER (WHERE s.code = 'waiting') AS waiting,
            COUNT(*) FILTER (WHERE s.code IN ('pending', 'in_progress', 'waiting')) AS active_total,
            COUNT(*) FILTER (WHERE s.code = 'cancelled') AS cancelled_total,
            COUNT(*) FILTER (WHERE s.code = 'closed') AS closed_total,
            COUNT(*) AS assigned_total,
            (SELECT COUNT(*) FROM request_tasks task JOIN intern_supervision supervision
                ON supervision.intern_id = task.intern_id AND supervision.technician_id = :supervisor AND supervision.ended_at IS NULL
                JOIN request_assignments active_assignment ON active_assignment.request_id = task.request_id
                    AND active_assignment.technician_id = :assigned_technician AND active_assignment.ended_at IS NULL
                WHERE task.state = 'submitted' AND task.responsible_id = :responsible) AS validation_pending,
            COUNT(*) FILTER (WHERE s.code = 'resolved') AS resolved_total,
            COUNT(*) FILTER (WHERE s.code = 'resolved' AND EXISTS (
                SELECT 1 FROM request_solutions sol WHERE sol.request_id = r.id
                AND (sol.created_at AT TIME ZONE 'America/Lima')::date = (NOW() AT TIME ZONE 'America/Lima')::date
            )) AS resolved_today" . $base);
        $summary->execute(['technician' => $technicianId, 'supervisor' => $technicianId,
            'assigned_technician' => $technicianId, 'responsible' => $technicianId]);
        $counts = $summary->fetch();

        $where = $base;
        $params = ['technician' => $technicianId];
        if ($tab === 'active') {
            $where .= " AND s.code IN ('pending', 'in_progress', 'waiting')";
        } elseif ($tab !== 'all') {
            $where .= ' AND s.code = :status';
            $params['status'] = $tab;
        }
        if ($search !== '') {
            $where .= ' AND (r.public_code ILIKE :search_code OR r.title ILIKE :search_title OR a.name ILIKE :search_area OR u.full_name ILIKE :search_requester OR COALESCE(r.asset_code, \'\') ILIKE :search_asset)';
            $term = '%' . $search . '%';
            $params['search_code'] = $term;
            $params['search_title'] = $term;
            $params['search_area'] = $term;
            $params['search_requester'] = $term;
            $params['search_asset'] = $term;
        }
        $count = $this->pdo->prepare('SELECT COUNT(*)' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / 10));
        $page = min($page, $pages);
        $order = $sort === 'priority' ? 'p.sort_order DESC NULLS LAST, r.created_at ASC' : 'r.updated_at DESC';
        $list = $this->pdo->prepare('SELECT r.public_code, r.title, r.created_at, r.updated_at,
            s.name AS status_name, s.code AS status_code, a.name AS area_name,
            u.full_name AS requester_name, p.name AS priority_name, p.code AS priority_code,
            EXISTS (SELECT 1 FROM request_tasks t WHERE t.request_id = r.id AND t.state IN (\'assigned\', \'submitted\', \'returned\')) AS has_open_tasks' . $where .
            ' ORDER BY ' . $order . ', r.id DESC LIMIT :limit OFFSET :offset');
        foreach ($params as $key => $value) { $list->bindValue($key, $value); }
        $list->bindValue('limit', 10, PDO::PARAM_INT);
        $list->bindValue('offset', ($page - 1) * 10, PDO::PARAM_INT);
        $list->execute();
        $currentQuery = $this->pdo->prepare("SELECT r.public_code, r.title, r.updated_at, a.name AS area_name
            FROM requests r JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL
            JOIN statuses s ON s.id = r.status_id JOIN areas a ON a.id = r.area_id
            WHERE ra.technician_id = :technician AND s.code = 'in_progress'
            ORDER BY r.updated_at DESC, r.id DESC LIMIT 1");
        $currentQuery->execute(['technician' => $technicianId]);
        $current = $currentQuery->fetch();
        return ['pending' => (int) $counts['pending'], 'in_progress' => (int) $counts['in_progress'], 'waiting' => (int) $counts['waiting'], 'active_total' => (int) $counts['active_total'], 'cancelled_total' => (int) $counts['cancelled_total'], 'closed_total' => (int) $counts['closed_total'],
            'resolved_today' => (int) $counts['resolved_today'], 'resolved_total' => (int) $counts['resolved_total'],
            'assigned_total' => (int) $counts['assigned_total'], 'validation_pending' => (int) $counts['validation_pending'],
            'current' => $current ?: null, 'total' => $total,
            'items' => $list->fetchAll(), 'page' => $page, 'pages' => $pages];
    }

    public function findAssigned(string $code, int $technicianId): ?array
    {
        $query = $this->pdo->prepare(
            'SELECT r.public_code, r.title, r.description, r.created_at, r.updated_at,
                    s.name AS status_name, s.code AS status_code, a.name AS area_name,
                    u.full_name AS requester_name, u.email AS requester_email,
                    c.name AS category_name, p.name AS priority_name, p.code AS priority_code,
                    r.origin_channel, r.request_type, r.asset_code, r.service_mode,
                    sol.solution, sol.created_at AS solved_at,
                    EXISTS (SELECT 1 FROM request_tasks t WHERE t.request_id = r.id AND t.state IN (\'assigned\', \'submitted\', \'returned\')) AS has_open_tasks
             FROM requests r JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL
             JOIN statuses s ON s.id = r.status_id JOIN areas a ON a.id = r.area_id
             JOIN users u ON u.id = r.requester_id LEFT JOIN categories c ON c.id = r.category_id
             LEFT JOIN priorities p ON p.id = r.priority_id
             LEFT JOIN LATERAL (SELECT solution, created_at FROM request_solutions WHERE request_id = r.id ORDER BY id DESC LIMIT 1) sol ON TRUE
             WHERE r.public_code = :code AND ra.technician_id = :technician'
        );
        $query->execute(['code' => $code, 'technician' => $technicianId]);
        $row = $query->fetch();
        return $row === false ? null : $row;
    }

    public function attachments(string $code, int $technicianId): array
    {
        $query = $this->pdo->prepare(
            'SELECT att.id, att.original_name, att.mime_type, att.size_bytes
             FROM request_attachments att JOIN requests r ON r.id = att.request_id
             JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL
             WHERE r.public_code = :code AND ra.technician_id = :technician ORDER BY att.id'
        );
        $query->execute(['code' => $code, 'technician' => $technicianId]);
        return $query->fetchAll();
    }

    public function attachment(int $id, int $technicianId): ?array
    {
        $query = $this->pdo->prepare(
            'SELECT att.storage_key, att.original_name, att.mime_type, att.size_bytes
             FROM request_attachments att JOIN request_assignments ra ON ra.request_id = att.request_id AND ra.ended_at IS NULL
             WHERE att.id = :id AND ra.technician_id = :technician'
        );
        $query->execute(['id' => $id, 'technician' => $technicianId]);
        $row = $query->fetch();
        return $row === false ? null : $row;
    }

    public function solution(string $code, int $requesterId): ?array
    {
        $query = $this->pdo->prepare(
            "SELECT sol.solution, sol.created_at, u.full_name AS author_name
             FROM request_solutions sol JOIN requests r ON r.id = sol.request_id
             JOIN statuses s ON s.id = r.status_id JOIN users u ON u.id = sol.author_id
             WHERE r.public_code = :code AND r.requester_id = :requester AND s.code IN ('resolved', 'closed')
             ORDER BY sol.id DESC LIMIT 1"
        );
        $query->execute(['code' => $code, 'requester' => $requesterId]);
        $row = $query->fetch();
        return $row === false ? null : $row;
    }

    public function updateProgress(string $code, int $technicianId, string $status, string $observation, ?string $solution, ?string $mode = null): bool
    {
        $this->pdo->beginTransaction();
        try {
            $query = $this->pdo->prepare('SELECT id, status_id FROM requests WHERE public_code = :code FOR UPDATE');
            $query->execute(['code' => $code]);
            $request = $query->fetch();
            if ($request === false) {
                $this->pdo->rollBack();
                return false;
            }
            $assignment = $this->pdo->prepare('SELECT 1 FROM request_assignments WHERE request_id = :request AND technician_id = :technician AND ended_at IS NULL');
            $assignment->execute(['request' => $request['id'], 'technician' => $technicianId]);
            if ($assignment->fetchColumn() === false) {
                $this->pdo->rollBack();
                return false;
            }
            $current = $this->pdo->prepare('SELECT code FROM statuses WHERE id = :id');
            $current->execute(['id' => $request['status_id']]);
            $currentCode = $current->fetchColumn();
            if (!(($currentCode === 'pending' && $status === 'in_progress') || ($currentCode === 'in_progress' && $status === 'resolved'))) {
                $this->pdo->rollBack();
                return false;
            }
            if ($status === 'resolved') {
                $pendingTasks = $this->pdo->prepare("SELECT COUNT(*) FROM request_tasks WHERE request_id = :request AND state IN ('assigned', 'submitted', 'returned')");
                $pendingTasks->execute(['request' => $request['id']]);
                if ((int) $pendingTasks->fetchColumn() > 0) {
                    $this->pdo->rollBack();
                    return false;
                }
            }
            $update = $this->pdo->prepare('UPDATE requests SET status_id = (SELECT id FROM statuses WHERE code = :status), service_mode = COALESCE(:mode, service_mode), updated_at = NOW() WHERE id = :id');
            $update->execute(['status' => $status, 'mode' => $mode, 'id' => $request['id']]);
            if ($status === 'resolved') {
                $insert = $this->pdo->prepare('INSERT INTO request_solutions (request_id, author_id, solution) VALUES (:request, :author, :solution)');
                $insert->execute(['request' => $request['id'], 'author' => $technicianId, 'solution' => $solution]);
            }
            $history = $this->pdo->prepare('INSERT INTO request_history (request_id, actor_id, action, details) VALUES (:request, :actor, :action, CAST(:details AS JSONB))');
            $details = ['from' => $currentCode, 'to' => $status, 'observation' => $observation !== '' ? $observation : 'Solución registrada.'];
            if ($mode !== null) { $details['mode'] = $mode; }
            $history->execute([
                'request' => $request['id'], 'actor' => $technicianId,
                'action' => $status === 'resolved' ? 'resolved' : 'started',
                'details' => json_encode($details, JSON_THROW_ON_ERROR),
            ]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function recordAction(string $code, int $technicianId, string $action, string $observation, ?string $solution, ?string $reason, ?string $mode, ?string $occurredAt = null): bool
    {
        $transitions = [
            'note' => ['in_progress' => null],
            'internal_note' => ['pending' => null, 'in_progress' => null, 'waiting' => null],
            'impediment' => ['in_progress' => null, 'waiting' => null],
            'wait' => ['in_progress' => 'waiting'],
            'resume' => ['waiting' => 'in_progress'],
            'quick' => ['pending' => 'resolved'],
            'cancel' => ['pending' => 'cancelled', 'in_progress' => 'cancelled', 'waiting' => 'cancelled'],
            'reopen' => ['resolved' => 'in_progress'],
            'close' => ['resolved' => 'closed'],
            'retroactive' => ['pending' => null, 'in_progress' => null, 'waiting' => null, 'resolved' => null, 'closed' => null, 'cancelled' => null],
        ];
        $this->pdo->beginTransaction();
        try {
            $requestQuery = $this->pdo->prepare('SELECT r.id, s.code AS state FROM requests r JOIN statuses s ON s.id = r.status_id WHERE r.public_code = :code FOR UPDATE OF r');
            $requestQuery->execute(['code' => $code]);
            $request = $requestQuery->fetch();
            if ($request === false || !array_key_exists($request['state'], $transitions[$action] ?? [])) {
                $this->pdo->rollBack(); return false;
            }
            $assignment = $this->pdo->prepare('SELECT 1 FROM request_assignments WHERE request_id = :request AND technician_id = :technician AND ended_at IS NULL');
            $assignment->execute(['request' => $request['id'], 'technician' => $technicianId]);
            if ($assignment->fetchColumn() === false) { $this->pdo->rollBack(); return false; }
            if (in_array($action, ['quick', 'cancel', 'close'], true)) {
                $pending = $this->pdo->prepare("SELECT COUNT(*) FROM request_tasks WHERE request_id = :request AND state IN ('assigned', 'submitted', 'returned')");
                $pending->execute(['request' => $request['id']]);
                if ((int) $pending->fetchColumn() > 0) { $this->pdo->rollBack(); return false; }
            }
            $next = $transitions[$action][$request['state']];
            if ($next !== null) {
                $update = $this->pdo->prepare('UPDATE requests SET status_id = (SELECT id FROM statuses WHERE code = :state), service_mode = COALESCE(:mode, service_mode), updated_at = NOW() WHERE id = :id');
                $update->execute(['state' => $next, 'mode' => $mode, 'id' => $request['id']]);
            } else {
                $this->pdo->prepare('UPDATE requests SET updated_at = NOW() WHERE id = :id')->execute(['id' => $request['id']]);
            }
            if ($action === 'quick') {
                $this->pdo->prepare('INSERT INTO request_solutions (request_id, author_id, solution) VALUES (:request, :author, :solution)')
                    ->execute(['request' => $request['id'], 'author' => $technicianId, 'solution' => $solution]);
            }
            $history = $this->pdo->prepare('INSERT INTO request_history (request_id, actor_id, action, details) VALUES (:request, :actor, :action, CAST(:details AS JSONB))');
            $details = ['from' => $request['state'], 'to' => $next ?? $request['state'], 'observation' => $observation];
            if ($reason !== null) { $details['reason'] = $reason; }
            if ($mode !== null) { $details['mode'] = $mode; }
            if ($action === 'internal_note') { $details['visibility'] = 'internal'; }
            if ($action === 'quick') {
                $history->execute(['request' => $request['id'], 'actor' => $technicianId, 'action' => 'quick_started', 'details' => json_encode(['from' => 'pending', 'to' => 'in_progress', 'observation' => $observation !== '' ? $observation : 'Inicio en atención rápida.', 'mode' => $mode, 'quick' => true], JSON_THROW_ON_ERROR)]);
                $history->execute(['request' => $request['id'], 'actor' => $technicianId, 'action' => 'resolved', 'details' => json_encode(['from' => 'in_progress', 'to' => 'resolved', 'observation' => $solution, 'mode' => $mode, 'quick' => true], JSON_THROW_ON_ERROR)]);
            } else {
                $insert = $this->pdo->prepare('INSERT INTO request_history (request_id, actor_id, action, details, occurred_at) VALUES (:request, :actor, :action, CAST(:details AS JSONB), :occurred_at)');
                $insert->execute(['request' => $request['id'], 'actor' => $technicianId, 'action' => $action, 'details' => json_encode($details, JSON_THROW_ON_ERROR), 'occurred_at' => $action === 'retroactive' ? $occurredAt : null]);
            }
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function recordAssetCode(string $code, int $technicianId, string $assetCode): bool
    {
        $this->pdo->beginTransaction();
        try {
            $query = $this->pdo->prepare("SELECT r.id FROM requests r JOIN statuses s ON s.id = r.status_id
                JOIN request_assignments a ON a.request_id = r.id AND a.ended_at IS NULL AND a.technician_id = :technician
                WHERE r.public_code = :code AND s.code IN ('pending', 'in_progress', 'waiting') FOR UPDATE OF r");
            $query->execute(['code' => $code, 'technician' => $technicianId]);
            $requestId = $query->fetchColumn();
            if ($requestId === false) { $this->pdo->rollBack(); return false; }
            $this->pdo->prepare('UPDATE requests SET asset_code = :asset, updated_at = NOW() WHERE id = :id')
                ->execute(['asset' => $assetCode, 'id' => $requestId]);
            $this->pdo->prepare("INSERT INTO request_history (request_id, actor_id, action, details)
                VALUES (:request, :actor, 'asset_recorded', CAST(:details AS JSONB))")
                ->execute(['request' => $requestId, 'actor' => $technicianId,
                    'details' => json_encode(['asset_code' => $assetCode, 'visibility' => 'internal'], JSON_THROW_ON_ERROR)]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }
}
