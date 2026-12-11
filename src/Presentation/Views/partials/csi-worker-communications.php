<?php
declare(strict_types=1);
$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
if ($workerCommunications === []) { return; }
$communicationLabels = [
    'urgent_follow_up' => 'Necesita atención urgente',
    'problem_persists' => 'El problema continúa después de la solución',
    'cancel_request' => 'Ya no necesita asistencia',
];
?>
<section id="comunicaciones-trabajador" class="mt-5 rounded-2xl border border-amber-200 bg-white p-5 shadow-card sm:p-6" aria-labelledby="comunicaciones-trabajador-titulo">
    <h2 id="comunicaciones-trabajador-titulo" class="text-lg font-bold">Mensajes del trabajador</h2>
    <p class="mt-1 text-sm leading-6 text-slate-600">Leer una notificación no marca el mensaje como atendido. Registra una decisión para cerrar su revisión; la prioridad y el estado solo cambian mediante las acciones habituales autorizadas.</p>
    <?php if ($workerCommunications === []): ?><p class="mt-3 rounded-lg bg-slate-50 p-4 text-slate-600">No hay mensajes de seguimiento.</p>
    <?php else: ?><ol class="mt-4 space-y-3">
        <?php foreach ($workerCommunications as $communication): ?>
            <?php $label = $communicationLabels[$communication['type']] ?? 'Mensaje de seguimiento'; ?>
            <li class="rounded-xl border <?= $communication['pending'] ? 'border-amber-200 bg-amber-50' : 'border-slate-200 bg-slate-50' ?> p-4">
                <div class="flex flex-wrap items-start justify-between gap-2"><h3 class="font-bold"><?= $e($label) ?></h3><span class="rounded-full bg-white px-3 py-1 text-sm font-semibold <?= $communication['pending'] ? 'text-amber-900' : 'text-emerald-800' ?>"><?= $communication['pending'] ? 'Pendiente' : 'Revisada' ?></span></div>
                <?php if (is_string($communication['observation']) && $communication['observation'] !== ''): ?><p class="mt-2 whitespace-pre-wrap break-words text-sm leading-6"><?= $e($communication['observation']) ?></p><?php endif; ?>
                <p class="mt-2 text-sm text-slate-600">Por <?= $e(\App\Presentation\DisplayName::withoutDemoMarker($communication['actor_name'])) ?> · <?= $e((new DateTimeImmutable($communication['created_at']))->setTimezone(new DateTimeZone('America/Lima'))->format('d/m/Y H:i')) ?></p>
                <?php if ($communication['pending'] && $user->roleCode === 'csi_manager' && $user->can('request.view_all')): ?>
                    <form method="post" action="/csi/requests/<?= rawurlencode($request['public_code']) ?>/worker-communications/<?= (int) $communication['id'] ?>/review" class="mt-4 border-t border-amber-200 pt-4">
                        <input type="hidden" name="_csrf" value="<?= $e($session->csrfToken()) ?>">
                        <?php if (isset($formErrors['worker_communication_review'])): ?><p role="alert" class="mb-3 rounded-lg bg-red-50 p-3 text-sm font-semibold text-red-900"><?= $e($formErrors['worker_communication_review']) ?></p><?php endif; ?>
                        <label class="block text-sm font-semibold" for="communication-review-<?= (int) $communication['id'] ?>">Decisión o siguiente paso comunicado<textarea id="communication-review-<?= (int) $communication['id'] ?>" name="observation" required minlength="5" maxlength="500" rows="2" class="mt-2 min-h-24 w-full rounded-lg border border-slate-300 bg-white p-3 text-base" placeholder="Por ejemplo: se revisará con el técnico asignado."></textarea></label>
                        <button type="submit" class="mt-3 inline-flex min-h-11 items-center rounded-lg bg-institutional-700 px-4 font-bold text-white hover:bg-institutional-800">Registrar revisión</button>
                    </form>
                <?php elseif (!$communication['pending']): ?><p class="mt-2 text-sm text-slate-700">Revisada por <?= $e(\App\Presentation\DisplayName::withoutDemoMarker($communication['reviewer_name'] ?? 'CSI')) ?> · <?= $e((new DateTimeImmutable($communication['reviewed_at']))->setTimezone(new DateTimeZone('America/Lima'))->format('d/m/Y H:i')) ?></p><p class="mt-1 whitespace-pre-wrap break-words text-sm text-slate-600"><?= $e($communication['review_observation'] ?? '') ?></p><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol><?php endif; ?>
</section>
