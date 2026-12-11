<?php
declare(strict_types=1);
$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$displayName = \App\Presentation\DisplayName::withoutDemoMarker($user->fullName);
$firstName = explode(' ', $displayName)[0] ?: $displayName;
$pageTitle = 'Inicio';
$activeWorkerNav = 'home';
$statusStyles = [
    'pending' => 'bg-amber-50 text-amber-900', 'in_progress' => 'bg-blue-50 text-blue-900',
    'waiting' => 'bg-slate-100 text-slate-800', 'resolved' => 'bg-emerald-50 text-emerald-900',
    'closed' => 'bg-slate-100 text-slate-700', 'cancelled' => 'bg-slate-100 text-slate-700',
];
$ownStatusCounts = $ownStatusCounts ?? [];
$recentOwnRequests = $recentOwnRequests ?? [];
require __DIR__ . '/partials/worker-shell-open.php';
?>
<section aria-labelledby="portal-titulo">
    <p class="text-sm font-bold uppercase tracking-wider text-institutional-700">Soporte tecnológico · GRED Lambayeque</p>
    <div class="mt-2 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div><h1 id="portal-titulo" class="text-3xl font-extrabold tracking-tight sm:text-4xl">Hola, <?= $e($firstName) ?></h1><p class="mt-3 max-w-2xl text-base leading-7 text-slate-600">Cuéntanos qué necesitas. Puedes escribirlo con tus propias palabras y revisar aquí el avance de cada solicitud.</p></div>
        <?php if ($user->can('request.create')): ?><a href="/requests/new" class="inline-flex min-h-14 w-full items-center justify-center gap-3 rounded-xl bg-institutional-700 px-6 text-base font-bold text-white shadow-card hover:bg-institutional-800 sm:w-auto"><span aria-hidden="true" class="text-2xl font-normal">+</span>Solicitar asistencia</a><?php endif; ?>
    </div>
</section>

<section class="mt-7 grid gap-4 sm:grid-cols-2" aria-label="Acciones principales">
    <?php if ($user->can('request.create')): ?><a href="/requests/new" class="flex min-h-28 items-center gap-4 rounded-2xl border border-institutional-100 bg-white p-5 shadow-card hover:bg-institutional-50"><span aria-hidden="true" class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-institutional-50 text-2xl font-bold text-institutional-700">+</span><span><strong class="block text-lg">Solicitar asistencia</strong><span class="mt-1 block leading-6 text-slate-600">Describe lo que ocurre. No necesitas saber el nombre técnico.</span></span></a><?php endif; ?>
    <?php if ($user->can('request.view_own')): ?><a href="/requests" class="flex min-h-28 items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-card hover:bg-slate-50"><span aria-hidden="true" class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-slate-100 text-institutional-700"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="M8 6h12M8 12h12M8 18h12" stroke-linecap="round"/><circle cx="4" cy="6" r="1" fill="currentColor"/><circle cx="4" cy="12" r="1" fill="currentColor"/><circle cx="4" cy="18" r="1" fill="currentColor"/></svg></span><span><strong class="block text-lg">Mis solicitudes</strong><span class="mt-1 block leading-6 text-slate-600"><?= (int) ($ownStatusCounts !== [] ? array_sum($ownStatusCounts) : 0) ?> registrada<?= array_sum($ownStatusCounts ?? []) === 1 ? '' : 's' ?> · consulta el estado o la solución.</span></span></a><?php endif; ?>
</section>

<section class="mt-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6" aria-labelledby="recientes-titulo">
    <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 id="recientes-titulo" class="text-xl font-bold">Seguimiento reciente</h2><p class="mt-1 text-sm text-slate-600">Los movimientos y las soluciones aparecen en el detalle de cada solicitud.</p></div><?php if ($user->can('request.view_own')): ?><a href="/requests" class="inline-flex min-h-11 items-center rounded-lg px-3 font-semibold text-institutional-700 underline">Ver mis solicitudes</a><?php endif; ?></div>
    <?php if ($recentOwnRequests === []): ?><div class="mt-4 rounded-xl bg-slate-50 p-5"><p class="font-semibold">Todavía no hay solicitudes registradas.</p><p class="mt-1 text-slate-600">Si necesitas apoyo, puedes empezar aquí.</p><?php if ($user->can('request.create')): ?><a class="mt-3 inline-flex min-h-11 items-center font-bold text-institutional-700 underline" href="/requests/new">Solicitar asistencia</a><?php endif; ?></div>
    <?php else: ?><ol class="mt-4 divide-y divide-slate-200"><?php foreach ($recentOwnRequests as $recent): ?><li><a href="/requests/<?= rawurlencode($recent['public_code']) ?>" class="flex min-h-20 flex-wrap items-center gap-3 py-4"><span class="min-w-0 flex-1"><span class="block text-sm font-bold text-institutional-700"><?= $e($recent['public_code']) ?></span><strong class="mt-1 block break-words"><?= $e($recent['title']) ?></strong><span class="mt-1 block text-sm text-slate-600"><?= $e($recent['area_name']) ?> · <?= $e((new DateTimeImmutable($recent['created_at']))->setTimezone(new DateTimeZone('America/Lima'))->format('d/m/Y')) ?></span></span><span class="rounded-full px-3 py-2 text-sm font-semibold <?= $statusStyles[$recent['status_code']] ?? 'bg-slate-100 text-slate-700' ?>"><?= $e($recent['status_name']) ?></span><span class="text-xl text-institutional-700" aria-hidden="true">›</span></a></li><?php endforeach; ?></ol><?php endif; ?>
</section>

<section id="guia-rapida" class="mt-6 scroll-mt-5 rounded-2xl border border-institutional-100 bg-institutional-50 p-5 sm:p-6" aria-labelledby="guia-titulo"><h2 id="guia-titulo" class="text-lg font-bold">Ayuda para solicitar atención</h2><ul class="mt-3 grid gap-3 sm:grid-cols-2"><li><strong>Cuéntanos qué sucede:</strong> escribe lo que estabas haciendo y qué ocurrió.</li><li><strong>Ubicación:</strong> elige el área donde necesitas el apoyo; no cambia la de tu perfil.</li><li><strong>Foto o captura:</strong> puedes adjuntarla si ayuda a mostrar el problema. Es opcional.</li><li><strong>¿Necesitas hablar con el CSI?</strong> También puedes comunicarte por los canales que ya utilizas en tu oficina.</li></ul></section>
<?php require __DIR__ . '/partials/worker-shell-close.php'; ?>
