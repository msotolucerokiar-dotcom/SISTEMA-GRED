<?php
declare(strict_types=1);

$zone = new DateTimeZone('America/Lima');
$today = (new DateTimeImmutable('now', $zone))->format('Y-m-d');
$yesterday = (new DateTimeImmutable('yesterday', $zone))->format('Y-m-d');
$activityLabels = [
    'created' => ['Nueva solicitud registrada', 'Pendiente', 'new'],
    'assigned' => ['Solicitud asignada', 'Asignada', 'assigned'],
    'reassigned' => ['Solicitud reasignada', 'Reasignada', 'assigned'],
    'self_assigned' => ['Solicitud autoasignada', 'Autoasignada', 'assigned'],
    'classified' => ['Solicitud clasificada', 'Clasificada', 'classified'],
    'started' => ['Atención iniciada', 'En atención', 'progress'],
    'quick_started' => ['Atención rápida iniciada', 'Atención rápida', 'progress'],
    'note' => ['Avance registrado', 'Avance', 'progress'],
    'internal_note' => ['Nota interna del CSI', 'Interna', 'classified'],
    'support_note' => ['Apoyo técnico del Responsable CSI', 'Apoyo CSI', 'classified'],
    'wait' => ['Atención puesta en espera', 'En espera', 'classified'],
    'impediment' => ['Impedimento comunicado', 'Impedimento', 'classified'],
    'resume' => ['Atención reanudada', 'Reanudada', 'progress'],
    'resolved' => ['Solicitud solucionada', 'Solucionada', 'resolved'],
    'retrospective_resolved' => ['Registro retrospectivo solucionado', 'Retrospectiva', 'resolved'],
    'reopen' => ['Solicitud reabierta', 'Reabierta', 'progress'],
    'cancel' => ['Solicitud cancelada', 'Cancelada', 'cancelled'],
    'asset_recorded' => ['Código patrimonial registrado', 'Patrimonial', 'classified'],
    'task_delegated' => ['Tarea delegada', 'Delegada', 'assigned'],
    'task_submitted' => ['Tarea enviada a validar', 'Por validar', 'progress'],
    'task_returned' => ['Tarea devuelta para corrección', 'Devuelta', 'classified'],
    'task_resubmitted' => ['Tarea reenviada para validación', 'Reenviada', 'progress'],
    'task_approved' => ['Tarea validada', 'Validada', 'resolved'],
    'task_cancelled' => ['Tarea cancelada', 'Cancelada', 'cancelled'],
    'tasks_cancelled' => ['Tareas canceladas con motivo', 'Canceladas', 'cancelled'],
    'tasks_transferred' => ['Tareas transferidas', 'Transferidas', 'assigned'],
    'tasks_kept' => ['Supervisión de tareas conservada', 'Conservadas', 'assigned'],
];
$activityDescription = static function (array $item): string {
    $actor = \App\Presentation\DisplayName::withoutDemoMarker($item['actor_name']);
    $technician = $item['technician_name'] === null ? 'el personal técnico' : \App\Presentation\DisplayName::withoutDemoMarker($item['technician_name']);
    $intern = $item['intern_name'] === null ? 'un practicante' : \App\Presentation\DisplayName::withoutDemoMarker($item['intern_name']);
    return match ($item['action']) {
        'created' => 'Registrada por ' . \App\Presentation\DisplayName::withoutDemoMarker($item['requester_name']) . ' · ' . $item['area_name'],
        'assigned' => 'Asignada a ' . $technician . ' por ' . $actor,
        'reassigned' => 'De ' . ($item['previous_name'] === null ? 'responsable anterior' : \App\Presentation\DisplayName::withoutDemoMarker($item['previous_name'])) . ' a ' . $technician . ' por ' . $actor,
        'self_assigned' => 'Tomada desde bandeja disponible por ' . $actor,
        'classified' => 'Clasificación actualizada por ' . $actor,
        'started', 'quick_started' => $actor . ' comenzó la atención',
        'note' => 'Avance técnico registrado por ' . $actor,
        'internal_note' => 'Nota interna registrada por ' . $actor,
        'support_note' => 'Orientación/apoyo técnico del Responsable CSI (' . $actor . ')',
        'wait' => 'Puesta en espera por ' . $actor,
        'impediment' => 'Impedimento comunicado por ' . $actor,
        'resume' => 'Atención reanudada por ' . $actor,
        'resolved' => 'Solución registrada por ' . $actor,
        'retrospective_resolved' => 'Atención retrospectiva registrada por ' . $actor,
        'reopen' => 'Solicitud reabierta por ' . $actor,
        'cancel' => 'Solicitud cancelada por ' . $actor,
        'asset_recorded' => 'Código patrimonial actualizado por ' . $actor,
        'task_delegated' => 'Tarea asignada a ' . $intern . ' por ' . $actor,
        'task_submitted' => $intern . ' envió su trabajo para validación',
        'task_returned' => 'Tarea devuelta para corrección por ' . $actor,
        'task_resubmitted' => $intern . ' reenvió su trabajo para validación',
        'task_approved' => 'Trabajo validado por ' . $actor,
        'task_cancelled' => 'Tarea cancelada por ' . $actor,
        'tasks_cancelled' => 'Tareas abiertas canceladas explícitamente por ' . $actor,
        'tasks_transferred' => 'Tareas transferidas a ' . $technician . ' por ' . $actor,
        'tasks_kept' => 'Supervisión de tareas conservada por ' . $actor,
        default => 'Movimiento registrado por ' . $actor,
    };
};
?>
<section class="manager-followup rounded-2xl border border-slate-200 bg-white p-4 shadow-card sm:p-6" aria-labelledby="manager-follow-up">
  <div class="manager-activity__heading"><div class="manager-activity__title"><?php if (empty($activityFullPage)): ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><?php else: ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="m5 13 4-4 3 5 3-3 4 3"/></svg><?php endif; ?><div><h2 id="manager-follow-up"><?= !empty($activityFullPage) ? 'Historial de actividad' : 'Actividad reciente' ?></h2><p><?= !empty($activityFullPage) ? 'Últimos movimientos de solicitudes del CSI' : 'Últimos movimientos de las solicitudes y tareas' ?></p></div></div><?php if (!empty($activityFullPage)): ?><span class="manager-activity__period">Todos</span><?php else: ?><a class="manager-activity__all" href="/csi/activity">Historial completo <span aria-hidden="true">→</span></a><?php endif; ?></div>
  <?php if ($managerActivity === []): ?><p class="manager-activity__empty">Todavía no hay movimientos registrados.</p><?php else: ?>
  <ol class="manager-activity__list">
    <?php foreach (!empty($activityFullPage) ? $managerActivity : array_slice($managerActivity, 0, 3) as $item): ?>
      <?php
        [$title, $badge, $style] = $activityLabels[$item['action']] ?? ['Actividad registrada', 'Actualizada', 'classified'];
        $eventAt = (new DateTimeImmutable($item['event_at']))->setTimezone($zone);
        $date = $eventAt->format('Y-m-d');
        $timeLabel = $date === $today ? $eventAt->format('H:i') : ($date === $yesterday ? 'Ayer, ' . $eventAt->format('H:i') : $eventAt->format('d/m/Y, H:i'));
        $compactSummary = match ($item['action']) {
            'created' => 'Se registró la solicitud',
            'resolved' => \App\Presentation\DisplayName::withoutDemoMarker($item['actor_name']) . ' registró solución en',
            'task_submitted' => 'Intervención enviada a validación en',
            default => $title . ' en',
        };
      ?>
      <li class="manager-activity__item manager-activity__item--<?= $e($style) ?>"><span class="manager-activity__icon" aria-hidden="true"><?php if ($style === 'new'): ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg><?php elseif ($style === 'assigned'): ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-4 2-6 6-6 2 0 4 1 5 3M16 16h6m-3-3v6"/></svg><?php elseif ($style === 'progress'): ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m14 4-8 9 4 1-1 6 9-10-4-1 1-5"/></svg><?php elseif ($style === 'resolved'): ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 5 5 9-10"/></svg><?php else: ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M8 12h8"/></svg><?php endif; ?></span><div class="manager-activity__content"><?php if (empty($activityFullPage)): ?><p class="manager-activity__summary"><?= $e($compactSummary) ?> <a href="/csi/requests/<?= rawurlencode($item['public_code']) ?><?= str_starts_with($item['action'], 'task_') ? '#tareas-colaboracion' : '' ?>"><?= $e($item['public_code']) ?></a><?php if ($item['action'] === 'created'): ?> — <?= $e($item['area_name']) ?><?php endif; ?></p><?php else: ?><div class="manager-activity__line"><h3><?= $e($title) ?></h3><time datetime="<?= $e($eventAt->format(DATE_ATOM)) ?>"><?= $e($timeLabel) ?></time></div><p><a href="/csi/requests/<?= rawurlencode($item['public_code']) ?><?= str_starts_with($item['action'], 'task_') ? '#tareas-colaboracion' : '' ?>"><?= $e($item['public_code']) ?></a> · <?= $e($activityDescription($item)) ?></p><span class="manager-activity__badge"><?= $e($badge) ?></span><?php endif; ?></div><?php if (empty($activityFullPage)): ?><time class="manager-activity__compact-time" datetime="<?= $e($eventAt->format(DATE_ATOM)) ?>"><?= $e($timeLabel) ?></time><?php endif; ?></li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>
  <?php if (!empty($activityFullPage)): ?><div class="manager-activity__footer"><a href="/dashboard#manager-follow-up">Volver al panel <span aria-hidden="true">→</span></a></div><?php else: ?><div class="manager-activity__footer"><a href="/csi/activity">Ver toda la actividad <span aria-hidden="true">→</span></a></div><?php endif; ?>
</section>
