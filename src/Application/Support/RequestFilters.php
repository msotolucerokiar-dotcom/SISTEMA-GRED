<?php

declare(strict_types=1);

namespace App\Application\Support;

use DateTimeImmutable;

final class RequestFilters
{
    /** @param array<string,mixed> $input @return array<string,mixed> */
    public function fromInput(array $input, bool $report = false): array
    {
        $errors = [];
        $filters = ['search' => '', 'status' => null, 'area' => null, 'category' => null, 'priority' => null, 'technician' => null, 'actor' => null, 'type' => null, 'channel' => null, 'modality' => null, 'asset_code' => null, 'assignment' => null, 'attention' => null, 'validation' => null, 'alert' => null, 'open' => false, 'from' => null, 'to' => null, 'sort' => 'recent'];
        $sort = $input['sort'] ?? 'recent';
        if (!is_string($sort) || !in_array($sort, ['recent', 'oldest', 'code_asc', 'code_desc', 'title_asc', 'title_desc', 'area_asc', 'area_desc', 'priority_asc', 'priority_desc', 'technician_asc', 'technician_desc', 'status_asc', 'status_desc', 'created_asc', 'created_desc', 'updated_asc', 'updated_desc'], true)) { $errors['sort'] = 'Selecciona un orden válido.'; }
        else { $filters['sort'] = $sort; }
        $search = is_string($input['search'] ?? null) ? trim($input['search']) : '';
        if (mb_strlen($search) > 100) { $errors['search'] = 'La búsqueda admite hasta 100 caracteres.'; }
        $filters['search'] = $search;
        foreach (['status', 'area', 'category', 'priority', 'technician', 'actor'] as $key) {
            $value = $input[$key] ?? null;
            if ($value === null || $value === '') { continue; }
            $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) { $errors[$key] = 'Selecciona una opción válida.'; }
            else { $filters[$key] = (int) $id; }
        }
        $assignment = $input['assignment'] ?? null;
        if ($assignment !== null && $assignment !== '') {
            if (!is_string($assignment) || !in_array($assignment, ['unassigned', 'assigned'], true)) {
                $errors['assignment'] = 'Selecciona una opción válida.';
            } else {
                $filters['assignment'] = $assignment;
            }
        }
        $attention = $input['attention'] ?? null;
        if ($attention !== null && $attention !== '') {
            if ($attention !== 'needed') { $errors['attention'] = 'Selecciona una opción válida.'; }
            else { $filters['attention'] = 'needed'; }
        }
        $validation = $input['validation'] ?? null;
        if ($validation !== null && $validation !== '') {
            if ($validation !== 'pending') { $errors['validation'] = 'Selecciona una opción válida.'; }
            else { $filters['validation'] = 'pending'; }
        }
        $type = $input['type'] ?? null;
        if ($type !== null && $type !== '') {
            if (!is_string($type) || !in_array($type, ['incident', 'service', 'consultation'], true)) {
                $errors['type'] = 'Selecciona un tipo de solicitud válido.';
            } else {
                $filters['type'] = $type;
            }
        }
        $channel = $input['channel'] ?? null;
        if ($channel !== null && $channel !== '') {
            if (!is_string($channel) || !in_array($channel, ['web', 'phone', 'whatsapp', 'in_person', 'other'], true)) {
                $errors['channel'] = 'Selecciona un canal válido.';
            } else {
                $filters['channel'] = $channel;
            }
        }
        $modality = $input['modality'] ?? null;
        if ($modality !== null && $modality !== '') {
            if (!is_string($modality) || !in_array($modality, ['remote', 'in_person'], true)) { $errors['modality'] = 'Selecciona una modalidad vÃ¡lida.'; }
            else { $filters['modality'] = $modality; }
        }
        $assetCode = is_string($input['asset_code'] ?? null) ? trim($input['asset_code']) : '';
        if (mb_strlen($assetCode) > 80) { $errors['asset_code'] = 'El cÃ³digo patrimonial admite hasta 80 caracteres.'; }
        $filters['asset_code'] = $assetCode === '' ? null : $assetCode;
        $alert = $input['alert'] ?? null;
        if ($alert !== null && $alert !== '') {
            if (!is_string($alert) || !in_array($alert, ['stale', 'missing_priority', 'missing_category', 'missing_type'], true)) { $errors['alert'] = 'Selecciona un aviso válido.'; }
            else { $filters['alert'] = $alert; }
        }
        $open = $input['open'] ?? null;
        if ($open !== null && $open !== '') {
            if ($open !== '1') { $errors['open'] = 'Selecciona una opción válida.'; }
            else { $filters['open'] = true; }
        }
        foreach (['from', 'to'] as $key) {
            $value = $input[$key] ?? null;
            if ($value === null || $value === '') { continue; }
            $date = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
            if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) || $date === false || $date->format('Y-m-d') !== $value) {
                $errors[$key] = 'Escribe una fecha válida (AAAA-MM-DD).';
            } else { $filters[$key] = $value; }
        }
        if ($filters['from'] !== null && $filters['to'] !== null && $filters['from'] > $filters['to']) {
            $errors['to'] = 'La fecha final debe ser igual o posterior a la inicial.';
        }
        if ($report && $errors === []) {
            // Reports define the request cohort by the event's effective date when known.
            $filters['date_basis'] = 'effective';
            $today = new DateTimeImmutable('today', new \DateTimeZone('America/Lima'));
            $filters['to'] ??= $today->format('Y-m-d');
            $filters['from'] ??= (new DateTimeImmutable($filters['to']))->modify('-12 months')->format('Y-m-d');
            if ((new DateTimeImmutable($filters['from']))->modify('+12 months') < new DateTimeImmutable($filters['to'])) {
                $errors['from'] = 'El reporte admite un rango máximo de 12 meses.';
            }
        }
        if ($errors !== []) { throw new InvalidRequest($errors); }
        return $filters;
    }
}
