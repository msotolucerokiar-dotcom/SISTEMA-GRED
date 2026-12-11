<?php

declare(strict_types=1);

namespace App\Tests\Integration\Persistence;

use App\Application\Support\ReviewWorkerCommunication;
use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\MigrationRunner;
use App\Infrastructure\Persistence\PdoManagementRepository;
use App\Infrastructure\Persistence\PdoRequestRepository;
use App\Infrastructure\Persistence\PdoWorkerCommunicationRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class PdoWorkerCommunicationRepositoryTest extends TestCase
{
    public function testMessagesArePrivateReviewableNotifiedAndDoNotChangeRequestState(): void
    {
        $container = ContainerFactory::build();
        $container->get(MigrationRunner::class)->migrate(dirname(__DIR__, 3) . '/database/migrations', dirname(__DIR__, 3) . '/database/seeds');
        $pdo = $container->get(PDO::class);
        $areaId = (int) $pdo->query('SELECT id FROM areas WHERE is_active = TRUE ORDER BY id LIMIT 1')->fetchColumn();
        $suffix = bin2hex(random_bytes(6));
        $workerId = $this->createUser($pdo, 'worker', 'communication-worker-' . $suffix);
        $managerId = $this->createUser($pdo, 'csi_manager', 'communication-manager-' . $suffix);
        $technicianId = $this->createUser($pdo, 'technician', 'communication-technician-' . $suffix);
        $code = null;
        try {
            $code = $container->get(PdoRequestRepository::class)->create(
                $workerId, $areaId, 'Synthetic worker request', 'A synthetic description for communication flow.', [], str_repeat('d', 64), 'yes'
            );
            $requestId = (int) $pdo->query("SELECT id FROM requests WHERE public_code = " . $pdo->quote($code))->fetchColumn();
            $assignment = $pdo->prepare('INSERT INTO request_assignments (request_id, technician_id, assigned_by) VALUES (:request, :technician, :manager)');
            $assignment->execute(['request' => $requestId, 'technician' => $technicianId, 'manager' => $managerId]);

            $communications = $container->get(PdoWorkerCommunicationRepository::class);
            $queueBaseline = $communications->pendingForManager($managerId)['total'];
            self::assertTrue($communications->recordOwn($code, $workerId, 'urgent_follow_up', 'Synthetic request for urgent review.'));
            self::assertFalse($communications->recordOwn($code, $workerId, 'urgent_follow_up', null));
            self::assertTrue($communications->recordOwn($code, $workerId, 'cancel_request', null));
            self::assertSame(['pending', 'yes'], $this->requestStateAndImpact($pdo, $code));

            $workerMessages = $communications->forWorker($code, $workerId);
            self::assertCount(2, $workerMessages);
            self::assertTrue($workerMessages[0]['pending']);
            self::assertCount(2, $communications->forManager($code));
            self::assertCount(2, $communications->forTechnician($code, $technicianId));
            self::assertCount(0, $communications->forTechnician($code, $managerId));

            $managerQueue = $communications->pendingForManager($managerId, 20);
            self::assertSame($queueBaseline + 2, $managerQueue['total']);
            $queuedForCase = array_values(array_filter($managerQueue['items'], static fn (array $message): bool => $message['public_code'] === $code));
            self::assertCount(2, $queuedForCase);
            self::assertSame('Synthetic worker request', $queuedForCase[0]['title']);
            try {
                $communications->pendingForManager($workerId);
                self::fail('A worker must not read the CSI pending-communications queue.');
            } catch (\InvalidArgumentException) {
                self::assertTrue(true);
            }

            $managerNotice = $pdo->prepare("UPDATE notifications SET read_at = NOW() WHERE recipient_id = :manager AND history_id = (SELECT min(id) FROM request_history WHERE request_id = :request AND action = 'worker_communication')");
            $managerNotice->execute(['manager' => $managerId, 'request' => $requestId]);
            self::assertSame($queueBaseline + 2, $communications->pendingForManager($managerId)['total'], 'Reading a notification must not hide an unreviewed worker message.');

            $cancelMessage = array_values(array_filter($workerMessages, static fn (array $message): bool => $message['type'] === 'cancel_request'))[0];
            self::assertTrue($communications->review($code, (int) $cancelMessage['id'], $managerId, 'El CSI continuarÃ¡ la atenciÃ³n y verificarÃ¡ la incidencia.'));
            self::assertSame(['pending', 'yes'], $this->requestStateAndImpact($pdo, $code), 'Reviewing a cancellation request must not cancel the case by itself.');
            self::assertSame($queueBaseline + 1, $communications->pendingForManager($managerId)['total']);

            $urgentMessage = array_values(array_filter($workerMessages, static fn (array $message): bool => $message['type'] === 'urgent_follow_up'))[0];
            $messageId = (int) $urgentMessage['id'];
            self::assertTrue((new ReviewWorkerCommunication($communications))->execute($code, $messageId, $managerId, 'CSI coordina con el equipo tecnico.'));
            self::assertSame($queueBaseline, $communications->pendingForManager($managerId)['total']);
            self::assertFalse($communications->review($code, $messageId, $managerId, 'Repeated review.'));
            self::assertTrue($communications->recordOwn($code, $workerId, 'urgent_follow_up', 'A later follow-up after review.'));
            self::assertSame($queueBaseline + 1, $communications->pendingForManager($managerId)['total']);
            self::assertSame(['pending', 'yes'], $this->requestStateAndImpact($pdo, $code));

            $notified = $pdo->prepare('SELECT count(*) FROM notifications WHERE recipient_id = :recipient AND history_id = :history');
            $historyId = $pdo->prepare("SELECT id FROM request_history WHERE request_id = :request AND action = 'worker_communication' ORDER BY id LIMIT 1");
            $historyId->execute(['request' => $requestId]);
            $communicationHistoryId = (int) $historyId->fetchColumn();
            foreach ([$managerId, $technicianId] as $recipientId) {
                $notified->execute(['recipient' => $recipientId, 'history' => $communicationHistoryId]);
                self::assertSame(1, (int) $notified->fetchColumn());
            }
            $reviewNotice = $pdo->prepare("SELECT count(*) FROM notifications n JOIN request_history h ON h.id = n.history_id WHERE n.recipient_id = :worker AND h.action = 'worker_communication_reviewed'");
            $reviewNotice->execute(['worker' => $workerId]);
            self::assertSame(2, (int) $reviewNotice->fetchColumn());

            $pdo->prepare("UPDATE requests SET status_id = (SELECT id FROM statuses WHERE code = 'resolved') WHERE id = :id")->execute(['id' => $requestId]);
            $pdo->prepare('INSERT INTO request_solutions (request_id, author_id, solution) VALUES (:request, :author, :solution)')->execute([
                'request' => $requestId, 'author' => $technicianId, 'solution' => 'Synthetic resolution for post-resolution follow-up.',
            ]);
            self::assertTrue($communications->recordOwn($code, $workerId, 'problem_persists', 'The synthetic problem still appears.'));
            self::assertSame(['resolved', 'yes'], $this->requestStateAndImpact($pdo, $code));
            $persistentMessage = array_values(array_filter($communications->forWorker($code, $workerId), static fn (array $message): bool => $message['type'] === 'problem_persists'))[0];
            self::assertTrue($communications->review($code, (int) $persistentMessage['id'], $managerId, 'Se autoriza una nueva atenciÃ³n tÃ©cnica.'));
            self::assertSame(['resolved', 'yes'], $this->requestStateAndImpact($pdo, $code), 'A review of a persistence message must not reopen a request automatically.');
            self::assertTrue($container->get(\App\Application\Support\RecordTechnicianAction::class)->execute($technicianId, $code, 'reopen', 'Se reabre para continuar la revisiÃ³n tÃ©cnica.'));
            self::assertSame(['in_progress', 'yes'], $this->requestStateAndImpact($pdo, $code));
        } finally {
            if ($code !== null) {
                $deleteRequest = $pdo->prepare('DELETE FROM requests WHERE public_code = :code');
                $deleteRequest->execute(['code' => $code]);
            }
            $deleteUsers = $pdo->prepare('DELETE FROM users WHERE id IN (:worker, :manager, :technician)');
            $deleteUsers->execute(['worker' => $workerId, 'manager' => $managerId, 'technician' => $technicianId]);
        }
    }

    public function testPendingMessagesFollowTheCurrentAssignmentAndOldNotificationLinksAreRetargeted(): void
    {
        $container = ContainerFactory::build();
        $container->get(MigrationRunner::class)->migrate(dirname(__DIR__, 3) . '/database/migrations', dirname(__DIR__, 3) . '/database/seeds');
        $pdo = $container->get(PDO::class);
        $areaId = (int) $pdo->query('SELECT id FROM areas WHERE is_active = TRUE ORDER BY id LIMIT 1')->fetchColumn();
        $suffix = bin2hex(random_bytes(6));
        $workerId = $this->createUser($pdo, 'worker', 'communication-follow-worker-' . $suffix);
        $managerId = $this->createUser($pdo, 'csi_manager', 'communication-follow-manager-' . $suffix);
        $previousTechnicianId = $this->createUser($pdo, 'technician', 'communication-follow-old-' . $suffix);
        $code = null;
        try {
            $code = $container->get(PdoRequestRepository::class)->create(
                $workerId, $areaId, 'Synthetic assignment follow-up', 'Synthetic case for technician notification transfer.', [], str_repeat('f', 64), 'yes'
            );
            $communications = $container->get(PdoWorkerCommunicationRepository::class);
            self::assertTrue($communications->recordOwn($code, $workerId, 'urgent_follow_up', 'The worker asks for synthetic follow-up.'));
            $communicationId = (int) $communications->forWorker($code, $workerId)[0]['id'];
            $management = $container->get(PdoManagementRepository::class);

            self::assertTrue($management->assign($code, $previousTechnicianId, $managerId));
            self::assertTrue($management->assign($code, $managerId, $managerId));
            self::assertCount(0, $communications->forTechnician($code, $previousTechnicianId));
            self::assertCount(1, $communications->forTechnician($code, $managerId));

            $targets = $pdo->prepare('SELECT recipient_id, target_url FROM notifications WHERE history_id = :history AND recipient_id IN (:previous, :current) ORDER BY recipient_id');
            $targets->execute(['history' => $communicationId, 'previous' => $previousTechnicianId, 'current' => $managerId]);
            $byRecipient = array_column($targets->fetchAll(PDO::FETCH_ASSOC), 'target_url', 'recipient_id');
            self::assertSame('/dashboard', $byRecipient[$previousTechnicianId] ?? null);
            self::assertSame('/csi/requests/' . rawurlencode($code) . '#comunicaciones-trabajador', $byRecipient[$managerId] ?? null);
        } finally {
            if ($code !== null) {
                $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $code]);
            }
            $pdo->prepare('DELETE FROM users WHERE id IN (:worker, :manager, :previous)')->execute([
                'worker' => $workerId, 'manager' => $managerId,
                'previous' => $previousTechnicianId,
            ]);
        }
    }

    private function createUser(PDO $pdo, string $role, string $emailPrefix): int
    {
        $insert = $pdo->prepare("INSERT INTO users (role_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :email, 'Synthetic Phase 4', :hash) RETURNING id");
        $insert->execute([
            'role' => $role,
            'email' => $emailPrefix . '@example.test',
            'hash' => password_hash(bin2hex(random_bytes(20)), PASSWORD_ARGON2ID),
        ]);
        return (int) $insert->fetchColumn();
    }

    /** @return array{string,string|null} */
    private function requestStateAndImpact(PDO $pdo, string $code): array
    {
        $query = $pdo->prepare("SELECT s.code, h.details->>'work_impact' FROM requests r JOIN statuses s ON s.id = r.status_id JOIN request_history h ON h.request_id = r.id AND h.action = 'created' WHERE r.public_code = :code");
        $query->execute(['code' => $code]);
        $row = $query->fetch(PDO::FETCH_NUM);
        return [(string) ($row[0] ?? ''), $row[1] ?? null];
    }
}
