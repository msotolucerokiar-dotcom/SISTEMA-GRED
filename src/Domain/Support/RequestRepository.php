<?php

declare(strict_types=1);

namespace App\Domain\Support;

interface RequestRepository
{
    /** @param list<array{key:string,name:string,mime:string,size:int}> $attachments */
    public function create(int $requesterId, int $areaId, string $title, string $description, array $attachments, string $idempotencyToken = '', ?string $workImpact = null): string;

    /** @param array{type?:?string,category_id?:?int,priority_id?:?int,technician_id?:?int,initial_note?:?string,assign_to_actor?:bool} $options */
    public function createForOther(int $requesterId, int $actorId, int $areaId, string $title, string $description, string $channel, ?string $assetCode, array $options = []): string;

    /** @param array{type?:?string,category_id?:?int,priority_id?:?int} $options */
    public function createRetrospective(int $requesterId, int $actorId, int $areaId, string $title, string $description, string $channel, ?string $assetCode, string $solution, string $mode, ?string $effectiveAt, array $options = []): string;

    public function hasPotentialDuplicate(int $requesterId, string $title): bool;

    /** @return list<array{id:int,name:string,area_id:?int}> */
    public function activeWorkers(): array;

    /** @return list<array<string,mixed>> */
    /** @param array{search?:string,status?:string} $filters */
    public function listOwn(int $requesterId, int $limit, int $offset, array $filters = []): array;

    /** @param array{search?:string,status?:string} $filters */
    public function countOwn(int $requesterId, array $filters = []): int;

    /** @return array<string,int> Counts keyed by status code. */
    public function countOwnByStatus(int $requesterId): array;

    /** @return array<string,mixed>|null */
    public function findOwn(string $code, int $requesterId): ?array;

    /** @return list<array<string,mixed>> */
    public function attachmentsForOwn(string $code, int $requesterId): array;

    /** @return array<string,mixed>|null */
    public function attachmentForOwn(int $attachmentId, int $requesterId): ?array;

    /** @return list<array{id:int,name:string}> */
    public function activeAreas(): array;

    public function activeAreaForUser(int $userId): ?int;
}
