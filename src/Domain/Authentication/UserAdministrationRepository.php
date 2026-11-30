<?php

declare(strict_types=1);

namespace App\Domain\Authentication;

interface UserAdministrationRepository
{
    /** @return list<array{id:int,email:string,full_name:string,role_code:string,role_name:string,is_active:bool,area_name:?string}> */
    public function listUsers(int $limit, int $offset, string $search = '', string $role = '', string $status = '', int $areaId = 0): array;

    public function countUsers(string $search = '', string $role = '', string $status = '', int $areaId = 0): int;

    /** Returns false when the email is already in use. */
    public function createUser(string $email, string $fullName, string $passwordHash, string $roleCode, bool $active, ?int $areaId = null, ?int $createdBy = null): bool;

    /** @return 'updated'|'not_found'|'last_manager'|'has_pending_work' */
    public function updateAccess(int $actorId, int $userId, string $roleCode, bool $active, ?int $areaId = null): string;

    /** @return 'reset'|'not_found' */
    public function resetPassword(int $actorId, int $userId, string $tempPasswordHash): string;

    /** @param array<string,mixed> $details */
    public function recordAdminAudit(?int $actorId, ?int $targetUserId, string $operation, string $result, array $details = []): void;

    /** @return list<array<string,mixed>> */
    public function adminAuditLog(int $limit = 50): array;
}
