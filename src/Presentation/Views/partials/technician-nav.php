<?php
/** @var string $techActive */
$techLinks = [
    ['dashboard', '/dashboard', 'home', 'Mi jornada'],
    ['requests', '/technician/requests', 'inbox', 'Mis atenciones'],
    ['activity', '/technician/activity', 'history', 'Mi actividad'],
];
if ($techCanValidate ?? false) {
    $techLinks[] = ['validations', '/technician/validations', 'check', 'Tareas por validar'];
}
if ($user->can('report.personal')) { $techLinks[] = ['reports', '/technician/reports', 'chart', 'Mis informes']; }
?>
<nav aria-label="Espacio técnico"><p class="tech-nav-label">ESPACIO TÉCNICO</p>
<?php foreach ($techLinks as [$key, $url, $icon, $label]): ?><a class="tech-nav-link <?= $techActive === $key ? 'active' : '' ?>" href="<?= $url ?>" <?= $techActive === $key ? 'aria-current="page"' : '' ?>><?= techIcon($icon) ?><?= $label ?></a><?php endforeach; ?>
<p class="tech-nav-label tech-nav-gap">RECURSOS</p><a class="tech-nav-link" href="/dashboard#ayuda"><?= techIcon('help') ?>Ayuda</a>
<?php if ($user->can('request.self_assign')): ?><a class="tech-nav-link <?= $techActive === 'available' ? 'active' : '' ?>" href="/technician/available"><?= techIcon('inbox') ?>Tomar solicitudes</a><?php endif; ?>
<?php if ($user->can('request.view_all') || $user->can('request.assign')): ?><a class="tech-nav-link" href="/csi/requests"><?= techIcon('users') ?>Supervisión</a><?php endif; ?>
<?php if ($user->roleCode !== 'technician' && $user->can('report.view')): ?><a class="tech-nav-link" href="/csi/reports"><?= techIcon('chart') ?>Reportes</a><?php endif; ?>
<?php if ($user->can('request.register_for_other')): ?><a class="tech-nav-link <?= $techActive === 'register' ? 'active' : '' ?>" href="/technician/requests/new"><?= techIcon('plus') ?>Registrar por tercero</a><?php endif; ?>
<?php if ($user->can('user.create_worker')): ?><a class="tech-nav-link <?= $techActive === 'create_worker' ? 'active' : '' ?>" href="/technician/users/new"><?= techIcon('user') ?>Registrar trabajador</a><?php endif; ?>
</nav>
