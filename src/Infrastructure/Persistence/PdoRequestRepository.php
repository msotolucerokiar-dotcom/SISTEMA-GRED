<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Support\RequestRepository;
use App\Domain\Support\DuplicateRequestSubmission;
use PDO;
use RuntimeException;
use Throwable;

final class PdoRequestRepository implements RequestRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(int $requesterId, int $areaId, string $title, string $description, array $attachments, string $idempotencyToken = '', ?string $workImpact = null): string
    {
        $this->pdo->beginTransaction();
        try {
            $actor = $this->pdo->prepare("SELECT 1 FROM users u JOIN roles role ON role.id = u.role_id
                WHERE u.id = :id AND u.is_active = TRUE
                  AND (EXISTS (SELECT 1 FROM role_permission rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = role.id AND p.code = 'request.create')
                    OR EXISTS (SELECT 1 FROM user_permissions up JOIN permissions p ON p.id = up.permission_id WHERE up.user_id = u.id AND p.code = 'request.create'))
                FOR UPDATE OF u");
            $actor->execute(['id' => $requesterId]);
            if ($actor->fetchColumn() === false) { throw new \InvalidArgumentException('La cuenta no está activa o no tiene permiso para registrar solicitudes.'); }
            $area = $this->pdo->prepare('SELECT 1 FROM areas WHERE id = :id AND is_active = TRUE FOR SHARE');
            $area->execute(['id' => $areaId]);
            if ($area->fetchColumn() === false) { throw new \InvalidArgumentException('Selecciona un área activa para esta solicitud.'); }
            $tokenHash = $idempotencyToken === '' ? null : hash('sha256', $idempotencyToken);
            if ($tokenHash !== null) {
                $existing = $this->pdo->prepare("SELECT r.public_code FROM requests r JOIN request_history h ON h.request_id = r.id
                    WHERE r.requester_id = :requester AND h.action = 'created'
                      AND h.details->>'submission_token_hash' = :token_hash ORDER BY h.id LIMIT 1");
                $existing->execute(['requester' => $requesterId, 'token_hash' => $tokenHash]);
                $existingCode = $existing->fetchColumn();
                if (is_string($existingCode)) {
                    $this->pdo->rollBack();
                    throw new DuplicateRequestSubmission($existingCode);
                }
            }
            $sequence = (int) $this->pdo->query("SELECT nextval('request_public_number_seq')")->fetchColumn();
            $year = (new \DateTimeImmutable('now', new \DateTimeZone('America/Lima')))->format('Y');
            $code = sprintf('CSI-%s-%06d', $year, $sequence);
            $statement = $this->pdo->prepare(
                "INSERT INTO requests (public_code, requester_id, registered_by, origin_channel, area_id, status_id, title, description)
                 VALUES (:code, :requester, :requester, 'web', :area, (SELECT id FROM statuses WHERE code = 'pending'), :title, :description) RETURNING id"
            );
            $statement->execute(['code' => $code, 'requester' => $requesterId, 'area' => $areaId, 'title' => $title, 'description' => $description]);
            $id = (int) $statement->fetchColumn();
            $insert = $this->pdo->prepare(
                'INSERT INTO request_attachments (request_id, uploaded_by, storage_key, original_name, mime_type, size_bytes)
                 VALUES (:request, :user, :storage_key, :name, :mime, :size)'
            );
            foreach ($attachments as $attachment) {
                $insert->execute([
                    'request' => $id, 'user' => $requesterId, 'storage_key' => $attachment['key'],
                    'name' => $attachment['name'], 'mime' => $attachment['mime'], 'size' => $attachment['size'],
                ]);
            }
            $details = array_filter([
                'submission_token_hash' => $tokenHash,
                'work_impact' => $workImpact,
            ], static fn (mixed $value): bool => $value !== null);
            $history = $this->pdo->prepare("INSERT INTO request_history (request_id, actor_id, action, details)
                VALUES (:request, :actor, 'created', CAST(:details AS JSONB))");
            $history->execute(['request' => $id, 'actor' => $requesterId, 'details' => json_encode($details, JSON_THROW_ON_ERROR)]);
            $this->pdo->commit();
            return $code;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    /** @param array{type?:?string,category_id?:?int,priority_id?:?int,technician_id?:?int,initial_note?:?string} $options */
    public function createForOther(int $requesterId, int $actorId, int $areaId, string $title, string $description, string $channel, ?string $assetCode, array $options = []): string
    {
        $this->pdo->beginTransaction();
        try {
            if (!$this->actorCan($actorId, 'request.register_for_other')) {
                throw new \InvalidArgumentException('No tienes permiso para registrar solicitudes para otra persona.');
            }
            $worker = $this->pdo->prepare("SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id AND u.is_active = TRUE AND r.code = 'worker' FOR SHARE OF u");
            $worker->execute(['id' => $requesterId]);
            if ($worker->fetchColumn() === false) { throw new \InvalidArgumentException('Solicitante no disponible.'); }
            $type = $options['type'] ?? null;
            $categoryId = $options['category_id'] ?? null;
            $priorityId = $options['priority_id'] ?? null;
            $technicianId = $options['technician_id'] ?? null;
            $initialNote = isset($options['initial_note']) && trim((string) $options['initial_note']) !== '' ? trim((string) $options['initial_note']) : null;
            $assignToActor = ($options['assign_to_actor'] ?? false) === true;
            if ($assignToActor && $technicianId !== null) { throw new \InvalidArgumentException('Elige asignación directa o autoasignación, no ambas.'); }

            if ($categoryId !== null) {
                $cat = $this->pdo->prepare('SELECT 1 FROM categories WHERE id = :id AND is_active = TRUE');
                $cat->execute(['id' => $categoryId]);
                if ($cat->fetchColumn() === false) { throw new \InvalidArgumentException('Categoría no disponible.'); }
            }
            if ($priorityId !== null) {
                $pri = $this->pdo->prepare('SELECT 1 FROM priorities WHERE id = :id');
                $pri->execute(['id' => $priorityId]);
                if ($pri->fetchColumn() === false) { throw new \InvalidArgumentException('Prioridad no disponible.'); }
            }
            if ($technicianId !== null) {
                  if (!$this->actorCan($actorId, 'request.assign')) { throw new \InvalidArgumentException('No tienes permiso para asignar este caso.'); }
                  $tech = $this->pdo->prepare("SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id AND u.is_active = TRUE AND u.is_available = TRUE AND r.code IN ('technician', 'csi_manager') FOR SHARE OF u");
                $tech->execute(['id' => $technicianId]);
                if ($tech->fetchColumn() === false) { throw new \InvalidArgumentException('Responsable no disponible.'); }
            }
            if ($assignToActor) {
                  if (!$this->actorCan($actorId, 'request.self_assign_registered')) { throw new \InvalidArgumentException('No tienes permiso para autoasignarte este registro.'); }
                  $actor = $this->pdo->prepare("SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id AND u.is_active = TRUE AND u.is_available = TRUE AND r.code = 'technician' FOR SHARE OF u");
                $actor->execute(['id' => $actorId]);
                if ($actor->fetchColumn() === false) { throw new \InvalidArgumentException('Solo un técnico CSI activo puede autoasignarse la solicitud.'); }
            }

            $sequence = (int) $this->pdo->query("SELECT nextval('request_public_number_seq')")->fetchColumn();
            $code = sprintf('CSI-%s-%06d', (new \DateTimeImmutable('now', new \DateTimeZone('America/Lima')))->format('Y'), $sequence);
            $insert = $this->pdo->prepare("INSERT INTO requests (public_code, requester_id, registered_by, origin_channel, area_id, status_id, category_id, priority_id, request_type, title, description, asset_code)
                VALUES (:code, :requester, :actor, :channel, :area, (SELECT id FROM statuses WHERE code = 'pending'), :category, :priority, :type, :title, :description, :asset) RETURNING id");
            $insert->execute([
                'code' => $code, 'requester' => $requesterId, 'actor' => $actorId, 'channel' => $channel,
                'area' => $areaId, 'category' => $categoryId, 'priority' => $priorityId, 'type' => $type,
                'title' => $title, 'description' => $description, 'asset' => $assetCode,
            ]);
            $requestId = (int) $insert->fetchColumn();
            $history = $this->pdo->prepare('INSERT INTO request_history (request_id, actor_id, action, details) VALUES (:request, :actor, :action, CAST(:details AS JSONB)) RETURNING id');
            $history->execute([
                'request' => $requestId, 'actor' => $actorId, 'action' => 'created',
                'details' => json_encode(['requester_id' => $requesterId, 'origin_channel' => $channel], JSON_THROW_ON_ERROR),
            ]);
            if ($type !== null || $categoryId !== null || $priorityId !== null) {
                $history->execute([
                    'request' => $requestId, 'actor' => $actorId, 'action' => 'classified',
                    'details' => json_encode(array_filter(['request_type' => $type, 'category_id' => $categoryId, 'priority_id' => $priorityId], static fn (mixed $v): bool => $v !== null), JSON_THROW_ON_ERROR),
                ]);
            }
            if ($technicianId !== null) {
                $this->pdo->prepare('INSERT INTO request_assignments (request_id, technician_id, assigned_by) VALUES (:request, :technician, :actor)')
                    ->execute(['request' => $requestId, 'technician' => $technicianId, 'actor' => $actorId]);
                $history->execute([
                    'request' => $requestId, 'actor' => $actorId, 'action' => 'assigned',
                    'details' => json_encode(['technician_id' => $technicianId, 'previous_technician_id' => null], JSON_THROW_ON_ERROR),
                ]);
            }
            if ($assignToActor) {
                $this->pdo->prepare('INSERT INTO request_assignments (request_id, technician_id, assigned_by) VALUES (:request, :technician, :actor)')
                    ->execute(['request' => $requestId, 'technician' => $actorId, 'actor' => $actorId]);
                $history->execute([
                    'request' => $requestId, 'actor' => $actorId, 'action' => 'assigned',
                    'details' => json_encode(['technician_id' => $actorId, 'previous_technician_id' => null, 'self_assigned' => true], JSON_THROW_ON_ERROR),
                ]);
            }
            if ($initialNote !== null) {
                $history->execute([
                    'request' => $requestId, 'actor' => $actorId, 'action' => 'internal_note',
                    'details' => json_encode(['observation' => $initialNote, 'visibility' => 'internal'], JSON_THROW_ON_ERROR),
                ]);
            }
            $this->pdo->prepare('UPDATE requests SET updated_at = NOW() WHERE id = :id')->execute(['id' => $requestId]);
            $this->pdo->commit();
            return $code;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    private function actorCan(int $actorId, string $permission): bool
    {
        $query = $this->pdo->prepare("SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id
            WHERE u.id = :actor AND u.is_active = TRUE
              AND ((EXISTS (SELECT 1 FROM role_permission rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = r.id AND p.code = :manager_permission)
                    AND r.code = 'csi_manager')
                OR (EXISTS (SELECT 1 FROM user_permissions up JOIN permissions p ON p.id = up.permission_id WHERE up.user_id = u.id AND p.code = :technician_permission)
                    AND r.code = 'technician'))
            FOR SHARE OF u");
        $query->execute(['actor' => $actorId, 'manager_permission' => $permission, 'technician_permission' => $permission]);
        return $query->fetchColumn() !== false;
    }

    public function hasPotentialDuplicate(int $requesterId, string $title): bool
    {
        $query = $this->pdo->prepare("SELECT 1 FROM requests WHERE requester_id = :requester AND LOWER(TRIM(title)) = LOWER(TRIM(:title)) AND created_at >= NOW() - INTERVAL '7 days' LIMIT 1");
        $query->execute(['requester' => $requesterId, 'title' => $title]);
        return $query->fetchColumn() !== false;
    }

    /** @param array{type?:?string,category_id?:?int,priority_id?:?int} $options */
    public function createRetrospective(int $requesterId, int $actorId, int $areaId, string $title, string $description, string $channel, ?string $assetCode, string $solution, string $mode, ?string $effectiveAt, array $options = []): string
    {
        $this->pdo->beginTransaction();
        try {
            $worker = $this->pdo->prepare("SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id AND u.is_active = TRUE AND r.code = 'worker' FOR SHARE OF u");
            $worker->execute(['id' => $requesterId]);
            if ($worker->fetchColumn() === false) { throw new \InvalidArgumentException('Solicitante no disponible.'); }
            $type = $options['type'] ?? null;
            $categoryId = $options['category_id'] ?? null;
            $priorityId = $options['priority_id'] ?? null;
            $sequence = (int) $this->pdo->query("SELECT nextval('request_public_number_seq')")->fetchColumn();
            $code = sprintf('CSI-%s-%06d', (new \DateTimeImmutable('now', new \DateTimeZone('America/Lima')))->format('Y'), $sequence);
            $insert = $this->pdo->prepare("INSERT INTO requests (public_code, requester_id, registered_by, origin_channel, area_id, status_id, category_id, priority_id, request_type, title, description, asset_code, service_mode, effective_at)
                VALUES (:code, :requester, :actor, :channel, :area, (SELECT id FROM statuses WHERE code = 'resolved'), :category, :priority, :type, :title, :description, :asset, :mode, :effective_at) RETURNING id");
            $insert->execute([
                'code' => $code, 'requester' => $requesterId, 'actor' => $actorId, 'channel' => $channel,
                'area' => $areaId, 'category' => $categoryId, 'priority' => $priorityId, 'type' => $type,
                'title' => $title, 'description' => $description, 'asset' => $assetCode,
                'mode' => $mode, 'effective_at' => $effectiveAt,
            ]);
            $requestId = (int) $insert->fetchColumn();
            $this->pdo->prepare('INSERT INTO request_assignments (request_id, technician_id, assigned_by) VALUES (:request, :technician, :actor)')
                ->execute(['request' => $requestId, 'technician' => $actorId, 'actor' => $actorId]);
            $this->pdo->prepare('INSERT INTO request_solutions (request_id, author_id, solution) VALUES (:request, :author, :solution)')
                ->execute(['request' => $requestId, 'author' => $actorId, 'solution' => $solution]);
            $details = [
                'requester_id' => $requesterId,
                'origin_channel' => $channel,
                'mode' => $mode,
                'observation' => $solution,
                'retrospective' => true,
            ];
            if ($effectiveAt !== null) {
                $details['effective_at'] = $effectiveAt;
            }
            $this->pdo->prepare("INSERT INTO request_history (request_id, actor_id, action, details) VALUES (:request, :actor, 'retrospective_resolved', CAST(:details AS JSONB))")
                ->execute(['request' => $requestId, 'actor' => $actorId, 'details' => json_encode($details, JSON_THROW_ON_ERROR)]);
            $this->pdo->commit();
            return $code;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function activeWorkers(): array
    {
        $rows = $this->pdo->query("SELECT u.id, u.full_name AS name, u.area_id FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = 'worker' AND u.is_active = TRUE ORDER BY u.full_name, u.id")->fetchAll();
        return array_map(static fn (array $row): array => ['id' => (int) $row['id'], 'name' => $row['name'], 'area_id' => $row['area_id'] === null ? null : (int) $row['area_id']], $rows);
    }

    public function listOwn(int $requesterId, int $limit, int $offset, array $filters = []): array
    {
        [$where, $params] = $this->ownWhere($requesterId, $filters);
        $statement = $this->pdo->prepare(
            'SELECT r.public_code, r.title, r.created_at, s.name AS status_name, s.code AS status_code, a.name AS area_name
             FROM requests r JOIN statuses s ON s.id = r.status_id JOIN areas a ON a.id = r.area_id
             WHERE ' . $where . ' ORDER BY r.created_at DESC, r.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) { $statement->bindValue($name, $value); }
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countOwn(int $requesterId, array $filters = []): int
    {
        [$where, $params] = $this->ownWhere($requesterId, $filters);
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM requests r JOIN statuses s ON s.id = r.status_id WHERE ' . $where);
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }

    /** @param array{search?:string,status?:string} $filters @return array{string,array<string,int|string>} */
    private function ownWhere(int $requesterId, array $filters): array
    {
        $where = 'r.requester_id = :user';
        $params = ['user' => $requesterId];
        $search = is_string($filters['search'] ?? null) ? trim($filters['search']) : '';
        if ($search !== '') {
            $where .= ' AND (r.public_code ILIKE :code_search OR r.title ILIKE :title_search OR r.description ILIKE :description_search)';
            $pattern = '%' . $search . '%';
            $params += ['code_search' => $pattern, 'title_search' => $pattern, 'description_search' => $pattern];
        }
        $status = is_string($filters['status'] ?? null) ? $filters['status'] : '';
        if ($status === 'active') { $where .= " AND s.code IN ('pending', 'in_progress', 'waiting')"; }
        elseif (in_array($status, ['resolved', 'closed', 'cancelled'], true)) { $where .= ' AND s.code = :status_filter'; $params['status_filter'] = $status; }
        return [$where, $params];
    }

    public function countOwnByStatus(int $requesterId): array
    {
        $statement = $this->pdo->prepare('SELECT s.code, COUNT(*) AS total FROM requests r JOIN statuses s ON s.id = r.status_id WHERE r.requester_id = :user GROUP BY s.code ORDER BY s.code');
        $statement->execute(['user' => $requesterId]);
        $counts = [];
        foreach ($statement->fetchAll() as $row) {
            $counts[$row['code']] = (int) $row['total'];
        }
        return $counts;
    }

    public function findOwn(string $code, int $requesterId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT r.public_code, r.title, r.description, r.created_at, r.updated_at, s.name AS status_name,
                    s.code AS status_code, a.name AS area_name, ra.id AS assignment_id
             FROM requests r JOIN statuses s ON s.id = r.status_id JOIN areas a ON a.id = r.area_id
             LEFT JOIN request_assignments ra ON ra.request_id = r.id AND ra.ended_at IS NULL
             WHERE r.public_code = :code AND r.requester_id = :user'
        );
        $statement->execute(['code' => $code, 'user' => $requesterId]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function attachmentsForOwn(string $code, int $requesterId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT ra.id, ra.original_name, ra.mime_type, ra.size_bytes
             FROM request_attachments ra JOIN requests r ON r.id = ra.request_id
             WHERE r.public_code = :code AND r.requester_id = :user ORDER BY ra.id'
        );
        $statement->execute(['code' => $code, 'user' => $requesterId]);
        return $statement->fetchAll();
    }

    public function attachmentForOwn(int $attachmentId, int $requesterId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT ra.storage_key, ra.original_name, ra.mime_type, ra.size_bytes
             FROM request_attachments ra JOIN requests r ON r.id = ra.request_id
             WHERE ra.id = :id AND r.requester_id = :user'
        );
        $statement->execute(['id' => $attachmentId, 'user' => $requesterId]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function activeAreas(): array
    {
        $rows = $this->pdo->query('SELECT id, name FROM areas WHERE is_active = TRUE ORDER BY name')->fetchAll();
        return array_map(static fn (array $row): array => ['id' => (int) $row['id'], 'name' => $row['name']], $rows);
    }

    public function activeAreaForUser(int $userId): ?int
    {
        $query = $this->pdo->prepare('SELECT a.id FROM users u JOIN areas a ON a.id = u.area_id WHERE u.id = :user AND u.is_active = TRUE AND a.is_active = TRUE');
        $query->execute(['user' => $userId]);
        $areaId = $query->fetchColumn();
        return $areaId === false ? null : (int) $areaId;
    }
}
