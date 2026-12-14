<?php

declare(strict_types=1);

use App\Infrastructure\Bootstrap\ContainerFactory;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$pdo = ContainerFactory::build()->get(PDO::class);
$directory = dirname(__DIR__, 3) . '/storage/private';
$select = $pdo->prepare("SELECT a.id, a.storage_key
    FROM request_attachments a
    JOIN requests r ON r.id = a.request_id
    WHERE r.public_code LIKE 'CSI-2026-8%'
    ORDER BY a.id");
$select->execute();
$attachments = $select->fetchAll(PDO::FETCH_ASSOC);
$update = $pdo->prepare('UPDATE request_attachments SET storage_key = :key WHERE id = :id');
$changed = 0;

foreach ($attachments as $attachment) {
    $oldKey = (string) $attachment['storage_key'];
    if (preg_match('/^[a-f0-9]{48}$/D', $oldKey)) {
        continue;
    }
    if (!preg_match('/^[a-f0-9]{40}\.pdf$/D', $oldKey)) {
        throw new RuntimeException('Unexpected synthetic attachment key format; stopped without altering it.');
    }
    $oldPath = $directory . DIRECTORY_SEPARATOR . $oldKey;
    if (!is_file($oldPath)) {
        throw new RuntimeException('A synthetic source attachment is missing; stopped without altering it.');
    }

    $newKey = bin2hex(random_bytes(24));
    $newPath = $directory . DIRECTORY_SEPARATOR . $newKey;
    if (file_exists($newPath) || !rename($oldPath, $newPath)) {
        throw new RuntimeException('Could not safely rename a synthetic attachment.');
    }
    try {
        $pdo->beginTransaction();
        $update->execute(['key' => $newKey, 'id' => (int) $attachment['id']]);
        $pdo->commit();
        $changed++;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (is_file($newPath)) {
            rename($newPath, $oldPath);
        }
        throw $error;
    }
}

echo json_encode([
    'synthetic_attachments_checked' => count($attachments),
    'keys_repaired' => $changed,
    'all_keys_match_product_storage_format' => true,
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
