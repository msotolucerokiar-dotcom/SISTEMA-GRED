<?php

declare(strict_types=1);

use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\PdoAssignedRequestRepository;
use App\Infrastructure\Persistence\PdoRequestRepository;
require dirname(__DIR__, 3) . '/vendor/autoload.php';

$container = ContainerFactory::build();
$pdo = $container->get(PDO::class);
$requests = $container->get(PdoRequestRepository::class);
$assigned = $container->get(PdoAssignedRequestRepository::class);

$userId = static function (\PDO $pdo, string $email): int {
    $query = $pdo->prepare('SELECT id FROM users WHERE email = :email AND is_active = TRUE');
    $query->execute(['email' => $email]);
    $id = $query->fetchColumn();
    if ($id === false) {
        throw new RuntimeException('Missing synthetic browser user.');
    }
    return (int) $id;
};

$managerId = $userId($pdo, 'phase2.manager@example.invalid');
$technicianId = $userId($pdo, 'phase2.locador@example.invalid');
$workerId = $userId($pdo, 'phase2.worker@example.invalid');
$areaId = (int) $pdo->query("SELECT id FROM areas WHERE is_active = TRUE ORDER BY id LIMIT 1")->fetchColumn();
$categoryId = (int) $pdo->query("SELECT id FROM categories WHERE is_active = TRUE ORDER BY id LIMIT 1")->fetchColumn();
$priorityId = (int) $pdo->query("SELECT id FROM priorities WHERE code = 'normal'")->fetchColumn();

$samples = [
    ['Conexión sintética intermitente', $technicianId, true],
    ['Impresora sintética sin respuesta', $managerId, false],
    ['Consulta sintética de acceso', null, false],
    ['Equipo sintético para revisión', $technicianId, false],
    ['Cuenta sintética bloqueada', null, false],
];

$codes = [];
foreach ($samples as $index => [$title, $assigneeId, $start]) {
    $code = $requests->createForOther(
        $workerId,
        $managerId,
        $areaId,
        $title,
        'Caso ficticio preparado únicamente para verificar renderizado, estilos y navegación.',
        'web',
        null,
        [
            'type' => $index === 2 ? 'consultation' : 'incident',
            'category_id' => $categoryId,
            'priority_id' => $priorityId,
            'technician_id' => $assigneeId,
        ],
    );

    if ($start && !$assigned->updateProgress($code, $technicianId, 'in_progress', 'Se inició una revisión técnica sintética.', null, 'remote')) {
        throw new RuntimeException('Could not start synthetic assigned request.');
    }
    $codes[] = $code;
}

echo json_encode(['manager_request' => $codes[0], 'manager_case' => $codes[1], 'locador_case' => $codes[0], 'synthetic_cases' => $codes], JSON_THROW_ON_ERROR) . PHP_EOL;
