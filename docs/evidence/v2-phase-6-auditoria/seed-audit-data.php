<?php

declare(strict_types=1);

use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\MigrationRunner;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$count = max(1, min(10000, (int) ($argv[1] ?? 100)));
$offset = max(0, (int) ($argv[2] ?? 0));
$password = getenv('PHASE6_FIXTURE_PASSWORD') ?: '';
if (strlen($password) < 16) {
    fwrite(STDERR, "Set an ephemeral synthetic fixture password in the process environment.\n");
    exit(2);
}

$container = ContainerFactory::build();
$container->get(MigrationRunner::class)->migrate(dirname(__DIR__, 3) . '/database/migrations', dirname(__DIR__, 3) . '/database/seeds');
$pdo = $container->get(PDO::class);
$passwordHash = password_hash($password, PASSWORD_ARGON2ID);

$user = $pdo->prepare("INSERT INTO users (role_id, area_id, email, full_name, password_hash)
    VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, :hash)
    ON CONFLICT (email) DO UPDATE SET full_name = EXCLUDED.full_name, password_hash = EXCLUDED.password_hash RETURNING id");
$areaId = (int) $pdo->query("SELECT id FROM areas WHERE is_active ORDER BY id LIMIT 1")->fetchColumn();
$users = ['workers' => [], 'technicians' => [], 'interns' => []];
$profiles = [
    'manager' => ['csi_manager', 'phase6.manager@example.invalid', 'Synthetic Audit Manager'],
];
for ($i = 1; $i <= 8; $i++) {
    $profiles['worker' . $i] = ['worker', sprintf('phase6.worker%02d@example.invalid', $i), sprintf('Synthetic Worker %02d', $i)];
}
for ($i = 1; $i <= 5; $i++) {
    $profiles['technician' . $i] = ['technician', sprintf('phase6.technician%02d@example.invalid', $i), sprintf('Synthetic Technician %02d', $i)];
    $profiles['intern' . $i] = ['intern', sprintf('phase6.intern%02d@example.invalid', $i), sprintf('Synthetic Intern %02d', $i)];
}
$ids = [];
foreach ($profiles as $key => [$role, $email, $name]) {
    $user->execute(['role' => $role, 'area' => $areaId, 'email' => $email, 'name' => $name, 'hash' => $passwordHash]);
    $ids[$key] = (int) $user->fetchColumn();
    if (str_starts_with($key, 'worker')) { $users['workers'][] = $ids[$key]; }
    if (str_starts_with($key, 'technician')) { $users['technicians'][] = $ids[$key]; }
    if (str_starts_with($key, 'intern')) { $users['interns'][] = $ids[$key]; }
}

