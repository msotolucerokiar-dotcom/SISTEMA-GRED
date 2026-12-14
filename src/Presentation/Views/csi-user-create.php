<?php

declare(strict_types=1);

$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$roles = ['worker' => 'Trabajador', 'technician' => 'Locador CSI', 'csi_manager' => 'Responsable CSI (Ingeniero)', 'intern' => 'Practicante CSI'];
$managerPageTitle = 'Crear usuario';
$managerPageBreadcrumb = 'Crear usuario';
require __DIR__ . '/partials/manager-shell-open.php';
?>
<section class="mx-auto max-w-3xl">
  <a href="/csi/users" class="inline-flex min-h-11 items-center text-sm font-semibold text-institutional-700 underline">&larr; Administraci&oacute;n de usuarios</a>
  <header class="mb-6 mt-5">
    <p class="text-sm font-bold uppercase tracking-wider text-institutional-700">Responsable CSI</p>
    <h1 class="mt-2 text-3xl font-extrabold">Crear usuario</h1>
    <p class="mt-3 text-slate-600">Completa los datos de la cuenta. La persona deber&aacute; cambiar su contrase&ntilde;a inicial cuando ingrese por primera vez.</p>
  </header>
  <form action="/csi/users/new" method="post" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-8">
    <input type="hidden" name="_csrf" value="<?= $e($session->csrfToken()) ?>">
    <?php if (isset($formErrors['form'])): ?><p role="alert" class="rounded-lg bg-rose-50 p-3 text-sm font-semibold text-rose-900"><?= $e($formErrors['form']) ?></p><?php endif; ?>
    <div><label for="full_name" class="block font-semibold">Nombres y apellidos</label><input id="full_name" name="full_name" type="text" required minlength="3" maxlength="160" autocomplete="name" value="<?= $e($newUserForm['full_name']) ?>" aria-invalid="<?= isset($formErrors['full_name']) ? 'true' : 'false' ?>" class="mt-2 min-h-12 w-full rounded-lg border border-slate-300 px-4 text-base"><?php if (isset($formErrors['full_name'])): ?><p role="alert" class="mt-1 text-sm font-semibold text-rose-700"><?= $e($formErrors['full_name']) ?></p><?php endif; ?></div>
    <div><label for="email" class="block font-semibold">Correo electr&oacute;nico</label><input id="email" name="email" type="email" required maxlength="254" autocomplete="email" inputmode="email" value="<?= $e($newUserForm['email']) ?>" aria-invalid="<?= isset($formErrors['email']) ? 'true' : 'false' ?>" class="mt-2 min-h-12 w-full rounded-lg border border-slate-300 px-4 text-base"><?php if (isset($formErrors['email'])): ?><p role="alert" class="mt-1 text-sm font-semibold text-rose-700"><?= $e($formErrors['email']) ?></p><?php endif; ?></div>
    <div class="grid gap-5 sm:grid-cols-2"><div><label for="role" class="block font-semibold">Rol</label><select id="role" name="role" required aria-invalid="<?= isset($formErrors['role']) ? 'true' : 'false' ?>" class="mt-2 min-h-12 w-full rounded-lg border border-slate-300 px-4 text-base"><option value="">Selecciona un rol</option><?php foreach ($roles as $code => $label): ?><option value="<?= $e($code) ?>" <?= $newUserForm['role'] === $code ? 'selected' : '' ?>><?= $e($label) ?></option><?php endforeach; ?></select><?php if (isset($formErrors['role'])): ?><p role="alert" class="mt-1 text-sm font-semibold text-rose-700"><?= $e($formErrors['role']) ?></p><?php endif; ?></div><div><label for="active" class="block font-semibold">Estado de la cuenta</label><select id="active" name="active" required aria-invalid="<?= isset($formErrors['active']) ? 'true' : 'false' ?>" class="mt-2 min-h-12 w-full rounded-lg border border-slate-300 px-4 text-base"><option value="1" <?= $newUserForm['active'] === '1' ? 'selected' : '' ?>>Activa</option><option value="0" <?= $newUserForm['active'] === '0' ? 'selected' : '' ?>>Desactivada</option></select><?php if (isset($formErrors['active'])): ?><p role="alert" class="mt-1 text-sm font-semibold text-rose-700"><?= $e($formErrors['active']) ?></p><?php endif; ?></div></div>
    <div class="rounded-xl border border-institutional-100 bg-institutional-50 p-4 text-sm text-slate-700">El t&eacute;cnico y el practicante comienzan con los permisos b&aacute;sicos de su rol. Los permisos adicionales de un t&eacute;cnico se conceden despu&eacute;s desde el listado.</div>
    <div><label for="password" class="block font-semibold">Contrase&ntilde;a inicial</label><p class="mt-1 text-sm text-slate-600">Usa entre 12 y 128 caracteres. Comp&aacute;rtela de forma privada; el sistema no la mostrar&aacute; despu&eacute;s.</p><input id="password" name="password" type="password" required minlength="12" maxlength="128" autocomplete="new-password" aria-invalid="<?= isset($formErrors['password']) ? 'true' : 'false' ?>" class="mt-2 min-h-12 w-full rounded-lg border border-slate-300 px-4 text-base"><?php if (isset($formErrors['password'])): ?><p role="alert" class="mt-1 text-sm font-semibold text-rose-700"><?= $e($formErrors['password']) ?></p><?php endif; ?></div>
    <div><label for="confirmation" class="block font-semibold">Confirmar contrase&ntilde;a inicial</label><input id="confirmation" name="confirmation" type="password" required minlength="12" maxlength="128" autocomplete="new-password" aria-invalid="<?= isset($formErrors['confirmation']) ? 'true' : 'false' ?>" class="mt-2 min-h-12 w-full rounded-lg border border-slate-300 px-4 text-base"><?php if (isset($formErrors['confirmation'])): ?><p role="alert" class="mt-1 text-sm font-semibold text-rose-700"><?= $e($formErrors['confirmation']) ?></p><?php endif; ?></div>
    <div class="flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row"><button class="min-h-12 rounded-lg bg-institutional-700 px-6 font-bold text-white hover:bg-institutional-800">Guardar usuario</button><a href="/csi/users" class="inline-flex min-h-12 items-center justify-center rounded-lg px-4 font-semibold text-slate-700 hover:bg-slate-100">Cancelar</a></div>
  </form>
</section>
<?php require __DIR__ . '/partials/manager-shell-close.php'; ?>
