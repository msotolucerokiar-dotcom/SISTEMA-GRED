<?php

declare(strict_types=1);

namespace App\Tests\Integration\Http;

use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\PdoRequestRepository;
use App\Infrastructure\Persistence\PdoTaskRepository;
use App\Infrastructure\Persistence\PdoManagementRepository;
use App\Infrastructure\Persistence\PdoInsightsRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class CsiOperationalFlowTest extends TestCase
{
    public function testPractitionerPagesAndSupervisedRecordingRoutesRespectScope(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $area = (int) $container->get(PdoRequestRepository::class)->activeAreas()[0]['id'];
        $ids = []; $emails = []; $code = null; $password = bin2hex(random_bytes(16));
        try {
            foreach (['worker', 'csi_manager', 'technician', 'intern', 'intern'] as $role) {
                $email = 'intern-phase3-' . bin2hex(random_bytes(8)) . '@example.test';
                $insert = $pdo->prepare('INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, :hash) RETURNING id');
                $insert->execute(['role' => $role, 'area' => $area, 'email' => $email, 'name' => 'Synthetic ' . $role, 'hash' => password_hash($password, PASSWORD_ARGON2ID)]);
                $ids[] = (int) $insert->fetchColumn(); $emails[] = $email;
            }
            [$worker] = $this->login($emails[0], $password);
            [$manager, $managerCsrf] = $this->login($emails[1], $password);
            [$technician, $techCsrf] = $this->login($emails[2], $password);
            [$intern] = $this->login($emails[3], $password);
            $requests = $container->get(PdoRequestRepository::class);
            $code = $requests->create($ids[0], $area, 'Caso sintético de participación', 'Solicitud de soporte para prueba aislada.', []);
            $management = $container->get(PdoManagementRepository::class);
            $tasks = $container->get(PdoTaskRepository::class);
            self::assertTrue($management->assign($code, $ids[2], $ids[1]));
            self::assertTrue($tasks->changeSupervision($ids[1], $ids[2], $ids[3], true));
            self::assertTrue($tasks->changeSupervision($ids[1], $ids[2], $ids[4], true));
            $permission = $pdo->prepare('INSERT INTO user_permissions (user_id, permission_id, granted_by) SELECT :user, id, :actor FROM permissions WHERE code = :permission');
            $permission->execute(['user' => $ids[2], 'actor' => $ids[1], 'permission' => 'request.delegate']);

            [$dashboardStatus, $dashboard] = $this->request('GET', '/dashboard', '', $intern);
            self::assertSame(200, $dashboardStatus);
            self::assertStringContainsString('Mi espacio de participación', $dashboard);
            self::assertStringContainsString('Mis tareas', $dashboard);
            self::assertStringContainsString('Mi actividad', $dashboard);
            self::assertSame(200, $this->request('GET', '/intern/activity', '', $intern)[0]);

            self::assertSame(403, $this->request('POST', '/technician/requests/' . $code . '/record-participation', http_build_query(['_csrf' => $techCsrf, 'intern' => $ids[3], 'participation' => 'Verificación no autorizada.']), $worker)[0]);
            self::assertSame(303, $this->request('POST', '/technician/requests/' . $code . '/record-participation', http_build_query(['_csrf' => $techCsrf, 'intern' => $ids[3], 'participation' => 'Se verificó el equipo con el practicante.']), $technician)[0]);
            self::assertSame(409, $this->request('POST', '/technician/requests/' . $code . '/record-participation', http_build_query(['_csrf' => $techCsrf, 'intern' => $ids[3], 'participation' => 'Intento repetido del mismo registro.']), $technician)[0]);
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $code . '/record-participation', http_build_query(['_csrf' => $managerCsrf, 'intern' => $ids[4], 'participation' => 'Se comprobó el punto de red junto al practicante.']), $manager)[0]);
            $events = $tasks->activityForIntern($ids[3], 20);
            self::assertNotEmpty($events);
            self::assertSame('task_approved', $events[0]['action']);
            self::assertSame('supervisor_verified', $events[0]['details']['recording_mode']);
            $pdo->prepare('DELETE FROM user_permissions WHERE user_id = :user AND permission_id = (SELECT id FROM permissions WHERE code = :permission)')->execute(['user' => $ids[2], 'permission' => 'request.delegate']);
            self::assertSame(403, $this->request('POST', '/technician/requests/' . $code . '/record-participation', http_build_query(['_csrf' => $techCsrf, 'intern' => $ids[4], 'participation' => 'Sin permiso delegado.']), $technician)[0]);
        } finally {
            if ($code !== null) { $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $code]); }
            foreach ($ids as $id) { $pdo->prepare('DELETE FROM intern_supervision WHERE intern_id = :id OR technician_id = :id')->execute(['id' => $id]); }
            foreach ($ids as $id) { $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]); }
            foreach ($emails as $email) { $pdo->prepare('DELETE FROM login_attempts WHERE email = :email')->execute(['email' => $email]); }
        }
    }

    public function testIndividualPermissionsAndInternWorkFlow(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $area = $container->get(PdoRequestRepository::class)->activeAreas()[0]['id'];
        $ids = [];
        $emails = [];
        $password = bin2hex(random_bytes(16));
        $code = null;
        $otherCode = null;
        try {
            foreach (['worker', 'csi_manager', 'technician', 'intern'] as $role) {
                $email = 'csi-operational-' . bin2hex(random_bytes(8)) . '@example.test';
                $insert = $pdo->prepare('INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, :hash) RETURNING id');
                $insert->execute(['role' => $role, 'area' => $area, 'email' => $email, 'name' => 'Flow ' . $role, 'hash' => password_hash($password, PASSWORD_ARGON2ID)]);
                $ids[] = (int) $insert->fetchColumn();
                $emails[] = $email;
            }
            [$manager, $managerCsrf] = $this->login($emails[1], $password);
            [$technician, $techCsrf] = $this->login($emails[2], $password);
            [$intern, $internCsrf] = $this->login($emails[3], $password);
            [$worker] = $this->login($emails[0], $password);
            [$formStatus, $form] = $this->request('GET', '/requests/new', '', $worker);
            self::assertSame(200, $formStatus);
            preg_match('/name="_csrf" value="([a-f0-9]+)"/', $form, $formCsrf);
            preg_match('/name="submission_token" value="([a-f0-9]{64})"/', $form, $submissionToken);
            [$createdStatus, , $createdHeaders] = $this->request('POST', '/requests/new', http_build_query([
                '_csrf' => $formCsrf[1] ?? '', 'submission_token' => $submissionToken[1] ?? '', 'title' => 'Impresora sin red',
                'description' => 'La impresora no responde en oficina.', 'area' => $area,
            ]), $worker);
            self::assertSame(303, $createdStatus);
            preg_match('~Location: /requests/(CSI-[0-9]{4}-[0-9]+)~i', implode("\n", $createdHeaders), $createdCode);
            $code = $createdCode[1] ?? null;
            self::assertNotNull($code);
            [$otherStatus, , $otherHeaders] = $this->request('POST', '/requests/new', http_build_query([
                '_csrf' => $formCsrf[1] ?? '', 'submission_token' => bin2hex(random_bytes(32)), 'title' => 'Solicitud ajena sin asignar',
                'description' => 'No debe ser accesible por request.classify sin asignación.', 'area' => $area,
            ]), $worker);
            self::assertSame(303, $otherStatus);
            preg_match('~Location: /requests/(CSI-[0-9]{4}-[0-9]+)~i', implode("\n", $otherHeaders), $otherCreated);
            $otherCode = $otherCreated[1] ?? null;
            self::assertNotNull($otherCode);

            self::assertSame(403, $this->request('GET', '/csi/requests', '', $technician)[0]);
            self::assertSame(403, $this->request('GET', '/csi/reports', '', $technician)[0]);
            self::assertSame(403, $this->request('POST', '/csi/requests/' . $code . '/assign', http_build_query(['_csrf' => $techCsrf, 'technician' => $ids[2]]), $technician)[0]);
            self::assertSame(403, $this->request('POST', '/csi/users/' . $ids[2] . '/permissions', http_build_query(['_csrf' => $techCsrf, 'permission' => 'request.assign', 'enabled' => '1']), $technician)[0]);
            self::assertSame(403, $this->request('GET', '/csi/requests', '', $intern)[0]);
            self::assertSame(403, $this->request('GET', '/csi/users', '', $intern)[0]);
            self::assertSame(403, $this->request('POST', '/csi/users/new', http_build_query(['_csrf' => $internCsrf]), $intern)[0]);
            self::assertSame(200, $this->request('GET', '/intern/tasks', '', $intern)[0]);
            self::assertSame(419, $this->grant($manager, '', $ids[2], 'request.assign', '1'));
            self::assertSame(422, $this->grant($manager, $managerCsrf, $ids[2], 'user.manage_roles', '1'));
            self::assertSame(422, $this->grant($manager, $managerCsrf, $ids[2], 'request.assign', '1'));
            self::assertSame(403, $this->request('GET', '/csi/requests', '', $technician)[0]);
            self::assertSame(403, $this->request('POST', '/csi/requests/' . $code . '/classify', http_build_query(['_csrf' => $techCsrf, 'category' => 1, 'priority' => 1]), $technician)[0]);
            self::assertSame(403, $this->request('POST', '/csi/requests/' . $code . '/assign', http_build_query(['_csrf' => $techCsrf, 'technician' => $ids[2]]), $technician)[0]);
            self::assertSame(422, $this->grant($manager, $managerCsrf, $ids[2], 'request.assign', '0'));
            self::assertSame(403, $this->request('GET', '/csi/requests', '', $technician)[0]);
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $code . '/assign', http_build_query(['_csrf' => $managerCsrf, 'technician' => $ids[2]]), $manager)[0]);
            self::assertSame(200, $this->request('GET', '/technician/requests/' . $code, '', $technician)[0]);
            self::assertSame(403, $this->request('POST', '/technician/requests/' . $code . '/action', http_build_query(['_csrf' => $techCsrf, 'action' => 'cancel', 'observation' => 'Sin autorización.']), $technician)[0]);
            self::assertSame(419, $this->request('POST', '/technician/requests/' . $code . '/action', http_build_query(['action' => 'internal_note', 'observation' => 'Nota reservada.']), $technician)[0]);
            self::assertSame(303, $this->request('POST', '/technician/requests/' . $code . '/action', http_build_query(['_csrf' => $techCsrf, 'action' => 'internal_note', 'observation' => 'Nota reservada para CSI.']), $technician)[0]);
            self::assertStringNotContainsString('Nota reservada para CSI.', $this->request('GET', '/requests/' . $code, '', $worker)[1]);
            [$workspaceStatus, $workspaceHtml] = $this->request('GET', '/dashboard?tab=pending&search=' . rawurlencode($code) . '&sort=priority', '', $technician);
            self::assertSame(200, $workspaceStatus);
            self::assertStringContainsString($code, $workspaceHtml);
            self::assertStringContainsString('Mi jornada', $workspaceHtml);
            self::assertStringContainsString('tech-current-empty', $workspaceHtml);
            self::assertStringContainsString('Iniciar atención', $workspaceHtml);
            self::assertStringContainsString('#atencion-rapida', $workspaceHtml);
            self::assertStringNotContainsString('href="/technician/validations"', $workspaceHtml);
            self::assertSame(403, $this->request('GET', '/technician/validations', '', $technician)[0]);
            self::assertStringNotContainsString('href="/csi/users"', $workspaceHtml);
            [$listStatus, $listHtml] = $this->request('GET', '/technician/requests?tab=pending&search=' . rawurlencode($code) . '&sort=recent', '', $technician);
            self::assertSame(200, $listStatus);
            self::assertStringContainsString('Catálogo completo de atenciones', $listHtml);
            self::assertStringContainsString($code, $listHtml);
            self::assertStringContainsString('#atencion-rapida', $listHtml);
            [$emptyStatus, $emptyHtml] = $this->request('GET', '/dashboard?tab=pending&search=' . rawurlencode('sin-coincidencias-' . $code), '', $technician);
            self::assertSame(200, $emptyStatus);
            self::assertStringContainsString('No hay solicitudes con estos filtros', $emptyHtml);

            self::assertSame(303, $this->grant($manager, $managerCsrf, $ids[2], 'request.classify', '1'));
            $management = $container->get(PdoManagementRepository::class);
            self::assertSame(403, $this->request('GET', '/csi/requests', '', $technician)[0]);
            self::assertSame(403, $this->request('GET', '/csi/requests/' . $otherCode, '', $technician)[0]);
            self::assertSame(403, $this->request('POST', '/csi/requests/' . $otherCode . '/classify', http_build_query([
                '_csrf' => $techCsrf, 'category' => $management->categories()[0]['id'], 'priority' => $management->priorities()[0]['id'],
            ]), $technician)[0]);
            self::assertSame(404, $this->request('GET', '/csi/attachments/1', '', $technician)[0]);
            self::assertSame(200, $this->request('GET', '/csi/requests/' . $code, '', $technician)[0]);
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $code . '/classify', http_build_query([
                '_csrf' => $techCsrf, 'category' => $management->categories()[0]['id'], 'priority' => $management->priorities()[0]['id'],
            ]), $technician)[0]);
            self::assertSame(303, $this->grant($manager, $managerCsrf, $ids[2], 'request.classify', '0'));
            self::assertSame(403, $this->request('GET', '/csi/requests', '', $technician)[0]);

            self::assertSame(422, $this->grant($manager, $managerCsrf, $ids[2], 'report.view', '1'));
            self::assertSame(403, $this->request('GET', '/csi/reports', '', $technician)[0]);
            self::assertSame(422, $this->grant($manager, $managerCsrf, $ids[2], 'report.view', '0'));
            self::assertSame(403, $this->request('GET', '/csi/reports', '', $technician)[0]);

            self::assertSame(303, $this->grant($manager, $managerCsrf, $ids[2], 'request.delegate', '1'));
            self::assertSame(403, $this->request('GET', '/csi/intern-supervision', '', $technician)[0]);
            self::assertSame(403, $this->request('GET', '/technician/validations', '', $worker)[0]);
            self::assertSame(200, $this->request('GET', '/csi/intern-supervision', '', $manager)[0]);
            self::assertSame(419, $this->request('POST', '/csi/intern-supervision', http_build_query(['technician' => $ids[2], 'intern' => $ids[3], 'operation' => 'grant']), $manager)[0]);
            self::assertSame(303, $this->request('POST', '/csi/intern-supervision', http_build_query(['_csrf' => $managerCsrf, 'technician' => $ids[2], 'intern' => $ids[3], 'operation' => 'grant']), $manager)[0]);
            self::assertSame(200, $this->request('GET', '/technician/activity', '', $technician)[0]);
            self::assertSame(200, $this->request('GET', '/technician/validations', '', $technician)[0]);
            self::assertSame(303, $this->request('POST', '/technician/requests/' . $code . '/delegate', http_build_query(['_csrf' => $techCsrf, 'intern' => $ids[3], 'instructions' => 'Revisar cable y conexión de la impresora.']), $technician)[0]);
            self::assertStringNotContainsString('id="atencion-rapida"', $this->request('GET', '/technician/requests/' . $code, '', $technician)[1]);
            $taskId = (int) $container->get(PdoTaskRepository::class)->listForIntern($ids[3])[0]['id'];
            self::assertSame(403, $this->request('GET', '/intern/tasks/' . $taskId, '', $worker)[0]);
            self::assertSame(200, $this->request('GET', '/intern/tasks/' . $taskId, '', $intern)[0]);
            self::assertSame(419, $this->request('POST', '/intern/tasks/' . $taskId . '/submit', 'work_note=Revisado', $intern)[0]);
            self::assertSame(303, $this->request('POST', '/intern/tasks/' . $taskId . '/submit', http_build_query(['_csrf' => $internCsrf, 'work_note' => 'Se reconectó el cable de red.']), $intern)[0]);
            $followUp = $container->get(PdoInsightsRepository::class)->managerFollowUp(50);
            self::assertContains($code, array_column($followUp['pending_validation'], 'public_code'));
            self::assertStringContainsString('Por validar', $this->request('GET', '/dashboard', '', $manager)[1]);
            [$validationStatus, $validationList] = $this->request('GET', '/csi/requests?validation=pending', '', $manager);
            self::assertSame(200, $validationStatus);
            self::assertStringContainsString($code, $validationList);
            self::assertStringContainsString('Quitar filtro Validación: Pendientes de validar', html_entity_decode($validationList, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            self::assertSame(403, $this->request('POST', '/technician/tasks/' . $taskId . '/approve', http_build_query(['_csrf' => $internCsrf]), $intern)[0]);
            self::assertSame(303, $this->grant($manager, $managerCsrf, $ids[2], 'request.delegate', '0'));
            self::assertSame(403, $this->request('POST', '/technician/requests/' . $code . '/delegate', http_build_query(['_csrf' => $techCsrf, 'intern' => $ids[3], 'instructions' => 'Otra tarea.']), $technician)[0]);
            self::assertSame(303, $this->request('POST', '/technician/tasks/' . $taskId . '/approve', http_build_query(['_csrf' => $techCsrf]), $technician)[0]);
            self::assertNotContains($code, array_column($container->get(PdoInsightsRepository::class)->managerFollowUp(50)['pending_validation'], 'public_code'));
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $code . '/delegate', http_build_query(['_csrf' => $managerCsrf, 'intern' => $ids[3], 'instructions' => 'Comprobar otra vez la conectividad.']), $manager)[0]);
            $cancelId = (int) $container->get(PdoTaskRepository::class)->listForIntern($ids[3])[0]['id'];
            self::assertSame(303, $this->request('POST', '/technician/tasks/' . $cancelId . '/cancel', http_build_query(['_csrf' => $techCsrf]), $technician)[0]);
            self::assertSame(303, $this->request('POST', '/technician/requests/' . $code . '/progress', http_build_query(['_csrf' => $techCsrf, 'status' => 'in_progress', 'observation' => 'Atención iniciada.', 'mode' => 'in_person']), $technician)[0]);
            self::assertContains($code, array_column($container->get(PdoInsightsRepository::class)->managerFollowUp(50)['in_progress'], 'public_code'));
            self::assertSame(303, $this->request('POST', '/technician/requests/' . $code . '/progress', http_build_query(['_csrf' => $techCsrf, 'status' => 'resolved', 'observation' => '', 'solution' => 'Impresora reconectada.', 'mode' => 'in_person']), $technician)[0]);
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $otherCode . '/assign', http_build_query(['_csrf' => $managerCsrf, 'technician' => $ids[2]]), $manager)[0]);
            self::assertSame(303, $this->request('POST', '/technician/requests/' . $otherCode . '/action', http_build_query([
                '_csrf' => $techCsrf, 'action' => 'quick', 'observation' => '',
                'solution' => 'Se configuró acceso remoto sin incidencias.', 'mode' => 'remote',
            ]), $technician)[0]);
            $followUp = $container->get(PdoInsightsRepository::class)->managerFollowUp(50);
            self::assertNotContains($code, array_column($followUp['in_progress'], 'public_code'));
            self::assertContains($code, array_column($followUp['resolved'], 'public_code'));
            self::assertContains($code, array_column($followUp['updates'], 'public_code'));
            self::assertStringContainsString('Impresora reconectada.', $this->request('GET', '/requests/' . $code, '', $worker)[1]);
            $history = $pdo->prepare('SELECT action FROM user_permission_history WHERE user_id = :user ORDER BY id');
            $history->execute(['user' => $ids[2]]);
            self::assertSame(['granted', 'revoked', 'granted', 'revoked'], $history->fetchAll(PDO::FETCH_COLUMN));
        } finally {
            if ($code !== null) { $delete = $pdo->prepare('DELETE FROM requests WHERE public_code = :code'); $delete->execute(['code' => $code]); }
            if ($otherCode !== null) { $delete = $pdo->prepare('DELETE FROM requests WHERE public_code = :code'); $delete->execute(['code' => $otherCode]); }
            if (isset($ids[2])) { $pdo->prepare('DELETE FROM intern_supervision WHERE technician_id = :id')->execute(['id' => $ids[2]]); }
            foreach ($ids as $id) { $delete = $pdo->prepare('DELETE FROM users WHERE id = :id'); $delete->execute(['id' => $id]); }
            foreach ($emails as $email) { $delete = $pdo->prepare('DELETE FROM login_attempts WHERE email = :email'); $delete->execute(['email' => $email]); }
        }
    }

    public function testAssistedRegistrationSelfAssignRequiresDelegatedPermission(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $area = (int) $container->get(PdoRequestRepository::class)->activeAreas()[0]['id'];
        $ids = []; $emails = []; $code = null;
        $password = bin2hex(random_bytes(16));
        try {
            foreach (['worker', 'csi_manager', 'technician'] as $role) {
                $email = 'self-assign-' . bin2hex(random_bytes(8)) . '@example.test';
                $insert = $pdo->prepare('INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, :hash) RETURNING id');
                $insert->execute(['role' => $role, 'area' => $area, 'email' => $email, 'name' => 'Self assign ' . $role, 'hash' => password_hash($password, PASSWORD_ARGON2ID)]);
                $ids[] = (int) $insert->fetchColumn(); $emails[] = $email;
            }
            [$manager, $managerCsrf] = $this->login($emails[1], $password);
            [$technician] = $this->login($emails[2], $password);
            self::assertSame(303, $this->grant($manager, $managerCsrf, $ids[2], 'request.register_for_other', '1'));
            [$status, $form] = $this->request('GET', '/technician/requests/new', '', $technician);
            self::assertSame(200, $status);
            self::assertStringNotContainsString('name="assign_to_self"', $form);
            preg_match('/name="_csrf" value="([a-f0-9]+)"/', $form, $csrf);
            $base = ['_csrf' => $csrf[1] ?? '', 'requester' => $ids[0], 'area' => $area, 'channel' => 'phone', 'title' => 'Incidencia reportada por llamada', 'description' => 'El trabajador no puede acceder a la aplicación institucional.'];
            self::assertSame(403, $this->request('POST', '/technician/requests/new', http_build_query([...$base, 'assign_to_self' => '1']), $technician)[0]);
            self::assertSame(303, $this->grant($manager, $managerCsrf, $ids[2], 'request.self_assign_registered', '1'));
            [$status, $form] = $this->request('GET', '/technician/requests/new', '', $technician);
            self::assertSame(200, $status);
            self::assertStringContainsString('name="assign_to_self"', $form);
            preg_match('/name="_csrf" value="([a-f0-9]+)"/', $form, $csrf);
            [$status, , $headers] = $this->request('POST', '/technician/requests/new', http_build_query([...$base, '_csrf' => $csrf[1] ?? '', 'assign_to_self' => '1']), $technician);
            self::assertSame(303, $status);
            preg_match('~Location: /dashboard\?registered=(CSI-[0-9]{4}-[0-9]+)~i', implode("\n", $headers), $match);
            $code = $match[1] ?? null;
            self::assertNotNull($code);
            $query = $pdo->prepare('SELECT a.technician_id FROM request_assignments a JOIN requests r ON r.id = a.request_id WHERE r.public_code = :code AND a.ended_at IS NULL');
            $query->execute(['code' => $code]);
            self::assertSame($ids[2], (int) $query->fetchColumn());
            $query = $pdo->prepare("SELECT COUNT(*) FROM request_history h JOIN requests r ON r.id = h.request_id WHERE r.public_code = :code AND h.action = 'assigned' AND h.details->>'self_assigned' = 'true'");
            $query->execute(['code' => $code]);
            self::assertSame(1, (int) $query->fetchColumn());
            $query = $pdo->prepare("SELECT COUNT(*) FROM notifications n JOIN request_history h ON h.id = n.history_id JOIN requests r ON r.id = h.request_id WHERE r.public_code = :code AND h.action = 'assigned' AND n.recipient_id = :worker");
            $query->execute(['code' => $code, 'worker' => $ids[0]]);
            self::assertSame(1, (int) $query->fetchColumn(), 'La autoasignación debe avisar al trabajador solicitante.');
            $query = $pdo->prepare("SELECT COUNT(*) FROM notifications n JOIN request_history h ON h.id = n.history_id JOIN requests r ON r.id = h.request_id WHERE r.public_code = :code AND h.action = 'assigned' AND n.recipient_id = :manager");
            $query->execute(['code' => $code, 'manager' => $ids[1]]);
            self::assertSame(1, (int) $query->fetchColumn(), 'La autoasignación debe avisar al Responsable CSI.');
        } finally {
            if ($code !== null) { $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $code]); }
            foreach ($ids as $id) { $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]); }
            foreach ($emails as $email) { $pdo->prepare('DELETE FROM login_attempts WHERE email = :email')->execute(['email' => $email]); }
        }
    }

    private function grant(string $cookie, string $csrf, int $userId, string $permission, string $enabled): int
    {
        return $this->request('POST', '/csi/users/' . $userId . '/permissions', http_build_query(['_csrf' => $csrf, 'permission' => $permission, 'enabled' => $enabled]), $cookie)[0];
    }

    /** @return array{string,string} */
    private function login(string $email, string $password): array
    {
        [$status, $home, $headers] = $this->request('GET', '/');
        self::assertSame(200, $status);
        preg_match('/name="_csrf" value="([a-f0-9]+)"/', $home, $match);
        [$status, , $headers] = $this->request('POST', '/login', http_build_query(['_csrf' => $match[1] ?? '', 'email' => $email, 'password' => $password]), $this->cookie($headers));
        self::assertSame(303, $status);
        $cookie = $this->cookie($headers);
        [$status, $dashboard] = $this->request('GET', '/dashboard', '', $cookie);
        self::assertSame(200, $status);
        preg_match('/name="_csrf" value="([a-f0-9]+)"/', $dashboard, $match);
        return [$cookie, $match[1] ?? ''];
    }

    /** @return array{int,string,list<string>} */
    private function request(string $method, string $path, string $body = '', string $cookie = ''): array
    {
        $headers = ['Content-Type: application/x-www-form-urlencoded'];
        if ($cookie !== '') { $headers[] = 'Cookie: ' . $cookie; }
        $context = stream_context_create(['http' => ['method' => $method, 'header' => implode("\r\n", $headers), 'content' => $body, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 15]]);
        $result = file_get_contents('http://web' . $path, false, $context);
        $responseHeaders = $http_response_header ?? [];
        preg_match('/HTTP\/\S+ ([0-9]{3})/', $responseHeaders[0] ?? '', $match);
        return [(int) ($match[1] ?? 0), $result === false ? '' : $result, $responseHeaders];
    }

    /** @param list<string> $headers */
    private function cookie(array $headers): string
    {
        foreach ($headers as $line) { if (stripos($line, 'Set-Cookie:') === 0) { return explode(';', trim(substr($line, 11)))[0]; } }
        return '';
    }
}
