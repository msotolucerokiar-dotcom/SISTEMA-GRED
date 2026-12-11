<?php

declare(strict_types=1);

use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\PdoManagementRepository;
use App\Infrastructure\Persistence\PdoRequestRepository;
use App\Infrastructure\Persistence\PdoTaskRepository;
use App\Infrastructure\Persistence\PdoUserRepository;
require dirname(__DIR__, 3) . '/vendor/autoload.php';

$email = getenv('PHASE3_VISUAL_EMAIL') ?: '';
$password = getenv('PHASE3_VISUAL_PASSWORD') ?: '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
    fwrite(STDERR, "Set PHASE3_VISUAL_EMAIL and PHASE3_VISUAL_PASSWORD in the process environment.\n");
    exit(2);
}

$container = ContainerFactory::build();
$pdo = $container->get(PDO::class);
$users = $container->get(PdoUserRepository::class);
$requests = $container->get(PdoRequestRepository::class);
$management = $container->get(PdoManagementRepository::class);
$tasks = $container->get(PdoTaskRepository::class);
$suffix = bin2hex(random_bytes(6));
$hash = password_hash($password, PASSWORD_ARGON2ID);
$workerId = $users->create("phase3-worker-{$suffix}@example.invalid", 'Trabajador Sintético Fase 3', $hash, 'worker');
$managerId = $users->create("phase3-manager-{$suffix}@example.invalid", 'Responsable Sintético Fase 3', $hash, 'csi_manager');
$technicianId = $users->create("phase3-technician-{$suffix}@example.invalid", 'Supervisor Sintético Fase 3', $hash, 'technician');
$internId = $users->create(strtolower($email), 'Practicante Sintético Fase 3', $hash, 'intern');
$pdo->prepare('INSERT INTO user_permissions (user_id, permission_id, granted_by) SELECT :user, id, :actor FROM permissions WHERE code = :permission')
    ->execute(['user' => $technicianId, 'actor' => $managerId, 'permission' => 'request.delegate']);
$areaId = $requests->activeAreas()[0]['id'];
$returnedCode = $requests->create($workerId, $areaId, 'Revisar conectividad de oficina', 'Caso sintético para observar una corrección solicitada.', []);
$verifiedCode = $requests->create($workerId, $areaId, 'Comprobar acceso a impresora', 'Caso sintético para observar un registro verificado.', []);
foreach ([$returnedCode, $verifiedCode] as $code) {
    if (!$management->assign($code, $technicianId, $managerId)) { throw new RuntimeException('No se pudo asignar el caso sintético.'); }
}
if (!$tasks->changeSupervision($managerId, $technicianId, $internId, true)
    || !$tasks->delegate($returnedCode, $technicianId, $internId, 'Comprobar cable y acceso a la red local.', false)) {
    throw new RuntimeException('No se pudo preparar la tarea sintética.');
}
$returnedTask = $tasks->tasksForRequest($returnedCode)[0];
if (!$tasks->submit((int) $returnedTask['id'], $internId, 'Revisé el cable y reinicié el adaptador de red.')) {
    throw new RuntimeException('No se pudo enviar el trabajo sintético.');
}
if (!$tasks->returnForCorrection((int) $returnedTask['id'], $technicianId, false, 'Agrega el resultado de la segunda prueba de conexión.')) {
    throw new RuntimeException('No se pudo generar la observación sintética.');
}
if (!$tasks->recordSupervisedParticipation($verifiedCode, $technicianId, $internId, 'Se verificó el acceso a la impresora y quedó disponible.', false)) {
    throw new RuntimeException('No se pudo registrar la participación verificada sintética.');
}

echo json_encode(['returned_code' => $returnedCode, 'returned_task' => (int) $returnedTask['id'],
    'verified_code' => $verifiedCode, 'email' => strtolower($email), 'records' => 'synthetic'], JSON_THROW_ON_ERROR) . PHP_EOL;
