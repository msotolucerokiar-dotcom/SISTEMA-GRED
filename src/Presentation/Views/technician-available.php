<?php

declare(strict_types=1);

$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$localDate = static fn (string $value): string => (new DateTimeImmutable($value))->setTimezone(new DateTimeZone('America/Lima'))->format('d/m/Y H:i');
$csrf = $session->csrfToken();
?>
<!doctype html>
<html lang="es-PE">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Solicitudes disponibles para tomar | CSI GRED</title>
  <link rel="stylesheet" href="/assets/app.css?v=<?= (int) filemtime(dirname(__DIR__, 3) . '/public/assets/app.css') ?>">
</head>
<body class="min-h-screen bg-paper text-ink">
<a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:p-3">Saltar al contenido</a>
<header class="bg-ink text-white"><div class="mx-auto flex max-w-5xl items-center justify-between px-5 py-4"><a href="/dashboard" class="text-sm font-bold">CSI · GRED Lambayeque</a><a href="/dashboard" class="text-sm text-slate-200 underline">Volver al panel</a></div></header>
<main id="contenido" class="mx-auto max-w-5xl px-5 py-8">
  <p class="text-xs font-bold uppercase tracking-wider text-institutional-700">CSI / Autoasignación provisional</p>
  <h1 class="mt-2 text-3xl font-extrabold">Solicitudes disponibles sin asignar</h1>
  <p class="mt-2 text-sm text-slate-600">Se muestran únicamente los datos mínimos de solicitudes elegibles. Al tomar un caso pasarás a ser su responsable asignado.</p>
  <?php if (isset($_GET['saved']) && $_GET['saved'] === 'availability'): ?><p role="status" class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm font-semibold text-emerald-900">Disponibilidad operativa actualizada.</p><?php endif; ?>
  <form method="post" action="/csi/team/availability" class="mt-4 flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="user_id" value="<?= (int) $user->id ?>">
    <input type="hidden" name="return_to" value="available">
    <span class="text-sm font-semibold">Mi disponibilidad operativa:</span>
    <select name="available" aria-label="Mi disponibilidad" class="min-h-10 rounded-lg border border-slate-300 px-3 text-sm"><option value="1">Disponible</option><option value="0">No disponible temporal</option></select>
    <input type="text" name="note" maxlength="160" placeholder="Motivo opcional (ej. Comisión)" aria-label="Motivo opcional de disponibilidad" class="min-h-10 flex-1 rounded-lg border border-slate-300 px-3 text-sm">
    <button type="submit" class="min-h-10 rounded-lg border border-institutional-700 px-3 text-sm font-bold text-institutional-700">Actualizar disponibilidad</button>
  </form>
  <?php if ($availableError !== ''): ?><p role="alert" class="mt-5 rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-900"><?= $e($availableError) ?></p><?php endif; ?>
  <?php if ($available === []): ?>
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-600">No hay solicitudes abiertas sin asignar en este momento.</section>
  <?php else: ?>
    <div class="mt-6 overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-card">
      <table class="w-full text-left">
        <thead class="bg-slate-50 text-xs uppercase text-slate-600"><tr><th class="p-4">Código</th><th class="p-4">Asunto</th><th class="p-4">Oficina</th><th class="p-4">Prioridad</th><th class="p-4">Registro</th><th class="p-4">Acción</th></tr></thead>
        <tbody>
          <?php foreach ($available as $item): ?>
            <tr class="border-t border-slate-200 text-sm">
              <td class="p-4 font-mono font-semibold text-institutional-700"><?= $e($item['public_code']) ?></td>
              <td class="p-4 font-semibold"><?= $e($item['title']) ?></td>
              <td class="p-4"><?= $e($item['area_name']) ?></td>
              <td class="p-4"><?= $e($item['priority_name'] ?? 'Sin definir') ?></td>
              <td class="p-4 text-slate-600"><?= $e($localDate($item['created_at'])) ?></td>
              <td class="p-4"><form method="post" action="/technician/available/<?= rawurlencode($item['public_code']) ?>/take"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><button type="submit" class="min-h-10 rounded-lg bg-institutional-700 px-3 text-xs font-bold text-white hover:bg-institutional-800">Tomar caso</button></form></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</main>
</body>
</html>
