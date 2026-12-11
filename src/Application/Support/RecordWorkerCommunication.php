<?php

declare(strict_types=1);

namespace App\Application\Support;

use App\Domain\Support\WorkerCommunicationRepository;

final class RecordWorkerCommunication
{
    public const TYPES = ['urgent_follow_up', 'problem_persists', 'cancel_request'];

    public function __construct(private readonly WorkerCommunicationRepository $communications)
    {
    }

    public function execute(string $code, int $workerId, string $type, ?string $observation): bool
    {
        $type = trim($type);
        $observation = $observation === null ? null : trim($observation);
        $errors = [];
        if (!preg_match('/^(?:SOL|CSI)-[0-9]{4}-[0-9]+$/D', $code)) { $errors['form'] = 'La solicitud no es válida.'; }
        if ($workerId < 1 || !in_array($type, self::TYPES, true)) { $errors['type'] = 'Selecciona una opción de seguimiento válida.'; }
        if ($observation !== null && $observation !== '' && (mb_strlen($observation) < 5 || mb_strlen($observation) > 500)) {
            $errors['observation'] = 'La observación debe tener entre 5 y 500 caracteres, o quedar vacía.';
        }
        if ($errors !== []) { throw new InvalidRequest($errors); }

        return $this->communications->recordOwn($code, $workerId, $type, $observation === '' ? null : $observation);
    }
}
