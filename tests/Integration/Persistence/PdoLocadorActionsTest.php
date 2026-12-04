<?php

declare(strict_types=1);

namespace App\Tests\Integration\Persistence;

use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\PdoAssignedRequestRepository;
use App\Infrastructure\Persistence\PdoInsightsRepository;
use App\Infrastructure\Persistence\PdoManagementRepository;
use App\Infrastructure\Persistence\PdoRequestRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class PdoLocadorActionsTest extends TestCase
{
    public function testThirdPartyRegistrationPreservesRequesterAndRegistrarWithoutAssignment(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $requests = $container->get(PdoRequestRepository::class);
        $area = $requests->activeAreas()[0]['id'];
        $ids = []; $code = null;
        try {
            foreach (['worker', 'technician'] as $role) {
                $query = $pdo->prepare("INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, 'test-hash') RETURNING id");
                $query->execute(['role' => $role, 'area' => $area, 'email' => bin2hex(random_bytes(8)) . '@example.test', 'name' => 'Registro ' . $role]);
                $ids[] = (int) $query->fetchColumn();
            }
            $pdo->prepare("INSERT INTO user_permissions (user_id, permission_id) SELECT :user_id, id FROM permissions WHERE code = 'request.register_for_other'")
                ->execute(['user_id' => $ids[1]]);
            $code = $requests->createForOther($ids[0], $ids[1], $area, 'Equipo sin acceso', 'El equipo no tiene conexión a internet.', 'phone', 'PC-42');
            self::assertMatchesRegularExpression('/^CSI-[0-9]{4}-[0-9]{6}$/', $code);
            $query = $pdo->prepare('SELECT requester_id, registered_by, origin_channel, asset_code FROM requests WHERE public_code = :code');
            $query->execute(['code' => $code]); $row = $query->fetch();
            self::assertSame($ids[0], (int) $row['requester_id']);
            self::assertSame($ids[1], (int) $row['registered_by']);
            self::assertSame('phone', $row['origin_channel']);
            self::assertSame('PC-42', $row['asset_code']);
            $query = $pdo->prepare('SELECT COUNT(*) FROM request_assignments a JOIN requests r ON r.id = a.request_id WHERE r.public_code = :code');
            $query->execute(['code' => $code]); self::assertSame(0, (int) $query->fetchColumn());
        } finally {
            if ($code !== null) { $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $code]); }
            foreach ($ids as $id) { $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]); }
        }
    }

    public function testWaitResumeNotesQuickResolutionAndReopenKeepHistoryPrivate(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $requests = $container->get(PdoRequestRepository::class);
        $assigned = $container->get(PdoAssignedRequestRepository::class);
        $area = $requests->activeAreas()[0]['id'];
        $ids = []; $codes = [];
        try {
            foreach (['worker', 'csi_manager', 'technician', 'technician'] as $role) {
                $insert = $pdo->prepare("INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, 'test-hash') RETURNING id");
                $insert->execute(['role' => $role, 'area' => $area, 'email' => 'locador-' . bin2hex(random_bytes(8)) . '@example.test', 'name' => 'Prueba ' . $role]);
                $ids[] = (int) $insert->fetchColumn();
            }
            $management = $container->get(PdoManagementRepository::class);
            $codes[] = $requests->create($ids[0], $area, 'Equipo sin red', 'No logra acceder a internet.', []);
            self::assertTrue($management->assign($codes[0], $ids[2], $ids[1]));
            self::assertFalse($assigned->recordAssetCode($codes[0], $ids[3], 'EQ-42'));
            self::assertTrue($assigned->recordAssetCode($codes[0], $ids[2], 'EQ-42'));
            self::assertSame('EQ-42', $assigned->findAssigned($codes[0], $ids[2])['asset_code']);
            self::assertTrue($management->classifyType($codes[0], 'incident', $ids[1]));
            $typeQuery = $pdo->prepare('SELECT request_type FROM requests WHERE public_code = :code');
            $typeQuery->execute(['code' => $codes[0]]);
            self::assertSame('incident', $typeQuery->fetchColumn());
            self::assertFalse($assigned->recordAction($codes[0], $ids[3], 'quick', 'Revisé el cable.', 'Quedó conectado.', null, 'remote'));
            self::assertFalse($assigned->recordAction($codes[0], $ids[2], 'wait', 'Aún no empieza.', null, 'Faltan piezas', null));
            self::assertTrue($assigned->updateProgress($codes[0], $ids[2], 'in_progress', 'Inicié la atención.', null));
            self::assertTrue($assigned->recordAction($codes[0], $ids[2], 'internal_note', 'Dato reservado para CSI.', null, null, null));
            self::assertTrue($assigned->recordAction($codes[0], $ids[2], 'note', 'Se revisó la conexión.', null, null, null));
            self::assertTrue($assigned->recordAction($codes[0], $ids[2], 'wait', 'Esperando reemplazo de cable.', null, 'Material pendiente', null));
            self::assertFalse($assigned->updateProgress($codes[0], $ids[2], 'resolved', 'Intento contradictorio.', 'Solucionado.'));
            self::assertSame('waiting', $assigned->findAssigned($codes[0], $ids[2])['status_code']);
            self::assertTrue($assigned->recordAction($codes[0], $ids[2], 'resume', 'Llegó el cable nuevo.', null, null, null));
            self::assertTrue($assigned->updateProgress($codes[0], $ids[2], 'resolved', 'Se probó nuevamente.', 'Equipo conectado.'));
            self::assertTrue($assigned->recordAction($codes[0], $ids[2], 'reopen', 'La falla regresó.', null, null, null));
            self::assertSame('in_progress', $assigned->findAssigned($codes[0], $ids[2])['status_code']);
            self::assertSame('Equipo conectado.', $assigned->findAssigned($codes[0], $ids[2])['solution']);
            $insights = $container->get(PdoInsightsRepository::class);
            $workerEvents = $insights->historyForWorker($codes[0], $ids[0]);
            self::assertNotContains('internal_note', array_column($workerEvents, 'action'));
            self::assertContains('internal_note', array_column($insights->historyForTechnician($codes[0], $ids[2]), 'action'));

            $codes[] = $requests->create($ids[0], $area, 'Impresora sin acceso', 'No se puede imprimir desde la oficina.', []);
            self::assertTrue($management->assign($codes[1], $ids[2], $ids[1]));
            self::assertTrue($assigned->recordAction($codes[1], $ids[2], 'quick', 'Revisé la conexión.', 'Cable reconectado y probado.', null, 'in_person'));
            self::assertSame('resolved', $assigned->findAssigned($codes[1], $ids[2])['status_code']);
            self::assertSame('in_person', $assigned->findAssigned($codes[1], $ids[2])['service_mode']);
            $notices = $pdo->prepare("SELECT COUNT(*) FROM notifications n JOIN request_history h ON h.id = n.history_id JOIN requests r ON r.id = h.request_id WHERE r.public_code = :code AND n.recipient_id = :worker AND h.details->>'quick' = 'true'");
            $notices->execute(['code' => $codes[1], 'worker' => $ids[0]]);
            self::assertSame(1, (int) $notices->fetchColumn(), 'La atención rápida debe enviar un único aviso al trabajador.');
            self::assertFalse($assigned->recordAction($codes[1], $ids[2], 'quick', 'Otra vez.', 'No debe pasar.', null, 'remote'));
            $codes[] = $requests->create($ids[0], $area, 'Solicitud duplicada', 'Se confirmó que ya existía un caso igual.', []);
            self::assertTrue($management->assign($codes[2], $ids[2], $ids[1]));
            self::assertTrue($assigned->recordAction($codes[2], $ids[2], 'cancel', 'Solicitud duplicada del mismo equipo.', null, null, null));
            self::assertSame('cancelled', $assigned->findAssigned($codes[2], $ids[2])['status_code']);
            self::assertFalse($assigned->recordAction($codes[2], $ids[2], 'reopen', 'No corresponde.', null, null, null));
            $summary = $assigned->workspace($ids[2], 'active', '', 'priority', 1);
            self::assertSame(1, $summary['active_total']);
            self::assertSame(1, $summary['resolved_total']);
            self::assertSame(1, $summary['cancelled_total']);
            self::assertSame(1, $summary['total']);
            self::assertSame($codes[0], $summary['items'][0]['public_code']);
            $codes[] = $requests->create($ids[0], $area, 'Red institucional caída', 'No hay conectividad en la oficina.', []);
            self::assertTrue($management->assign($codes[3], $ids[2], $ids[1]));
            $category = (int) $management->categories()[0]['id'];
            $urgent = (int) $pdo->query("SELECT id FROM priorities WHERE code = 'urgent'")->fetchColumn();
            self::assertGreaterThan(0, $urgent);
            self::assertTrue($management->classify($codes[3], $category, $urgent, $ids[1]));
            $ordered = $assigned->workspace($ids[2], 'active', '', 'priority', 1);
            self::assertSame($codes[3], $ordered['items'][0]['public_code']);
            self::assertSame($codes[0], $ordered['items'][1]['public_code']);
        } finally {
            foreach ($codes as $code) { $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $code]); }
            foreach ($ids as $id) { $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]); }
        }
    }

    public function testEmailChannelRetrospectiveEntriesPersonalReportAndAuthorizedClose(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $requests = $container->get(PdoRequestRepository::class);
        $assigned = $container->get(PdoAssignedRequestRepository::class);
        $management = $container->get(PdoManagementRepository::class);
        $area = (int) $requests->activeAreas()[0]['id'];
        $ids = []; $code = null;
        try {
            foreach (['worker', 'csi_manager', 'technician'] as $role) {
                $insert = $pdo->prepare("INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, 'test-hash') RETURNING id");
                $insert->execute(['role' => $role, 'area' => $area, 'email' => 'locador-v1-' . bin2hex(random_bytes(8)) . '@example.test', 'name' => 'V1 ' . $role]);
                $ids[] = (int) $insert->fetchColumn();
            }
            $pdo->prepare("INSERT INTO user_permissions (user_id, permission_id) SELECT :user_id, id FROM permissions WHERE code = 'request.register_for_other'")
                ->execute(['user_id' => $ids[2]]);
            $code = $requests->createForOther($ids[0], $ids[2], $area, 'Solicitud por correo', 'El usuario reportó una incidencia por correo institucional.', 'email', null);
            self::assertTrue($management->assign($code, $ids[2], $ids[1]));
            self::assertTrue($assigned->updateProgress($code, $ids[2], 'in_progress', 'Inicio la revisión técnica.', null));
            self::assertTrue($assigned->recordAction($code, $ids[2], 'retroactive', 'Se verificó la conectividad del equipo.', null, null, null, '2026-01-15 09:30:00-05:00'));
            $report = $assigned->personalReport($ids[2], ['from' => '2026-01-15', 'to' => '2026-01-15'], 1);
            self::assertSame(1, $report['total']);
            self::assertSame(1, $report['requests_total']);
            self::assertSame('retroactive', $report['items'][0]['action']);
            self::assertNotNull($report['items'][0]['occurred_at']);
            self::assertGreaterThan(strtotime('2026-01-15'), strtotime($report['items'][0]['created_at']));
            $statusFiltered = $assigned->personalReport($ids[2], ['from' => '2026-01-15', 'to' => '2026-01-15', 'status' => 'in_progress'], 1);
            self::assertSame(1, $statusFiltered['total'], 'El filtro usa el estado vigente cuando se registró la intervención, no el estado posterior de la solicitud.');
            self::assertTrue($assigned->updateProgress($code, $ids[2], 'resolved', 'Pruebas satisfactorias.', 'Conectividad restablecida y validada.'));
            self::assertTrue($assigned->recordAction($code, $ids[2], 'close', 'El trabajador confirmó la solución.', null, null, null));
            self::assertSame('closed', $assigned->findAssigned($code, $ids[2])['status_code']);
        } finally {
            if ($code !== null) { $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $code]); }
            foreach ($ids as $id) { $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]); }
        }
    }
}
