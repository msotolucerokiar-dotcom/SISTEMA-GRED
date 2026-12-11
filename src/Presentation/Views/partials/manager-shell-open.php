<?php
declare(strict_types=1);
$managerPageTitle = $managerPageTitle ?? 'Vista general';
$managerPageBreadcrumb = $managerPageBreadcrumb ?? $managerPageTitle;
$managerBodyClass = $managerBodyClass ?? '';
$managerShellClass = $managerShellClass ?? '';
$managerContentClass = $managerContentClass ?? '';
$managerAssetRoot = dirname(__DIR__, 4) . '/public/assets/';
$managerInitials = $managerInitials ?? (static function (string $name): string {
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    return mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1) . mb_substr($parts[1] ?? '', 0, 1));
})(\App\Presentation\DisplayName::withoutDemoMarker($user->fullName));
$csrfToken = $csrfToken ?? $session->csrfToken();
?>
<!doctype html><html lang="es-PE"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= htmlspecialchars($managerPageTitle, ENT_QUOTES, 'UTF-8') ?> | CSI GRED</title><link rel="stylesheet" href="/assets/app.css?v=<?= (int) filemtime($managerAssetRoot . 'app.css') ?>"><link rel="stylesheet" href="/assets/manager-v1.css?v=<?= (int) filemtime($managerAssetRoot . 'manager-v1.css') ?>"><script src="/assets/csp-interactions.js?v=<?= (int) filemtime($managerAssetRoot . 'csp-interactions.js') ?>" defer></script><?php if ($managerBodyClass === 'manager-tech-page'): ?><link rel="stylesheet" href="/assets/technician-workspace.css?v=<?= (int) filemtime($managerAssetRoot . 'technician-workspace.css') ?>"><link rel="stylesheet" href="/assets/technician-forms.css?v=<?= (int) filemtime($managerAssetRoot . 'technician-forms.css') ?>"><link rel="stylesheet" href="/assets/technician-v1.css?v=<?= (int) filemtime($managerAssetRoot . 'technician-v1.css') ?>"><script src="/assets/technician-workspace.js?v=<?= (int) filemtime($managerAssetRoot . 'technician-workspace.js') ?>" defer></script><?php endif; ?><script src="/assets/manager-header-menu.js?v=<?= (int) filemtime($managerAssetRoot . 'manager-header-menu.js') ?>" defer></script><?php if ($managerBodyClass === 'manager-request-detail'): ?><script src="/assets/request-detail-disclosures.js?v=<?= (int) filemtime($managerAssetRoot . 'request-detail-disclosures.js') ?>" defer></script><?php endif; ?></head>
<body class="manager-panel <?= htmlspecialchars($managerBodyClass, ENT_QUOTES, 'UTF-8') ?> <?= $managerBodyClass === 'manager-tech-page' ? 'tech-app shared-tech-screen' : '' ?> min-h-screen bg-paper text-ink"><a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:p-3">Saltar al contenido</a>
<?php require __DIR__ . '/manager-topbar.php'; ?>
<div class="manager-shell <?= htmlspecialchars($managerShellClass, ENT_QUOTES, 'UTF-8') ?>"><?php require __DIR__ . '/manager-sidebar.php'; ?><main id="contenido" class="manager-content <?= htmlspecialchars(trim($managerContentClass . ' ' . ($managerBodyClass === 'manager-tech-page' ? 'tech-main' : 'mx-auto max-w-[90rem] px-5 py-7 sm:py-9')), ENT_QUOTES, 'UTF-8') ?>">
