<?php
declare(strict_types=1);
require_once __DIR__ . '/technician-icons.php';
$techActive = $techActive ?? 'dashboard';
$techTitle = $techTitle ?? 'Mi estación técnica';
$techBreadcrumb = $techBreadcrumb ?? $techTitle;
$e = $e ?? static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$csrfToken = $session->csrfToken();
$initials = implode('', array_map(static fn (string $part): string => mb_substr($part, 0, 1), array_slice(preg_split('/\s+/u', trim($user->fullName)) ?: [], 0, 2)));
if (!isset($notificationUnread, $notificationRecent)) {
    $techNotifications = $container->get(\App\Infrastructure\Persistence\PdoNotificationRepository::class);
    $notificationUnread = $techNotifications->unreadCount($user->id);
    $notificationRecent = $techNotifications->listFor($user->id, 5);
}
if (!isset($techCanValidate)) {
    $techTasksRepo = $container->get(\App\Domain\Support\TaskRepository::class);
    $techCanValidate = $user->can('request.view_assigned')
        && ($user->can('request.delegate')
            || $techTasksRepo->internsForSupervisor($user->id) !== []
            || $techTasksRepo->pendingValidationFor($user->id) !== []);
}
$techAssetRoot = dirname(__DIR__, 4) . '/public/assets/';
if ($user->roleCode === 'csi_manager') {
    $managerPageTitle = $techTitle;
    $managerPageBreadcrumb = $techBreadcrumb;
    $managerBodyClass = 'manager-tech-page';
    require __DIR__ . '/manager-shell-open.php';
    return;
}
?>
<!doctype html><html lang="es-PE"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $e($techTitle) ?> | CSI GRED</title>
<link rel="stylesheet" href="/assets/app.css?v=<?= (int) filemtime($techAssetRoot . 'app.css') ?>"><link rel="stylesheet" href="/assets/technician-workspace.css?v=<?= (int) filemtime($techAssetRoot . 'technician-workspace.css') ?>"><link rel="stylesheet" href="/assets/technician-forms.css?v=<?= (int) filemtime($techAssetRoot . 'technician-forms.css') ?>"><link rel="stylesheet" href="/assets/technician-v1.css?v=<?= (int) filemtime($techAssetRoot . 'technician-v1.css') ?>"><script src="/assets/csp-interactions.js?v=<?= (int) filemtime($techAssetRoot . 'csp-interactions.js') ?>" defer></script><script src="/assets/technician-workspace.js?v=<?= (int) filemtime($techAssetRoot . 'technician-workspace.js') ?>" defer></script></head>
<body class="tech-app <?= $user->roleCode === 'technician' ? 'locador-screen' : 'shared-tech-screen' ?>"><a class="tech-skip" href="#contenido">Saltar al contenido</a>
<aside id="tech-sidebar-nav" class="tech-sidebar" aria-label="Navegación técnica"><a class="tech-brand" href="/dashboard"><span class="tech-brand-mark"><?= techIcon('terminal') ?></span><span><strong>CSI.</strong><small>GRED LAMBAYEQUE</small></span></a><?php require __DIR__ . '/technician-nav.php'; ?><div class="tech-sidebar-foot"><span>CSI / ESTACIÓN TÉCNICA</span><strong><?= $e(\App\Presentation\DisplayName::withoutDemoMarker($user->fullName)) ?></strong><small>Locador CSI</small></div></aside>
<div class="tech-shell"><header class="tech-topbar"><details class="tech-mobile-nav"><summary aria-label="Abrir menú de navegación"><?= techIcon('menu') ?></summary><div class="tech-mobile-nav-panel"><?php require __DIR__ . '/technician-nav.php'; ?></div></details><button class="tech-tablet-toggle" type="button" aria-label="Contraer menú lateral" aria-expanded="true" aria-controls="tech-sidebar-nav"><?= techIcon('menu') ?></button><div class="tech-crumb">Espacio de trabajo <span aria-hidden="true">›</span> <strong><?= $e($techBreadcrumb) ?></strong></div><div class="tech-top-actions"><?php require __DIR__ . '/notifications-bell.php'; ?><details class="tech-account"><summary aria-label="Opciones de la cuenta"><span class="tech-avatar"><?= $e(mb_strtoupper($initials)) ?></span></summary><div class="tech-account-menu"><a href="/profile">Mi perfil</a><form action="/logout" method="post"><input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>"><button type="submit">Cerrar sesión</button></form></div></details></div></header><main id="contenido" class="tech-main">
