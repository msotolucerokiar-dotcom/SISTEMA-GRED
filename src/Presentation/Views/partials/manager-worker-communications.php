<?php
declare(strict_types=1);
$pendingWorkerCommunications = $managerPendingCommunications ?? ['items' => [], 'total' => 0];
$communicationLabels = [
    'urgent_follow_up' => 'Atención urgente',
    'problem_persists' => 'El problema continúa',
    'cancel_request' => 'Ya no requiere atención',
];
?>
<section class="mt-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-card sm:p-6" aria-labelledby="worker-communications-title">
  <header class="flex flex-wrap items-baseline justify-between gap-2 border-b border-slate-200 pb-3">
    <div><h2 id="worker-communications-title" class="text-lg font-bold">Mensajes de trabajadores pendientes</h2><p class="mt-1 text-sm text-slate-600">Comunicaciones por revisar, sin necesidad de buscar cada expediente.</p></div>
    <?php $pendingCount = (int) $pendingWorkerCommunications['total']; ?>
    <span class="text-sm text-slate-500"><?= $pendingCount ?> <?= $pendingCount === 1 ? 'pendiente' : 'pendientes' ?></span>
  </header>
  <?php if ($pendingWorkerCommunications['items'] === []): ?>
    <p class="py-5 text-sm text-slate-600">No hay comunicaciones pendientes de revisión.</p>
  <?php else: ?>
    <ul class="divide-y divide-slate-100">
      <?php foreach ($pendingWorkerCommunications['items'] as $communication): ?>
        <li class="flex flex-wrap items-center justify-between gap-3 py-4">
          <div class="min-w-0"><a class="font-semibold text-institutional-800 underline" href="/csi/requests/<?= rawurlencode((string) $communication['public_code']) ?>#comunicaciones-trabajador"><?= $e((string) $communication['public_code']) ?> · <?= $e((string) $communication['title']) ?></a>
            <p class="mt-1 text-sm text-slate-600"><?= $e($communicationLabels[$communication['type']] ?? 'Mensaje del trabajador') ?> · <?= $e((string) $communication['requester_name']) ?> · <?= $e((string) $communication['area_name']) ?></p>
            <?php if (is_string($communication['observation']) && trim($communication['observation']) !== ''): ?><p class="mt-1 text-sm text-slate-700"><?= $e((string) $communication['observation']) ?></p><?php endif; ?>
          </div>
          <a class="shrink-0 rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-institutional-800" href="/csi/requests/<?= rawurlencode((string) $communication['public_code']) ?>#comunicaciones-trabajador">Revisar</a>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if ($pendingWorkerCommunications['total'] > count($pendingWorkerCommunications['items'])): ?><p class="border-t border-slate-200 pt-3 text-sm text-slate-600">Se muestran los <?= count($pendingWorkerCommunications['items']) ?> m&aacute;s antiguos. Abre la bandeja de notificaciones para continuar con los restantes.</p><?php endif; ?>
  <?php endif; ?>
</section>