$managerId = $ids['manager'];
$pdo->prepare("INSERT INTO user_permissions (user_id, permission_id, granted_by)
    SELECT :user, p.id, :actor FROM permissions p WHERE p.code = 'request.self_assign'
    ON CONFLICT (user_id, permission_id) DO NOTHING")->execute(['user' => $users['technicians'][0], 'actor' => $managerId]);
$supervision = $pdo->prepare('INSERT INTO intern_supervision (technician_id, intern_id, assigned_by) VALUES (:tech, :intern, :actor) ON CONFLICT DO NOTHING');
foreach ($users['technicians'] as $technicianId) {
    foreach ($users['interns'] as $internId) {
        $supervision->execute(['tech' => $technicianId, 'intern' => $internId, 'actor' => $managerId]);
    }
}

$statuses = [];
foreach ($pdo->query('SELECT id, code FROM statuses')->fetchAll(PDO::FETCH_ASSOC) as $status) {
    $statuses[(string) $status['code']] = (int) $status['id'];
}
$categories = array_map('intval', $pdo->query('SELECT id FROM categories WHERE is_active ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
$priorities = [];
foreach ($pdo->query('SELECT id, code FROM priorities')->fetchAll(PDO::FETCH_ASSOC) as $priority) {
    $priorities[(string) $priority['code']] = (int) $priority['id'];
}
$insertRequest = $pdo->prepare("INSERT INTO requests (public_code, requester_id, registered_by, origin_channel, request_type, area_id, category_id, priority_id, status_id, title, description, created_at, updated_at)
    VALUES (:code, :requester, :registrar, :channel, 'incident', :area, :category, :priority, :status, :title, :description,
        NOW() - (:age1 * INTERVAL '1 day'), NOW() - (:age2 * INTERVAL '1 day')) RETURNING id");
$insertAssignment = $pdo->prepare('INSERT INTO request_assignments (request_id, technician_id, assigned_by, assigned_at, ended_at) VALUES (:request, :tech, :actor, :created, :ended) RETURNING id');
$insertHistory = $pdo->prepare('INSERT INTO request_history (request_id, actor_id, action, details, created_at) VALUES (:request, :actor, :action, CAST(:details AS JSONB), :created)');
$insertSolution = $pdo->prepare('INSERT INTO request_solutions (request_id, author_id, solution, created_at) VALUES (:request, :actor, :solution, :created)');
$insertTask = $pdo->prepare("INSERT INTO request_tasks (request_id, intern_id, responsible_id, delegated_by, instructions, state, created_at)
    VALUES (:request, :intern, :responsible, :actor, 'Review synthetic connectivity findings for audit.', 'assigned', :created)");
$insertCommunication = $pdo->prepare('INSERT INTO request_history (request_id, actor_id, action, details, created_at) VALUES (:request, :actor, \'worker_communication\', CAST(:details AS JSONB), :created) RETURNING id');
$insertNotification = $pdo->prepare("INSERT INTO notifications (recipient_id, history_id, title, message, target_url)
    VALUES (:recipient, :history, 'Synthetic follow-up', 'Synthetic audit message.', :target) ON CONFLICT DO NOTHING");
$insertAttachment = $pdo->prepare('INSERT INTO request_attachments (request_id, uploaded_by, storage_key, original_name, mime_type, size_bytes) VALUES (:request, :actor, :key, :name, \'application/pdf\', :size)');
$storage = dirname(__DIR__, 3) . '/storage/private';
if (!is_dir($storage) && !mkdir($storage, 0770, true) && !is_dir($storage)) {
    throw new RuntimeException('Could not create the isolated private storage mount.');
}

$pdo->beginTransaction();
try {
    for ($i = $offset + 1; $i <= $offset + $count; $i++) {
        $code = sprintf('CSI-2026-%06d', 800000 + $i);
        $requesterId = $users['workers'][($i - 1) % count($users['workers'])];
        $technicianId = $users['technicians'][($i - 1) % count($users['technicians'])];
        $internId = $users['interns'][($i - 1) % count($users['interns'])];
        $bucket = $i % 100;
        $statusCode = $bucket < 50 ? 'pending' : ($bucket < 75 ? 'in_progress' : ($bucket < 85 ? 'waiting' : ($bucket < 95 ? 'resolved' : 'closed')));
        $createdAt = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('-' . ($i % 30) . ' days')->format('Y-m-d H:i:sP');
        $insertRequest->execute([
            'code' => $code, 'requester' => $requesterId, 'registrar' => $managerId,
            'channel' => ['web', 'phone', 'in_person', 'whatsapp', 'other'][$i % 5],
            'area' => $areaId, 'category' => $categories[$i % count($categories)],
            'priority' => $priorities[['low', 'normal', 'high', 'urgent'][$i % 4]],
            'status' => $statuses[$statusCode], 'title' => sprintf('Synthetic audit request %05d', $i),
            'description' => 'Synthetic non-personal record for isolated phase 6 validation; no institutional content.',
            'age1' => $i % 30, 'age2' => $i % 30,
        ]);
        $requestId = (int) $insertRequest->fetchColumn();
        $insertHistory->execute([
            'request' => $requestId, 'actor' => $managerId, 'action' => 'created',
            'details' => json_encode(['synthetic' => true, 'dataset' => 'phase6'], JSON_THROW_ON_ERROR), 'created' => $createdAt,
        ]);

        if (in_array($statusCode, ['in_progress', 'waiting', 'resolved', 'closed'], true)) {
            $endedAt = in_array($statusCode, ['resolved', 'closed'], true) ? $createdAt : null;
            $insertAssignment->execute(['request' => $requestId, 'tech' => $technicianId, 'actor' => $managerId, 'created' => $createdAt, 'ended' => $endedAt]);
            $assignmentId = (int) $insertAssignment->fetchColumn();
            $insertHistory->execute([
                'request' => $requestId, 'actor' => $managerId, 'action' => 'assigned',
                'details' => json_encode(['synthetic' => true, 'technician_id' => $technicianId], JSON_THROW_ON_ERROR), 'created' => $createdAt,
            ]);
            if (in_array($statusCode, ['in_progress', 'waiting'], true)) {
                $action = $statusCode === 'waiting' ? 'wait' : 'started';
                $insertHistory->execute([
                    'request' => $requestId, 'actor' => $technicianId, 'action' => $action,
                    'details' => json_encode(['synthetic' => true, 'assignment_id' => $assignmentId, 'observation' => 'Synthetic audit activity.'], JSON_THROW_ON_ERROR), 'created' => $createdAt,
                ]);
            }
        }
        if (in_array($statusCode, ['resolved', 'closed'], true)) {
            $insertSolution->execute(['request' => $requestId, 'actor' => $technicianId, 'solution' => 'Synthetic audit resolution, no real operational information.', 'created' => $createdAt]);
            $insertHistory->execute([
                'request' => $requestId, 'actor' => $technicianId, 'action' => 'resolved',
                'details' => json_encode(['synthetic' => true, 'solution' => 'Synthetic resolution.'], JSON_THROW_ON_ERROR), 'created' => $createdAt,
            ]);
            if ($statusCode === 'closed') {
                $insertHistory->execute([
                    'request' => $requestId, 'actor' => $managerId, 'action' => 'closed',
                    'details' => json_encode(['synthetic' => true, 'closure' => 'Synthetic audit closure.'], JSON_THROW_ON_ERROR), 'created' => $createdAt,
                ]);
            }
        }
        if ($statusCode === 'in_progress' && $i % 10 === 0) {
            $insertTask->execute(['request' => $requestId, 'intern' => $internId, 'responsible' => $technicianId, 'actor' => $technicianId, 'created' => $createdAt]);
        }
        if (in_array($statusCode, ['in_progress', 'waiting'], true) && $i % 20 === 0) {
            $insertCommunication->execute([
                'request' => $requestId, 'actor' => $requesterId,
                'details' => json_encode(['communication_type' => 'urgent_follow_up', 'observation' => 'Synthetic follow-up, no real personal data.'], JSON_THROW_ON_ERROR),
                'created' => $createdAt,
            ]);
            $historyId = (int) $insertCommunication->fetchColumn();
            $insertNotification->execute(['recipient' => $managerId, 'history' => $historyId, 'target' => '/csi/requests/' . $code . '#comunicaciones-trabajador']);
            $insertNotification->execute(['recipient' => $technicianId, 'history' => $historyId, 'target' => '/technician/requests/' . $code . '#comunicaciones-trabajador']);
        }
        if ($i % 100 === 0) {
            $key = bin2hex(random_bytes(24));
            $contents = "%PDF-1.4\n% Synthetic audit file {$i}\n%%EOF\n";
            file_put_contents($storage . '/' . $key, $contents, LOCK_EX);
            $insertAttachment->execute([
                'request' => $requestId, 'actor' => $requesterId, 'key' => $key,
                'name' => 'synthetic-audit-' . $i . '.pdf', 'size' => strlen($contents),
            ]);
        }
    }
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    throw $error;
}

$countQuery = $pdo->query("SELECT count(*) FROM requests WHERE public_code LIKE 'CSI-2026-8%'");
echo json_encode([
    'added' => $count,
    'total' => (int) $countQuery->fetchColumn(),
    'requested_range' => [$offset + 1, $offset + $count],
    'records_synthetic' => true,
], JSON_THROW_ON_ERROR) . PHP_EOL;
