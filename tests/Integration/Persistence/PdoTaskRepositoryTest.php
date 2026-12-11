<?php

declare(strict_types=1);

namespace App\Tests\Integration\Persistence;

use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\PdoAssignedRequestRepository;
use App\Infrastructure\Persistence\PdoInsightsRepository;
use App\Infrastructure\Persistence\PdoManagementRepository;
use App\Infrastructure\Persistence\PdoRequestRepository;
use App\Infrastructure\Persistence\PdoTaskRepository;
use App\Infrastructure\Persistence\PdoUserRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class PdoTaskRepositoryTest extends TestCase
{
    public function testSupervisorRecordsVerifiedParticipationAsSupervisorWithoutPretendingInternSubmitted(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $users = $container->get(PdoUserRepository::class);
        $requests = $container->get(PdoRequestRepository::class);
        $management = $container->get(PdoManagementRepository::class);
        $tasks = $container->get(PdoTaskRepository::class);
        $ids = [];
        $code = null;
        $closedCode = null;
        try {
            foreach (['worker', 'csi_manager', 'technician', 'technician', 'intern', 'intern'] as $role) {
                $ids[] = $users->create('supervised-' . bin2hex(random_bytes(8)) . '@example.test', 'Synthetic ' . $role, 'test-hash', $role);
            }
            $code = $requests->create($ids[0], $requests->activeAreas()[0]['id'], 'Prueba de conectividad', 'Revisión sintética de conectividad.', []);
            self::assertTrue($management->assign($code, $ids[2], $ids[1]));
            self::assertTrue($tasks->changeSupervision($ids[1], $ids[2], $ids[4], true));
            self::assertTrue($tasks->changeSupervision($ids[1], $ids[2], $ids[5], true));
            $pdo->prepare('INSERT INTO user_permissions (user_id, permission_id, granted_by) SELECT :user, id, :actor FROM permissions WHERE code = :permission')
                ->execute(['user' => $ids[2], 'actor' => $ids[1], 'permission' => 'request.delegate']);

            self::assertFalse($tasks->recordSupervisedParticipation($code, $ids[3], $ids[4], 'Resultado revisado por otro técnico.', false));
            self::assertTrue($tasks->recordSupervisedParticipation($code, $ids[2], $ids[4], 'Se verificó la conexión y quedó operativa.', false));
            self::assertFalse($tasks->recordSupervisedParticipation($code, $ids[2], $ids[4], 'Reintento duplicado de registro.', false));
            self::assertTrue($tasks->recordSupervisedParticipation($code, $ids[1], $ids[5], 'Se verificó el punto de red de apoyo.', true));
            self::assertFalse($tasks->recordSupervisedParticipation($code, $ids[1], $ids[3], 'Practicante sin supervisión activa.', true));

            $query = $pdo->prepare('SELECT t.id, t.intern_id, t.state, t.work_note, t.submitted_at, t.approved_by, h.actor_id, h.details
                FROM request_tasks t JOIN request_history h ON h.request_id = t.request_id AND h.details->>\'task_id\' = t.id::TEXT
                WHERE t.request_id = (SELECT id FROM requests WHERE public_code = :code) AND h.details->>\'recording_mode\' = \'supervisor_verified\' ORDER BY t.id');
            $query->execute(['code' => $code]);
            $records = $query->fetchAll();
            self::assertCount(2, $records);
            self::assertSame('approved', $records[0]['state']);
            self::assertNull($records[0]['submitted_at']);
            self::assertSame($ids[2], (int) $records[0]['approved_by']);
            self::assertSame($ids[2], (int) $records[0]['actor_id']);
            self::assertSame('Se verificó la conexión y quedó operativa.', json_decode($records[0]['details'], true, 512, JSON_THROW_ON_ERROR)['observation']);
            self::assertTrue((bool) $tasks->findForIntern((int) $records[0]['id'], $ids[4])['supervisor_recorded']);
            self::assertSame(1, $tasks->summaryForIntern($ids[4])['approved']);
            self::assertFalse($tasks->recordSupervisedParticipation($code, $ids[4], $ids[4], 'El practicante no puede validar su propio trabajo.', false));

            $closedCode = $requests->create($ids[0], $requests->activeAreas()[0]['id'], 'Caso terminal sintético', 'Solicitud cerrada para rechazo.', []);
            self::assertTrue($management->assign($closedCode, $ids[2], $ids[1]));
            $pdo->prepare("UPDATE requests SET status_id = (SELECT id FROM statuses WHERE code = 'resolved') WHERE public_code = :code")
                ->execute(['code' => $closedCode]);
            self::assertFalse($tasks->recordSupervisedParticipation($closedCode, $ids[2], $ids[4], 'No registrar en solicitud cerrada.', false));
        } finally {
            if ($code !== null) { $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $code]); }
            if ($closedCode !== null) { $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $closedCode]); }
            foreach ($ids as $id) { $pdo->prepare('DELETE FROM intern_supervision WHERE intern_id = :id OR technician_id = :id')->execute(['id' => $id]); }
            foreach ($ids as $id) { $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]); }
        }
    }

    public function testFinishedRequestRejectsPendingTaskActions(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $users = $container->get(PdoUserRepository::class);
        $requests = $container->get(PdoRequestRepository::class);
        $management = $container->get(PdoManagementRepository::class);
        $tasks = $container->get(PdoTaskRepository::class);
        $ids = [];
        $code = null;
        try {
            foreach (['worker', 'csi_manager', 'technician', 'intern'] as $role) {
                $ids[] = $users->create('terminal-task-' . bin2hex(random_bytes(8)) . '@example.test', 'Task ' . $role, 'test-hash', $role);
            }
            $code = $requests->create($ids[0], $requests->activeAreas()[0]['id'], 'Caso heredado', 'Tarea aún abierta.', []);
            self::assertTrue($management->assign($code, $ids[2], $ids[1]));
            self::assertTrue($tasks->changeSupervision($ids[1], $ids[2], $ids[3], true));
            self::assertTrue($tasks->delegate($code, $ids[2], $ids[3], 'Revisar equipo.', false));
            $taskId = (int) $tasks->listForIntern($ids[3])[0]['id'];
            $pdo->prepare("UPDATE requests SET status_id = (SELECT id FROM statuses WHERE code = 'resolved') WHERE public_code = :code")
                ->execute(['code' => $code]);

            self::assertFalse($tasks->submit($taskId, $ids[3], 'Trabajo realizado.'));
            self::assertFalse($tasks->approve($taskId, $ids[2], false));
            self::assertFalse($tasks->cancel($taskId, $ids[2], false));
            self::assertSame('assigned', $tasks->findForIntern($taskId, $ids[3])['state']);
        } finally {
            if ($code !== null) {
                $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $code]);
            }
            $pdo->prepare('DELETE FROM intern_supervision WHERE technician_id = :id')->execute(['id' => $ids[2]]);
            foreach ($ids as $id) {
                $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]);
            }
        }
    }

    public function testDelegationValidationAndReassignmentKeepPrincipalAssignment(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $users = $container->get(PdoUserRepository::class);
        $requests = $container->get(PdoRequestRepository::class);
        $management = $container->get(PdoManagementRepository::class);
        $assigned = $container->get(PdoAssignedRequestRepository::class);
        $tasks = $container->get(PdoTaskRepository::class);
        $ids = [];
        $codes = [];
        try {
            foreach (['worker', 'csi_manager', 'technician', 'intern', 'intern'] as $role) {
                $ids[] = $users->create('task-' . bin2hex(random_bytes(8)) . '@example.test', 'Task ' . $role, 'test-hash', $role);
            }
            $area = $requests->activeAreas()[0]['id'];
            $codes[] = $requests->create($ids[0], $area, 'Impresora bloqueada', 'La impresora no responde.', [[
                'key' => bin2hex(random_bytes(24)), 'name' => 'foto.png', 'mime' => 'image/png', 'size' => 100,
            ]]);
            $code = $codes[0];
            self::assertTrue($management->assign($code, $ids[2], $ids[1]));
            self::assertTrue($tasks->changeSupervision($ids[1], $ids[2], $ids[3], true));
            self::assertTrue($tasks->changeSupervision($ids[1], $ids[2], $ids[4], true));
            self::assertTrue($tasks->delegate($code, $ids[2], $ids[3], 'Revisar el cableado de la impresora.', false));
            self::assertTrue($tasks->delegate($code, $ids[2], $ids[4], 'Comprobar el controlador de impresión.', false));
            self::assertFalse($tasks->delegate($code, $ids[4], $ids[4], 'No autorizado.', false));
            self::assertFalse($tasks->delegate($code, $ids[2], $ids[3], 'Duplicado.', false));
            $taskId = (int) $tasks->listForIntern($ids[3])[0]['id'];
            $secondTaskId = (int) $tasks->listForIntern($ids[4])[0]['id'];
            self::assertNull($tasks->findForIntern($taskId, $ids[4]));
            $attachmentId = (int) $tasks->attachmentsForIntern($taskId, $ids[3])[0]['id'];
            self::assertNotNull($tasks->attachmentForIntern($attachmentId, $ids[3]));
            self::assertSame($ids[2], (int) $management->find($code)['technician_id']);
            self::assertTrue($assigned->updateProgress($code, $ids[2], 'in_progress', 'Inicio de atención.', null));
            self::assertFalse($assigned->updateProgress($code, $ids[2], 'resolved', 'Falta tarea.', 'Solución anticipada.'));
            self::assertTrue($tasks->submit($taskId, $ids[3], 'Se revisó el cableado y se reconectó.'));
            $workload = $container->get(PdoInsightsRepository::class)->technicianWorkload();
            $technicianWorkload = array_values(array_filter($workload, static fn (array $member): bool => $member['id'] === $ids[2]))[0];
            self::assertSame(0, $technicianWorkload['waiting_count']);
            self::assertCount(1, $tasks->pendingValidationFor($ids[2]));
            self::assertFalse($tasks->approve($taskId, $ids[4], false));
            self::assertTrue($tasks->returnForCorrection($taskId, $ids[2], false, 'Agrega el resultado de la prueba de impresión.'));
            self::assertSame('returned', $tasks->findForIntern($taskId, $ids[3])['state']);
            $returnNotice = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE recipient_id = :intern AND title = 'Tarea devuelta para corrección'");
            $returnNotice->execute(['intern' => $ids[3]]);
            self::assertSame(1, (int) $returnNotice->fetchColumn());
            self::assertFalse($assigned->updateProgress($code, $ids[2], 'resolved', 'No corresponde.', 'Trabajo incompleto.'));
            self::assertTrue($tasks->submit($taskId, $ids[3], 'Cable reconectado y prueba de impresión satisfactoria.'));
            self::assertTrue($tasks->approve($taskId, $ids[2], false));
            $workload = $container->get(PdoInsightsRepository::class)->technicianWorkload();
            $technicianWorkload = array_values(array_filter($workload, static fn (array $member): bool => $member['id'] === $ids[2]))[0];
            self::assertSame(0, $technicianWorkload['waiting_count']);
            self::assertSame('approved', $tasks->findForIntern($taskId, $ids[3])['state']);
            self::assertFalse($assigned->updateProgress($code, $ids[2], 'resolved', 'Otra tarea pendiente.', 'No todavía.'));
            self::assertTrue($tasks->submit($secondTaskId, $ids[4], 'Controlador instalado y verificado.'));
            self::assertTrue($tasks->approve($secondTaskId, $ids[1], true));
            self::assertTrue($assigned->updateProgress($code, $ids[2], 'resolved', 'Trabajo verificado.', 'La impresora vuelve a funcionar.'));
            self::assertSame($ids[2], (int) $management->find($code)['technician_id']);

            $codes[] = $requests->create($ids[0], $area, 'Red lenta', 'La red está muy lenta.', []);
            $code2 = $codes[1];
            self::assertTrue($management->assign($code2, $ids[2], $ids[1]));
            self::assertTrue($assigned->updateProgress($code2, $ids[2], 'in_progress', 'Inicié una revisión previa.', null));
            self::assertTrue($tasks->delegate($code2, $ids[1], $ids[3], 'Medir la conexión de red.', true));
            $cancelledId = (int) $tasks->listForIntern($ids[3])[0]['id'];
            self::assertTrue($tasks->delegate($code2, $ids[1], $ids[4], 'Revisar estabilidad del enlace.', true));
            $transferredTaskQuery = $pdo->prepare('SELECT t.id FROM request_tasks t JOIN requests r ON r.id = t.request_id WHERE r.public_code = :code AND t.intern_id = :intern ORDER BY t.id DESC LIMIT 1');
            $transferredTaskQuery->execute(['code' => $code2, 'intern' => $ids[4]]);
            $transferredTaskId = (int) $transferredTaskQuery->fetchColumn();
            self::assertFalse($management->assign($code2, $ids[1], $ids[1]));
            self::assertSame('assigned', $tasks->findForIntern($cancelledId, $ids[3])['state']);
            self::assertSame('transferred', $management->transferRequest($code2, $ids[1], $ids[1], 'Asumido por el ingeniero con decisiones individuales.', [
                $cancelledId => ['policy' => 'cancel_with_reason', 'reason' => 'Tarea sustituida por atención directa.'],
                $transferredTaskId => ['policy' => 'transfer_supervisor'],
            ]));
            self::assertSame('cancelled', $tasks->findForIntern($cancelledId, $ids[3])['state']);
            self::assertSame($ids[1], (int) $pdo->query('SELECT responsible_id FROM request_tasks WHERE id = ' . $transferredTaskId)->fetchColumn());
            $personal = array_values(array_filter($assigned->personalActivity($ids[2], 50), static fn (array $event): bool => $event['public_code'] === $code2));
            self::assertNotEmpty($personal);
            self::assertFalse($personal[0]['can_open']);
            self::assertFalse($tasks->submit($cancelledId, $ids[3], 'Trabajo tardío.'));
            self::assertTrue($assigned->recordAction($code2, $ids[1], 'note', 'Ingeniero atiende directamente.', null, null, null));

            $codes[] = $requests->create($ids[0], $area, 'Equipo sin audio', 'No funciona el audio.', []);
            $code3 = $codes[2];
            self::assertTrue($management->assign($code3, $ids[2], $ids[1]));
            self::assertTrue($tasks->delegate($code3, $ids[2], $ids[3], 'Revisar salida de audio.', false));
            $manualCancelId = (int) $tasks->listForIntern($ids[3])[0]['id'];
            self::assertFalse($tasks->cancel($manualCancelId, $ids[4], false));
            self::assertTrue($tasks->cancel($manualCancelId, $ids[2], false));
            self::assertFalse($tasks->submit($manualCancelId, $ids[3], 'Se revisó el audio.'));
        } finally {
            foreach ($codes as $code) {
                $delete = $pdo->prepare('DELETE FROM requests WHERE public_code = :code');
                $delete->execute(['code' => $code]);
            }
            $pdo->prepare('DELETE FROM intern_supervision WHERE technician_id = :id')->execute(['id' => $ids[2]]);
            foreach ($ids as $id) {
                $delete = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $delete->execute(['id' => $id]);
            }
        }
    }
}
