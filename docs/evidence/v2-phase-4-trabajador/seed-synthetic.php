<?php

declare(strict_types=1);

use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\PdoAssignedRequestRepository;
use App\Infrastructure\Persistence\PdoRequestRepository;
use App\Infrastructure\Persistence\PdoUserRepository;
use App\Infrastructure\Persistence\PdoWorkerCommunicationRepository;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$email = getenv('PHASE4_VISUAL_EMAIL') ?: '';
$password = getenv('PHASE4_VISUAL_PASSWORD') ?: '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
    fwrite(STDERR, "Set ephemeral synthetic PHASE4_VISUAL_EMAIL and PHASE4_VISUAL_PASSWORD.\n");
    exit(2);
}

$container = ContainerFactory::build();
$pdo = $container->get(PDO::class);
$users = $container->get(PdoUserRepository::class);
$requests = $container->get(PdoRequestRepository::class);
$areaId = (int) $pdo->query('SELECT id FROM areas WHERE is_active = TRUE ORDER BY id LIMIT 1')->fetchColumn();
$suffix = bin2hex(random_bytes(6));
$hash = password_hash($password, PASSWORD_ARGON2ID);
$workerId = $users->create(strtolower($email), 'Trabajador Sintetico Fase 4', $hash, 'worker');
$managerId = $users->create('phase4-manager-' . $suffix . '@example.invalid', 'Responsable Sintetico Fase 4', $hash, 'csi_manager');
$technicianId = $users->create('phase4-technician-' . $suffix . '@example.invalid', 'Tecnico Sintetico Fase 4', $hash, 'technician');
$pdo->prepare('UPDATE users SET area_id = :area WHERE id = :worker')->execute(['area' => $areaId, 'worker' => $workerId]);

$activeCode = $requests->create($workerId, $areaId, 'Solicitud de conectividad sintetica', 'La computadora de ejemplo no puede conectarse a la red de la oficina.', [], bin2hex(random_bytes(32)), 'yes');
$assigned = $container->get(PdoAssignedRequestRepository::class);
$manager = $container->get(\App\Infrastructure\Persistence\PdoManagementRepository::class);
if (!$manager->assign($activeCode, $technicianId, $managerId)) {
    throw new RuntimeException('Could not assign the synthetic worker request.');
}
if (!$assigned->updateProgress($activeCode, $technicianId, 'in_progress', 'Inicio de atencion sintetico.', null, 'remote')) {
    throw new RuntimeException('Could not start synthetic technical attention.');
}
$communications = $container->get(PdoWorkerCommunicationRepository::class);
$communications->recordOwn($activeCode, $workerId, 'urgent_follow_up', 'El caso de ejemplo requiere seguimiento pronto.');

$resolvedCode = $requests->create($workerId, $areaId, 'Solicitud sintetica resuelta', 'El equipo de ejemplo ya tiene acceso al sistema.', [], bin2hex(random_bytes(32)), 'no');
$query = $pdo->prepare('SELECT id FROM requests WHERE public_code = :code');
$query->execute(['code' => $resolvedCode]);
$resolvedId = (int) $query->fetchColumn();
$pdo->prepare("UPDATE requests SET status_id = (SELECT id FROM statuses WHERE code = 'resolved') WHERE id = :id")->execute(['id' => $resolvedId]);
$pdo->prepare('INSERT INTO request_solutions (request_id, author_id, solution) VALUES (:request, :author, :solution)')->execute([
    'request' => $resolvedId, 'author' => $technicianId, 'solution' => 'Se reinicio el servicio de ejemplo y se confirmo el acceso.',
]);
$communications->recordOwn($resolvedCode, $workerId, 'problem_persists', 'La pantalla de ejemplo aun muestra un error.');

echo json_encode(['worker_email' => strtolower($email), 'active_code' => $activeCode, 'resolved_code' => $resolvedCode, 'records' => 'synthetic'], JSON_THROW_ON_ERROR) . PHP_EOL;
