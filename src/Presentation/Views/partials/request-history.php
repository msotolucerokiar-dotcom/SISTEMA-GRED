<?php
declare(strict_types=1);
$actionLabels = require __DIR__ . '/history-action-labels.php';
$communicationLabels = [
    'urgent_follow_up' => 'Necesita atención urgente',
    'problem_persists' => 'El problema continúa',
    'cancel_request' => 'Ya no necesita asistencia',
];
?>
<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6" aria-labelledby="historial">
    <h2 id="historial" class="text-xl font-bold">Acontecimientos de la solicitud</h2>
    <?php if ($history === []): ?><p class="mt-3 text-slate-600">Aún no hay movimientos registrados.</p>
    <?php else: ?><ol class="mt-5 space-y-5 border-l-2 border-institutional-100 pl-6">
        <?php foreach ($history as $event): ?>
            <?php
            $actionLabel = $event['action'] === 'worker_communication'
                ? 'Mensaje del trabajador: ' . ($communicationLabels[$event['details']['communication_type'] ?? ''] ?? 'seguimiento')
                : ($event['action'] === 'worker_communication_reviewed'
                    ? 'CSI revisó un mensaje del trabajador'
                    : ($event['action'] === 'task_approved' && ($event['details']['recording_mode'] ?? '') === 'supervisor_verified'
                        ? 'Participación registrada y verificada por el supervisor'
                        : ($actionLabels[$event['action']] ?? 'Acción registrada')));
            $effectiveAt = $event['occurred_at'] ?? $event['created_at'];
            ?>
            <li class="relative"><span aria-hidden="true" class="absolute -left-[31px] top-1 h-3 w-3 rounded-full bg-institutional-700"></span>
                <h3 class="font-bold"><?= $e($actionLabel) ?></h3>
                <p class="mt-1 text-sm text-slate-600"><?= $e(\App\Presentation\DisplayName::withoutDemoMarker($event['actor_name'])) ?> · <time datetime="<?= $e($effectiveAt) ?>"><?= $e($localDate($effectiveAt)) ?></time><?php if ($event['occurred_at'] !== null): ?> · Registrado el <?= $e($localDate($event['created_at'])) ?><?php endif; ?></p>
                <?php if (is_string($event['details']['observation'] ?? null) && $event['details']['observation'] !== ''): ?><p class="mt-2 whitespace-pre-wrap break-words text-sm leading-6 text-slate-700"><?= $e($event['details']['observation']) ?></p><?php endif; ?>
                <?php if (isset($event['details']['work_impact'])): ?><p class="mt-2 text-sm text-slate-700">Impacto indicado por el trabajador: <?= $e(['yes' => 'no puede continuar', 'no' => 'puede continuar', 'unsure' => 'no está seguro'][$event['details']['work_impact']] ?? 'no especificado') ?>. Esta respuesta no cambia la prioridad automáticamente.</p><?php endif; ?>
                <?php if (($event['details']['support_type'] ?? '') === 'technical_recommendation'): ?>
                    <dl class="mt-3 grid gap-2 rounded-lg bg-slate-50 p-3 text-sm sm:grid-cols-2"><?php foreach (['asset_or_service' => 'Equipo o servicio', 'asset_code' => 'Código patrimonial', 'diagnosis' => 'Diagnóstico', 'technical_limit' => 'Limitación técnica', 'actions_taken' => 'Acciones realizadas', 'recommendation' => 'Recomendación', 'continuation_condition' => 'Condición para continuar'] as $field => $label): ?><?php if (!empty($event['details'][$field])): ?><div><dt class="font-bold"><?= $label ?></dt><dd class="whitespace-pre-wrap break-words"><?= $e((string) $event['details'][$field]) ?></dd></div><?php endif; ?><?php endforeach; ?></dl>
                    <?php if ($user->can('request.view_all')): ?><a class="mt-2 inline-flex min-h-10 items-center font-semibold text-institutional-700 underline" href="/csi/requests/<?= rawurlencode($request['public_code']) ?>/recommendation.pdf">Descargar resumen técnico en PDF</a><?php endif; ?>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol><?php endif; ?>
</section>
