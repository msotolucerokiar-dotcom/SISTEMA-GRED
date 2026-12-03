<?php

declare(strict_types=1);

namespace App\Domain\Support;

interface AssignedRequestRepository
{
    /** @return list<array<string,mixed>> */
    public function listAssigned(int $technicianId, int $limit, int $offset): array;

    public function countAssigned(int $technicianId): int;

    /** @return list<array<string,mixed>> Personal event summaries; no historical file access. */
    public function personalActivity(int $technicianId, int $limit): array;

    /** @return array{items:list<array<string,mixed>>,total:int,requests_total:int,page:int,pages:int,filters:array<string,mixed>} Own action history with summary-only access after reassignment. */
    public function personalReport(int $technicianId, array $filters, int $page): array;

    /** @return array{pending:int,in_progress:int,waiting:int,resolved_today:int,resolved_total:int,closed_total:int,cancelled_total:int,assigned_total:int,validation_pending:int,current:?array,total:int,items:list<array<string,mixed>>,page:int,pages:int} */
    /** @param array{search?:string,type?:string} $filters @return array{items:list<array<string,mixed>>,total:int,page:int,pages:int} */
    public function personalActivityPaginated(int $technicianId, array $filters, int $page, int $limit = 20): array;

    /** @return array{pending:int,in_progress:int,resolved_today:int,resolved_total:int,assigned_total:int,current:?array,total:int,items:list<array<string,mixed>>,page:int,pages:int} */
    public function workspace(int $technicianId, string $tab, string $search, string $sort, int $page): array;

    /** @return array<string,mixed>|null */
    public function findAssigned(string $code, int $technicianId): ?array;

    /** @return list<array<string,mixed>> */
    public function attachments(string $code, int $technicianId): array;

    /** @return array<string,mixed>|null */
    public function attachment(int $id, int $technicianId): ?array;

    /** @return array<string,mixed>|null */
    public function solution(string $code, int $requesterId): ?array;

    public function updateProgress(string $code, int $technicianId, string $status, string $observation, ?string $solution, ?string $mode = null): bool;

    public function recordAction(string $code, int $technicianId, string $action, string $observation, ?string $solution, ?string $reason, ?string $mode, ?string $occurredAt = null): bool;

    public function recordAssetCode(string $code, int $technicianId, string $assetCode): bool;
}
