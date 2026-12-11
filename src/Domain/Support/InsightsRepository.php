<?php

declare(strict_types=1);

namespace App\Domain\Support;

interface InsightsRepository
{
    /** @return list<array<string,mixed>> */
    public function historyForManager(string $code): array;

    /** @return list<array<string,mixed>> */
    public function historyForWorker(string $code, int $workerId): array;

    /** @return list<array<string,mixed>> */
    public function historyForTechnician(string $code, int $technicianId): array;

    /** @param array<string,mixed> $filters */
    public function countFiltered(array $filters): int;

    /** @param array<string,mixed> $filters @return list<array<string,mixed>> */
    public function listFiltered(array $filters, int $limit, int $offset): array;

    /** @param array<string,mixed> $filters @return list<array{code:string,name:string,total:int}> */
    public function countByStatus(array $filters): array;

    /** @return list<array<string,mixed>> */
    public function attentionNeeded(int $limit): array;

    /** @return list<array{id:int,name:string,role_code:string,open_count:int,pending_count:int,in_progress_count:int,waiting_count:int,resolved_count:int,high_priority_count:int,stale_count:int,cases:list<array{public_code:string,title:string,status_name:string}>}> */
    public function technicianWorkload(): array;

    /** @return list<array<string,mixed>> */
    public function activeDelegatedTasks(int $limit): array;

    /** @param array<string,mixed> $filters @return list<array<string,mixed>> */
    public function recentActivityForManager(int $limit, int $offset = 0, array $filters = []): array;

    /** @param array<string,mixed> $filters */
    public function countActivityForManager(array $filters = []): int;

    /** @return list<array<string,mixed>> */
    public function waitingImpediments(int $limit): array;

    /** @param array<string,mixed> $filters @return array{range:array{from:string,to:string},cohort:array<string,mixed>,flow:array<string,int>,flow_scope:array<string,mixed>,by_actor:list<array<string,mixed>>,by_asset:list<array<string,mixed>>,trend:list<array{date:string,received:int,resolved_events:int,resolved_cases:int}>,times:array<string,int|float|null>,task_states:list<array{state:string,total:int}>,current_snapshot:array<string,int>} */
    public function operationalReport(array $filters): array;

    /** @return array{unassigned:int,in_progress:int,waiting:int,resolved_events_today:int,resolved_cases_today:int} */
    public function managerDashboardSummary(): array;

    /** @return list<array{week:string,received:int,resolved:int}> */
    public function managerWeeklyTrend(): array;

    /** @return array{in_progress:list<array<string,mixed>>,updates:list<array<string,mixed>>,reassigned:list<array<string,mixed>>,resolved:list<array<string,mixed>>,pending_validation:list<array<string,mixed>>} */
    public function managerFollowUp(int $limit): array;

    /** @param array<string,mixed> $filters @return iterable<array<string,mixed>> */
    public function exportFiltered(array $filters): iterable;

    /** @param array<string,mixed> $filters @return iterable<array<string,mixed>> */
    public function exportActivity(array $filters): iterable;

    /** @return array{statuses:list<array{id:int,name:string}>,areas:list<array{id:int,name:string}>,categories:list<array{id:int,name:string}>,priorities:list<array{id:int,code:string,name:string}>,technicians:list<array{id:int,name:string}>} */
    public function filterOptions(): array;
}
