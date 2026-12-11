<?php

declare(strict_types=1);

namespace App\Application\Support;

use App\Domain\Support\RequestRepository;

final class ListOwnRequests
{
    public function __construct(private readonly RequestRepository $requests)
    {
    }

    /** @param array{search?:mixed,status?:mixed} $filters @return array{items:list<array<string,mixed>>,total:int,page:int,pages:int,filters:array{search:string,status:string}} */
    public function execute(int $requesterId, int $page = 1, array $filters = []): array
    {
        $search = is_string($filters['search'] ?? null) ? mb_substr(trim($filters['search']), 0, 100) : '';
        $status = is_string($filters['status'] ?? null) && in_array($filters['status'], ['active', 'resolved', 'closed', 'cancelled'], true) ? $filters['status'] : '';
        $normalized = ['search' => $search, 'status' => $status];
        $page = max(1, $page);
        $total = $this->requests->countOwn($requesterId, $normalized);
        $pages = max(1, (int) ceil($total / 10));
        $page = min($page, $pages);
        return [
            'items' => $this->requests->listOwn($requesterId, 10, ($page - 1) * 10, $normalized),
            'total' => $total, 'page' => $page, 'pages' => $pages, 'filters' => $normalized,
        ];
    }
}
