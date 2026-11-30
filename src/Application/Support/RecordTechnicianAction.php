<?php

declare(strict_types=1);

namespace App\Application\Support;

use App\Domain\Support\AssignedRequestRepository;

final class RecordTechnicianAction
{
    public function __construct(private readonly AssignedRequestRepository $requests) {}

    public function execute(int $technicianId, string $code, string $action, string $observation, string $solution = '', string $reason = '', string $mode = ''): bool
    {
        $observation = trim($observation);
        $solution = trim($solution);
        $reason = trim($reason);
        $errors = [];
        if (!in_array($action, ['note', 'internal_note', 'wait', 'resume', 'quick', 'impediment', 'cancel', 'reopen'], true)) {
            $errors['action'] = 'Selecciona una acción válida.';
        }
        if ($action === 'quick') {
            if (mb_strlen($observation) > 2000) {
                $errors['observation'] = 'El diagnóstico no debe superar los 2000 caracteres.';
            }
        } elseif (mb_strlen($observation) < 5 || mb_strlen($observation) > 2000) {
            $errors['observation'] = 'Describe lo ocurrido en 5 a 2000 caracteres.';
        }
        if ($action === 'quick' && (mb_strlen($solution) < 5 || mb_strlen($solution) > 5000)) {
            $errors['solution'] = 'Describe la solución en 5 a 5000 caracteres.';
        }
        if ($action === 'wait' && (mb_strlen($reason) < 3 || mb_strlen($reason) > 120)) {
            $errors['reason'] = 'Indica el motivo de la espera.';
        }
        if ($action === 'quick' && !in_array($mode, ['remote', 'in_person'], true)) {
            $errors['mode'] = 'Selecciona si la atención fue remota o presencial.';
        }
        if ($errors !== []) { throw new InvalidRequest($errors); }
        return $this->requests->recordAction($code, $technicianId, $action, $observation,
            $action === 'quick' ? $solution : null, $action === 'wait' ? $reason : null,
            $action === 'quick' ? $mode : null);
    }
}
