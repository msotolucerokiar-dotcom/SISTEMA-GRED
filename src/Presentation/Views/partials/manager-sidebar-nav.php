<?php
declare(strict_types=1);

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$activeSection = match (true) {
    $currentPath === '/dashboard' && ($_GET['section'] ?? '') === 'team' && ($_GET['tab'] ?? '') !== 'tasks' && ($_GET['tab'] ?? '') !== 'validation' => 'team',
    $currentPath === '/dashboard' && ($_GET['section'] ?? '') === 'team' => 'tasks',
    $currentPath === '/dashboard' => 'overview',
    str_starts_with((string) $currentPath, '/csi/requests') => 'requests',
    str_starts_with((string) $currentPath, '/technician/requests') => 'mine',
    $currentPath === '/csi/activity' => 'activity',
    str_starts_with((string) $currentPath, '/csi/reports') => 'reports',
    str_starts_with((string) $currentPath, '/csi/users') || str_starts_with((string) $currentPath, '/csi/catalog/') => 'administration',
    $currentPath === '/csi/help' => 'help',
    default => '',
};
$isManager = $user->roleCode === 'csi_manager';
$navIcon = static fn (string $path): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">' . $path . '</svg>';
?>
<details class="manager-sidebar__nav-disclosure"><summary class="manager-sidebar__nav-summary">Men&uacute; CSI <span aria-hidden="true">&#9662;</span></summary>
<nav aria-label="Navegaci&oacute;n principal" class="manager-sidebar__nav">
  <div class="manager-sidebar__group">
    <p>Gesti&oacute;n operativa</p>
    <a href="/dashboard" <?= $activeSection === 'overview' ? 'aria-current="page"' : '' ?>><?= $navIcon('<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>') ?><span class="manager-sidebar__item-text"><strong>Vista general</strong></span></a>
    <a href="<?= $isManager ? '/csi/requests' : '/technician/requests' ?>" <?= $activeSection === 'requests' ? 'aria-current="page"' : '' ?>><?= $navIcon('<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h6"/>') ?><span class="manager-sidebar__item-text"><strong>Solicitudes</strong></span></a>
    <?php if ($isManager && $user->can('request.view_assigned')): ?><a href="/technician/requests" <?= $activeSection === 'mine' ? 'aria-current="page"' : '' ?>><?= $navIcon('<path d="M14 6a5 5 0 0 0-6 6L3 17l4 4 5-5a5 5 0 0 0 6-6l-3 3-4-4z"/>') ?><span class="manager-sidebar__item-text"><strong>Mis atenciones</strong></span></a><?php endif; ?>
  </div>
  <?php if ($isManager): ?>
  <div class="manager-sidebar__group">
    <p>Supervisi&oacute;n</p>
    <a href="/dashboard?section=team&amp;tab=workload" <?= $activeSection === 'team' ? 'aria-current="page"' : '' ?>><?= $navIcon('<circle cx="8" cy="8" r="3"/><circle cx="17" cy="9" r="2"/><path d="M2 20c0-4 2-6 6-6s6 2 6 6M15 15c4 0 6 2 6 5"/>') ?><span class="manager-sidebar__item-text"><strong>Equipo CSI</strong></span></a>
    <a href="/dashboard?section=team&amp;tab=tasks" <?= $activeSection === 'tasks' ? 'aria-current="page"' : '' ?>><?= $navIcon('<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h8M8 12h5M8 16h6"/>') ?><span class="manager-sidebar__item-text"><strong>Tareas y validaciones</strong></span></a>
    <?php if ($user->can('report.view')): ?><a href="/csi/reports" <?= $activeSection === 'reports' ? 'aria-current="page"' : '' ?>><?= $navIcon('<path d="M4 20v-7m5 7V8m5 12v-9m5 9V4"/>') ?><span class="manager-sidebar__item-text"><strong>Informes</strong></span></a><?php endif; ?>
  </div>
  <div class="manager-sidebar__group">
    <p>Administraci&oacute;n</p>
    <details class="manager-sidebar__submenu" <?= $activeSection === 'administration' ? 'open' : '' ?>><summary><?= $navIcon('<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.82 1.82-.06-.06A1.7 1.7 0 0 0 16 18.4a1.7 1.7 0 0 0-1 1.57V20h-2.58v-.08a1.7 1.7 0 0 0-1-1.57 1.7 1.7 0 0 0-1.88.34l-.06.06-1.82-1.82.06-.06A1.7 1.7 0 0 0 8.06 15a1.7 1.7 0 0 0-1.57-1H6.4v-2.58h.09a1.7 1.7 0 0 0 1.57-1 1.7 1.7 0 0 0-.34-1.88l-.06-.06 1.82-1.82.06.06A1.7 1.7 0 0 0 11.42 8a1.7 1.7 0 0 0 1-1.57V6.4H15v.09A1.7 1.7 0 0 0 16 8a1.7 1.7 0 0 0 1.88-.34l.06-.06 1.82 1.82-.06.06A1.7 1.7 0 0 0 19.4 11a1.7 1.7 0 0 0 1.57 1h.03v2.58h-.03A1.7 1.7 0 0 0 19.4 15z"/>') ?><span class="manager-sidebar__item-text"><strong>Administraci&oacute;n</strong></span></summary>
      <div class="manager-sidebar__submenu-items"><a href="/csi/users?tab=users#users-list-title">Usuarios</a><a href="/csi/users?tab=roles#roles-overview" <?= ($_GET['tab'] ?? '') === 'roles' ? 'aria-current="page"' : '' ?>>Roles y permisos</a><a href="/csi/users?tab=catalog#areas">Oficinas y &aacute;reas</a><a href="/csi/users?tab=catalog#categories">Cat&aacute;logos</a><a href="/csi/users?tab=audit#admin-audit">Auditor&iacute;a</a></div>
    </details>
  </div>
  <div class="manager-sidebar__group"><p>Soporte</p><a href="/dashboard?section=help" <?= ($_GET['section'] ?? '') === 'help' ? 'aria-current="page"' : '' ?>><?= $navIcon('<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 0 1 5 0c0 2-2.5 2-2.5 4M12 17h.01"/>') ?><span class="manager-sidebar__item-text"><strong>Ayuda</strong></span></a></div>
  <?php elseif ($user->can('report.view')): ?><div class="manager-sidebar__group"><p>Supervisi&oacute;n</p><a href="/csi/reports" <?= $activeSection === 'reports' ? 'aria-current="page"' : '' ?>><?= $navIcon('<path d="M4 20v-7m5 7V8m5 12v-9m5 9V4"/>') ?><span class="manager-sidebar__item-text"><strong>Informes</strong></span></a></div><?php endif; ?>
</nav></details>
