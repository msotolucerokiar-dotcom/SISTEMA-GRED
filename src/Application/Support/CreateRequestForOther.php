<?php

declare(strict_types=1);

namespace App\Application\Support;

use App\Domain\Support\RequestRepository;

final class CreateRequestForOther
{
    public function __construct(private readonly RequestRepository $requests) {}

    /** @param array{type?:string,category_id?:int|string,priority_id?:int|string,technician_id?:int|string,initial_note?:string,assign_to_actor?:bool,can_classify?:bool,can_assign?:bool,can_self_assign_registered?:bool,valid_categories?:list<int>,valid_priorities?:list<int>,valid_technicians?:list<int>} $options */
    public function execute(int $actorId, int $requesterId, int $areaId, string $title, string $description, string $channel, string $assetCode, array $options = []): string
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
        if (!in_array($channel, ['phone', 'whatsapp', 'in_person', 'email', 'web', 'other'], true)) { $errors['channel'] = 'Selecciona el canal por el que recibiste la solicitud.'; }
        if (mb_strlen($assetCode) > 80) { $errors['asset'] = 'El código patrimonial puede tener hasta 80 caracteres.'; }

        $canClassify = (bool) ($options['can_classify'] ?? false);
        $canAssign = (bool) ($options['can_assign'] ?? false);
        $type = isset($options['type']) && is_string($options['type']) ? trim($options['type']) : '';
        $categoryId = filter_var($options['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $priorityId = filter_var($options['priority_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $technicianId = filter_var($options['technician_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $initialNote = isset($options['initial_note']) && is_string($options['initial_note']) ? trim($options['initial_note']) : '';

        if (($type !== '' || $categoryId !== null || $priorityId !== null) && !$canClassify) {
            $errors['classification'] = 'No tienes permiso para clasificar solicitudes.';
        } else {
            if ($type !== '' && !in_array($type, ['incident', 'service', 'consultation'], true)) {
                $errors['type'] = 'Selecciona un tipo de solicitud válido.';
            }
            if ($categoryId !== null && isset($options['valid_categories']) && !in_array($categoryId, $options['valid_categories'], true)) {
                $errors['category'] = 'Selecciona una categoría válida.';
            }
            if ($priorityId !== null && isset($options['valid_priorities']) && !in_array($priorityId, $options['valid_priorities'], true)) {
                $errors['priority'] = 'Selecciona una prioridad válida.';
            }
        }
        if ($technicianId !== null) {
            if (!$canAssign) {
                $errors['technician'] = 'No tienes permiso para asignar solicitudes.';
            } elseif (isset($options['valid_technicians']) && !in_array($technicianId, $options['valid_technicians'], true)) {
                $errors['technician'] = 'Selecciona un responsable activo válido.';
            }
        }
        if (mb_strlen($initialNote) > 2000) {
            $errors['initial_note'] = 'La orientación inicial admite hasta 2000 caracteres.';
        }
        $assignToActor = ($options['assign_to_actor'] ?? false) === true;
        if ($assignToActor && ($options['can_self_assign_registered'] ?? false) !== true) {
            $errors['technician'] = 'No tienes autorización para autoasignarte esta solicitud.';
        }
        if ($assignToActor && $technicianId !== null) {
            $errors['technician'] = 'Selecciona un técnico o utiliza la autoasignación, no ambas opciones.';
        }
        if ($errors !== []) { throw new InvalidRequest($errors); }
        return $this->requests->createForOther($requesterId, $actorId, $areaId, $title, $description, $channel, $assetCode === '' ? null : $assetCode, [
            'type' => $type === '' ? null : $type,
            'category_id' => $categoryId,
            'priority_id' => $priorityId,
            'technician_id' => $technicianId,
            'initial_note' => $initialNote === '' ? null : $initialNote,
            'assign_to_actor' => $assignToActor,
        ]);
    }
}
