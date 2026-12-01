<?php
declare(strict_types=1);
$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$localDate = static fn (string $value): string => (new DateTimeImmutable($value))->setTimezone(new DateTimeZone('America/Lima'))->format('d/m/Y H:i');
$techActive = 'requests'; $techTitle = 'Mis atenciones';
$tab = $listing['tab'];
$queryUrl = static function (array $changes = []) use ($listing): string {
    $query = ['tab' => $listing['tab'], 'search' => $listing['search'], 'sort' => $listing['sort'], 'page' => $listing['page']];
    foreach ($changes as $key => $value) {
        if ($value === null || $value === '') { unset($query[$key]); } else { $query[$key] = $value; }
    }
    return '/technician/requests?' . http_build_query($query);
};
require __DIR__ . '/partials/technician-shell-open.php';
?>
<div class="tech-page-head"><div><p class="tech-eyebrow">CSI / GESTIÓN DE EXPEDIENTES</p><h1>Mis atenciones</h1><p>Solicitudes asignadas a tu cuenta · consulta histórica, búsqueda y filtros (<?= (int) $listing['assigned_total'] ?> en total).</p></div><a class="tech-page-link" href="/dashboard"><?= techIcon('back') ?> Ir a mi estación</a></div>
<?php if ($listing['assigned_total'] === 0): ?>
<section class="tech-case-panel tech-empty-state" role="status"><?= techIcon('inbox') ?><h2>Aún no tienes asignaciones</h2><p>El Responsable CSI te avisará cuando asigne una solicitud.</p></section>
<?php else: ?>
<section class="tech-case-panel"><div class="tech-section-heading"><div><h2><?= techIcon('inbox') ?> Catálogo completo de atenciones</h2><p>Filtra por estado, busca por código, asunto, oficina o solicitante, y abre el expediente.</p></div><span class="tech-code"><?= (int) $listing['total'] ?> RESULTADO<?= $listing['total'] === 1 ? '' : 'S' ?></span></div>
<nav class="tech-tabs" aria-label="Filtrar mis atenciones"><?php foreach (['all' => ['Todas', $listing['assigned_total']], 'active' => ['Activas', $listing['active_total']], 'pending' => ['Por atender', $listing['pending']], 'in_progress' => ['En curso', $listing['in_progress']], 'waiting' => ['En espera', $listing['waiting']], 'resolved' => ['Resueltas', $listing['resolved_total']], 'closed' => ['Cerradas', $listing['closed_total']], 'cancelled' => ['Canceladas', $listing['cancelled_total']]] as $tabCode => [$label, $count]): ?><a href="<?= $e($queryUrl(['tab' => $tabCode, 'page' => 1])) ?>" <?= $tab === $tabCode ? 'aria-current="page"' : '' ?>><?= $e($label) ?> <small><?= (int) $count ?></small></a><?php endforeach; ?></nav>
<form class="tech-filters" method="get" action="/technician/requests"><input type="hidden" name="tab" value="<?= $e($tab) ?>"><label class="tech-search"><span class="sr-only">Buscar solicitud</span><span aria-hidden="true"><?= techIcon('search') ?></span><input type="search" name="search" value="<?= $e($listing['search']) ?>" placeholder="Buscar código, asunto, oficina o solicitante..."></label><label class="tech-sort"><span class="sr-only">Ordenar solicitudes</span><select name="sort"><option value="recent" <?= $listing['sort'] === 'recent' ? 'selected' : '' ?>>Más recientes</option><option value="priority" <?= $listing['sort'] === 'priority' ? 'selected' : '' ?>>Mayor prioridad</option></select></label><button type="submit">Filtrar</button></form>
<?php if ($listing['items'] === []): ?>
<div class="tech-empty" role="status">No hay solicitudes con estos filtros. <a href="/technician/requests">Ver todas las asignaciones</a>.</div>
<?php else: ?>
<div class="tech-table-wrap"><table class="tech-table"><caption class="sr-only">Solicitudes asignadas</caption><thead><tr><th scope="col">Solicitud</th><th scope="col">Oficina</th><th scope="col">Solicitante</th><th scope="col">Estado</th><th scope="col">Prioridad</th><th scope="col">Registro</th><th scope="col">Acciones</th></tr></thead><tbody><?php foreach ($listing['items'] as $item): ?><tr><td data-label="Solicitud"><strong class="tech-code"><?= $e($item['public_code']) ?></strong><span class="tech-list-title"><?= $e($item['title']) ?></span></td><td data-label="Oficina"><?= $e($item['area_name']) ?></td><td data-label="Solicitante"><?= $e($item['requester_name']) ?></td><td data-label="Estado"><?= $e($item['status_name']) ?></td><td data-label="Prioridad"><?= $e($item['priority_name'] ?? 'Sin prioridad') ?></td><td data-label="Registro"><?= $e($localDate($item['created_at'])) ?></td><td data-label="Acciones"><div class="tech-table-actions"><a class="tech-table-action" href="/technician/requests/<?= rawurlencode($item['public_code']) ?>">Abrir expediente <?= techIcon('arrow') ?></a><?php if ($item['status_code'] === 'pending' && $user->can('request.update_status') && empty($item['has_open_tasks'])): ?><a class="tech-quick-link" href="/technician/requests/<?= rawurlencode($item['public_code']) ?>?quick=1#atencion-rapida">Atención rápida</a><?php endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?></section>
<nav class="tech-pagination" aria-label="Páginas de asignaciones"><?php if ($listing['page'] > 1): ?><a href="<?= $e($queryUrl(['page' => $listing['page'] - 1])) ?>">Anterior</a><?php endif; ?><span>Página <?= (int) $listing['page'] ?> de <?= (int) $listing['pages'] ?></span><?php if ($listing['page'] < $listing['pages']): ?><a href="<?= $e($queryUrl(['page' => $listing['page'] + 1])) ?>">Siguiente</a><?php endif; ?></nav>
<?php endif; ?>
<?php require __DIR__ . '/partials/technician-shell-close.php'; ?>
