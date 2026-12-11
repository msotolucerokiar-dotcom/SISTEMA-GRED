<?php

declare(strict_types=1);

namespace App\Application\Support;

use App\Domain\Support\WorkerCommunicationRepository;

final class ReviewWorkerCommunication
{
    public function __construct(private readonly WorkerCommunicationRepository $communications)
    {
    }

    public function execute(string $code, int $communicationId, int $managerId, string $observation): bool
    {
        $observation = trim($observation);
        $errors = [];
        if (!preg_match('/^(?:SOL|CSI)-[0-9]{4}-[0-9]+$/D', $code)) { $errors['form'] = 'La solicitud no es válida.'; }
        if ($communicationId < 1 || $managerId < 1) { $errors['form'] = 'La comunicación no es válida.'; }
        if (mb_strlen($observation) < 5 || mb_strlen($observation) > 500) { $errors['observation'] = 'Describe brevemente la decisión o el siguiente paso (5 a 500 caracteres).'; }
        if ($errors !== []) { throw new InvalidRequest($errors); }

        return $this->communications->review($code, $communicationId, $managerId, $observation);
    }
}
