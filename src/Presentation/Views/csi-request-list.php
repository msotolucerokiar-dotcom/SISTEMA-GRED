<?php
declare(strict_types=1);

$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$query = $_GET;
unset($query['page']);
$pageUrl = static fn (int $page): string => '/csi/requests?' . http_build_query([...$query, 'page' => $page]);
$returnQuery = http_build_query($_GET);
$statusIds = array_column($filterOptions['statuses'], 'id', 'code');
$counts = array_column($listStatusCounts, 'total', 'code');
$tabQuery = $query;
unset($tabQuery['status'], $tabQuery['assignment'], $tabQuery['attention'], $tabQuery['open'], $tabQuery['technician'], $tabQuery['view']);
$tabUrl = static fn (array $filters): string => '/csi/requests' . ($tabQuery === [] && $filters === [] ? '' : '?' . http_build_query([...$tabQuery, ...$filters]));
$selectedStatus = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$tabs = [
    ['Todas', $listAllCount, ['view' => 'all'], ($_GET['view'] ?? '') === 'all'],
    ['Activas', $listMetrics['active'], ['view' => 'active', 'open' => '1'], ($_GET['view'] ?? '') === 'active' || (($_GET['view'] ?? '') === '' && ($_GET['open'] ?? '') === '1' && $selectedStatus === '' && ($_GET['assignment'] ?? '') === '' && ($_GET['attention'] ?? '') === '' && ($_GET['technician'] ?? '') === '')],
    ['Canceladas', $counts['cancelled'] ?? 0, ['view' => 'cancelled'], ($_GET['view'] ?? '') === 'cancelled' || $selectedStatus === (string) ($statusIds['cancelled'] ?? -1)],
    ['Sin asignar', $listUnassignedCount, ['assignment' => 'unassigned', 'open' => '1'], ($_GET['assignment'] ?? '') === 'unassigned'],
    ['Por decidir', $listAttentionCount, ['attention' => 'needed', 'open' => '1'], ($_GET['attention'] ?? '') === 'needed'],
    ['Asignadas a mí', null, ['technician' => $user->id, 'open' => '1'], ($_GET['technician'] ?? '') === (string) $user->id],
    ['En atención', $counts['in_progress'] ?? 0, ['status' => $statusIds['in_progress'] ?? 0], $selectedStatus === (string) ($statusIds['in_progress'] ?? 0)],
    ['En espera', $counts['waiting'] ?? 0, ['status' => $statusIds['waiting'] ?? 0], $selectedStatus === (string) ($statusIds['waiting'] ?? 0)],
    ['Por cerrar', $counts['resolved'] ?? 0, ['status' => $statusIds['resolved'] ?? 0], $selectedStatus === (string) ($statusIds['resolved'] ?? 0)],
    ['Finalizadas', $counts['closed'] ?? 0, ['status' => $statusIds['closed'] ?? 0], $selectedStatus === (string) ($statusIds['closed'] ?? 0)],
];
$csrfToken = $session->csrfToken();
$displayName = \App\Presentation\DisplayName::withoutDemoMarker($user->fullName);
$nameParts = preg_split('/\s+/u', trim($displayName)) ?: [];
$initials = mb_strtoupper(mb_substr($nameParts[0] ?? '', 0, 1) . mb_substr($nameParts[1] ?? '', 0, 1));
$exportQuery = $_GET;
unset($exportQuery['page'], $exportQuery['per_page'], $exportQuery['period']);
$exportSuffix = $exportQuery === [] ? '' : '?' . http_build_query($exportQuery);
?>
<?php $managerPageTitle = 'Solicitudes'; $managerPageBreadcrumb = 'Solicitudes'; $managerBodyClass = 'csi-list-page'; $managerShellClass = 'csi-list-shell'; $managerContentClass = 'csi-list-column csi-list-content'; require __DIR__ . '/partials/manager-shell-open.php'; ?>

  <div class="csi-list-heading"><div class="csi-list-heading__title"><span class="csi-list-heading__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h6"/></svg></span><div><h1>Solicitudes</h1><p>Consulta y gestiona las solicitudes de soporte tecnol&oacute;gico de las oficinas.</p></div></div><div class="csi-list-heading__actions" style="display:flex;gap:8px;flex-wrap:wrap"><?php if ($user->can('request.register_for_other')): ?><a class="csi-list-create" href="/csi/requests/new"><span aria-hidden="true">+</span> Registrar solicitud</a><?php elseif ($user->can('request.create')): ?><a class="csi-list-create" href="/requests/new"><span aria-hidden="true">+</span> Registrar solicitud</a><?php endif; ?><?php if ($user->can('request.retrospective')): ?><a class="csi-retro-link" href="/csi/requests/retrospective">Registrar atención realizada</a><?php endif; ?></div></div>
  <?php require __DIR__ . '/partials/csi-list-summary.php'; ?>
  <div class="csi-list-utilities"><?php if ($user->can('report.view')): ?><details class="csi-list-export"><summary><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3v12m-4-4 4 4 4-4M4 17v4h16v-4"/></svg>Exportar resultados <span aria-hidden="true">&#9662;</span></summary><div><a href="/csi/requests.csv<?= $e($exportSuffix) ?>">Descargar solicitudes CSV</a><a href="/csi/requests.pdf<?= $e($exportSuffix) ?>">Descargar solicitudes PDF</a><small>Incluye todos los resultados de esta bandeja, sin paginación y con fechas basadas en el registro.</small><a href="/csi/reports?<?= $e(http_build_query($_GET)) ?>">Abrir análisis operativo</a></div></details><?php endif; ?></div>
  <div class="csi-list-workspace"><div class="csi-list-workspace__main">
  <nav class="csi-list-tabs csi-list-tabs--primary" aria-label="Filtrar solicitudes"><?php foreach ($tabs as [$label, $count, $filters, $active]): ?><a href="<?= $e($tabUrl($filters)) ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= $e($label) ?><?php if ($count !== null): ?> <span><?= (int) $count ?></span><?php endif; ?></a><?php endforeach; ?></nav>
  <?php require __DIR__ . '/partials/csi-list-filters.php'; ?>
  <div class="csi-list-alerts"><strong><span aria-hidden="true">⚠</span> Indicadores informativos</strong><a class="csi-list-alerts__urgent" href="/csi/requests?priority=<?= (int) (array_column($filterOptions['priorities'], 'id', 'code')['urgent'] ?? 0) ?>&amp;assignment=unassigned&amp;open=1">● <?= (int) $listAlertCounts['urgent_unassigned'] ?> urgentes sin asignar</a><a class="csi-list-alerts__stale" href="/csi/requests?alert=stale" title="Indicador informativo: solicitudes activas sin actualización durante 48 horas; no representa un SLA">● <?= (int) $listAlertCounts['stale'] ?> sin actualización (48 h)</a><a class="csi-list-alerts__priority" href="/csi/requests?alert=missing_priority">● <?= (int) $listAlertCounts['missing_priority'] ?> sin prioridad</a><a class="csi-list-alerts__category" href="/csi/requests?alert=missing_category">● <?= (int) $listAlertCounts['missing_category'] ?> por clasificar</a><small>Selecciona un aviso para filtrar ›</small></div>
  <?php require __DIR__ . '/partials/csi-list-card.php'; ?>
  </div></div>
<?php require __DIR__ . '/partials/manager-shell-close.php'; ?>
