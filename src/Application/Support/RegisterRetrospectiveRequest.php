<?php

declare(strict_types=1);

namespace App\Application\Support;

use App\Domain\Support\RequestRepository;
use DateTimeImmutable;
use DateTimeZone;

final class RegisterRetrospectiveRequest
{
    public function __construct(private readonly RequestRepository $requests) {}

    /** @param array{type?:string,category_id?:int|string,priority_id?:int|string,can_classify?:bool,valid_categories?:list<int>,valid_priorities?:list<int>,confirm_duplicate?:bool} $options */
    public function execute(
        int $actorId,
        int $requesterId,
        int $areaId,
        string $title,
        string $description,
        string $channel,
        string $assetCode,
        string $solution,
        string $mode,
        string $effectiveDate = '',
        array $options = []
    ): string {
        $title = trim($title);
        $description = trim($description);
        $assetCode = trim($assetCode);
        $solution = trim($solution);
        $effectiveDate = trim($effectiveDate);
        $errors = [];

        if (!in_array($requesterId, array_column($this->requests->activeWorkers(), 'id'), true)) {
            $errors['requester'] = 'Selecciona un trabajador activo.';
        }
        if (!in_array($areaId, array_column($this->requests->activeAreas(), 'id'), true)) {
            $errors['area'] = 'Selecciona una oficina válida.';
        }
        if (mb_strlen($title) < 5 || mb_strlen($title) > 180) {
            $errors['title'] = 'Escribe un asunto de 5 a 180 caracteres.';
        }
        if (mb_strlen($description) < 10 || mb_strlen($description) > 5000) {
            $errors['description'] = 'Describe el problema con 10 a 5000 caracteres.';
        }
        if (!in_array($channel, ['phone', 'whatsapp', 'in_person', 'web', 'other'], true)) {
            $errors['channel'] = 'Selecciona el canal de recepción.';
        }
        if (mb_strlen($assetCode) > 80) {
            $errors['asset'] = 'El código patrimonial puede tener hasta 80 caracteres.';
        }
        if (mb_strlen($solution) < 5 || mb_strlen($solution) > 5000) {
            $errors['solution'] = 'Describe la solución aplicada en 5 a 5000 caracteres.';
        }
        if (!in_array($mode, ['remote', 'in_person'], true)) {
            $errors['mode'] = 'Selecciona si la atención fue presencial o remota.';
        }

        $effectiveAt = null;
        if ($effectiveDate !== '') {
            $tz = new DateTimeZone('America/Lima');
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $effectiveDate, $tz);
            $today = (new DateTimeImmutable('today', $tz))->format('Y-m-d');
            if ($parsed === false || $parsed->format('Y-m-d') !== $effectiveDate || $effectiveDate > $today) {
                $errors['effective_date'] = 'La fecha efectiva debe tener formato AAAA-MM-DD y no puede ser futura.';
            } else {
                $effectiveAt = $parsed->format('Y-m-d H:i:sP');
            }
        }

        $canClassify = (bool) ($options['can_classify'] ?? false);
        $type = isset($options['type']) && is_string($options['type']) ? trim($options['type']) : '';
        $categoryId = filter_var($options['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $priorityId = filter_var($options['priority_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        if (($type !== '' || $categoryId !== null || $priorityId !== null) && !$canClassify) {
            $errors['classification'] = 'No tienes permiso para clasificar solicitudes.';
        } else {
            if ($type !== '' && !in_array($type, ['incident', 'service', 'consultation'], true)) {
                $errors['type'] = 'Selecciona un tipo válido.';
            }
            if ($categoryId !== null && isset($options['valid_categories']) && !in_array($categoryId, $options['valid_categories'], true)) {
                $errors['category'] = 'Selecciona una categoría válida.';
            }
            if ($priorityId !== null && isset($options['valid_priorities']) && !in_array($priorityId, $options['valid_priorities'], true)) {
                $errors['priority'] = 'Selecciona una prioridad válida.';
            }
        }

        if ($errors === [] && !($options['confirm_duplicate'] ?? false) && $this->requests->hasPotentialDuplicate($requesterId, $title)) {
            $errors['duplicate'] = 'Ya existe una solicitud reciente con el mismo asunto para este trabajador. Marca la confirmación si deseas registrarla de todas formas.';
        }

        if ($errors !== []) {
            throw new InvalidRequest($errors);
        }

        return $this->requests->createRetrospective(
            $requesterId,
            $actorId,
            $areaId,
            $title,
            $description,
            $channel,
            $assetCode === '' ? null : $assetCode,
            $solution,
            $mode,
            $effectiveAt,
            [
                'type' => $type === '' ? null : $type,
                'category_id' => $categoryId,
                'priority_id' => $priorityId,
            ]
        );
    }
}
