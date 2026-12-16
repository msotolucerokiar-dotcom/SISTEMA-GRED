<?php

declare(strict_types=1);

$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$csrfToken = $session->csrfToken();
?>
<!doctype html>
<html lang="es-PE">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123B70">
    <meta name="description" content="Acceso al sistema de soporte tecnológico de la GRED Lambayeque.">
    <title>CSI Soporte | Acceso</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/app.css">
    <script src="/assets/password-visibility.js" defer></script>
    <script src="/assets/login-form.js" defer></script>
</head>
<body class="login-page">
<a class="login-skip-link" href="#contenido">Saltar al contenido</a>
<main id="contenido" class="login-frame" aria-label="Acceso a CSI Soporte">
    <div class="login-stage">
        <svg class="login-stage-shape" aria-hidden="true" viewBox="0 0 1260 680" preserveAspectRatio="none">
            <defs>
                <linearGradient id="login-stage-gradient" x1="0" y1="0" x2="1" y2="1">
                    <stop stop-color="var(--login-blue-deep)"/>
                    <stop offset="1" stop-color="var(--login-blue-deep)"/>
                </linearGradient>
            </defs>
            <path fill="url(#login-stage-gradient)" d="M25 0H1235Q1260 0 1260 25V655Q1260 680 1235 680H640C565 680 551 568 448 568H25Q0 568 0 543V25Q0 0 25 0Z"/>
        </svg>

        <header class="login-topbar">
            <div class="login-topbar-end">
                <span class="login-access-label">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                    Acceso institucional
                </span>
                <img class="login-official-logo" src="/assets/images/gred-lambayeque-logo.png" alt="Escudo de la Gerencia Regional de Educación de Lambayeque" width="160" height="160">
            </div>
        </header>

        <div class="login-content">
            <div class="login-illustration">
                <div class="login-art-mask">
                    <img src="/assets/images/gred-office-login-illustration.png" alt="Fachada de la Gerencia Regional de Educación de Lambayeque">
                </div>
            </div>

            <section class="login-card" aria-labelledby="login-heading">
                <?php if ($user !== null): ?>
                    <h1 id="login-heading">Bienvenido</h1>
                    <p class="login-intro">Hola, <?= $e(\App\Presentation\DisplayName::withoutDemoMarker($user->fullName)) ?>. Ya iniciaste sesión.</p>
                    <a href="/dashboard" class="login-submit login-dashboard-link">Ir a mi panel <span aria-hidden="true">→</span></a>
                <?php else: ?>
                    <p class="login-kicker">SISTEMA-GRED</p>
                    <h1 id="login-heading">Bienvenido</h1>
                    <p class="login-intro">Ingresa con tu cuenta institucional.</p>
                    <form id="login-form" action="/login" method="post" class="login-form">
                        <input type="hidden" name="_csrf" value="<?= $e($csrfToken) ?>">

                        <div class="login-field">
                            <label for="email">Correo electrónico</label>
                            <div class="login-input-wrap">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                                <input id="email" name="email" type="email" autocomplete="username" inputmode="email" maxlength="254" value="<?= $e(mb_substr($loginEmail ?? '', 0, 254)) ?>" placeholder="nombre@institucion.edu.pe" required>
                            </div>
                        </div>

                        <div class="login-field">
                            <label for="password">Contraseña</label>
                            <div class="login-input-wrap">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Ingresa tu contraseña" required>
                                <button type="button" id="password-visibility" class="login-password-toggle" aria-label="Mostrar contraseña" aria-pressed="false" aria-controls="password">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/><path class="login-password-mark" id="password-hidden-mark" d="m3 3 18 18"/></svg>
                                    <span class="login-visually-hidden" data-visibility-label>Mostrar contraseña</span>
                                </button>
                            </div>
                        </div>

                        <?php if ($error !== null): ?>
                            <p id="login-error" class="login-status login-error" role="alert"><?= $e($error) ?></p>
                        <?php endif; ?>
                        <p id="login-progress" class="login-visually-hidden" role="status" aria-live="polite"></p>
                        <p id="login-help-message" class="login-status" role="status" aria-live="polite" hidden></p>

                        <div class="login-actions">
                            <button class="login-forgot" type="button" id="login-help-toggle" aria-controls="login-help-message" aria-expanded="false">¿Olvidaste tu contraseña?</button>
                            <button class="login-submit" type="submit">Iniciar sesión</button>
                        </div>
                    </form>
                <?php endif; ?>

                <?php if ($user !== null): ?>
                    <div class="login-institution">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m3 9 9-5 9 5H3zm2 10h14M7 10v9m5-9v9m5-9v9M3 21h18"/></svg>
                        <span><strong>SISTEMA-GRED</strong><small>Gerencia Regional de Educación de Lambayeque</small></span>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <footer class="login-footer">
            <div class="login-support">
                <span class="login-support-avatar" aria-hidden="true">
                    <svg viewBox="0 0 48 48" fill="none">
                        <circle cx="24" cy="20" r="11" fill="var(--login-blue-pastel)"/>
                        <path d="M12 22C8 8 18 4 24 5c10-1 15 7 12 17l-7-10-11 6-5 4Z" fill="var(--login-blue-deep)"/>
                        <path d="M8 45c0-12 8-17 16-17s16 5 16 17" fill="var(--login-blue-secondary)"/>
                        <path d="M11 22v-5a13 13 0 0 1 26 0v5m-26-2h4v8h-4zm22 0h4v8h-4zm4 8c0 6-5 7-10 7" stroke="var(--login-blue-deep)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span><strong>¿Necesitas ayuda?</strong><small>Comunícate con el personal del CSI.</small></span>
            </div>
            <p class="login-footnote"><span>GRED Lambayeque</span><span>Uso interno institucional</span></p>
        </footer>
    </div>
</main>
</body>
</html>
