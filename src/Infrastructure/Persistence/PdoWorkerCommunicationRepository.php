<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Support\WorkerCommunicationRepository;
use PDO;
use Throwable;

final class PdoWorkerCommunicationRepository implements WorkerCommunicationRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function recordOwn(string $code, int $workerId, string $type, ?string $observation): bool
    {
        $this->pdo->beginTransaction();
        try {
            $request = $this->pdo->prepare("SELECT r.id, r.requester_id, s.code AS status_code,
                    CASE WHEN EXISTS (SELECT 1 FROM request_solutions sol WHERE sol.request_id = r.id) THEN 1 ELSE 0 END AS has_solution
                FROM requests r JOIN statuses s ON s.id = r.status_id
                WHERE r.public_code = :code FOR UPDATE OF r");
            $request->execute(['code' => $code]);
            $case = $request->fetch();
            if ($case === false || (int) $case['requester_id'] !== $workerId || !$this->activeWorkerCanView($workerId)) {
                throw new \InvalidArgumentException('No se encontró una solicitud propia disponible.');
            }

            $status = (string) $case['status_code'];
            $allowed = match ($type) {
                'urgent_follow_up', 'cancel_request' => in_array($status, ['pending', 'in_progress', 'waiting'], true),
                'problem_persists' => in_array($status, ['resolved', 'closed'], true) && (int) $case['has_solution'] === 1,
                default => false,
            };
            if (!$allowed) { throw new \InvalidArgumentException('Esta opción no está disponible para el estado actual de la solicitud.'); }

            $pending = $this->pdo->prepare("SELECT 1 FROM request_history c
                WHERE c.request_id = :request_outer AND c.action = 'worker_communication'
                  AND c.details->>'communication_type' = :type
                  AND NOT EXISTS (SELECT 1 FROM request_history review
                    WHERE review.request_id = c.request_id AND review.action = 'worker_communication_reviewed'
                      AND review.details->>'communication_id' = c.id::text)
                LIMIT 1");
            $pending->execute(['request_outer' => (int) $case['id'], 'type' => $type]);
            if ($pending->fetchColumn() !== false) {
                $this->pdo->commit();
                return false;
            }

            $insert = $this->pdo->prepare("INSERT INTO request_history (request_id, actor_id, action, details)
                VALUES (:request, :actor, 'worker_communication', CAST(:details AS JSONB)) RETURNING id");
            $insert->execute([
                'request' => (int) $case['id'],
                'actor' => $workerId,
                'details' => json_encode([
                    'communication_type' => $type,
                    'observation' => $observation,
                    'visibility' => 'public',
                ], JSON_THROW_ON_ERROR),
            ]);
            $historyId = (int) $insert->fetchColumn();
            $this->notifyCsi($historyId, $workerId, $code, $type, (int) $case['id']);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function review(string $code, int $communicationId, int $managerId, string $observation): bool
    {
        $this->pdo->beginTransaction();
        try {
            $request = $this->pdo->prepare('SELECT id FROM requests WHERE public_code = :code FOR UPDATE');
            $request->execute(['code' => $code]);
            $requestId = $request->fetchColumn();
            if ($requestId === false || !$this->activeManagerCanReview($managerId)) {
                throw new \InvalidArgumentException('No tienes permiso para revisar esta comunicación.');
            }

            $communication = $this->pdo->prepare("SELECT 1 FROM request_history
                WHERE id = :communication AND request_id = :request AND action = 'worker_communication'");
            $communication->execute(['communication' => $communicationId, 'request' => (int) $requestId]);
            if ($communication->fetchColumn() === false) {
                $this->pdo->commit();
                return false;
            }
            $alreadyReviewed = $this->pdo->prepare("SELECT 1 FROM request_history
                WHERE request_id = :request AND action = 'worker_communication_reviewed'
                  AND details->>'communication_id' = :communication LIMIT 1");
            $alreadyReviewed->execute(['request' => (int) $requestId, 'communication' => (string) $communicationId]);
            if ($alreadyReviewed->fetchColumn() !== false) {
                $this->pdo->commit();
                return false;
            }

            $insert = $this->pdo->prepare("INSERT INTO request_history (request_id, actor_id, action, details)
                VALUES (:request, :actor, 'worker_communication_reviewed', CAST(:details AS JSONB)) RETURNING id");
            $insert->execute([
                'request' => (int) $requestId,
                'actor' => $managerId,
                'details' => json_encode([
                    'communication_id' => $communicationId,
                    'observation' => $observation,
                    'visibility' => 'public',
                ], JSON_THROW_ON_ERROR),
            ]);
            $historyId = (int) $insert->fetchColumn();
            $this->notifyWorker($historyId, $managerId, (int) $requestId, $code);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function forManager(string $code): array
    {
        return $this->listForCase($code, null, null);
    }

    public function pendingForManager(int $managerId, int $limit = 5): array
    {
        if (!$this->activeManagerCanReview($managerId)) {
            throw new \InvalidArgumentException('No tienes permiso para revisar comunicaciones de trabajadores.');
        }
        $limit = max(1, min($limit, 20));
        $count = $this->pdo->prepare("SELECT count(*) FROM request_history communication
            WHERE communication.action = 'worker_communication'
              AND NOT EXISTS (SELECT 1 FROM request_history review
                WHERE review.request_id = communication.request_id
                  AND review.action = 'worker_communication_reviewed'
                  AND review.details->>'communication_id' = communication.id::text)");
        $count->execute();
        $total = (int) $count->fetchColumn();

        $query = $this->pdo->prepare("SELECT communication.id, communication.details->>'communication_type' AS type,
                communication.details->>'observation' AS observation, communication.created_at,
                r.public_code, r.title, a.name AS area_name, requester.full_name AS requester_name,
                technician.full_name AS technician_name
            FROM request_history communication
            JOIN requests r ON r.id = communication.request_id
            JOIN areas a ON a.id = r.area_id
            JOIN users requester ON requester.id = r.requester_id
            LEFT JOIN request_assignments assignment ON assignment.request_id = r.id AND assignment.ended_at IS NULL
            LEFT JOIN users technician ON technician.id = assignment.technician_id
            WHERE communication.action = 'worker_communication'
              AND NOT EXISTS (SELECT 1 FROM request_history review
                WHERE review.request_id = communication.request_id
                  AND review.action = 'worker_communication_reviewed'
                  AND review.details->>'communication_id' = communication.id::text)
            ORDER BY communication.created_at ASC, communication.id ASC
            LIMIT :limit");
        $query->bindValue('limit', $limit, PDO::PARAM_INT);
        $query->execute();
        $items = array_map(static function (array $row): array {
            $row['id'] = (int) $row['id'];
            return $row;
        }, $query->fetchAll());

        return ['items' => $items, 'total' => $total];
    }

    public function forWorker(string $code, int $workerId): array
    {
        return $this->listForCase($code, 'worker', $workerId);
    }

    public function forTechnician(string $code, int $technicianId): array
    {
        return $this->listForCase($code, 'technician', $technicianId);
    }

    /** @return list<array<string,mixed>> */
    private function listForCase(string $code, ?string $scope, ?int $userId): array
    {
        $scopeSql = match ($scope) {
            'worker' => ' AND r.requester_id = :user_id',
            'technician' => ' AND EXISTS (SELECT 1 FROM request_assignments ra WHERE ra.request_id = r.id AND ra.technician_id = :user_id AND ra.ended_at IS NULL)',
            default => '',
        };
        $query = $this->pdo->prepare("SELECT communication.id, communication.actor_id, actor.full_name AS actor_name,
                communication.details->>'communication_type' AS type,
                communication.details->>'observation' AS observation, communication.created_at,
                review.id AS review_id, review.created_at AS reviewed_at, reviewer.full_name AS reviewer_name,
                review.details->>'observation' AS review_observation
            FROM request_history communication
            JOIN requests r ON r.id = communication.request_id
            JOIN users actor ON actor.id = communication.actor_id
            LEFT JOIN LATERAL (
                SELECT h.id, h.actor_id, h.created_at, h.details
                FROM request_history h
                WHERE h.request_id = communication.request_id
                  AND h.action = 'worker_communication_reviewed'
                  AND h.details->>'communication_id' = communication.id::text
                ORDER BY h.id DESC LIMIT 1
            ) review ON TRUE
            LEFT JOIN users reviewer ON reviewer.id = review.actor_id
            WHERE r.public_code = :code AND communication.action = 'worker_communication'" . $scopeSql . '
            ORDER BY (review.id IS NULL) DESC, communication.created_at DESC, communication.id DESC');
        $params = ['code' => $code];
        if ($userId !== null) { $params['user_id'] = $userId; }
        $query->execute($params);
        return array_map(static function (array $row): array {
            $row['id'] = (int) $row['id'];
            $row['pending'] = $row['review_id'] === null;
            return $row;
        }, $query->fetchAll());
    }

    private function activeWorkerCanView(int $workerId): bool
    {
        $query = $this->pdo->prepare("SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id
            WHERE u.id = :id AND u.is_active = TRUE AND r.code = 'worker'
              AND EXISTS (SELECT 1 FROM role_permission rp JOIN permissions p ON p.id = rp.permission_id
                WHERE rp.role_id = r.id AND p.code = 'request.view_own') FOR SHARE OF u");
        $query->execute(['id' => $workerId]);
        return $query->fetchColumn() !== false;
    }

    private function activeManagerCanReview(int $managerId): bool
    {
        $query = $this->pdo->prepare("SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id
            WHERE u.id = :id AND u.is_active = TRUE AND r.code = 'csi_manager'
              AND EXISTS (SELECT 1 FROM role_permission rp JOIN permissions p ON p.id = rp.permission_id
                WHERE rp.role_id = r.id AND p.code = 'request.view_all') FOR SHARE OF u");
        $query->execute(['id' => $managerId]);
        return $query->fetchColumn() !== false;
    }

    private function notifyCsi(int $historyId, int $actorId, string $code, string $type, int $requestId): void
    {
        $labels = [
            'urgent_follow_up' => 'El trabajador pide atención urgente',
            'problem_persists' => 'El trabajador informa que el problema continúa',
            'cancel_request' => 'El trabajador ya no necesita asistencia',
        ];
        $message = $labels[$type] . ' en la solicitud ' . $code . '.';
        $managers = $this->pdo->prepare("INSERT INTO notifications (recipient_id, history_id, title, message, target_url)
            SELECT u.id, :history, 'Mensaje de trabajador', :message, :target
            FROM users u JOIN roles r ON r.id = u.role_id
            WHERE r.code = 'csi_manager' AND u.is_active = TRUE AND u.id <> :actor
            ON CONFLICT (recipient_id, history_id) DO NOTHING");
        $managers->execute(['history' => $historyId, 'message' => $message, 'target' => '/csi/requests/' . rawurlencode($code) . '#comunicaciones-trabajador', 'actor' => $actorId]);

        $technician = $this->pdo->prepare("INSERT INTO notifications (recipient_id, history_id, title, message, target_url)
            SELECT u.id, :history, 'Mensaje de trabajador', :message,
                CASE WHEN r.code = 'csi_manager' THEN :manager_target ELSE :technician_target END
            FROM request_assignments ra JOIN users u ON u.id = ra.technician_id
            JOIN roles r ON r.id = u.role_id
            WHERE ra.request_id = :request AND ra.ended_at IS NULL AND u.is_active = TRUE
              AND r.code IN ('technician', 'csi_manager') AND u.id <> :actor
            ON CONFLICT (recipient_id, history_id) DO NOTHING");
        $technician->execute([
            'history' => $historyId,
            'message' => $message,
            'manager_target' => '/csi/requests/' . rawurlencode($code) . '#comunicaciones-trabajador',
            'technician_target' => '/technician/requests/' . rawurlencode($code) . '#comunicaciones-trabajador',
            'request' => $requestId,
            'actor' => $actorId,
        ]);
    }

    private function notifyWorker(int $historyId, int $managerId, int $requestId, string $code): void
    {
        $notify = $this->pdo->prepare("INSERT INTO notifications (recipient_id, history_id, title, message, target_url)
            SELECT r.requester_id, :history, 'Seguimiento revisado', 'El CSI registró una revisión de tu comunicación.', :target
            FROM requests r JOIN users u ON u.id = r.requester_id
            WHERE r.id = :request AND u.is_active = TRUE AND u.id <> :actor
            ON CONFLICT (recipient_id, history_id) DO NOTHING");
        $notify->execute(['history' => $historyId, 'target' => '/requests/' . rawurlencode($code) . '#comunicaciones', 'request' => $requestId, 'actor' => $managerId]);
    }
}
