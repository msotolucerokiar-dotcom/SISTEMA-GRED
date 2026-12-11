<?php
declare(strict_types=1);
$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$communicationLabels = [
    'urgent_follow_up' => 'Necesito atención urgente',
    'problem_persists' => 'El problema continúa',
    'cancel_request' => 'Ya no necesito asistencia',
];
$pendingTypes = [];
foreach ($workerCommunications as $communication) {
    if ($communication['pending']) { $pendingTypes[$communication['type']] = true; }
}
$activeRequest = in_array($request['status_code'], ['pending', 'in_progress', 'waiting'], true);
$solutionFollowUp = in_array($request['status_code'], ['resolved', 'closed'], true) && $solution !== null;
?>
<section id="comunicaciones" class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6" aria-labelledby="comunicaciones-titulo">
    <h2 id="comunicaciones-titulo" class="text-xl font-bold">¿Necesitas contarnos algo más?</h2>
    <p class="mt-2 max-w-3xl text-base leading-6 text-slate-600">Estos mensajes no cambian el estado ni la prioridad de tu solicitud. El CSI los revisará y registrará el siguiente paso.</p>
    <?php if ($workerCommunications !== []): ?>
        <ol class="mt-4 space-y-3" aria-label="Mensajes de seguimiento">
            <?php foreach ($workerCommunications as $communication): ?>
                <?php $label = $communicationLabels[$communication['type']] ?? 'Mensaje de seguimiento'; ?>
                <li class="rounded-xl border <?= $communication['pending'] ? 'border-amber-200 bg-amber-50' : 'border-slate-200 bg-slate-50' ?> p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2"><strong><?= $e($label) ?></strong><span class="rounded-full px-3 py-1 text-sm font-semibold <?= $communication['pending'] ? 'bg-white text-amber-900' : 'bg-white text-emerald-800' ?>"><?= $communication['pending'] ? 'Pendiente de revisión' : 'Revisada por CSI' ?></span></div>
                    <?php if (is_string($communication['observation']) && $communication['observation'] !== ''): ?><p class="mt-2 whitespace-pre-wrap break-words text-sm leading-6 text-slate-700"><?= $e($communication['observation']) ?></p><?php endif; ?>
                    <p class="mt-2 text-sm text-slate-600"><time datetime="<?= $e($communication['created_at']) ?>"><?= $e((new DateTimeImmutable($communication['created_at']))->setTimezone(new DateTimeZone('America/Lima'))->format('d/m/Y H:i')) ?></time><?php if (!$communication['pending'] && $communication['reviewed_at'] !== null): ?> · Revisada el <?= $e((new DateTimeImmutable($communication['reviewed_at']))->setTimezone(new DateTimeZone('America/Lima'))->format('d/m/Y H:i')) ?><?php endif; ?></p>
                    <?php if (!$communication['pending'] && is_string($communication['review_observation']) && $communication['review_observation'] !== ''): ?><p class="mt-3 rounded-lg border border-emerald-100 bg-emerald-50 p-3 text-sm leading-6 text-emerald-950"><strong>Respuesta del CSI:</strong> <?= $e($communication['review_observation']) ?></p><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
    <?php if ($activeRequest || $solutionFollowUp): ?>
        <div class="mt-5 grid gap-4 md:grid-cols-2">
            <?php if ($activeRequest): ?>
                <?php foreach ([['urgent_follow_up', 'Necesito atención urgente', 'Si el problema te impide continuar tu trabajo, pide al CSI que revise el caso pronto.'], ['cancel_request', 'Ya no necesito asistencia', 'Envía esta solicitud si el apoyo ya no hace falta. El CSI confirmará cualquier cambio.']] as [$type, $title, $description]): ?>
                    <form method="post" action="/requests/<?= rawurlencode($request['public_code']) ?>/communications" class="rounded-xl border border-slate-200 p-4">
                        <input type="hidden" name="_csrf" value="<?= $e($session->csrfToken()) ?>"><input type="hidden" name="type" value="<?= $e($type) ?>">
                        <h3 class="font-bold"><?= $e($title) ?></h3><p class="mt-1 text-sm leading-6 text-slate-600"><?= $e($description) ?></p>
                        <?php if (isset($pendingTypes[$type])): ?><p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm font-semibold text-amber-900" role="status">Ya enviaste este mensaje. Sigue pendiente de revisión.</p>
                        <?php else: ?><label class="mt-3 block text-sm font-semibold" for="observation-<?= $e($type) ?>">¿Quieres agregar un comentario? <span class="font-normal text-slate-600">(opcional)</span><textarea id="observation-<?= $e($type) ?>" name="observation" maxlength="500" rows="2" class="mt-2 min-h-24 w-full rounded-lg border border-slate-300 p-3 text-base" placeholder="Por ejemplo: no puedo ingresar al sistema para atender al público."></textarea></label><?php if (isset($formErrors[$type])): ?><p role="alert" class="mt-2 text-sm font-semibold text-red-800"><?= $e($formErrors[$type]) ?></p><?php endif; ?><button class="mt-3 inline-flex min-h-12 w-full items-center justify-center rounded-lg bg-institutional-700 px-4 font-bold text-white hover:bg-institutional-800 sm:w-auto" type="submit">Enviar mensaje al CSI</button><?php endif; ?>
                    </form>
                <?php endforeach; ?>
            <?php elseif ($solutionFollowUp): ?>
                <?php $type = 'problem_persists'; ?>
                <form method="post" action="/requests/<?= rawurlencode($request['public_code']) ?>/communications" class="rounded-xl border border-slate-200 p-4">
                    <input type="hidden" name="_csrf" value="<?= $e($session->csrfToken()) ?>"><input type="hidden" name="type" value="<?= $type ?>">
                    <h3 class="font-bold">El problema continúa</h3><p class="mt-1 text-sm leading-6 text-slate-600">Cuéntale al CSI si la solución no resolvió el problema. El caso no se reabre automáticamente.</p>
                    <?php if (isset($pendingTypes[$type])): ?><p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm font-semibold text-amber-900" role="status">Ya enviaste este mensaje. Sigue pendiente de revisión.</p>
                    <?php else: ?><label class="mt-3 block text-sm font-semibold" for="observation-persists">¿Qué sigue ocurriendo? <span class="font-normal text-slate-600">(opcional)</span><textarea id="observation-persists" name="observation" maxlength="500" rows="2" class="mt-2 min-h-24 w-full rounded-lg border border-slate-300 p-3 text-base" placeholder="Cuéntanos qué pasa ahora."></textarea></label><?php if (isset($formErrors[$type])): ?><p role="alert" class="mt-2 text-sm font-semibold text-red-800"><?= $e($formErrors[$type]) ?></p><?php endif; ?><button class="mt-3 inline-flex min-h-12 w-full items-center justify-center rounded-lg bg-institutional-700 px-4 font-bold text-white hover:bg-institutional-800 sm:w-auto" type="submit">Avisar al CSI</button><?php endif; ?>
                </form>
                <?php if (isset($formErrors[$type])): ?><p role="alert" class="mt-2 text-sm font-semibold text-red-800"><?= $e($formErrors[$type]) ?></p><?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
