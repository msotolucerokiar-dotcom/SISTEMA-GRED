<?php
declare(strict_types=1);
$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pageTitle = $pageTitle ?? 'Inicio';
$activeWorkerNav = $activeWorkerNav ?? 'home';
$csrfToken = $session->csrfToken();
$displayName = \App\Presentation\DisplayName::withoutDemoMarker($user->fullName);
?>
<!doctype html>
<html lang="es-PE">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($pageTitle) ?> | Soporte CSI</title>
    <link rel="stylesheet" href="/assets/app.css?v=<?= (int) filemtime(dirname(__DIR__, 4) . '/public/assets/app.css') ?>">
</head>
<body class="min-h-screen bg-paper text-ink">
<a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:p-3">Saltar al contenido</a>
<header class="bg-institutional-800 text-white shadow-card">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-5">
        <a href="/dashboard" class="inline-flex min-h-11 items-center gap-3 rounded-lg" aria-label="CSI GRED, inicio">
            <span class="grid h-10 w-10 place-items-center rounded-lg border border-white/30 bg-white/10 text-sm font-extrabold" aria-hidden="true">CSI</span>
            <span class="leading-tight"><strong class="block text-sm">Soporte tecnológico</strong><span class="block text-xs text-white/75">GRED Lambayeque</span></span>
        </a>
        <div class="flex min-h-11 items-center gap-2 sm:gap-3">
            <?php require __DIR__ . '/notifications-bell.php'; ?>
            <a href="/profile" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-white underline-offset-2 hover:bg-white/10 hover:underline">Mi perfil</a>
            <form action="/logout" method="post"><input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>"><button class="min-h-11 rounded-lg border border-white/35 px-3 text-sm font-semibold hover:bg-white/10" type="submit">Salir</button></form>
        </div>
        <nav class="order-3 flex w-full flex-wrap gap-2 border-t border-white/15 pt-2 sm:order-none sm:w-auto sm:border-0 sm:pt-0" aria-label="Navegación principal">
            <?php foreach ([['home', '/dashboard', 'Inicio'], ['requests', '/requests', 'Mis solicitudes'], ['help', '/dashboard#guia-rapida', 'Ayuda']] as [$key, $href, $label]): ?>
                <a href="<?= $href ?>" <?= $activeWorkerNav === $key ? 'aria-current="page"' : '' ?> class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold <?= $activeWorkerNav === $key ? 'bg-white/15 text-white' : 'text-white/85 hover:bg-white/10 hover:text-white' ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <span class="sr-only">Sesión de <?= $e($displayName) ?></span>
    </div>
</header>
<main id="contenido" class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-5 sm:py-9">
