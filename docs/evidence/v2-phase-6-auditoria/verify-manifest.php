<?php

declare(strict_types=1);

use App\Infrastructure\Bootstrap\ContainerFactory;

require dirname(__DIR__, 3) . '/vendor/autoload.php';
$pdo = ContainerFactory::build()->get(PDO::class);
$prefix = "CSI-2026-8%";
$counts = [
    'synthetic_requests' => "SELECT count(*) FROM requests WHERE public_code LIKE :prefix",
    'synthetic_history' => "SELECT count(*) FROM request_history h JOIN requests r ON r.id=h.request_id WHERE r.public_code LIKE :prefix",
    'synthetic_assignments' => "SELECT count(*) FROM request_assignments a JOIN requests r ON r.id=a.request_id WHERE r.public_code LIKE :prefix",
    'synthetic_tasks' => "SELECT count(*) FROM request_tasks t JOIN requests r ON r.id=t.request_id WHERE r.public_code LIKE :prefix",
    'synthetic_worker_messages' => "SELECT count(*) FROM request_history h JOIN requests r ON r.id=h.request_id WHERE r.public_code LIKE :prefix AND h.action='worker_communication'",
    'synthetic_attachments' => "SELECT count(*) FROM request_attachments a JOIN requests r ON r.id=a.request_id WHERE r.public_code LIKE :prefix",
    'synthetic_users' => "SELECT count(*) FROM users WHERE email LIKE 'phase6.%@example.invalid'",
];
$metrics = [];
foreach ($counts as $name => $sql) {
    $query = $pdo->prepare($sql);
    if (str_contains($sql, ':prefix')) { $query->execute(['prefix' => $prefix]); } else { $query->execute(); }
    $metrics[$name] = (int) $query->fetchColumn();
}
$directory = dirname(__DIR__, 3) . '/storage/private';
$files = [];
foreach (glob($directory . '/*') ?: [] as $path) {
    if (is_file($path)) { $files[basename($path)] = hash_file('sha256', $path); }
}
ksort($files);
echo json_encode([
    'generated_at_utc' => gmdate(DATE_ATOM),
    'database_version' => (string) $pdo->query('SHOW server_version')->fetchColumn(),
    'database_name' => (string) $pdo->query('SELECT current_database()')->fetchColumn(),
    'counts' => $metrics,
    'private_files' => ['count' => count($files), 'sha256_by_name' => $files],
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
