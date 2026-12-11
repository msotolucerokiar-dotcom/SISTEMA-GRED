<?php
declare(strict_types=1);
$statusIds = array_column($managerStatuses ?? [], 'id', 'code');
$waitingStatusId = (int) ($statusIds['waiting'] ?? 0);
$inProgressStatusId = (int) ($statusIds['in_progress'] ?? 0);
$teamPending = array_sum(array_map(static fn (array $member): int => (int) $member['pending_count'], $managerWorkload));
$teamWaiting = array_sum(array_map(static fn (array $member): int => (int) $member['waiting_count'], $managerWorkload));
$teamProgress = array_sum(array_map(static fn (array $member): int => (int) $member['in_progress_count'], $managerWorkload));
$teamActive = array_sum(array_map(static fn (array $member): int => (int) $member['open_count'], $managerWorkload));
$teamAssignedTasks = count(array_filter($teamTasks, static fn (array $task): bool => $task['state'] === 'assigned'));
$teamReturnedTasks = count(array_filter($teamTasks, static fn (array $task): bool => $task['state'] === 'returned'));
$teamValidatingTasks = count($teamValidationsGlobal ?? []);
$teamMax = max(1, ...array_map(static fn (array $member): int => (int) $member['open_count'], $managerWorkload));
$teamScope = ($_GET['team_scope'] ?? '') === 'loaded' ? 'loaded' : 'all';
$teamVisibleWorkload = $teamScope === 'loaded' ? array_values(array_filter($managerWorkload, static fn (array $member): bool => (int) $member['open_count'] > 0)) : $managerWorkload;
$teamVisibleTotal = array_sum(array_map(static fn (array $member): int => (int) $member['open_count'], $teamVisibleWorkload));
$teamVisiblePending = array_sum(array_map(static fn (array $member): int => (int) $member['pending_count'], $teamVisibleWorkload));
$teamVisibleWaiting = array_sum(array_map(static fn (array $member): int => (int) $member['waiting_count'], $teamVisibleWorkload));
$teamVisibleProgress = array_sum(array_map(static fn (array $member): int => (int) $member['in_progress_count'], $teamVisibleWorkload));
$teamVisibleStale = array_sum(array_map(static fn (array $member): int => (int) $member['stale_count'], $teamVisibleWorkload));
$taskStateLabels = [
    'assigned' => 'Asignada',
    'submitted' => 'Enviada para validación',
    'returned' => 'Devuelta para corrección',
    'approved' => 'Aprobada',
    'cancelled' => 'Cancelada',
];
$validationScope = ($_GET['scope'] ?? '') === 'all' ? 'all' : 'own';
$csrfTeam = $session->csrfToken();
?>
<div class="team-page">
  <header class="team-page__header"><div><h1><?= in_array($teamTab, ['tasks', 'validation'], true) ? 'Tareas y validaciones' : 'Equipo CSI' ?></h1><p><?= in_array($teamTab, ['tasks', 'validation'], true) ? 'Consulta entregas, correcciones y validaciones de tareas delegadas.' : 'Organiza la disponibilidad, la carga de trabajo y las transferencias del equipo.' ?></p></div><?php if ($teamTab === 'workload'): ?><a href="/csi/intern-supervision" class="csi-retro-link">Relaciones de supervisión</a><?php endif; ?></header>
  <?php if (in_array($_GET['saved'] ?? null, ['availability', 'transfer'], true)): ?><p role="status" class="mt-3 rounded-lg border border-green-200 bg-green-50 p-3 text-sm font-semibold text-green-900">Cambio registrado correctamente.</p><?php endif; ?>
  <?php if (($transferFrom ?? 0) > 0): ?><section class="team-panel" aria-labelledby="batch-transfer-title"><header><div><h2 id="batch-transfer-title">Revisar y transferir trabajos pendientes</h2><p>Selecciona las solicitudes, el nuevo responsable y una decisión para cada tarea abierta. La confirmación se aplica a todo el lote en una sola transacción.</p></div><a class="team-action" href="/dashboard?section=team&amp;tab=workload">Cancelar</a></header>
    <?php if (($teamTransferCandidates ?? []) === []): ?><p class="team-empty">Este integrante no tiene solicitudes activas para transferir.</p><?php else: ?><form method="post" action="/csi/team/transfer-batch" class="space-y-4 p-4"><input type="hidden" name="_csrf" value="<?= $e($csrfTeam) ?>">
      <fieldset class="team-transfer-step"><legend>Paso 1 · Selecciona los casos y define sus tareas abiertas</legend><p>Activa únicamente las solicitudes que cambiarán de responsable. Si un caso tiene tareas, elige cómo conservarlas, transferirlas o cancelarlas.</p><div class="space-y-3"><?php foreach ($teamTransferCandidates as $candidate): ?><fieldset class="rounded-xl border border-slate-200 p-3" data-batch-case><legend class="px-1"><label class="flex items-center gap-2 font-bold"><input type="checkbox" name="codes[]" value="<?= $e($candidate['public_code']) ?>" checked data-batch-selection> <?= $e($candidate['public_code']) ?> · <?= $e($candidate['title']) ?></label></legend><p class="text-sm text-slate-600"><?= $e($candidate['area_name'] ?? '') ?> · <?= $e($candidate['status_name'] ?? '') ?></p>
        <?php foreach ($candidate['open_tasks'] as $task): ?><div class="mt-3 grid gap-2 rounded-lg bg-slate-50 p-3 sm:grid-cols-[1fr_14rem_1fr]"><span class="text-sm"><strong>Tarea <?= (int) $task['id'] ?></strong> · <?= $e(\App\Presentation\DisplayName::withoutDemoMarker($task['intern_name'])) ?> · <?= $e($taskStateLabels[$task['state']] ?? $task['state']) ?></span><label class="text-sm">Tratamiento<select required name="task_policies[<?= $e($candidate['public_code']) ?>][<?= (int) $task['id'] ?>][policy]" class="mt-1 min-h-10 w-full rounded-lg border border-slate-300 bg-white px-2"><option value="">Selecciona</option><option value="keep_if_valid">Conservar supervisor vigente</option><option value="transfer_supervisor">Transferir supervisión al nuevo responsable</option><option value="cancel_with_reason">Cancelar tarea</option></select></label><label class="text-sm">Motivo si se cancela<input name="task_policies[<?= $e($candidate['public_code']) ?>][<?= (int) $task['id'] ?>][reason]" minlength="5" maxlength="500" class="mt-1 min-h-10 w-full rounded-lg border border-slate-300 px-2"></label></div><?php endforeach; ?>
      </fieldset><?php endforeach; ?></div></fieldset><fieldset class="team-transfer-step"><legend>Paso 2 · Elige al nuevo responsable</legend><label class="block max-w-xl font-semibold">Nuevo responsable<select required name="technician" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3"><?= '<option value="">Selecciona un responsable disponible</option>' ?><?php foreach ($managerTechnicians as $target): ?><option value="<?= (int) $target['id'] ?>"><?= $e(\App\Presentation\DisplayName::withoutDemoMarker($target['name'])) ?></option><?php endforeach; ?></select></label></fieldset>
      <fieldset class="team-transfer-step"><legend>Paso 3 · Explica el motivo</legend><label class="block max-w-3xl font-semibold">Motivo de la transferencia<input required minlength="5" maxlength="500" name="reason" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3"></label><p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Paso 4 · Revisa el impacto. Si una solicitud o tarea no cumple las reglas, se cancela el lote completo y no se realizan transferencias parciales.</p><button class="team-action" type="submit">Confirmar transferencia del lote</button></fieldset></form><script src="/assets/batch-transfer.js?v=<?= (int) filemtime(dirname(__DIR__, 4) . '/public/assets/batch-transfer.js') ?>" defer></script><?php endif; ?></section><?php endif; ?>
  <nav class="team-tabs" aria-label="Secciones de equipo CSI"><a href="/dashboard?section=team&amp;tab=workload" <?= $teamTab === 'workload' ? 'aria-current="page"' : '' ?>>Equipo CSI · Carga y disponibilidad</a><a href="/dashboard?section=team&amp;tab=tasks" <?= $teamTab === 'tasks' ? 'aria-current="page"' : '' ?>>Tareas delegadas</a><a href="/dashboard?section=team&amp;tab=validation" <?= $teamTab === 'validation' ? 'aria-current="page"' : '' ?>>Validaciones (<?= count($teamValidationsOwn ?? []) ?> propias / <?= $teamValidatingTasks ?> global)</a></nav>
  <?php if ($teamTab === 'workload'): ?>
  <div class="team-kpis">
    <a href="/csi/requests?status=<?= (int) $pendingStatusId ?>&amp;assignment=assigned" class="team-kpi"><span><strong>Por atender</strong><b><?= $teamPending ?></b><small>Solicitudes sin iniciar · <?= $teamAssignedTasks ?> tareas asignadas</small></span></a>
    <a href="/csi/requests?status=<?= $inProgressStatusId ?>" class="team-kpi"><span><strong>En atención</strong><b><?= $teamProgress ?></b><small><?= $teamWaiting ?> solicitudes en espera por impedimento</small></span></a>
    <a href="/csi/requests?alert=stale" class="team-kpi"><span><strong>Sin actualización (48 h)</strong><b><?= (int) $teamStaleCount ?></b><small>Indicador informativo (no representa SLA)</small></span></a>
  </div>
  <?php if ($teamStaleCount > 0): ?><div class="team-alert" role="status"><div class="team-alert__message"><strong>Aviso informativo: sin actualización durante 48 horas</strong><span>Hay <?= (int) $teamStaleCount ?> solicitud<?= $teamStaleCount === 1 ? '' : 'es' ?> activa<?= $teamStaleCount === 1 ? '' : 's' ?> sin movimientos recientes durante 48 horas (indicador informativo, no equivale a incumplimiento).</span></div><div class="team-alert__actions"><a class="team-alert__primary" href="<?= $teamStaleExample !== null ? '/csi/requests/' . rawurlencode($teamStaleExample['public_code']) : '/csi/requests?alert=stale' ?>">Consultar solicitud →</a><a class="team-alert__secondary" href="/csi/requests?alert=stale">Ver todas</a></div></div><?php endif; ?>
  <?php else: ?><div class="team-kpis team-kpis--tasks"><a href="/dashboard?section=team&amp;tab=tasks&amp;task_state=assigned" class="team-kpi"><span><strong>Tareas delegadas</strong><b><?= $teamAssignedTasks ?></b><small>Asignadas y pendientes de entrega</small></span></a><a href="/dashboard?section=team&amp;tab=validation&amp;scope=own" class="team-kpi"><span><strong>Mis validaciones</strong><b><?= count($teamValidationsOwn ?? []) ?></b><small>Trabajos enviados para revisión directa</small></span></a><a href="/dashboard?section=team&amp;tab=tasks&amp;task_state=returned" class="team-kpi"><span><strong>Devueltas para corrección</strong><b><?= $teamReturnedTasks ?></b><small>Requieren seguimiento del responsable</small></span></a></div><?php endif; ?>
  <?php if ($teamTab === 'workload'): ?>
  <section class="team-panel team-panel--distribution"><header><div><h2>Carga y disponibilidad del equipo</h2><p><?= count($teamVisibleWorkload) ?> integrantes · <?= $teamVisibleTotal ?> solicitudes activas</p></div><div class="team-panel__controls"><form method="get" action="/dashboard"><input type="hidden" name="section" value="team"><select name="team_scope" aria-label="Filtrar integrantes" onchange="this.form.requestSubmit()"><option value="all" <?= $teamScope === 'all' ? 'selected' : '' ?>>Todo el personal CSI</option><option value="loaded" <?= $teamScope === 'loaded' ? 'selected' : '' ?>>Solo personal con carga</option></select></form></div></header>
    <div class="team-table-wrap"><table class="team-table"><thead><tr><th>Integrante</th><th>Disponibilidad</th><th>Por atender</th><th>En atención</th><th>En espera</th><th>Total activo</th><th>Sin actualización (48 h)</th><th>Acciones</th></tr></thead><tbody>
    <?php foreach ($teamVisibleWorkload as $member): ?>
      <?php
        $pending = (int) $member['pending_count'];
        $progress = (int) $member['in_progress_count'];
        $waiting = (int) $member['waiting_count'];
        $total = (int) $member['open_count'];
        $stale = (int) $member['stale_count'];
        $isAvail = !empty($member['is_available']);
        $availNote = (string) ($member['availability_note'] ?? '');
        $name = \App\Presentation\DisplayName::withoutDemoMarker($member['name']);
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $initials = mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1) . mb_substr($parts[1] ?? '', 0, 1));
      ?>
      <tr>
        <th scope="row"><span class="team-avatar"><?= $e($initials) ?></span><span><?= $e($name) ?><small><?= $member['role_code'] === 'csi_manager' ? 'Responsable CSI' : 'Locador CSI' ?><?= $progress > 0 ? ' · Atendiendo' : '' ?></small></span></th>
        <td>
          <strong><?= $isAvail ? 'Disponible' : 'No disponible' ?></strong>
          <?php if ($availNote !== ''): ?><small><?= $e($availNote) ?></small><?php endif; ?>
          <form method="post" action="/csi/team/availability" class="mt-1 flex flex-wrap gap-1">
            <input type="hidden" name="_csrf" value="<?= $e($csrfTeam) ?>">
            <input type="hidden" name="user_id" value="<?= (int) $member['id'] ?>">
            <input type="hidden" name="available" value="<?= $isAvail ? '0' : '1' ?>">
            <input type="text" name="note" maxlength="160" value="<?= $e($availNote) ?>" placeholder="Motivo (opcional)" aria-label="Motivo opcional de disponibilidad para <?= $e($name) ?>" class="text-xs border rounded px-1 py-0.5">
            <button type="submit" class="text-xs underline"><?= $isAvail ? 'Marcar no disponible' : 'Marcar disponible' ?></button>
          </form>
        </td>
        <td><a href="/csi/requests?technician=<?= (int) $member['id'] ?>&amp;status=<?= (int) $pendingStatusId ?>"><?= $pending ?></a></td>
        <td class="team-table__progress"><a href="/csi/requests?technician=<?= (int) $member['id'] ?>&amp;status=<?= $inProgressStatusId ?>"><?= $progress ?></a></td>
        <td class="team-table__waiting"><a href="/csi/requests?technician=<?= (int) $member['id'] ?>&amp;status=<?= $waitingStatusId ?>" aria-label="Ver solicitudes en espera de <?= $e($name) ?>"><?= $waiting ?></a></td>
        <td><strong><?= $total ?></strong></td>
        <td><span class="team-delay"><?= $stale ?></span></td>
        <td><a class="team-action" href="/csi/requests?technician=<?= (int) $member['id'] ?>&amp;open=1">Ver trabajos</a><?php if ($total > 0 && $user->can('request.assign')): ?> · <a class="team-action" href="/dashboard?section=team&amp;tab=workload&amp;transfer_from=<?= (int) $member['id'] ?>">Transferir en lote</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody><tfoot><tr><th scope="row">TOTAL</th><td><?= count($teamVisibleWorkload) ?> integrantes</td><td><?= $teamVisiblePending ?></td><td class="team-table__progress"><?= $teamVisibleProgress ?></td><td class="team-table__waiting"><?= $teamVisibleWaiting ?></td><td><?= $teamVisibleTotal ?></td><td><?= $teamVisibleStale ?></td><td>—</td></tr></tfoot></table></div>
  </section>
  <?php elseif ($teamTab === 'tasks'): ?>
  <section class="team-panel"><header><div><h2>Tareas delegadas</h2><p>Seguimiento de tareas con estado independiente al de la solicitud.</p></div></header>
    <form method="get" action="/dashboard" class="flex flex-wrap gap-2 p-4 border-b border-slate-200">
      <input type="hidden" name="section" value="team"><input type="hidden" name="tab" value="tasks">
      <select name="task_state" aria-label="Estado de tarea" class="border rounded px-2 py-1 text-sm"><option value="">Todos los estados</option><?php foreach ($taskStateLabels as $stCode => $stLabel): ?><option value="<?= $e($stCode) ?>" <?= ($teamTaskFilters['state'] ?? '') === $stCode ? 'selected' : '' ?>><?= $e($stLabel) ?></option><?php endforeach; ?></select>
      <select name="task_intern" aria-label="Practicante" class="border rounded px-2 py-1 text-sm"><option value="0">Todos los practicantes</option><?php foreach ($teamInterns ?? [] as $intern): ?><option value="<?= (int) $intern['id'] ?>" <?= ($teamTaskFilters['intern'] ?? 0) === (int) $intern['id'] ? 'selected' : '' ?>><?= $e($intern['name']) ?></option><?php endforeach; ?></select>
      <button type="submit" class="csi-retro-link">Filtrar</button>
    </form>
    <?php if ($teamTasks === []): ?><p class="team-empty">No hay tareas delegadas con estos filtros.</p><?php else: ?><div class="team-table-wrap"><table class="team-table"><thead><tr><th>Solicitud</th><th>Practicante</th><th>Responsable</th><th>Estado</th><th>Acción</th></tr></thead><tbody><?php foreach ($teamTasks as $task): ?><tr><td><a href="/csi/requests/<?= rawurlencode($task['public_code']) ?>"><?= $e($task['public_code']) ?></a><small><?= $e($task['title']) ?></small></td><td><?= $e(\App\Presentation\DisplayName::withoutDemoMarker($task['intern_name'])) ?></td><td><?= $e(\App\Presentation\DisplayName::withoutDemoMarker($task['responsible_name'])) ?></td><td><?= $e($taskStateLabels[$task['state']] ?? $task['state']) ?></td><td><a class="team-action" href="/csi/requests/<?= rawurlencode($task['public_code']) ?>#tareas-colaboracion">Ver tarea</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  </section>
  <?php else: ?>
  <?php $valRows = $validationScope === 'all' ? ($teamValidationsGlobal ?? []) : ($teamValidationsOwn ?? []); ?>
  <section class="team-panel"><header><div><h2>Validaciones pendientes</h2><p>Distingue tus validaciones directas del seguimiento global de trabajos enviados.</p></div><div class="flex gap-2"><a href="/dashboard?section=team&amp;tab=validation&amp;scope=own" class="csi-retro-link">Mis validaciones (<?= count($teamValidationsOwn ?? []) ?>)</a><a href="/dashboard?section=team&amp;tab=validation&amp;scope=all" class="csi-retro-link">Seguimiento global (<?= count($teamValidationsGlobal ?? []) ?>)</a></div></header><?php if ($valRows === []): ?><p class="team-empty">No hay tareas pendientes de validación en esta vista.</p><?php else: ?><div class="team-table-wrap"><table class="team-table"><thead><tr><th>Solicitud</th><th>Practicante</th><th>Responsable</th><th>Acción</th></tr></thead><tbody><?php foreach ($valRows as $task): ?><tr><td><a href="/csi/requests/<?= rawurlencode($task['public_code']) ?>"><?= $e($task['public_code']) ?></a><small><?= $e($task['title']) ?></small></td><td><?= $e(\App\Presentation\DisplayName::withoutDemoMarker($task['intern_name'])) ?></td><td><?= $e(\App\Presentation\DisplayName::withoutDemoMarker($task['responsible_name'] ?? $user->fullName)) ?></td><td><a class="team-action" href="/csi/requests/<?= rawurlencode($task['public_code']) ?>#tareas-colaboracion">Revisar tarea</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
  <?php endif; ?>
</div>
