<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Support\InsightsRepository;
use PDO;

final class PdoInsightsRepository implements InsightsRepository
{
    private const LIST_COLUMNS = 'r.public_code, r.title, r.description, r.created_at, r.effective_at, r.updated_at, r.request_type, r.origin_channel, r.asset_code, r.service_mode,
        r.category_id, r.priority_id, ra.technician_id, s.name AS status_name, s.code AS status_code,
        a.name AS area_name, u.full_name AS requester_name, c.name AS category_name,
        p.name AS priority_name, tech.full_name AS technician_name';

    private const JOINS = ' FROM requests r JOIN statuses s ON s.id = r.status_id
        JOIN areas a ON a.id = r.area_id JOIN users u ON u.id = r.requester_id
        LEFT JOIN categories c ON c.id = r.category_id LEFT JOIN priorities p ON p.id = r.priority_id
        LEFT JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL
        LEFT JOIN users tech ON tech.id = ra.technician_id';

    public function __construct(private readonly PDO $pdo) {}

    public function historyForManager(string $code): array { return $this->history($code, null, null); }

    public function historyForWorker(string $code, int $workerId): array { return $this->history($code, 'worker', $workerId); }

    public function historyForTechnician(string $code, int $technicianId): array { return $this->history($code, 'technician', $technicianId); }

    /** @return list<array<string,mixed>> */
    private function history(string $code, ?string $scope, ?int $userId): array
    {
        $join = $scope === 'technician'
            ? ' JOIN request_assignments ra_scope ON ra_scope.request_id = r.id AND ra_scope.technician_id = :user_id AND ra_scope.ended_at IS NULL'
            : '';
        $where = $scope === 'worker' ? " AND r.requester_id = :user_id AND h.details->>'visibility' IS DISTINCT FROM 'internal'" : '';
        $query = $this->pdo->prepare(
            'SELECT h.action, h.details, h.created_at, h.occurred_at, actor.full_name AS actor_name
             FROM request_history h JOIN requests r ON r.id = h.request_id
             JOIN users actor ON actor.id = h.actor_id' . $join .
            ' WHERE r.public_code = :code' . $where . " ORDER BY COALESCE(h.occurred_at, CASE WHEN h.action = 'retrospective_resolved' THEN NULLIF(h.details->>'effective_at', '')::timestamptz END, h.created_at) ASC, h.created_at ASC, h.id ASC"
        );
        $params = ['code' => $code];
        if ($scope !== null) { $params['user_id'] = $userId; }
        $query->execute($params);
        return array_map(static function (array $row): array {
            $row['details'] = json_decode($row['details'], true, 512, JSON_THROW_ON_ERROR);
            return $row;
        }, $query->fetchAll());
    }

    public function countFiltered(array $filters): int
    {
        [$where, $params] = $this->where($filters);
        $query = $this->pdo->prepare('SELECT COUNT(*)' . self::JOINS . $where);
        $query->execute($params);
        return (int) $query->fetchColumn();
    }

