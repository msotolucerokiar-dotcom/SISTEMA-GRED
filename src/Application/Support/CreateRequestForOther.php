<?php

declare(strict_types=1);

namespace App\Application\Support;

use App\Domain\Support\RequestRepository;

final class CreateRequestForOther
{
    public function __construct(private readonly RequestRepository $requests) {}

    public function execute(int $actorId, int $requesterId, int $areaId, string $title, string $description, string $channel, string $assetCode, bool $assignToActor = false): string
    {
        $title = trim($title);
        $description = trim($description);
        $assetCode = trim($assetCode);
        $errors = [];
        if (!in_array($requesterId, array_column($this->requests->activeWorkers(), 'id'), true)) {
            $errors['requester'] = 'Selecciona un trabajador activo.';
        }
        if (!in_array($areaId, array_column($this->requests->activeAreas(), 'id'), true)) {
            $errors['area'] = 'Selecciona una oficina válida.';
        }
        if (mb_strlen($title) < 5 || mb_strlen($title) > 180) { $errors['title'] = 'Escribe un asunto de 5 a 180 caracteres.'; }
        if (mb_strlen($description) < 10 || mb_strlen($description) > 5000) { $errors['description'] = 'Describe el problema con 10 a 5000 caracteres.'; }
        if (!in_array($channel, ['phone', 'whatsapp', 'in_person', 'email', 'other'], true)) { $errors['channel'] = 'Selecciona el canal por el que recibiste la solicitud.'; }
        if (mb_strlen($assetCode) > 80) { $errors['asset'] = 'El código patrimonial puede tener hasta 80 caracteres.'; }
        if ($errors !== []) { throw new InvalidRequest($errors); }
        return $this->requests->createForOther($requesterId, $actorId, $areaId, $title, $description, $channel, $assetCode === '' ? null : $assetCode, $assignToActor);
    }
}
