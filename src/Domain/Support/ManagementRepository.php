<?php

declare(strict_types=1);

namespace App\Domain\Support;

interface ManagementRepository
{
    /** @return list<array<string,mixed>> */
    public function listAll(int $limit, int $offset): array;
    public function countAll(): int;
    /** @return array<string,mixed>|null */
    public function find(string $code): ?array;
    /** @return list<array<string,mixed>> */
    public function attachments(string $code): array;
    /** @return array<string,mixed>|null */
    public function attachment(int $id): ?array;
    /** @return list<array{id:int,name:string}> */
    public function categories(): array;
    /** @return list<array{id:int,name:string}> */
    public function priorities(): array;
    /** @return list<array{id:int,name:string}> */
    public function technicians(): array;
    public function classify(string $code, int $categoryId, int $priorityId, int $actorId): bool;
    public function classifyPartial(string $code, ?int $categoryId, ?int $priorityId, int $actorId): bool;
    public function classifyType(string $code, string $type, int $actorId): bool;
    /** @param array<int|string,array{policy:string,reason?:string}|string> $taskPolicies */
    public function assign(string $code, int $technicianId, int $actorId, string $reason = '', array $taskPolicies = []): bool;
    /** @param array<int|string,array{policy:string,reason?:string}|string> $taskPolicies */
    public function manage(string $code, int $actorId, ?string $type, ?int $categoryId, ?int $priorityId, ?int $technicianId, string $reason = '', array $taskPolicies = []): bool;
    /** @param array<string,string> $recommendation */
    public function recordSupportNote(string $code, int $actorId, string $note, ?string $supportMode = null, string $supportType = 'guidance', array $recommendation = []): bool;
    public function resumeWaitingAsManager(string $code, int $actorId, string $note): bool;
    public function setAvailability(int $userId, bool $available, ?string $note = null): bool;
    /** @return list<array<string,mixed>> */
    public function listAvailableForSelfAssign(int $limit = 30): array;
    public function selfAssign(string $code, int $technicianId): bool;
    /** @param array<int|string,array{policy:string,reason?:string}|string> $taskPolicies */
    public function transferRequest(string $code, int $toTechnicianId, int $actorId, string $reason, array $taskPolicies): string;
    /** @param list<string> $codes @param array<string,array<int|string,array{policy:string,reason?:string}|string>> $taskPolicies */
    public function transferRequests(array $codes, int $toTechnicianId, int $actorId, string $reason, array $taskPolicies): string;
    /** @return list<array{id:int,name:string,is_active:bool}> */
    public function allAreas(): array;
    public function createArea(string $name): bool;
    public function updateArea(int $id, string $name): bool;
    public function setAreaActive(int $id, bool $active): bool;
    /** @return list<array{id:int,name:string,is_active:bool}> */
    public function allCategories(): array;
    public function createCategory(string $name): bool;
    public function updateCategory(int $id, string $name): bool;
    public function setCategoryActive(int $id, bool $active): bool;
}
