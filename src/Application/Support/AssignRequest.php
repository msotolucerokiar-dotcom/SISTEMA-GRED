<?php

declare(strict_types=1);

namespace App\Application\Support;

use App\Domain\Support\ManagementRepository;

final class AssignRequest
{
    public function __construct(private readonly ManagementRepository $requests) {}

    public function execute(string $code, int $technicianId, int $actorId, string $reason = '', string $taskPolicy = ''): bool
    {
        if ($technicianId < 1 || $actorId < 1 || !in_array($technicianId, array_column($this->requests->technicians(), 'id'), true)) {
            throw new InvalidRequest(['assignment' => 'Selecciona un responsable CSI o técnico activo.']);
        }
        $reason = trim($reason);
        if (mb_strlen($reason) > 500) {
            throw new InvalidRequest(['assignment' => 'El motivo admite hasta 500 caracteres.']);
        }
        return $this->requests->assign($code, $technicianId, $actorId, $reason, trim($taskPolicy));
    }
}
