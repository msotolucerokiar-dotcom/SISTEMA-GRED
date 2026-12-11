<?php

declare(strict_types=1);

use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\PdoManagementRepository;
use App\Infrastructure\Persistence\PdoRequestRepository;
use App\Infrastructure\Persistence\PdoTaskRepository;
use App\Infrastructure\Persistence\PdoUserRepository;
use App\Infrastructure\Persistence\PdoUserPermissionRepository;
use App\Infrastructure\Persistence\PdoWorkerCommunicationRepository;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$password = getenv('PHASE5_TEST_PASSWORD') ?: '';
if (strlen($password) < 12) {
    fwrite(STDERR, "Set an ephemeral synthetic password of at least 12 characters.\n");
    exit(2);
}

$container = ContainerFactory::build();
$pdo = $container->get(PDO::class);
$users = $container->get(PdoUserRepository::class);
$requests = $container->get(PdoRequestRepository::class);
$suffix = bin2hex(random_bytes(5));
$passwordHash = password_hash($password, PASSWORD_ARGON2ID);
$emails = [];
$ids = [];
foreach (['worker' => 'Trabajador sintético Fase 5', 'csi_manager' => 'Responsable sintético Fase 5', 'technician' => 'Técnico sintético Fase 5', 'intern' => 'Practicante sintético Fase 5'] as $role => $name) {
    $emails[$role] = 'v2phase5-' . $role . '-' . $suffix . '@example.invalid';
    $ids[$role] = $users->create($emails[$role], $name, $passwordHash, $role);
}
$areaId = (int) $pdo->query('SELECT id FROM areas WHERE is_active = TRUE ORDER BY id LIMIT 1')->fetchColumn();
$pdo->prepare('UPDATE users SET area_id = :area WHERE id = :worker')->execute(['area' => $areaId, 'worker' => $ids['worker']]);
$permissionResult = $container->get(PdoUserPermissionRepository::class)->change($ids['csi_manager'], $ids['technician'], 'report.personal', true);
if (!in_array($permissionResult, ['changed', 'unchanged'], true)) {
    throw new RuntimeException('Could not grant the documented synthetic personal-report permission.');
}
$code = $requests->create(
    $ids['worker'], $areaId, 'Incidencia sintética transversal',
    'Caso de prueba para revisión de comunicaciones y navegación entre perfiles.',
    [], bin2hex(random_bytes(32)), 'yes'
);
$management = $container->get(PdoManagementRepository::class);
if (!$management->assign($code, $ids['technician'], $ids['csi_manager'])) {
    throw new RuntimeException('Could not assign the synthetic request.');
}
if (!$container->get(PdoWorkerCommunicationRepository::class)->recordOwn($code, $ids['worker'], 'urgent_follow_up', 'Mensaje sintético para revisión CSI.')) {
    throw new RuntimeException('Could not record the synthetic worker communication.');
}
if (!$container->get(PdoTaskRepository::class)->delegate($code, $ids['csi_manager'], $ids['intern'], 'Revisar conectividad y registrar observaciones sintéticas.', true)) {
    throw new RuntimeException('Could not delegate the synthetic intern task.');
}
echo json_encode([
    'emails' => $emails,
    'request_code' => $code,
    'task_id' => (int) $pdo->query("SELECT id FROM request_tasks WHERE request_id = (SELECT id FROM requests WHERE public_code = " . $pdo->quote($code) . ') ORDER BY id DESC LIMIT 1')->fetchColumn(),
    'records' => 'synthetic; ephemeral database',
], JSON_THROW_ON_ERROR) . PHP_EOL;