    public function listFiltered(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->where($filters);
        $order = match ($filters['sort'] ?? 'recent') {
            'oldest' => 'r.created_at ASC',
            'code_asc' => 'r.public_code ASC',
            'code_desc' => 'r.public_code DESC',
            'title_asc' => 'r.title ASC',
            'title_desc' => 'r.title DESC',
            'area_asc' => 'a.name ASC',
            'area_desc' => 'a.name DESC',
            'priority_asc' => 'p.sort_order ASC NULLS LAST, r.created_at ASC',
            'priority_desc' => 'p.sort_order DESC NULLS LAST, r.created_at ASC',
            'technician_asc' => 'tech.full_name ASC NULLS LAST',
            'technician_desc' => 'tech.full_name DESC NULLS LAST',
            'status_asc' => 's.name ASC',
            'status_desc' => 's.name DESC',
            'created_asc' => 'r.created_at ASC',
            'created_desc' => 'r.created_at DESC',
            'updated_asc' => 'r.updated_at ASC',
            'updated_desc' => 'r.updated_at DESC',
            default => 'r.created_at DESC',
        };
        $query = $this->pdo->prepare('SELECT ' . self::LIST_COLUMNS . self::JOINS . $where . ' ORDER BY ' . $order . ', r.id DESC LIMIT :limit OFFSET :offset');
        $this->bind($query, $params);
        $query->bindValue('limit', $limit, PDO::PARAM_INT);
        $query->bindValue('offset', $offset, PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    public function countByStatus(array $filters): array
    {
        [$where, $params] = $this->where($filters);
        $query = $this->pdo->prepare('SELECT s.code, s.name, COUNT(*) AS total' . self::JOINS . $where . ' GROUP BY s.id ORDER BY s.id');
        $query->execute($params);
        return array_map(static fn (array $row): array => ['code' => $row['code'], 'name' => $row['name'], 'total' => (int) $row['total']], $query->fetchAll());
    }

    public function attentionNeeded(int $limit): array
    {
        $query = $this->pdo->prepare('SELECT ' . self::LIST_COLUMNS . self::JOINS .
            ' WHERE s.is_terminal = FALSE AND (ra.request_id IS NULL OR r.request_type IS NULL OR r.category_id IS NULL OR r.priority_id IS NULL)
              ORDER BY p.sort_order DESC NULLS LAST, r.created_at ASC, r.id ASC LIMIT :limit');
        $query->bindValue('limit', $limit, PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    public function technicianWorkload(): array
    {
        $summary = $this->pdo->query("SELECT u.id, u.full_name AS name, role.code AS role_code,
                u.is_available, u.availability_note,
                COUNT(r.id) FILTER (WHERE s.is_terminal = FALSE) AS open_count,
                COUNT(r.id) FILTER (WHERE s.code = 'pending') AS pending_count,
                COUNT(r.id) FILTER (WHERE s.code = 'in_progress') AS in_progress_count,
                COUNT(r.id) FILTER (WHERE s.code = 'waiting') AS waiting_count,
                COUNT(r.id) FILTER (WHERE s.code = 'resolved') AS resolved_count,
                COUNT(r.id) FILTER (WHERE s.is_terminal = FALSE AND GREATEST(r.updated_at, ra.assigned_at,
                    COALESCE((SELECT MAX(h.created_at) FROM request_history h WHERE h.request_id = r.id), r.created_at)) < NOW() - INTERVAL '48 hours') AS stale_count,
                COUNT(r.id) FILTER (WHERE s.is_terminal = FALSE AND p.code IN ('high', 'urgent')) AS high_priority_count,
                MAX(GREATEST(r.updated_at, ra.assigned_at)) AS last_activity_at
            FROM users u JOIN roles role ON role.id = u.role_id
            LEFT JOIN request_assignments ra ON ra.technician_id = u.id AND ra.ended_at IS NULL
            LEFT JOIN requests r ON r.id = ra.request_id
            LEFT JOIN statuses s ON s.id = r.status_id
            LEFT JOIN priorities p ON p.id = r.priority_id
            WHERE u.is_active = TRUE AND role.code IN ('technician', 'csi_manager')
            GROUP BY u.id, role.code, u.is_available, u.availability_note
            ORDER BY open_count DESC, u.full_name ASC")->fetchAll();
        $cases = $this->pdo->query('SELECT technician_id, public_code, title, status_name FROM (
                SELECT ra.technician_id, r.public_code, r.title, s.name AS status_name,
                       ROW_NUMBER() OVER (PARTITION BY ra.technician_id ORDER BY r.created_at ASC, r.id ASC) AS position
                FROM request_assignments ra JOIN requests r ON r.id = ra.request_id
                JOIN statuses s ON s.id = r.status_id
                WHERE ra.ended_at IS NULL AND s.is_terminal = FALSE
            ) ranked WHERE position <= 3 ORDER BY technician_id, position')->fetchAll();
        $casesByTechnician = [];
        foreach ($cases as $case) {
            $casesByTechnician[(int) $case['technician_id']][] = [
                'public_code' => $case['public_code'], 'title' => $case['title'], 'status_name' => $case['status_name'],
            ];
        }
        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'], 'name' => $row['name'], 'role_code' => $row['role_code'],
            'is_available' => (bool) $row['is_available'], 'availability_note' => $row['availability_note'],
            'open_count' => (int) $row['open_count'], 'pending_count' => (int) $row['pending_count'],
            'in_progress_count' => (int) $row['in_progress_count'], 'resolved_count' => (int) $row['resolved_count'],
            'waiting_count' => (int) $row['waiting_count'],
            'high_priority_count' => (int) $row['high_priority_count'],
            'stale_count' => (int) $row['stale_count'],
            'last_activity_at' => $row['last_activity_at'],
            'cases' => $casesByTechnician[(int) $row['id']] ?? [],
        ], $summary);
    }

    /** @return list<array<string,mixed>> */
    public function waitingImpediments(int $limit): array
    {
        $query = $this->pdo->prepare("SELECT r.public_code, r.title, r.updated_at, a.name AS area_name,
                tech.full_name AS technician_name,
                (SELECT h.details->>'reason' FROM request_history h WHERE h.request_id = r.id AND h.action = 'wait' ORDER BY h.id DESC LIMIT 1) AS wait_reason,
                (SELECT h.details->>'observation' FROM request_history h WHERE h.request_id = r.id AND h.action IN ('wait', 'impediment', 'support_note') ORDER BY h.id DESC LIMIT 1) AS last_note
            FROM requests r
            JOIN statuses s ON s.id = r.status_id
            JOIN areas a ON a.id = r.area_id
            LEFT JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL
            LEFT JOIN users tech ON tech.id = ra.technician_id
            WHERE s.code = 'waiting'
            ORDER BY r.updated_at ASC, r.id ASC
            LIMIT :limit");
        $query->bindValue('limit', $limit, PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    public function activeDelegatedTasks(int $limit): array
    {
        $query = $this->pdo->prepare("SELECT t.id, t.state, t.created_at, t.submitted_at,
                r.public_code, r.title, intern.full_name AS intern_name,
                responsible.full_name AS responsible_name
            FROM request_tasks t JOIN requests r ON r.id = t.request_id
            JOIN users intern ON intern.id = t.intern_id
            JOIN users responsible ON responsible.id = t.responsible_id
            WHERE t.state IN ('assigned', 'submitted', 'returned')
            ORDER BY t.created_at DESC, t.id DESC LIMIT :limit");
        $query->bindValue('limit', $limit, PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    /** @param array<string,mixed> $filters */
    public function recentActivityForManager(int $limit, int $offset = 0, array $filters = []): array
    {
        [$where, $params] = $this->activityWhere($filters);
        $query = $this->pdo->prepare("SELECT h.id, h.action, h.details, h.created_at AS event_at, r.public_code, r.title,
                actor.full_name AS actor_name, requester.full_name AS requester_name,
                area.name AS area_name, assigned.full_name AS technician_name,
                previous.full_name AS previous_name, intern.full_name AS intern_name
            FROM request_history h
            JOIN requests r ON r.id = h.request_id
            JOIN users actor ON actor.id = h.actor_id
            JOIN users requester ON requester.id = r.requester_id
            JOIN areas area ON area.id = r.area_id
            LEFT JOIN users assigned ON assigned.id = NULLIF(h.details->>'technician_id', '')::bigint
            LEFT JOIN users previous ON previous.id = NULLIF(h.details->>'previous_technician_id', '')::bigint
            LEFT JOIN request_tasks task ON task.id = NULLIF(h.details->>'task_id', '')::bigint
            LEFT JOIN users intern ON intern.id = task.intern_id" . $where . "
            ORDER BY h.created_at DESC, h.id DESC LIMIT :limit OFFSET :offset");
        $this->bind($query, $params);
        $query->bindValue('limit', $limit, PDO::PARAM_INT);
        $query->bindValue('offset', $offset, PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    /** @param array<string,mixed> $filters */
    public function countActivityForManager(array $filters = []): int
    {
        [$where, $params] = $this->activityWhere($filters);
        $query = $this->pdo->prepare('SELECT COUNT(*) FROM request_history h JOIN requests r ON r.id = h.request_id' . $where);
        $query->execute($params);
        return (int) $query->fetchColumn();
    }

    /** @param array<string,mixed> $filters @return array{string,array<string,mixed>} */
    private function activityWhere(array $filters): array
    {
        $clauses = [];
        $params = [];
        $search = is_string($filters['search'] ?? null) ? trim($filters['search']) : '';
        if ($search !== '') {
            $clauses[] = "(r.public_code ILIKE :act_search OR r.title ILIKE :act_title OR COALESCE(h.details->>'observation', '') ILIKE :act_obs)";
            $term = '%' . $this->escapeLike($search) . '%';
            $params['act_search'] = $term;
            $params['act_title'] = $term;
            $params['act_obs'] = $term;
        }
        $actions = is_array($filters['action'] ?? null)
            ? array_values(array_unique(array_filter($filters['action'], static fn (mixed $action): bool => is_string($action) && in_array($action, ['resolved', 'retrospective_resolved'], true))))
            : (is_string($filters['action'] ?? null) && trim($filters['action']) !== '' ? [trim($filters['action'])] : []);
        if ($actions !== []) {
            $placeholders = [];
            foreach ($actions as $index => $action) {
                $key = 'act_action_' . $index;
                $placeholders[] = ':' . $key;
                $params[$key] = $action;
            }
            $clauses[] = 'h.action IN (' . implode(', ', $placeholders) . ')';
        }
        $actor = filter_var($filters['actor'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        if ($actor > 0) {
            $clauses[] = 'h.actor_id = :act_actor';
            $params['act_actor'] = $actor;
        }
        foreach (['from', 'to'] as $key) {
            $val = is_string($filters[$key] ?? null) ? trim($filters[$key]) : '';
            if ($val !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $val)) {
                if ($key === 'from') {
                    $clauses[] = "COALESCE(h.occurred_at, CASE WHEN h.action = 'retrospective_resolved' THEN NULLIF(h.details->>'effective_at', '')::timestamptz END, h.created_at) >= (CAST(:act_from AS DATE) AT TIME ZONE 'America/Lima')";
                    $params['act_from'] = $val;
                } else {
                    $clauses[] = "COALESCE(h.occurred_at, CASE WHEN h.action = 'retrospective_resolved' THEN NULLIF(h.details->>'effective_at', '')::timestamptz END, h.created_at) < ((CAST(:act_to AS DATE) + INTERVAL '1 day') AT TIME ZONE 'America/Lima')";
                    $params['act_to'] = $val;
                }
            }
        }
        return [$clauses === [] ? '' : ' WHERE ' . implode(' AND ', $clauses), $params];
    }

    public function operationalReport(array $filters): array
    {
        $from = is_string($filters['from'] ?? null) ? $filters['from'] : (new \DateTimeImmutable('-30 days', new \DateTimeZone('America/Lima')))->format('Y-m-d');
        $to = is_string($filters['to'] ?? null) ? $filters['to'] : (new \DateTimeImmutable('today', new \DateTimeZone('America/Lima')))->format('Y-m-d');

        $cohortTotal = $this->countFiltered($filters);
        $cohortStatuses = $this->countByStatus($filters);

        $eventAt = "COALESCE(h.occurred_at, CASE WHEN h.action = 'retrospective_resolved' THEN NULLIF(h.details->>'effective_at', '')::timestamptz END, h.created_at)";
        $eventClauses = [
            $eventAt . " >= (CAST(:from_date AS DATE) AT TIME ZONE 'America/Lima')",
            $eventAt . " < ((CAST(:to_date AS DATE) + INTERVAL '1 day') AT TIME ZONE 'America/Lima')",
        ];
        $eventParams = ['from_date' => $from, 'to_date' => $to];
        $snapshotClauses = $eventClauses;
        $snapshotParams = $eventParams;
        if (is_string($filters['search'] ?? null) && trim($filters['search']) !== '') {
            $eventClauses[] = '(r.public_code ILIKE :event_search OR r.title ILIKE :event_title_search)';
            $eventParams['event_search'] = '%' . $this->escapeLike(trim($filters['search'])) . '%';
            $eventParams['event_title_search'] = $eventParams['event_search'];
            $snapshotClauses[] = '(r.public_code ILIKE :event_search OR r.title ILIKE :event_title_search)';
            $snapshotParams['event_search'] = $eventParams['event_search'];
            $snapshotParams['event_title_search'] = $eventParams['event_title_search'];
        }
        foreach (['area' => 'h.area_id_snapshot', 'category' => 'h.category_id_snapshot', 'status' => "COALESCE(NULLIF(h.details->>'to', ''), h.status_code_snapshot)"] as $key => $column) {
            if (($filters[$key] ?? null) !== null) {
                if ($key === 'status') {
                    $statusQuery = $this->pdo->prepare('SELECT code FROM statuses WHERE id = :status');
                    $statusQuery->execute(['status' => $filters[$key]]);
                    $statusCode = $statusQuery->fetchColumn();
                    if ($statusCode !== false) { $eventClauses[] = $column . ' = :event_status'; $eventParams['event_status'] = $statusCode; }
                } else {
                    $eventClauses[] = $column . ' = :event_' . $key;
                    $eventParams['event_' . $key] = $filters[$key];
                }
            }
        }
        if (($filters['actor'] ?? null) !== null) {
            $eventClauses[] = 'h.actor_id = :event_actor';
            $eventParams['event_actor'] = $filters['actor'];
            $snapshotClauses[] = 'h.actor_id = :event_actor';
            $snapshotParams['event_actor'] = $filters['actor'];
        }
        $eventWhere = implode(' AND ', $eventClauses);
        $eventQuery = $this->pdo->prepare("SELECT
                COUNT(*) FILTER (WHERE h.action IN ('assigned', 'reassigned', 'self_assigned')) AS assignments_events,
                COUNT(DISTINCT h.request_id) FILTER (WHERE h.action IN ('assigned', 'reassigned', 'self_assigned')) AS assignments_cases,
                COUNT(DISTINCT h.request_id) FILTER (WHERE h.action IN ('started', 'quick_started')) AS first_attention_cases,
                COUNT(*) FILTER (WHERE h.action IN ('resolved', 'retrospective_resolved')) AS resolved_events,
                COUNT(DISTINCT h.request_id) FILTER (WHERE h.action IN ('resolved', 'retrospective_resolved')) AS resolved_cases,
                COUNT(*) FILTER (WHERE h.action = 'reopen') AS reopened_events,
                COUNT(DISTINCT h.request_id) FILTER (WHERE h.action = 'reopen') AS reopened_cases,
                COUNT(*) FILTER (WHERE h.action = 'wait') AS waiting_events,
                COUNT(*) FILTER (WHERE h.action = 'resume') AS resumed_events,
                COUNT(*) FILTER (WHERE h.action = 'cancel') AS cancelled_events,
                COUNT(*) FILTER (WHERE h.action = 'close') AS closed_events,
                COUNT(*) FILTER (WHERE h.action IN ('retroactive', 'retrospective_resolved')) AS retrospective_events,
                COUNT(*) FILTER (WHERE h.action = 'task_approved') AS tasks_approved_events,
                COUNT(*) FILTER (WHERE h.created_at >= (CAST(:capture_from AS DATE) AT TIME ZONE 'America/Lima')
                    AND h.created_at < ((CAST(:capture_to AS DATE) + INTERVAL '1 day') AT TIME ZONE 'America/Lima')) AS captured_in_period_events,
                COUNT(*) FILTER (WHERE h.created_at < (CAST(:effective_from AS DATE) AT TIME ZONE 'America/Lima')
                    OR h.created_at >= ((CAST(:effective_to AS DATE) + INTERVAL '1 day') AT TIME ZONE 'America/Lima')) AS events_captured_outside_effective_period
            FROM request_history h JOIN requests r ON r.id = h.request_id
            WHERE " . $eventWhere);
        $eventParams += ['capture_from' => $from, 'capture_to' => $to, 'effective_from' => $from, 'effective_to' => $to];
        $eventQuery->execute($eventParams);
        $events = $eventQuery->fetch() ?: [];
        $snapshotQuery = $this->pdo->prepare("SELECT COUNT(*) FROM request_history h JOIN requests r ON r.id = h.request_id WHERE " . implode(' AND ', $snapshotClauses) . " AND (h.area_id_snapshot IS NULL OR h.category_id_snapshot IS NULL OR h.status_code_snapshot IS NULL)");
        $snapshotQuery->execute($snapshotParams);
        $events['events_with_incomplete_snapshots'] = (int) $snapshotQuery->fetchColumn();

        $actorQuery = $this->pdo->prepare("SELECT u.id, u.full_name AS name,
                COUNT(*) AS total_events,
                COUNT(DISTINCT h.request_id) AS unique_cases,
                COUNT(*) FILTER (WHERE h.action IN ('started', 'quick_started')) AS started_events,
                COUNT(*) FILTER (WHERE h.action IN ('resolved', 'retrospective_resolved')) AS resolved_events,
                COUNT(*) FILTER (WHERE h.action = 'reopen') AS reopened_events
            FROM request_history h
            JOIN requests r ON r.id = h.request_id
            JOIN users u ON u.id = h.actor_id
            WHERE " . $eventWhere . "
            GROUP BY u.id, u.full_name
            ORDER BY total_events DESC, u.full_name ASC");
        $actorQuery->execute(array_diff_key($eventParams, array_flip(['capture_from', 'capture_to', 'effective_from', 'effective_to'])));
        $byActor = array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'name' => $r['name'],
            'total_events' => (int) $r['total_events'],
            'unique_cases' => (int) $r['unique_cases'],
            'started_events' => (int) $r['started_events'],
            'resolved_events' => (int) $r['resolved_events'],
            'reopened_events' => (int) $r['reopened_events'],
        ], $actorQuery->fetchAll());

        [$where, $params] = $this->where($filters);
        $areaQuery = $this->pdo->prepare('SELECT a.name, COUNT(*) AS total' . self::JOINS . $where . ' GROUP BY a.id, a.name ORDER BY total DESC, a.name ASC');
        $areaQuery->execute($params);
        $byArea = array_map(static fn (array $r): array => ['name' => $r['name'], 'total' => (int) $r['total']], $areaQuery->fetchAll());

        $modeQuery = $this->pdo->prepare("SELECT COALESCE(r.service_mode, 'unregistered') AS mode, COUNT(*) AS total" . self::JOINS . $where . " GROUP BY COALESCE(r.service_mode, 'unregistered') ORDER BY total DESC");
        $modeQuery->execute($params);
        $byMode = array_map(static fn (array $r): array => ['mode' => $r['mode'], 'total' => (int) $r['total']], $modeQuery->fetchAll());

        $categoryQuery = $this->pdo->prepare('SELECT COALESCE(c.name, \'Sin clasificar\') AS name, COUNT(*) AS total' . self::JOINS . $where . ' GROUP BY c.id, c.name ORDER BY total DESC, name ASC');
        $categoryQuery->execute($params);
        $byCategory = array_map(static fn (array $r): array => ['name' => $r['name'], 'total' => (int) $r['total']], $categoryQuery->fetchAll());
        $priorityQuery = $this->pdo->prepare('SELECT COALESCE(p.name, \'Sin definir\') AS name, COUNT(*) AS total' . self::JOINS . $where . ' GROUP BY p.id, p.name ORDER BY total DESC, name ASC');
        $priorityQuery->execute($params);
        $byPriority = array_map(static fn (array $r): array => ['name' => $r['name'], 'total' => (int) $r['total']], $priorityQuery->fetchAll());
        $responsibleQuery = $this->pdo->prepare('SELECT COALESCE(tech.full_name, \'Sin asignar\') AS name, COUNT(*) AS total' . self::JOINS . $where . ' GROUP BY tech.id, tech.full_name ORDER BY total DESC, name ASC');
        $responsibleQuery->execute($params);
        $byResponsible = array_map(static fn (array $r): array => ['name' => $r['name'], 'total' => (int) $r['total']], $responsibleQuery->fetchAll());
        $typeQuery = $this->pdo->prepare("SELECT COALESCE(r.request_type, 'unregistered') AS code, COUNT(*) AS total" . self::JOINS . $where . ' GROUP BY r.request_type ORDER BY total DESC, code ASC');
        $typeQuery->execute($params);
        $byType = array_map(static fn (array $r): array => ['code' => $r['code'], 'total' => (int) $r['total']], $typeQuery->fetchAll());
        $channelQuery = $this->pdo->prepare("SELECT COALESCE(r.origin_channel, 'unregistered') AS code, COUNT(*) AS total" . self::JOINS . $where . ' GROUP BY r.origin_channel ORDER BY total DESC, code ASC');
        $channelQuery->execute($params);
        $byChannel = array_map(static fn (array $r): array => ['code' => $r['code'], 'total' => (int) $r['total']], $channelQuery->fetchAll());

        $assetConditions = $where !== '' ? $where . " AND NULLIF(BTRIM(r.asset_code), '') IS NOT NULL" : " WHERE NULLIF(BTRIM(r.asset_code), '') IS NOT NULL";
        $assetQuery = $this->pdo->prepare("SELECT r.asset_code, COUNT(DISTINCT r.id) AS requests,
                COUNT(DISTINCT h.id) FILTER (WHERE h.action = 'reopen') AS reopen_events
            " . self::JOINS . " LEFT JOIN request_history h ON h.request_id = r.id AND h.action = 'reopen'
                AND COALESCE(h.occurred_at, h.created_at) >= (CAST(:asset_from AS DATE) AT TIME ZONE 'America/Lima')
                AND COALESCE(h.occurred_at, h.created_at) < ((CAST(:asset_to AS DATE) + INTERVAL '1 day') AT TIME ZONE 'America/Lima') " . $assetConditions . "
            GROUP BY r.asset_code HAVING COUNT(DISTINCT r.id) > 1 OR COUNT(DISTINCT h.id) FILTER (WHERE h.action = 'reopen') > 0
            ORDER BY requests DESC, reopen_events DESC, r.asset_code ASC LIMIT 20");
        $assetQuery->execute($params + ['asset_from' => $from, 'asset_to' => $to]);
        $byAsset = array_map(static fn (array $r): array => [
            'asset_code' => (string) $r['asset_code'], 'requests' => (int) $r['requests'], 'reopen_events' => (int) $r['reopen_events'],
        ], $assetQuery->fetchAll());

        $waitingWhere = $where === '' ? " WHERE s.code = 'waiting'" : $where . " AND s.code = 'waiting'";
        $waitingQuery = $this->pdo->prepare("SELECT r.public_code, r.title, r.updated_at, a.name AS area_name, tech.full_name AS technician_name,
                (SELECT COALESCE(NULLIF(h.details->>'reason', ''), NULLIF(h.details->>'observation', '')) FROM request_history h WHERE h.request_id = r.id AND h.action IN ('wait', 'impediment', 'support_note') ORDER BY h.id DESC LIMIT 1) AS last_reason
            " . self::JOINS . $waitingWhere . ' ORDER BY r.updated_at ASC, r.id ASC LIMIT 20');
        $waitingQuery->execute($params);
        $waitingCases = $waitingQuery->fetchAll();

        $snapshot = $this->pdo->query("SELECT
                COUNT(*) FILTER (WHERE s.code = 'pending') AS pending,
                COUNT(*) FILTER (WHERE s.code = 'in_progress') AS in_progress,
                COUNT(*) FILTER (WHERE s.code = 'waiting') AS waiting,
                (SELECT COUNT(*) FROM request_tasks WHERE state = 'submitted') AS tasks_submitted
            FROM requests r JOIN statuses s ON s.id = r.status_id")->fetch() ?: [];

        $fallbackQuery = $this->pdo->prepare('SELECT COUNT(*)' . self::JOINS . $where . ' AND r.effective_at IS NULL');
        $fallbackQuery->execute($params);
        $fallbackEffectiveDates = (int) $fallbackQuery->fetchColumn();

        $requestWhere = $where;
        $receivedQuery = $this->pdo->prepare("SELECT (COALESCE(r.effective_at, r.created_at) AT TIME ZONE 'America/Lima')::date AS trend_date, COUNT(DISTINCT r.id) AS total" . self::JOINS . $requestWhere . ' GROUP BY 1 ORDER BY 1');
        $receivedQuery->execute($params);
        $trend = [];
        foreach ($receivedQuery->fetchAll() as $row) { $trend[(string) $row['trend_date']] = ['date' => (string) $row['trend_date'], 'received' => (int) $row['total'], 'resolved_events' => 0, 'resolved_cases' => 0]; }
        $resolvedTrendQuery = $this->pdo->prepare("SELECT (" . $eventAt . " AT TIME ZONE 'America/Lima')::date AS trend_date, COUNT(*) AS events, COUNT(DISTINCT h.request_id) AS cases FROM request_history h JOIN requests r ON r.id = h.request_id WHERE " . $eventWhere . " AND h.action IN ('resolved', 'retrospective_resolved') GROUP BY 1 ORDER BY 1");
        $resolvedTrendQuery->execute(array_diff_key($eventParams, array_flip(['capture_from', 'capture_to', 'effective_from', 'effective_to'])));
        foreach ($resolvedTrendQuery->fetchAll() as $row) {
            $date = (string) $row['trend_date'];
            $trend[$date] ??= ['date' => $date, 'received' => 0, 'resolved_events' => 0, 'resolved_cases' => 0];
            $trend[$date]['resolved_events'] = (int) $row['events'];
            $trend[$date]['resolved_cases'] = (int) $row['cases'];
        }
        ksort($trend);

        $timeQuery = $this->pdo->prepare("SELECT
                AVG(EXTRACT(EPOCH FROM (first_assignment.at - COALESCE(r.effective_at, r.created_at)))) FILTER (WHERE first_assignment.at >= COALESCE(r.effective_at, r.created_at)) AS avg_to_assignment,
                COUNT(*) FILTER (WHERE first_assignment.at >= COALESCE(r.effective_at, r.created_at)) AS assignment_sample,
                AVG(EXTRACT(EPOCH FROM (first_start.at - COALESCE(r.effective_at, r.created_at)))) FILTER (WHERE first_start.at >= COALESCE(r.effective_at, r.created_at)) AS avg_to_first_attention,
                COUNT(*) FILTER (WHERE first_start.at >= COALESCE(r.effective_at, r.created_at)) AS attention_sample,
                AVG(EXTRACT(EPOCH FROM (first_resolution.at - COALESCE(r.effective_at, r.created_at)))) FILTER (WHERE first_resolution.at >= COALESCE(r.effective_at, r.created_at)) AS avg_from_reception_to_first_resolution,
                COUNT(*) FILTER (WHERE first_resolution.at >= COALESCE(r.effective_at, r.created_at)) AS reception_resolution_sample,
                AVG(EXTRACT(EPOCH FROM (first_resolution.at - first_start.at))) FILTER (WHERE first_start.at IS NOT NULL AND first_resolution.at >= first_start.at) AS avg_from_attention_to_first_resolution,
                COUNT(*) FILTER (WHERE first_start.at IS NOT NULL AND first_resolution.at >= first_start.at) AS attention_resolution_sample
            FROM requests r JOIN statuses s ON s.id = r.status_id JOIN areas a ON a.id = r.area_id JOIN users u ON u.id = r.requester_id
            LEFT JOIN categories c ON c.id = r.category_id LEFT JOIN priorities p ON p.id = r.priority_id
            LEFT JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL LEFT JOIN users tech ON tech.id = ra.technician_id
            LEFT JOIN LATERAL (SELECT MIN(COALESCE(h.occurred_at, h.created_at)) AS at FROM request_history h WHERE h.request_id = r.id AND h.action IN ('assigned', 'reassigned', 'self_assigned')) first_assignment ON TRUE
            LEFT JOIN LATERAL (SELECT MIN(COALESCE(h.occurred_at, h.created_at)) AS at FROM request_history h WHERE h.request_id = r.id AND h.action IN ('started', 'quick_started')) first_start ON TRUE
            LEFT JOIN LATERAL (SELECT MIN(COALESCE(h.occurred_at, NULLIF(h.details->>'effective_at', '')::timestamptz, h.created_at)) AS at FROM request_history h WHERE h.request_id = r.id AND h.action IN ('resolved', 'retrospective_resolved')) first_resolution ON TRUE" . $where);
        $timeQuery->execute($params);
        $time = $timeQuery->fetch() ?: [];

        $taskQuery = $this->pdo->prepare('SELECT t.state, COUNT(*) AS total FROM request_tasks t JOIN requests r ON r.id = t.request_id JOIN statuses s ON s.id = r.status_id JOIN areas a ON a.id = r.area_id JOIN users u ON u.id = r.requester_id LEFT JOIN categories c ON c.id = r.category_id LEFT JOIN priorities p ON p.id = r.priority_id LEFT JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL LEFT JOIN users tech ON tech.id = ra.technician_id' . $where . ' GROUP BY t.state ORDER BY t.state');
        $taskQuery->execute($params);
        $taskStates = array_map(static fn (array $r): array => ['state' => $r['state'], 'total' => (int) $r['total']], $taskQuery->fetchAll());

        $unsupported = [];
        foreach (['priority' => 'prioridad', 'technician' => 'responsable actual', 'assignment' => 'asignación actual', 'type' => 'tipo', 'channel' => 'canal', 'modality' => 'modalidad', 'asset_code' => 'código patrimonial', 'attention' => 'atención requerida', 'validation' => 'validación de tareas', 'alert' => 'aviso'] as $key => $label) {
            if (($filters[$key] ?? null) !== null && $filters[$key] !== '') { $unsupported[] = $label; }
        }

        return [
            'range' => ['from' => $from, 'to' => $to],
            'cohort' => ['total' => $cohortTotal, 'statuses' => $cohortStatuses, 'by_area' => $byArea, 'by_category' => $byCategory, 'by_priority' => $byPriority, 'by_responsible' => $byResponsible, 'by_type' => $byType, 'by_channel' => $byChannel, 'by_mode' => $byMode, 'waiting_cases' => $waitingCases, 'effective_date_fallback_count' => $fallbackEffectiveDates],
            'flow' => array_map('intval', $events),
            'flow_scope' => ['date_basis' => 'COALESCE(occurred_at, retrospective details effective_at, created_at)', 'capture_date_metric' => 'events_captured_outside_effective_period', 'cohort_date_basis' => 'COALESCE(requests.effective_at, requests.created_at)', 'snapshot_filters' => ['area_id_snapshot', 'category_id_snapshot', 'status_code_snapshot'], 'unsupported_filters' => $unsupported],
            'by_actor' => $byActor,
            'by_asset' => $byAsset,
            'trend' => array_values($trend),
            'times' => [
                'avg_to_assignment_seconds' => $time['avg_to_assignment'] === null ? null : (float) $time['avg_to_assignment'],
                'assignment_sample' => (int) $time['assignment_sample'],
                'avg_to_first_attention_seconds' => $time['avg_to_first_attention'] === null ? null : (float) $time['avg_to_first_attention'],
                'attention_sample' => (int) $time['attention_sample'],
                'avg_from_reception_to_first_resolution_seconds' => $time['avg_from_reception_to_first_resolution'] === null ? null : (float) $time['avg_from_reception_to_first_resolution'],
                'reception_resolution_sample' => (int) $time['reception_resolution_sample'],
                'avg_from_attention_to_first_resolution_seconds' => $time['avg_from_attention_to_first_resolution'] === null ? null : (float) $time['avg_from_attention_to_first_resolution'],
                'attention_resolution_sample' => (int) $time['attention_resolution_sample'],
            ],
            'task_states' => $taskStates,
            'current_snapshot' => array_map('intval', $snapshot),
        ];
    }

    public function managerDashboardSummary(): array
    {
        $row = $this->pdo->query("SELECT
                COUNT(*) FILTER (WHERE s.is_terminal = FALSE AND ra.request_id IS NULL) AS unassigned,
                COUNT(*) FILTER (WHERE s.code = 'in_progress') AS in_progress,
                COUNT(*) FILTER (WHERE s.code = 'waiting') AS waiting,
                (SELECT COUNT(*) FROM request_history h
                    WHERE h.action IN ('resolved', 'retrospective_resolved')
                      AND (COALESCE(h.occurred_at, CASE WHEN h.action = 'retrospective_resolved' THEN NULLIF(h.details->>'effective_at', '')::timestamptz END, h.created_at) AT TIME ZONE 'America/Lima')::date = (NOW() AT TIME ZONE 'America/Lima')::date
                ) AS resolved_events_today,
                (SELECT COUNT(DISTINCT h.request_id) FROM request_history h
                    WHERE h.action IN ('resolved', 'retrospective_resolved')
                      AND (COALESCE(h.occurred_at, CASE WHEN h.action = 'retrospective_resolved' THEN NULLIF(h.details->>'effective_at', '')::timestamptz END, h.created_at) AT TIME ZONE 'America/Lima')::date = (NOW() AT TIME ZONE 'America/Lima')::date
                ) AS resolved_cases_today
            FROM requests r JOIN statuses s ON s.id = r.status_id
            LEFT JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL")->fetch() ?: [];
        return array_map('intval', $row);
    }

    public function managerWeeklyTrend(): array
    {
        $rows = $this->pdo->query("WITH weeks AS (
                SELECT generate_series(
                    date_trunc('week', NOW() AT TIME ZONE 'America/Lima') - INTERVAL '3 weeks',
                    date_trunc('week', NOW() AT TIME ZONE 'America/Lima'), INTERVAL '1 week'
                ) AS week_start
            ), received AS (
                SELECT date_trunc('week', r.created_at AT TIME ZONE 'America/Lima') AS week_start, COUNT(*) AS total
                FROM requests r GROUP BY 1
            ), resolved AS (
                SELECT date_trunc('week', COALESCE(h.occurred_at, CASE WHEN h.action = 'retrospective_resolved' THEN NULLIF(h.details->>'effective_at', '')::timestamptz END, h.created_at) AT TIME ZONE 'America/Lima') AS week_start,
                    COUNT(DISTINCT h.request_id) AS total
                FROM request_history h WHERE h.action IN ('resolved', 'retrospective_resolved') GROUP BY 1
            )
            SELECT to_char(w.week_start, 'DD Mon') AS week,
                COALESCE(received.total, 0) AS received, COALESCE(resolved.total, 0) AS resolved
            FROM weeks w LEFT JOIN received USING (week_start) LEFT JOIN resolved USING (week_start)
            ORDER BY w.week_start")->fetchAll();
        return array_map(static fn (array $r): array => [
            'week' => (string) $r['week'], 'received' => (int) $r['received'], 'resolved' => (int) $r['resolved'],
        ], $rows);
    }

    public function managerFollowUp(int $limit): array
    {
        $queries = [
            'in_progress' => "SELECT r.public_code, r.title, r.updated_at AS event_at, tech.full_name AS technician_name
                FROM requests r JOIN statuses s ON s.id = r.status_id
                LEFT JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL
                LEFT JOIN users tech ON tech.id = ra.technician_id
                WHERE s.code = 'in_progress' ORDER BY r.updated_at DESC, r.id DESC LIMIT :limit",
            'updates' => "SELECT r.public_code, r.title, h.action, h.created_at AS event_at, actor.full_name AS actor_name
                FROM request_history h JOIN requests r ON r.id = h.request_id
                JOIN users actor ON actor.id = h.actor_id
                WHERE h.action NOT IN ('created', 'assigned')
                ORDER BY h.created_at DESC, h.id DESC LIMIT :limit",
            'reassigned' => "SELECT r.public_code, r.title, h.created_at AS event_at,
                    previous.full_name AS previous_name, next.full_name AS next_name
                FROM request_history h JOIN requests r ON r.id = h.request_id
                LEFT JOIN users previous ON previous.id = NULLIF(h.details->>'previous_technician_id', '')::bigint
                LEFT JOIN users next ON next.id = NULLIF(h.details->>'technician_id', '')::bigint
                WHERE h.action = 'reassigned' ORDER BY h.created_at DESC, h.id DESC LIMIT :limit",
            'resolved' => "SELECT r.public_code, r.title, h.created_at AS event_at, actor.full_name AS actor_name
                FROM request_history h JOIN requests r ON r.id = h.request_id
                JOIN users actor ON actor.id = h.actor_id WHERE h.action = 'resolved'
                ORDER BY h.created_at DESC, h.id DESC LIMIT :limit",
            'pending_validation' => "SELECT r.public_code, r.title, t.id AS task_id, t.submitted_at AS event_at,
                    intern.full_name AS intern_name, responsible.full_name AS responsible_name
                FROM request_tasks t JOIN requests r ON r.id = t.request_id
                JOIN users intern ON intern.id = t.intern_id
                JOIN users responsible ON responsible.id = t.responsible_id
                WHERE t.state = 'submitted' ORDER BY t.submitted_at ASC, t.id ASC LIMIT :limit",
        ];
        $result = [];
        foreach ($queries as $key => $sql) {
            $query = $this->pdo->prepare($sql);
            $query->bindValue('limit', $limit, PDO::PARAM_INT);
            $query->execute();
            $result[$key] = $query->fetchAll();
        }
        return $result;
    }

    public function exportFiltered(array $filters): iterable
    {
        [$where, $params] = $this->where($filters);
        $query = $this->pdo->prepare("SELECT " . self::LIST_COLUMNS . ",
            (SELECT MIN(COALESCE(h.occurred_at, CASE WHEN h.action = 'retrospective_resolved' THEN NULLIF(h.details->>'effective_at', '')::timestamptz END, h.created_at)) FROM request_history h WHERE h.request_id = r.id AND h.action IN ('resolved', 'retrospective_resolved')) AS resolved_at"
            . self::JOINS . $where . ' ORDER BY r.created_at DESC, r.id DESC');
        $query->execute($params);
        while (($row = $query->fetch()) !== false) { yield $row; }
    }

    public function exportActivity(array $filters): iterable
    {
        $eventAt = "COALESCE(h.occurred_at, CASE WHEN h.action = 'retrospective_resolved' THEN NULLIF(h.details->>'effective_at', '')::timestamptz END, h.created_at)";
        $clauses = [];
        $params = [];
        foreach (['from' => '>=', 'to' => '<'] as $key => $operator) {
            $value = is_string($filters[$key] ?? null) ? $filters[$key] : '';
            if ($value === '') { continue; }
            $clauses[] = $eventAt . ($key === 'from' ? " >= (CAST(:event_from AS DATE) AT TIME ZONE 'America/Lima')" : " < ((CAST(:event_to AS DATE) + INTERVAL '1 day') AT TIME ZONE 'America/Lima')");
            $params['event_' . $key] = $value;
        }
        foreach (['area' => 'h.area_id_snapshot', 'category' => 'h.category_id_snapshot', 'actor' => 'h.actor_id'] as $key => $column) {
            if (($filters[$key] ?? null) !== null) { $clauses[] = $column . ' = :event_' . $key; $params['event_' . $key] = $filters[$key]; }
        }
        if (($filters['status'] ?? null) !== null) {
            $status = $this->pdo->prepare('SELECT code FROM statuses WHERE id = :status');
            $status->execute(['status' => $filters['status']]);
            $code = $status->fetchColumn();
            if ($code !== false) { $clauses[] = "COALESCE(NULLIF(h.details->>'to', ''), h.status_code_snapshot) = :event_status"; $params['event_status'] = $code; }
        }
        $search = is_string($filters['search'] ?? null) ? trim($filters['search']) : '';
        if ($search !== '') { $clauses[] = '(r.public_code ILIKE :event_search OR r.title ILIKE :event_search_title)'; $params['event_search'] = '%' . $this->escapeLike($search) . '%'; $params['event_search_title'] = $params['event_search']; }
        $where = $clauses === [] ? '' : ' WHERE ' . implode(' AND ', $clauses);
        $query = $this->pdo->prepare("SELECT r.public_code, r.title, h.action, " . $eventAt . " AS event_at, h.created_at AS captured_at,
                actor.full_name AS actor_name, a.name AS area_name, c.name AS category_name,
                COALESCE(NULLIF(h.details->>'to', ''), h.status_code_snapshot) AS status_code
            FROM request_history h JOIN requests r ON r.id = h.request_id JOIN users actor ON actor.id = h.actor_id
            LEFT JOIN areas a ON a.id = h.area_id_snapshot LEFT JOIN categories c ON c.id = h.category_id_snapshot" . $where .
            ' ORDER BY ' . $eventAt . ' ASC, h.id ASC');
        $this->bind($query, $params);
        $query->execute();
        while (($row = $query->fetch()) !== false) { yield $row; }
    }

    public function filterOptions(): array
    {
        return [
            'statuses' => $this->options('SELECT id, code, name FROM statuses ORDER BY id'),
            'areas' => $this->options('SELECT id, name FROM areas WHERE is_active = TRUE ORDER BY name'),
            'categories' => $this->options('SELECT id, name FROM categories WHERE is_active = TRUE ORDER BY name'),
            'priorities' => $this->options('SELECT id, code, name FROM priorities ORDER BY sort_order'),
            'technicians' => $this->options("SELECT u.id, u.full_name AS name FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code IN ('technician', 'csi_manager') AND u.is_active = TRUE ORDER BY u.full_name"),
            'actors' => $this->options('SELECT DISTINCT u.id, u.full_name AS name FROM request_history h JOIN users u ON u.id = h.actor_id ORDER BY u.full_name'),
        ];
    }

    /** @return list<array{id:int,name:string,code?:string}> */
    private function options(string $sql): array
    {
        return array_map(static function (array $row): array {
            $option = ['id' => (int) $row['id'], 'name' => $row['name']];
            if (isset($row['code'])) { $option['code'] = $row['code']; }
            return $option;
        }, $this->pdo->query($sql)->fetchAll());
    }

    /** @param array<string,mixed> $filters @return array{string,array<string,mixed>} */
    private function where(array $filters): array
    {
        $clauses = [];
        $params = [];
        if ($filters['search'] !== '') {
            $clauses[] = '(r.public_code ILIKE :search OR r.title ILIKE :title_search OR u.full_name ILIKE :requester_search OR a.name ILIKE :area_search)';
            $params['search'] = '%' . $this->escapeLike($filters['search']) . '%';
            $params['title_search'] = $params['search'];
            $params['requester_search'] = $params['search'];
            $params['area_search'] = $params['search'];
        }
        foreach (['status' => 'r.status_id', 'area' => 'r.area_id', 'category' => 'r.category_id', 'priority' => 'r.priority_id', 'technician' => 'ra.technician_id', 'type' => 'r.request_type', 'channel' => 'r.origin_channel', 'modality' => 'r.service_mode', 'asset_code' => 'r.asset_code'] as $key => $column) {
            if (($filters[$key] ?? null) !== null) { $clauses[] = $column . ' = :' . $key; $params[$key] = $filters[$key]; }
        }
        if (($filters['assignment'] ?? null) === 'unassigned') { $clauses[] = 'ra.request_id IS NULL'; }
        if (($filters['assignment'] ?? null) === 'assigned') { $clauses[] = 'ra.request_id IS NOT NULL'; }
        if (($filters['attention'] ?? null) === 'needed') { $clauses[] = 's.is_terminal = FALSE AND (ra.request_id IS NULL OR r.request_type IS NULL OR r.category_id IS NULL OR r.priority_id IS NULL)'; }
        if (($filters['validation'] ?? null) === 'pending') { $clauses[] = "EXISTS (SELECT 1 FROM request_tasks validation_task WHERE validation_task.request_id = r.id AND validation_task.state = 'submitted')"; }
        if (($filters['alert'] ?? null) === 'missing_priority') { $clauses[] = 'r.priority_id IS NULL AND s.is_terminal = FALSE'; }
        if (($filters['alert'] ?? null) === 'missing_category') { $clauses[] = 'r.category_id IS NULL AND s.is_terminal = FALSE'; }
        if (($filters['alert'] ?? null) === 'missing_type') { $clauses[] = 'r.request_type IS NULL AND s.is_terminal = FALSE'; }
        if (($filters['alert'] ?? null) === 'stale') { $clauses[] = "ra.request_id IS NOT NULL AND s.is_terminal = FALSE AND GREATEST(r.updated_at, ra.assigned_at, COALESCE((SELECT MAX(h.created_at) FROM request_history h WHERE h.request_id = r.id), r.created_at)) < NOW() - INTERVAL '48 hours'"; }
        if (($filters['open'] ?? false) === true) { $clauses[] = 's.is_terminal = FALSE'; }
        $dateColumn = ($filters['date_basis'] ?? null) === 'effective' ? 'COALESCE(r.effective_at, r.created_at)' : 'r.created_at';
        if ($filters['from'] !== null) { $clauses[] = $dateColumn . " >= (CAST(:from_date AS DATE) AT TIME ZONE 'America/Lima')"; $params['from_date'] = $filters['from']; }
        if ($filters['to'] !== null) { $clauses[] = $dateColumn . " < ((CAST(:to_date AS DATE) + INTERVAL '1 day') AT TIME ZONE 'America/Lima')"; $params['to_date'] = $filters['to']; }
        return [$clauses === [] ? '' : ' WHERE ' . implode(' AND ', $clauses), $params];
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /** @param array<string,mixed> $params */
    private function bind(\PDOStatement $query, array $params): void
    {
        foreach ($params as $key => $value) { $query->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR); }
    }
}
