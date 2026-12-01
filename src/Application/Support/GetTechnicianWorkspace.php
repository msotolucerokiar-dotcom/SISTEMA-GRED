<?php

declare(strict_types=1);

namespace App\Application\Support;

use App\Domain\Support\AssignedRequestRepository;

final class GetTechnicianWorkspace
{
    public function __construct(private readonly AssignedRequestRepository $requests) {}

    /** @return array{pending:int,in_progress:int,resolved_today:int,resolved_total:int,assigned_total:int,current:?array,total:int,items:list<array<string,mixed>>,page:int,pages:int,tab:string,search:string,sort:string} */
    public function execute(int $technicianId, array $input): array
    {
        $tab = is_string($input['tab'] ?? null) && in_array($input['tab'], ['active', 'all', 'pending', 'in_progress', 'waiting', 'resolved', 'closed', 'cancelled'], true)
            ? $input['tab'] : 'active';
        $search = is_string($input['search'] ?? null) ? trim($input['search']) : '';
        $search = mb_substr($search, 0, 100);
        $sort = ($input['sort'] ?? null) === 'recent' ? 'recent' : 'priority';
        $page = filter_var($input['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        return [...$this->requests->workspace($technicianId, $tab, $search, $sort, $page),
            'tab' => $tab, 'search' => $search, 'sort' => $sort];
    }
}
