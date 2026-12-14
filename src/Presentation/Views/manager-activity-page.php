<?php
declare(strict_types=1);
$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$managerPageTitle = 'Actividad del CSI';
$managerPageBreadcrumb = 'Actividad del CSI';
require __DIR__ . '/partials/manager-shell-open.php';
?>
<h1 class="sr-only">Actividad del CSI</h1>
<?php require __DIR__ . '/partials/manager-follow-up.php'; ?>
<?php if ($activityPages > 1): ?><nav class="mt-6 flex items-center justify-between gap-4 text-sm" aria-label="P&aacute;ginas del historial"><?php if ($activityPage > 1): ?><a class="font-semibold text-institutional-700 underline" href="/csi/activity?page=<?= $activityPage - 1 ?>">Anterior</a><?php else: ?><span></span><?php endif; ?><span>P&aacute;gina <?= $activityPage ?> de <?= $activityPages ?></span><?php if ($activityPage < $activityPages): ?><a class="font-semibold text-institutional-700 underline" href="/csi/activity?page=<?= $activityPage + 1 ?>">Siguiente</a><?php else: ?><span></span><?php endif; ?></nav><?php endif; ?>
<?php require __DIR__ . '/partials/manager-shell-close.php'; ?>
