<?php

declare(strict_types=1);

$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$techActive = 'create_worker';
$techTitle = 'Alta delegada de trabajador';
require __DIR__ . '/partials/technician-shell-open.php';
?>
<div class="tech-page-head"><div><p class="tech-eyebrow">CSI / ALTA DELEGADA (PROVISIONAL)</p><h1>Registrar cuenta de trabajador</h1><p>Solo permite crear cuentas con rol Trabajador y acceso activo. El usuario deberá cambiar su contraseña al ingresar.</p></div><a class="tech-page-link" href="/dashboard"><?= techIcon('back') ?> Volver</a></div>
<?php if (isset($_GET['created'])): ?><p role="status" class="tech-feedback">Cuenta de trabajador creada correctamente.</p><?php endif; ?>
<?php if ($formErrors !== []): ?><p role="alert" class="tech-error"><?= $e(implode(' ', $formErrors)) ?></p><?php endif; ?>
<form method="post" action="/technician/users/new" class="tech-register-form">
  <input type="hidden" name="_csrf" value="<?= $e($session->csrfToken()) ?>">
  <fieldset><legend>Datos del trabajador</legend>
    <div class="tech-form-grid">
      <label class="tech-form-wide">Nombres y apellidos<input name="full_name" required minlength="3" maxlength="160" value="<?= $e($form['full_name']) ?>"></label>
      <label>Correo institucional<input type="email" name="email" required maxlength="254" value="<?= $e($form['email']) ?>"></label>
      <label>Oficina predeterminada (opcional)<select name="area"><option value="">Sin especificar</option><?php foreach ($areas as $area): ?><option value="<?= (int) $area['id'] ?>" <?= (string) $form['area'] === (string) $area['id'] ? 'selected' : '' ?>><?= $e($area['name']) ?></option><?php endforeach; ?></select></label>
      <label>Contraseña temporal (12 a 128 caracteres)<input type="password" name="password" required minlength="12" maxlength="128"></label>
      <label>Confirmar contraseña<input type="password" name="confirmation" required minlength="12" maxlength="128"></label>
    </div>
  </fieldset>
  <div class="tech-form-actions"><button type="submit" class="tech-submit">Crear cuenta de trabajador</button></div>
</form>
<?php require __DIR__ . '/partials/technician-shell-close.php'; ?>
