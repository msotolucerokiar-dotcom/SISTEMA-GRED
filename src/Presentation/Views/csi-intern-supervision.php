<?php
declare(strict_types=1);
$e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$managerPageTitle = 'Supervisión de practicantes';
$managerPageBreadcrumb = 'Supervisión de practicantes';
require __DIR__ . '/partials/manager-shell-open.php';
?>
<section class="mx-auto max-w-4xl">
  <a href="/csi/users" class="inline-flex min-h-11 items-center text-sm font-semibold text-institutional-700 underline">&larr; Administraci&oacute;n de usuarios</a>
  <header class="mb-6 mt-5">
    <h1 class="text-3xl font-bold">Supervisi&oacute;n de practicantes</h1>
    <p class="mt-2 text-slate-600">Define qu&eacute; locador puede delegar y validar tareas de cada practicante.</p>
  </header>
  <?php if (isset($_GET['saved'])): ?><p role="status" class="mb-5 rounded-lg bg-green-50 p-3">Relaci&oacute;n de supervisi&oacute;n actualizada.</p><?php endif; ?>
  <?php if ($formErrors !== []): ?><p role="alert" class="mb-5 rounded-lg bg-red-50 p-3"><?= $e(implode(' ', $formErrors)) ?></p><?php endif; ?>
  <form method="post" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-card sm:grid-cols-2">
    <input type="hidden" name="_csrf" value="<?= $e($session->csrfToken()) ?>">
    <label class="font-semibold">Locador CSI<select name="technician" required class="mt-1 min-h-12 w-full rounded-lg border border-slate-300 p-3 font-normal"><option value="">Selecciona un locador</option><?php foreach ($technicians as $technician): ?><?php if (($technician['role_code'] ?? 'technician') === 'technician'): ?><option value="<?= (int) $technician['id'] ?>"><?= $e($technician['name']) ?></option><?php endif; ?><?php endforeach; ?></select></label>
    <label class="font-semibold">Practicante CSI<select name="intern" required class="mt-1 min-h-12 w-full rounded-lg border border-slate-300 p-3 font-normal"><option value="">Selecciona un practicante</option><?php foreach ($interns as $intern): ?><option value="<?= (int) $intern['id'] ?>"><?= $e($intern['name']) ?></option><?php endforeach; ?></select></label>
    <label class="font-semibold">Acci&oacute;n<select name="operation" required class="mt-1 min-h-12 w-full rounded-lg border border-slate-300 p-3 font-normal"><option value="grant">Autorizar supervisi&oacute;n</option><option value="revoke">Revocar supervisi&oacute;n</option></select></label>
    <div class="flex items-end"><button class="min-h-11 rounded-lg bg-institutional-700 px-5 font-bold text-white">Guardar relaci&oacute;n</button></div>
  </form>
  <section class="mt-7 rounded-xl border border-slate-200 bg-white p-5 shadow-card">
    <h2 class="text-xl font-bold">Relaciones vigentes</h2>
    <?php if ($supervision === []): ?><p class="mt-3">A&uacute;n no hay relaciones activas.</p><?php else: ?><ul class="mt-3 divide-y"><?php foreach ($supervision as $relation): ?><li class="py-3"><?= $e($relation['technician_name']) ?> supervisa a <?= $e($relation['intern_name']) ?></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
</section>
<?php require __DIR__ . '/partials/manager-shell-close.php'; ?>
