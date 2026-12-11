<?php

declare(strict_types=1);

namespace App\Tests\Integration\Persistence;

use App\Application\Support\ReviewWorkerCommunication;
use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\MigrationRunner;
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

            $urgentMessage = array_values(array_filter($workerMessages, static fn (array $message): bool => $message['type'] === 'urgent_follow_up'))[0];
            $messageId = (int) $urgentMessage['id'];
            self::assertTrue((new ReviewWorkerCommunication($communications))->execute($code, $messageId, $managerId, 'CSI coordina con el equipo tecnico.'));
            self::assertFalse($communications->review($code, $messageId, $managerId, 'Repeated review.'));
            self::assertTrue($communications->recordOwn($code, $workerId, 'urgent_follow_up', 'A later follow-up after review.'));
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
            self::assertSame(1, (int) $reviewNotice->fetchColumn());

            $pdo->prepare("UPDATE requests SET status_id = (SELECT id FROM statuses WHERE code = 'resolved') WHERE id = :id")->execute(['id' => $requestId]);
            $pdo->prepare('INSERT INTO request_solutions (request_id, author_id, solution) VALUES (:request, :author, :solution)')->execute([
                'request' => $requestId, 'author' => $technicianId, 'solution' => 'Synthetic resolution for post-resolution follow-up.',
            ]);
            self::assertTrue($communications->recordOwn($code, $workerId, 'problem_persists', 'The synthetic problem still appears.'));
            self::assertSame(['resolved', 'yes'], $this->requestStateAndImpact($pdo, $code));
        } finally {
            if ($code !== null) {
                $deleteRequest = $pdo->prepare('DELETE FROM requests WHERE public_code = :code');
                $deleteRequest->execute(['code' => $code]);
            }
            $deleteUsers = $pdo->prepare('DELETE FROM users WHERE id IN (:worker, :manager, :technician)');
            $deleteUsers->execute(['worker' => $workerId, 'manager' => $managerId, 'technician' => $technicianId]);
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
