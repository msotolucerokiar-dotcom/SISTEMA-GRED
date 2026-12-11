<?php

declare(strict_types=1);

namespace App\Application\Support;

use App\Domain\Support\TaskRepository;

final class RecordSupervisedParticipation
{
    public function __construct(private readonly TaskRepository $tasks) {}

    public function execute(string $code, int $actorId, int $internId, string $note, bool $manager): bool
    {
        $code = trim($code);
        $note = trim($note);
        $errors = [];
        if (!preg_match('/^(?:SOL|CSI)-[0-9]{4}-[0-9]+$/D', $code)) { $errors['request'] = 'Selecciona una solicitud válida.'; }
        if ($actorId < 1 || $internId < 1 || !in_array($internId, array_column($this->tasks->interns(), 'id'), true)) { $errors['intern'] = 'Selecciona un practicante activo.'; }
        if (mb_strlen($note) < 5 || mb_strlen($note) > 2000) { $errors['participation'] = 'Describe la participación verificada en 5 a 2000 caracteres.'; }
        if ($errors !== []) { throw new InvalidRequest($errors); }
        return $this->tasks->recordSupervisedParticipation($code, $actorId, $internId, $note, $manager);
    }
}
