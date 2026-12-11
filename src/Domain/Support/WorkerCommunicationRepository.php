<?php

declare(strict_types=1);

namespace App\Domain\Support;

interface WorkerCommunicationRepository
{
    /** @return bool false when an identical communication is still awaiting review */
    public function recordOwn(string $code, int $workerId, string $type, ?string $observation): bool;

    /** @return bool false when missing or already reviewed */
    public function review(string $code, int $communicationId, int $managerId, string $observation): bool;

    /** @return list<array<string,mixed>> */
    public function forManager(string $code): array;

    /** @return array{items:list<array<string,mixed>>,total:int} */
    public function pendingForManager(int $managerId, int $limit = 5): array;

    /** @return list<array<string,mixed>> */
    public function forWorker(string $code, int $workerId): array;

    /** @return list<array<string,mixed>> */
    public function forTechnician(string $code, int $technicianId): array;
}
