<?php

declare(strict_types=1);

namespace App\Application\Support;

use App\Domain\Support\AssignedRequestRepository;

final class UpdateAssignedRequest
{
    public function __construct(private readonly AssignedRequestRepository $requests) {}

    public function execute(int $technicianId, string $code, string $status, string $observation, string $solution, string $mode = ''): bool
    {
        $observation = trim($observation);
        $solution = trim($solution);
        $mode = trim($mode);
        $errors = [];
        if (!in_array($status, ['in_progress', 'resolved'], true)) {
            $errors['status'] = 'Selecciona una acción válida.';
        }
        if ($status === 'in_progress' && ($observation === '' || mb_strlen($observation) > 2000)) {
            $errors['observation'] = 'Escribe una observación de 1 a 2000 caracteres.';
        }
        if ($status === 'resolved' && mb_strlen($observation) > 2000) {
            $errors['observation'] = 'La nota técnica no debe superar los 2000 caracteres.';
        }
        if ($status === 'resolved' && ($solution === '' || mb_strlen($solution) > 5000)) {
            $errors['solution'] = 'Escribe una solución de 1 a 5000 caracteres.';
        }
        if ($mode !== '' && !in_array($mode, ['remote', 'in_person'], true)) {
            $errors['mode'] = 'Selecciona si la atención fue remota o presencial.';
        }
        if ($errors !== []) {
            throw new InvalidRequest($errors);
        }
        return $this->requests->updateProgress($code, $technicianId, $status, $observation, $status === 'resolved' ? $solution : null, $mode !== '' ? $mode : null);
    }
}
