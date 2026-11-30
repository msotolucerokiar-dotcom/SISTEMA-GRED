<?php

declare(strict_types=1);

$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$csrf = $session->csrfToken();
$submissionToken = $session->issueSubmissionToken('csi_request_new');
$canClassify = $user->can('request.classify');
$canAssign = $user->can('request.assign');
?>
<!doctype html>
<html lang="es-PE">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Registrar solicitud por tercero | CSI GRED</title>
  <link rel="stylesheet" href="/assets/app.css?v=<?= (int) filemtime(dirname(__DIR__, 3) . '/public/assets/app.css') ?>">
</head>
<body class="min-h-screen bg-paper text-ink">
<a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:p-3">Saltar al contenido</a>
<header class="bg-ink text-white"><div class="mx-auto flex max-w-5xl items-center justify-between px-5 py-4"><a href="/dashboard" class="text-sm font-bold">CSI · GRED Lambayeque</a><a href="/csi/requests" class="text-sm text-slate-200 underline">Volver a solicitudes</a></div></header>
<main id="contenido" class="mx-auto max-w-4xl px-5 py-8">
  <p class="text-xs font-bold uppercase tracking-wider text-institutional-700">CSI / Registro por terceros</p>
  <h1 class="mt-2 text-3xl font-extrabold">Registrar solicitud en nombre de un trabajador</h1>
  <p class="mt-2 text-sm text-slate-600">El solicitante real y tu cuenta como registrador se conservan por separado. Puedes clasificar o asignar de forma opcional en esta misma operación.</p>
  <?php if ($formErrors !== []): ?>
  <div role="alert" class="mt-5 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-900">
    <?= $e(implode(' ', $formErrors)) ?>
  </div>
  <?php endif; ?>
  <form method="post" action="/csi/requests/new" class="mt-6 space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-card">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="_submission_token" value="<?= $e($submissionToken) ?>">
    <div class="grid gap-4 sm:grid-cols-2">
      <label class="block text-sm font-semibold">Solicitante real
        <select id="csi-requester" name="requester" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3">
          <option value="">Selecciona un trabajador activo</option>
          <?php foreach ($workers as $worker): ?>
            <option value="<?= (int) $worker['id'] ?>" data-area="<?= (int) ($worker['area_id'] ?? 0) ?>" <?= (string) ($form['requester'] ?? '') === (string) $worker['id'] ? 'selected' : '' ?>><?= $e($worker['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="block text-sm font-semibold">Oficina de atención
        <select id="csi-area" name="area" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3">
          <option value="">Selecciona una oficina</option>
          <?php foreach ($areas as $area): ?>
            <option value="<?= (int) $area['id'] ?>" <?= (string) ($form['area'] ?? '') === (string) $area['id'] ? 'selected' : '' ?>><?= $e($area['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="block text-sm font-semibold">Canal de recepción
        <select name="channel" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3">
          <option value="">Selecciona un canal</option>
          <?php foreach (['phone' => 'Llamada', 'whatsapp' => 'WhatsApp', 'in_person' => 'Presencial', 'web' => 'Web', 'other' => 'Otro'] as $val => $label): ?>
            <option value="<?= $val ?>" <?= ($form['channel'] ?? '') === $val ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="block text-sm font-semibold">Código patrimonial (opcional)
        <input type="text" name="asset" maxlength="80" value="<?= $e($form['asset'] ?? '') ?>" placeholder="Ej. PAT-2026-001" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3">
      </label>
    </div>
    <label class="block text-sm font-semibold">Asunto
      <input type="text" name="title" required minlength="5" maxlength="180" value="<?= $e($form['title'] ?? '') ?>" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3">
    </label>
    <label class="block text-sm font-semibold">Descripción del problema
      <textarea name="description" required minlength="10" maxlength="5000" rows="4" class="mt-1 w-full rounded-lg border border-slate-300 p-3"><?= $e($form['description'] ?? '') ?></textarea>
    </label>
    <?php if ($canClassify || $canAssign): ?>
    <fieldset class="border-t border-slate-200 pt-5">
      <legend class="text-base font-bold text-ink">Clasificación y asignación inicial (opcional)</legend>
      <p class="mt-1 text-xs text-slate-600">Si algún dato aún se desconoce, déjalo sin definir; la solicitud aparecerá en la bandeja de decisiones.</p>
      <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <?php if ($canClassify): ?>
        <label class="block text-sm font-semibold">Tipo (opcional)
          <select name="type" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3">
            <option value="">Sin definir</option>
            <?php foreach (['incident' => 'Incidencia', 'service' => 'Solicitud de servicio', 'consultation' => 'Consulta'] as $val => $label): ?>
              <option value="<?= $val ?>" <?= ($form['type'] ?? '') === $val ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="block text-sm font-semibold">Categoría (opcional)
          <select name="category" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3">
            <option value="">Sin definir</option>
            <?php foreach ($categories as $category): ?>
              <option value="<?= (int) $category['id'] ?>" <?= (string) ($form['category'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>><?= $e($category['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="block text-sm font-semibold">Prioridad (opcional)
          <select name="priority" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3">
            <option value="">Sin definir</option>
            <?php foreach ($priorities as $priority): ?>
              <option value="<?= (int) $priority['id'] ?>" <?= (string) ($form['priority'] ?? '') === (string) $priority['id'] ? 'selected' : '' ?>><?= $e($priority['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <?php endif; ?>
        <?php if ($canAssign): ?>
        <label class="block text-sm font-semibold">Asignar a (opcional)
          <select name="technician" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3">
            <option value="">Sin asignar</option>
            <?php foreach ($technicians as $technician): ?>
              <option value="<?= (int) $technician['id'] ?>" <?= (string) ($form['technician'] ?? '') === (string) $technician['id'] ? 'selected' : '' ?>><?= $e($technician['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <?php endif; ?>
      </div>
      <label class="mt-4 block text-sm font-semibold">Orientación inicial interna (opcional)
        <textarea name="initial_note" maxlength="2000" rows="2" placeholder="Visible solo para el equipo CSI." class="mt-1 w-full rounded-lg border border-slate-300 p-3"><?= $e($form['initial_note'] ?? '') ?></textarea>
      </label>
    </fieldset>
    <?php endif; ?>
    <div class="flex flex-wrap gap-3 pt-2">
      <button type="submit" class="min-h-11 rounded-lg bg-institutional-700 px-5 font-bold text-white hover:bg-institutional-800">Registrar solicitud</button>
      <a href="/csi/requests" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-4 font-semibold text-slate-700">Cancelar</a>
    </div>
  </form>
</main>
<script>
document.getElementById('csi-requester')?.addEventListener('change', e => {
  const areaId = e.target.selectedOptions[0]?.dataset.area;
  const areaSelect = document.getElementById('csi-area');
  if (areaId && areaId !== '0' && areaSelect && [...areaSelect.options].some(o => o.value === areaId)) {
    areaSelect.value = areaId;
  }
});
</script>
</body>
</html>
