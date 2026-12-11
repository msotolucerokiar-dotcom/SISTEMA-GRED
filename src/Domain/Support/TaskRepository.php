<?php

declare(strict_types=1);

namespace App\Domain\Support;

interface TaskRepository
{
    /** @return list<array{id:int,name:string}> */
    public function interns(): array;

    /** @return list<array{id:int,name:string}> */
    public function technicians(): array;

    /** @return list<array{id:int,name:string}> */
    public function internsForSupervisor(int $technicianId): array;

    /** @return list<array<string,mixed>> */
    public function supervision(): array;

    public function changeSupervision(int $managerId, int $technicianId, int $internId, bool $grant): bool;

    /** @return list<array<string,mixed>> */
    public function pendingValidationFor(int $technicianId): array;

    /** @return list<array<string,mixed>> */
    public function pendingValidationGlobal(): array;

    /** @param array{state?:string,intern?:int,supervisor?:int,from?:string,to?:string} $filters @return list<array<string,mixed>> */
    public function allTasksForManager(array $filters, int $limit, int $offset): array;

    /** @param array{state?:string,intern?:int,supervisor?:int,from?:string,to?:string} $filters */
    public function countTasksForManager(array $filters): int;

    /** @return list<array<string,mixed>> */
    public function listForIntern(int $internId): array;

    /** @return array{assigned:int,returned:int,submitted:int,approved:int} */
    public function summaryForIntern(int $internId): array;

    /** @return list<array<string,mixed>> */
    public function activityForIntern(int $internId, int $limit): array;

    /** @return array<string,mixed>|null */
    public function findForIntern(int $taskId, int $internId): ?array;

    /** @return list<array<string,mixed>> */
    public function attachmentsForIntern(int $taskId, int $internId): array;

    /** @return array<string,mixed>|null */
    public function attachmentForIntern(int $attachmentId, int $internId): ?array;

    /** @return list<array<string,mixed>> */
    public function tasksForRequest(string $code): array;

    public function delegate(string $code, int $actorId, int $internId, string $instructions, bool $manager): bool;

    public function recordSupervisedParticipation(string $code, int $actorId, int $internId, string $note, bool $manager): bool;

    public function submit(int $taskId, int $internId, string $note): bool;

    public function approve(int $taskId, int $actorId, bool $manager): bool;

    public function returnForCorrection(int $taskId, int $actorId, bool $manager, string $reason): bool;

    public function cancel(int $taskId, int $actorId, bool $manager): bool;
}
