<?php

declare(strict_types=1);

use App\Infrastructure\Bootstrap\ContainerFactory;
require dirname(__DIR__, 3) . '/vendor/autoload.php';

$pdo = ContainerFactory::build()->get(PDO::class);
$iterations = 20;
$queries = [
    'state_aggregate' => "SELECT s.code, count(*) AS total FROM requests r JOIN statuses s ON s.id = r.status_id WHERE r.public_code BETWEEN :low AND :high GROUP BY s.code ORDER BY s.code",
    'title_search' => "SELECT count(*) FROM requests WHERE public_code BETWEEN :low AND :high AND title ILIKE :pattern",
    'latest_page' => "SELECT public_code, title, created_at FROM requests WHERE public_code BETWEEN :low AND :high ORDER BY created_at DESC, id DESC LIMIT 10",
];
$results = [];
foreach ([100, 1000, 10000] as $size) {
    $low = 'CSI-2026-800001';
    $high = sprintf('CSI-2026-%06d', 800000 + $size);
    $measures = [];
    foreach ($queries as $name => $sql) {
        $statement = $pdo->prepare($sql);
        $samples = [];
        for ($i = 0; $i < $iterations + 3; $i++) {
            $started = hrtime(true);
            $parameters = ['low' => $low, 'high' => $high];
            if ($name === 'title_search') { $parameters['pattern'] = '%audit request%'; }
            $statement->execute($parameters);
            $statement->fetchAll(PDO::FETCH_ASSOC);
            $elapsedMs = (hrtime(true) - $started) / 1_000_000;
            if ($i >= 3) { $samples[] = $elapsedMs; }
        }
        sort($samples);
        $measures[$name] = [
            'samples' => count($samples),
            'median_ms' => round($samples[(int) floor((count($samples) - 1) * 0.50)], 3),
            'p95_ms' => round($samples[(int) ceil((count($samples) - 1) * 0.95)], 3),
        ];
    }
    $count = $pdo->prepare('SELECT count(*) FROM requests WHERE public_code BETWEEN :low AND :high');
    $count->execute(['low' => $low, 'high' => $high]);
    $results[(string) $size] = ['verified_rows' => (int) $count->fetchColumn(), 'queries' => $measures];
}

echo json_encode([
    'runtime' => PHP_VERSION,
    'database' => (string) $pdo->query('SHOW server_version')->fetchColumn(),
    'method' => '20 warmed PDO samples per query; synthetic public_code ranges; report query, title search, latest page.',
    'started_at_utc' => gmdate(DATE_ATOM),
    'sizes' => $results,
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
