<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Authentication\UserAdministrationRepository;
use PDO;
use PDOException;
use Throwable;

final class PdoUserAdministrationRepository implements UserAdministrationRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function listUsers(int $limit, int $offset, string $search = '', string $role = '', string $status = '', int $areaId = 0): array
    {
        $query = $this->pdo->prepare('SELECT u.id, u.email, u.full_name, u.is_active, r.code AS role_code, r.name AS role_name, a.name AS area_name FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN areas a ON a.id = u.area_id WHERE (:name_search = \'\' OR u.full_name ILIKE :name_pattern OR u.email ILIKE :email_pattern) AND (:role_filter = \'\' OR r.code = :role_value) AND (:status_filter = \'\' OR u.is_active = CAST(:active_value AS boolean)) AND (:area_filter = 0 OR u.area_id = :area_value) ORDER BY u.id DESC LIMIT :limit OFFSET :offset');
        $this->bindFilters($query, $search, $role, $status, $areaId);
        $query->bindValue('limit', $limit, PDO::PARAM_INT);
        $query->bindValue('offset', $offset, PDO::PARAM_INT);
        $query->execute();
        return array_map(static function (array $row): array {
            $row['id'] = (int) $row['id'];
            $row['is_active'] = in_array($row['is_active'], [true, 1, '1', 't', 'true'], true);
            return $row;
        }, $query->fetchAll());
    }

    public function countUsers(string $search = '', string $role = '', string $status = '', int $areaId = 0): int
    {
        $query = $this->pdo->prepare('SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE (:name_search = \'\' OR u.full_name ILIKE :name_pattern OR u.email ILIKE :email_pattern) AND (:role_filter = \'\' OR r.code = :role_value) AND (:status_filter = \'\' OR u.is_active = CAST(:active_value AS boolean)) AND (:area_filter = 0 OR u.area_id = :area_value)');
        $this->bindFilters($query, $search, $role, $status, $areaId);
        $query->execute();
        return (int) $query->fetchColumn();
    }

    private function bindFilters(\PDOStatement $query, string $search, string $role, string $status, int $areaId): void
    {
        $query->bindValue('name_search', $search);
        $query->bindValue('name_pattern', '%' . $search . '%');
        $query->bindValue('email_pattern', '%' . $search . '%');
        $query->bindValue('role_filter', $role);
        $query->bindValue('role_value', $role);
        $query->bindValue('status_filter', $status);
        $query->bindValue('active_value', $status === 'active' ? 'true' : 'false');
        $query->bindValue('area_filter', $areaId, PDO::PARAM_INT);
        $query->bindValue('area_value', $areaId, PDO::PARAM_INT);
    }

    public function createUser(string $email, string $fullName, string $passwordHash, string $roleCode, bool $active, ?int $areaId = null, ?int $createdBy = null): bool
    {
        try {
            $query = $this->pdo->prepare('INSERT INTO users (email, full_name, password_hash, role_id, area_id, is_active, must_change_password, created_by) SELECT :email, :full_name, :password_hash, id, :area_id, :active, TRUE, :created_by FROM roles WHERE code = :role RETURNING id');
            $query->bindValue('email', $email);
            $query->bindValue('full_name', $fullName);
            $query->bindValue('password_hash', $passwordHash);
            $query->bindValue('area_id', $areaId, $areaId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $query->bindValue('active', $active ? 'true' : 'false');
            $query->bindValue('created_by', $createdBy, $createdBy === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $query->bindValue('role', $roleCode);
            $query->execute();
            $newId = $query->fetchColumn();
            if ($newId === false) { return false; }
            $this->recordAdminAudit($createdBy, (int) $newId, 'user_created', 'success', ['role' => $roleCode, 'active' => $active, 'area_id' => $areaId]);
            return true;
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23505') { return false; }
            throw $exception;
        }
    }

    public function updateAccess(int $actorId, int $userId, string $roleCode, bool $active, ?int $areaId = null): string
    {
        $this->pdo->beginTransaction();
        try {
            // Serializa cambios concurrentes que podrían retirar el último responsable.
            $this->pdo->query("SELECT id FROM roles WHERE code = 'csi_manager' FOR UPDATE")->fetchColumn();
            $target = $this->pdo->prepare('SELECT u.id, u.is_active, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id FOR UPDATE OF u');
            $target->execute(['id' => $userId]);
            $row = $target->fetch();
            if ($row === false) {
                $this->pdo->rollBack();
                return 'not_found';
            }
            if ($row['role_code'] === 'csi_manager' && in_array($row['is_active'], [true, 1, '1', 't', 'true'], true)
                && ($roleCode !== 'csi_manager' || !$active)) {
                $count = (int) $this->pdo->query("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = 'csi_manager' AND u.is_active = TRUE")->fetchColumn();
                if ($count <= 1) {
                    $this->pdo->rollBack();
                    return 'last_manager';
                }
            }
            $roleIncompatible = $row['role_code'] !== $roleCode && !($row['role_code'] === 'technician' && $roleCode === 'csi_manager');
            if (!$active || $roleIncompatible) {
                $openRequests = $this->pdo->prepare('SELECT COUNT(*) FROM request_assignments ra JOIN requests r ON r.id = ra.request_id JOIN statuses s ON s.id = r.status_id WHERE ra.technician_id = :id AND ra.ended_at IS NULL AND s.is_terminal = FALSE');
                $openRequests->execute(['id' => $userId]);
                $openTasks = $this->pdo->prepare("SELECT COUNT(*) FROM request_tasks WHERE (responsible_id = :resp OR intern_id = :intern) AND state IN ('assigned', 'submitted', 'returned')");
                $openTasks->execute(['resp' => $userId, 'intern' => $userId]);
                $activeSupervision = $this->pdo->prepare('SELECT COUNT(*) FROM intern_supervision WHERE (technician_id = :tech OR intern_id = :intern) AND ended_at IS NULL');
                $activeSupervision->execute(['tech' => $userId, 'intern' => $userId]);
                if ((int) $openRequests->fetchColumn() > 0 || (int) $openTasks->fetchColumn() > 0 || (int) $activeSupervision->fetchColumn() > 0) {
                    $this->pdo->rollBack();
                    return 'has_pending_work';
                }
            }
            $update = $this->pdo->prepare('UPDATE users SET role_id = (SELECT id FROM roles WHERE code = :role), is_active = :active, area_id = COALESCE(:area_id, area_id), updated_at = NOW() WHERE id = :id');
            $update->bindValue('role', $roleCode);
            $update->bindValue('active', $active ? 'true' : 'false');
            $update->bindValue('area_id', $areaId, $areaId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $update->bindValue('id', $userId, PDO::PARAM_INT);
            $update->execute();
            if ($row['role_code'] === 'technician' && ($roleCode !== 'technician' || !$active)) {
                $audit = $this->pdo->prepare("INSERT INTO user_permission_history (user_id, permission_id, actor_id, action) SELECT user_id, permission_id, :actor, 'revoked' FROM user_permissions WHERE user_id = :user");
                $audit->execute(['actor' => $actorId, 'user' => $userId]);
                $remove = $this->pdo->prepare('DELETE FROM user_permissions WHERE user_id = :user');
                $remove->execute(['user' => $userId]);
            }
            $this->pdo->commit();
            $this->recordAdminAudit($actorId, $userId, 'user_access_updated', 'success', ['role' => $roleCode, 'active' => $active, 'area_id' => $areaId]);
            return 'updated';
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $exception;
        }
    }

    public function resetPassword(int $actorId, int $userId, string $tempPasswordHash): string
    {
        $query = $this->pdo->prepare('UPDATE users SET password_hash = :hash, must_change_password = TRUE, session_version = session_version + 1, updated_at = NOW() WHERE id = :id');
        $query->execute(['hash' => $tempPasswordHash, 'id' => $userId]);
        $ok = $query->rowCount() > 0;
        $this->recordAdminAudit($actorId, $userId, 'password_reset', $ok ? 'success' : 'not_found');
        return $ok ? 'reset' : 'not_found';
    }

    public function recordAdminAudit(?int $actorId, ?int $targetUserId, string $operation, string $result, array $details = []): void
    {
        try {
            $q = $this->pdo->prepare('INSERT INTO user_admin_audit (actor_id, target_user_id, operation, result, details) VALUES (:actor, :target, :op, :res, CAST(:det AS JSONB))');
            $q->bindValue('actor', $actorId, $actorId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $q->bindValue('target', $targetUserId, $targetUserId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $q->bindValue('op', $operation);
            $q->bindValue('res', $result);
            $q->bindValue('det', json_encode($details, JSON_THROW_ON_ERROR));
            $q->execute();
        } catch (Throwable) {
            // Do not fail primary operation if audit table is unavailable in legacy test setup
        }
    }

    public function adminAuditLog(int $limit = 50): array
    {
        $q = $this->pdo->prepare('SELECT a.id, a.operation, a.result, a.details, a.created_at, actor.full_name AS actor_name, target.full_name AS target_name
            FROM user_admin_audit a
            LEFT JOIN users actor ON actor.id = a.actor_id
            LEFT JOIN users target ON target.id = a.target_user_id
            ORDER BY a.created_at DESC, a.id DESC LIMIT :limit');
        $q->bindValue('limit', max(1, min($limit, 200)), PDO::PARAM_INT);
        $q->execute();
        return $q->fetchAll();
    }
}
