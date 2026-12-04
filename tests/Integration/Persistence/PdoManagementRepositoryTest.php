<?php

declare(strict_types=1);

namespace App\Tests\Integration\Persistence;

use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\MigrationRunner;
use App\Infrastructure\Persistence\PdoManagementRepository;
use App\Infrastructure\Persistence\PdoAssignedRequestRepository;
use App\Infrastructure\Persistence\PdoRequestRepository;
use App\Domain\Support\FinishedRequest;
use PDO;
use PHPUnit\Framework\TestCase;

final class PdoManagementRepositoryTest extends TestCase
{
    public function testCategoryAndPriorityUpdatesDoNotOverwriteEachOther(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $repo = $container->get(PdoManagementRepository::class);
        $requests = $container->get(PdoRequestRepository::class);
        $area = $requests->activeAreas()[0]['id'];
        $users = [];
        $code = null;
        try {
            foreach (['worker', 'csi_manager'] as $role) {
                $insert = $pdo->prepare("INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, 'Prueba', 'test-hash') RETURNING id");
                $insert->execute(['role' => $role, 'area' => $area, 'email' => 'partial-' . bin2hex(random_bytes(8)) . '@example.test']);
                $users[] = (int) $insert->fetchColumn();
            }
            $code = $requests->create($users[0], $area, 'Solicitud parcial', 'Clasificación por separado.', []);
            $category = $repo->categories()[0]['id'];
            $priority = $repo->priorities()[0]['id'];
            self::assertTrue($repo->classifyPartial($code, $category, null, $users[1]));
            self::assertSame($category, (int) $repo->find($code)['category_id']);
            self::assertNull($repo->find($code)['priority_id']);
            self::assertTrue($repo->classifyPartial($code, null, $priority, $users[1]));
            self::assertSame($category, (int) $repo->find($code)['category_id']);
            self::assertSame($priority, (int) $repo->find($code)['priority_id']);
        } finally {
            if ($code !== null) { $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $code]); }
            foreach ($users as $id) { $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]); }
        }
    }

    public function testClassifiesAssignsReassignsAndRecordsHistory(): void
    {
        $container = ContainerFactory::build();
        $container->get(MigrationRunner::class)->migrate(dirname(__DIR__, 3) . '/database/migrations', dirname(__DIR__, 3) . '/database/seeds');
        $pdo = $container->get(PDO::class);
        $repo = $container->get(PdoManagementRepository::class);
        $requests = $container->get(PdoRequestRepository::class);
        $area = $requests->activeAreas()[0]['id'];
        $users = [];
        $code = null;
        try {
            foreach (['worker', 'csi_manager', 'technician', 'technician'] as $role) {
                $statement = $pdo->prepare("INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, 'test-hash') RETURNING id");
                $statement->execute(['role' => $role, 'area' => $area, 'email' => 'management-' . bin2hex(random_bytes(8)) . '@example.test', 'name' => 'Test ' . $role]);
                $users[] = (int) $statement->fetchColumn();
            }
            $code = $requests->create($users[0], $area, 'Falla de Internet', 'Sin acceso a Internet en la oficina.', []);
            self::assertSame('pending', $repo->find($code)['status_code']);
            self::assertNull($requests->findOwn($code, $users[0])['assignment_id']);
            self::assertGreaterThanOrEqual(1, $repo->countAll());
            self::assertNotNull($repo->find($code));
            self::assertNotEmpty($repo->listAll(10, 0));
            $category = $repo->categories()[0]['id'];
            $priority = $repo->priorities()[0]['id'];
            self::assertTrue($repo->classify($code, $category, $priority, $users[1]));
            self::assertSame($category, (int) $repo->find($code)['category_id']);
            self::assertTrue($repo->assign($code, $users[2], $users[1]));
            self::assertSame($users[2], (int) $repo->find($code)['technician_id']);
            self::assertSame('pending', $repo->find($code)['status_code']);
            self::assertNotNull($requests->findOwn($code, $users[0])['assignment_id']);
            $progress = $container->get(PdoAssignedRequestRepository::class);
            self::assertTrue($progress->updateProgress($code, $users[2], 'in_progress', 'Atención iniciada.', null));
            self::assertTrue($repo->assign($code, $users[3], $users[1]));
            self::assertSame($users[3], (int) $repo->find($code)['technician_id']);
            self::assertSame('in_progress', $repo->find($code)['status_code']);
            $history = $pdo->prepare('SELECT action FROM request_history WHERE request_id = (SELECT id FROM requests WHERE public_code = :code) ORDER BY id');
            $history->execute(['code' => $code]);
            self::assertSame(['created', 'classified', 'assigned', 'started', 'reassigned'], $history->fetchAll(PDO::FETCH_COLUMN));
            $assignments = $pdo->prepare('SELECT COUNT(*) FROM request_assignments WHERE request_id = (SELECT id FROM requests WHERE public_code = :code) AND ended_at IS NULL');
            $assignments->execute(['code' => $code]);
            self::assertSame(1, (int) $assignments->fetchColumn());
            self::assertTrue($progress->updateProgress($code, $users[3], 'resolved', 'Problema resuelto.', 'Se restableció la conexión.'));
            self::assertSame('resolved', $repo->find($code)['status_code']);
            foreach ([
                static fn () => $repo->assign($code, $users[2], $users[1]),
                static fn () => $repo->classify($code, $category, $priority, $users[1]),
            ] as $operation) {
                try { $operation(); self::fail('Una solicitud solucionada no debe modificarse.'); }
                catch (FinishedRequest) { /* Rechazo esperado. */ }
            }
            self::assertSame($users[3], (int) $repo->find($code)['technician_id']);
            self::assertSame('resolved', $repo->find($code)['status_code']);
            $history->execute(['code' => $code]);
            self::assertSame(['created', 'classified', 'assigned', 'started', 'reassigned', 'resolved'], $history->fetchAll(PDO::FETCH_COLUMN));
            self::assertFalse($repo->assign('SOL-9999-999999', $users[2], $users[1]));
        } finally {
            if ($code !== null) {
                $statement = $pdo->prepare('DELETE FROM requests WHERE public_code = :code');
                $statement->execute(['code' => $code]);
            }
            foreach ($users as $id) {
                $statement = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $statement->execute(['id' => $id]);
            }
        }
    }

    public function testUnavailableTechnicianCannotReceiveAssignmentsOrTransfers(): void
    {
        $container = ContainerFactory::build();
        $container->get(MigrationRunner::class)->migrate(dirname(__DIR__, 3) . '/database/migrations', dirname(__DIR__, 3) . '/database/seeds');
        $pdo = $container->get(PDO::class);
        $repo = $container->get(PdoManagementRepository::class);
        $requests = $container->get(PdoRequestRepository::class);
        $area = $requests->activeAreas()[0]['id'];
        $ids = [];
        $codes = [];
        try {
            foreach (['worker', 'csi_manager', 'technician', 'technician'] as $role) {
                $q = $pdo->prepare("INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :role, 'test-hash') RETURNING id");
                $q->execute(['role' => $role, 'area' => $area, 'email' => 'unavailable-' . bin2hex(random_bytes(8)) . '@example.test']);
                $ids[] = (int) $q->fetchColumn();
            }
            $codes[] = $requests->create($ids[0], $area, 'Asignaci&oacute;n indisponible', 'Caso de prueba.', []);
            self::assertTrue($repo->setAvailability($ids[3], false, 'Fuera de turno'));
            self::assertFalse($repo->assign($codes[0], $ids[3], $ids[1]));
            self::assertFalse($repo->selfAssign($codes[0], $ids[3]));
            try {
                $requests->createForOther($ids[0], $ids[1], $area, 'Registro asistido', 'Caso de prueba.', 'phone', null, ['technician_id' => $ids[3]]);
                self::fail('El registro asistido debe rechazar un responsable no disponible.');
            } catch (\InvalidArgumentException) { self::assertTrue(true); }
            self::assertTrue($repo->assign($codes[0], $ids[2], $ids[1]));
            self::assertSame('invalid_target', $repo->transferRequest($codes[0], $ids[3], $ids[1], 'Cobertura de turno', []));
            self::assertSame($ids[2], (int) $repo->find($codes[0])['technician_id']);
        } finally {
            foreach ($codes as $code) { $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $code]); }
            foreach ($ids as $id) { $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]); }
        }
    }

    public function testBatchTransferIsAtomicAndSupportsDifferentTaskDecisionsAcrossRequests(): void
    {
        $container = ContainerFactory::build();
        $container->get(MigrationRunner::class)->migrate(dirname(__DIR__, 3) . '/database/migrations', dirname(__DIR__, 3) . '/database/seeds');
        $pdo = $container->get(PDO::class);
        $repo = $container->get(PdoManagementRepository::class);
        $requests = $container->get(PdoRequestRepository::class);
        $tasks = $container->get(\App\Infrastructure\Persistence\PdoTaskRepository::class);
        $area = $requests->activeAreas()[0]['id'];
        $ids = [];
        $codes = [];
        try {
            foreach (['worker', 'csi_manager', 'technician', 'intern', 'intern'] as $role) {
                $ids[] = $container->get(\App\Infrastructure\Persistence\PdoUserRepository::class)
                    ->create('batch-' . bin2hex(random_bytes(8)) . '@example.test', 'Batch ' . $role, 'test-hash', $role);
            }
            foreach (['Uno', 'Dos'] as $label) {
                $code = $requests->create($ids[0], $area, 'Transferencia ' . $label, 'Caso para prueba de continuidad.', []);
                $codes[] = $code;
                self::assertTrue($repo->assign($code, $ids[2], $ids[1]));
                $internId = $label === 'Uno' ? $ids[3] : $ids[4];
                self::assertTrue($tasks->changeSupervision($ids[1], $ids[2], $internId, true));
                self::assertTrue($tasks->delegate($code, $ids[2], $internId, 'Revisar componente ' . $label, false));
            }
            $taskIds = [];
            foreach ($codes as $code) {
                $row = $pdo->prepare('SELECT t.id FROM request_tasks t JOIN requests r ON r.id = t.request_id WHERE r.public_code = :code');
                $row->execute(['code' => $code]);
                $taskIds[] = (int) $row->fetchColumn();
            }
            $decisions = [
                $codes[0] => [$taskIds[0] => ['policy' => 'cancel_with_reason', 'reason' => 'Se detiene por cambio de alcance.']],
                $codes[1] => [$taskIds[1] => ['policy' => 'transfer_supervisor']],
            ];
            self::assertSame('invalid_task_policy', $repo->transferRequests($codes, $ids[1], $ids[1], 'Cobertura del equipo durante ausencia.', [$codes[0] => $decisions[$codes[0]]]));
            self::assertSame($ids[2], (int) $repo->find($codes[0])['technician_id'], 'El fallo en una solicitud debe revertir el lote completo.');
            self::assertSame($ids[2], (int) $repo->find($codes[1])['technician_id']);
            self::assertSame('transferred', $repo->transferRequests($codes, $ids[1], $ids[1], 'Cobertura del equipo durante ausencia.', $decisions));
            foreach ($codes as $code) { self::assertSame($ids[1], (int) $repo->find($code)['technician_id']); }
            self::assertSame('cancelled', $pdo->query('SELECT state FROM request_tasks WHERE id = ' . $taskIds[0])->fetchColumn());
            self::assertSame($ids[1], (int) $pdo->query('SELECT responsible_id FROM request_tasks WHERE id = ' . $taskIds[1])->fetchColumn());
        } finally {
            foreach ($codes as $code) { $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $code]); }
            if (isset($ids[2])) { $pdo->prepare('DELETE FROM intern_supervision WHERE technician_id = :id')->execute(['id' => $ids[2]]); }
            foreach ($ids as $id) { $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]); }
        }
    }
}
