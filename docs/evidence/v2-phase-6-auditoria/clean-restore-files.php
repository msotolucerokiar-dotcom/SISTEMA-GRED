<?php

declare(strict_types=1);

$directory = dirname(__DIR__, 3) . '/storage/private';
$removed = 0;
foreach (glob($directory . '/*.pdf') ?: [] as $path) {
    if (preg_match('/^(?:[a-f0-9]{40}\.pdf|[a-f0-9]{48})$/D', basename($path)) && unlink($path)) {
        $removed++;
    }
}
echo json_encode(['obsolete_synthetic_files_removed' => $removed], JSON_THROW_ON_ERROR) . PHP_EOL;
