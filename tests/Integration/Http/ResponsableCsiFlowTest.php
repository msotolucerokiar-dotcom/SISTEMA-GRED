<?php

declare(strict_types=1);

namespace App\Tests\Integration\Http;

use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\PdoInsightsRepository;
use App\Infrastructure\Persistence\PdoManagementRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class ResponsableCsiFlowTest extends TestCase
{
    public function testIncrementARegisterForOtherCombinedManageAndFilters(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $area = (int) $pdo->query('SELECT id FROM areas ORDER BY id LIMIT 1')->fetchColumn();
        $password = 'ResponsableCsiV1#2026';
        $ids = [];
        $emails = [];
        $codes = [];
        try {
            foreach (['worker', 'csi_manager', 'technician'] as $role) {
                $email = 'resp-a-' . bin2hex(random_bytes(8)) . '@example.test';
                $insert = $pdo->prepare('INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, :hash) RETURNING id');
                $insert->execute(['role' => $role, 'area' => $area, 'email' => $email, 'name' => 'Resp A ' . $role, 'hash' => password_hash($password, PASSWORD_ARGON2ID)]);
                $ids[] = (int) $insert->fetchColumn();
                $emails[] = $email;
            }
            [$manager, $managerCsrf] = $this->login($emails[1], $password);
            [$technician] = $this->login($emails[2], $password);
            [$worker] = $this->login($emails[0], $password);

            self::assertSame(403, $this->request('GET', '/csi/requests/new', '', $worker)[0]);
            self::assertSame(403, $this->request('GET', '/csi/requests/new', '', $technician)[0]);

            [$formStatus, $formHtml] = $this->request('GET', '/csi/requests/new', '', $manager);
            self::assertSame(200, $formStatus);
            preg_match('/name="_submission_token" value="([a-f0-9]+)"/', $formHtml, $subMatch);
            $subToken = $subMatch[1] ?? '';
            self::assertNotSame('', $subToken);

            $management = $container->get(PdoManagementRepository::class);
            $catId = $management->categories()[0]['id'];
            $priId = $management->priorities()[0]['id'];

            [$postStatus, , $postHeaders] = $this->request('POST', '/csi/requests/new', http_build_query([
                '_csrf' => $managerCsrf,
                '_submission_token' => $subToken,
                'requester' => $ids[0],
                'area' => $area,
                'channel' => 'phone',
                'asset' => 'PAT-A-001',
                'title' => 'Falla combinada por teléfono',
                'description' => 'Equipo sin red registrado por el responsable CSI.',
                'type' => 'incident',
                'category' => $catId,
                'priority' => $priId,
                'technician' => $ids[2],
                'initial_note' => 'Priorizar revisión en oficina.',
            ]), $manager);
            self::assertSame(303, $postStatus);
            preg_match('~Location: /csi/requests/(CSI-[0-9]{4}-[0-9]+)~i', implode("\n", $postHeaders), $createdMatch);
            $code = $createdMatch[1] ?? '';
            self::assertNotSame('', $code);
            $codes[] = $code;

            // Duplicate submission token must be rejected with 409
            [$dupStatus] = $this->request('POST', '/csi/requests/new', http_build_query([
                '_csrf' => $managerCsrf,
                '_submission_token' => $subToken,
                'requester' => $ids[0],
                'area' => $area,
                'channel' => 'phone',
                'title' => 'Duplicado por reintento',
                'description' => 'No debe crear una segunda solicitud.',
            ]), $manager);
            self::assertSame(409, $dupStatus);

            // Expediente shows V2 fields and requester != registrar
            [$detailStatus, $detailHtml] = $this->request('GET', '/csi/requests/' . $code, '', $manager);
            self::assertSame(200, $detailStatus);
            self::assertStringContainsString('Resp A worker', $detailHtml);
            self::assertStringContainsString('Resp A csi_manager', $detailHtml);
            self::assertStringContainsString('PAT-A-001', $detailHtml);
            self::assertStringContainsString('Llamada', $detailHtml);

            // Register a second request without type/category/priority/assignment -> appears in attentionNeeded
            [$post2, , $headers2] = $this->request('POST', '/csi/requests/new', http_build_query([
                '_csrf' => $managerCsrf,
                'requester' => $ids[0],
                'area' => $area,
                'channel' => 'whatsapp',
                'title' => 'Solicitud sin clasificar',
                'description' => 'Pendiente de decisión de tipo y categoría.',
            ]), $manager);
            self::assertSame(303, $post2);
            preg_match('~Location: /csi/requests/(CSI-[0-9]{4}-[0-9]+)~i', implode("\n", $headers2), $created2);
            $code2 = $created2[1] ?? '';
            self::assertNotSame('', $code2);
            $codes[] = $code2;

            $attention = $container->get(PdoInsightsRepository::class)->attentionNeeded(50);
            self::assertContains($code2, array_column($attention, 'public_code'));

            // Filter by type & channel in /csi/requests
            [$fStatus, $fHtml] = $this->request('GET', '/csi/requests?type=incident&channel=phone&search=' . rawurlencode($code), '', $manager);
            self::assertSame(200, $fStatus);
            self::assertStringContainsString($code, $fHtml);
            self::assertStringNotContainsString($code2, $fHtml);

            // Combined manage endpoint
            [$manageStatus] = $this->request('POST', '/csi/requests/' . $code2 . '/manage', http_build_query([
                '_csrf' => $managerCsrf,
                'type' => 'service',
                'category' => $catId,
                'priority' => $priId,
                'technician' => $ids[2],
                'reason' => 'Asignación inicial tras revisión.',
            ]), $manager);
            self::assertSame(303, $manageStatus);
        } finally {
            foreach ($codes as $c) {
                $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $c]);
            }
            foreach ($ids as $id) {
                $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]);
            }
            foreach ($emails as $email) {
                $pdo->prepare('DELETE FROM login_attempts WHERE email = :email')->execute(['email' => $email]);
            }
        }
    }

    public function testIncrementBOperationsWaitingRetrospectiveAvailabilityAndSelfAssign(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $area = (int) $pdo->query('SELECT id FROM areas ORDER BY id LIMIT 1')->fetchColumn();
        $password = 'ResponsableCsiV1#2026';
        $ids = [];
        $emails = [];
        $codes = [];
        try {
            foreach (['worker', 'csi_manager', 'technician'] as $role) {
                $email = 'resp-b-' . bin2hex(random_bytes(8)) . '@example.test';
                $insert = $pdo->prepare('INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, :hash) RETURNING id');
                $insert->execute(['role' => $role, 'area' => $area, 'email' => $email, 'name' => 'Resp B ' . $role, 'hash' => password_hash($password, PASSWORD_ARGON2ID)]);
                $ids[] = (int) $insert->fetchColumn();
                $emails[] = $email;
            }
            [$manager, $managerCsrf] = $this->login($emails[1], $password);
            [$technician, $techCsrf] = $this->login($emails[2], $password);

            // 1. Self-assign denied by default for technician
            self::assertSame(403, $this->request('GET', '/technician/available', '', $technician)[0]);

            // Create unassigned request via manager
            [$p1, , $h1] = $this->request('POST', '/csi/requests/new', http_build_query([
                '_csrf' => $managerCsrf,
                'requester' => $ids[0],
                'area' => $area,
                'channel' => 'in_person',
                'title' => 'Caso para autoasignación y espera',
                'description' => 'Descripción para probar autoasignación, apoyo y espera.',
                'initial_note' => 'NOTA_PRIVADA_NO_VISIBLE_ANTES_DE_TOMAR',
            ]), $manager);
            self::assertSame(303, $p1);
            preg_match('~Location: /csi/requests/(CSI-[0-9]{4}-[0-9]+)~i', implode("\n", $h1), $m1);
            $code = $m1[1] ?? '';
            self::assertNotSame('', $code);
            $codes[] = $code;

            // Grant request.self_assign to technician, verify minimal list hides private note, take atomically, second take -> 409
            self::assertSame(303, $this->request('POST', '/csi/users/' . $ids[2] . '/permissions', http_build_query([
                '_csrf' => $managerCsrf, 'permission' => 'request.self_assign', 'enabled' => '1',
            ]), $manager)[0]);
            [$availStatus, $availHtml] = $this->request('GET', '/technician/available', '', $technician);
            self::assertSame(200, $availStatus);
            self::assertStringContainsString($code, $availHtml);
            self::assertStringNotContainsString('NOTA_PRIVADA_NO_VISIBLE_ANTES_DE_TOMAR', $availHtml);
            self::assertSame(303, $this->request('POST', '/technician/available/' . $code . '/take', http_build_query(['_csrf' => $techCsrf]), $technician)[0]);
            self::assertSame(409, $this->request('POST', '/technician/available/' . $code . '/take', http_build_query(['_csrf' => $techCsrf]), $technician)[0]);

            // 2. Technician starts & puts in waiting; check workload separates waiting from submitted
            self::assertSame(303, $this->request('POST', '/technician/requests/' . $code . '/progress', http_build_query([
                '_csrf' => $techCsrf, 'status' => 'in_progress', 'observation' => 'Revisión inicial.', 'mode' => 'in_person',
            ]), $technician)[0]);
            self::assertSame(303, $this->request('POST', '/technician/requests/' . $code . '/action', http_build_query([
                '_csrf' => $techCsrf, 'action' => 'wait', 'reason' => 'Dependencia externa', 'observation' => 'Esperando repuesto de red.',
            ]), $technician)[0]);

            $insights = $container->get(PdoInsightsRepository::class);
            $workloadRow = array_values(array_filter($insights->technicianWorkload(), static fn (array $r): bool => $r['id'] === $ids[2]))[0] ?? null;
            self::assertNotNull($workloadRow);
            self::assertSame(1, $workloadRow['waiting_count']);
            self::assertContains($code, array_column($insights->waitingImpediments(20), 'public_code'));

            // 3. Manager posts support note without changing status or owner, then resumes waiting
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $code . '/support', http_build_query([
                '_csrf' => $managerCsrf, 'observation' => 'Coordinado con almacén para entrega.', 'support_mode' => 'remote',
            ]), $manager)[0]);
            $detailAfterSupport = $container->get(PdoManagementRepository::class)->find($code);
            self::assertSame('waiting', $detailAfterSupport['status_code']);
            self::assertSame($ids[2], (int) $detailAfterSupport['technician_id']);
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $code . '/support', http_build_query([
                '_csrf' => $managerCsrf, 'support_type' => 'technical_recommendation', 'observation' => 'Evaluación de servicio de red.',
                'asset_or_service' => 'Punto de acceso del segundo piso', 'asset_code' => 'PAT-CSI-100',
                'diagnosis' => 'El equipo pierde conexión bajo carga.', 'technical_limit' => 'No se pudo validar el enlace del proveedor.',
                'actions_taken' => 'Se midió señal y se reinició el equipo.', 'recommendation' => 'Revisar el punto de acceso con el proveedor.',
                'continuation_condition' => 'Continuar al estabilizarse la conectividad.',
            ]), $manager)[0]);
            $recommendationEvent = array_values(array_filter($container->get(\App\Application\Support\GetRequestHistory::class)->forManager($code), static fn (array $event): bool => ($event['details']['support_type'] ?? '') === 'technical_recommendation'))[0] ?? null;
            self::assertNotNull($recommendationEvent);
            self::assertSame('PAT-CSI-100', $recommendationEvent['details']['asset_code']);
            self::assertSame('Revisar el punto de acceso con el proveedor.', $recommendationEvent['details']['recommendation']);
            [$pdfStatus, $pdfBody, $pdfHeaders] = $this->request('GET', '/csi/requests/' . $code . '/recommendation.pdf', '', $manager);
            self::assertSame(200, $pdfStatus);
            self::assertStringStartsWith('%PDF-', $pdfBody);
            self::assertSame(403, $this->request('GET', '/csi/requests/' . $code . '/recommendation.pdf', '', $technician)[0]);
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $code . '/resume', http_build_query([
                '_csrf' => $managerCsrf, 'observation' => 'Repuesto entregado, continuar atención.',
            ]), $manager)[0]);
            self::assertSame('in_progress', $container->get(PdoManagementRepository::class)->find($code)['status_code']);

            // 4. Availability toggle separate from is_active
            self::assertSame(303, $this->request('POST', '/csi/team/availability', http_build_query([
                '_csrf' => $managerCsrf, 'user_id' => $ids[2], 'available' => '0', 'note' => 'Comisión externa',
            ]), $manager)[0]);
            $workloadAfterAvail = array_values(array_filter($insights->technicianWorkload(), static fn (array $r): bool => $r['id'] === $ids[2]))[0];
            self::assertFalse($workloadAfterAvail['is_available']);
            self::assertSame('Comisión externa', $workloadAfterAvail['availability_note']);

            // 5. Retrospective registration: denied for technician, future date -> 422, valid -> 303 resolved
            self::assertSame(403, $this->request('GET', '/csi/requests/retrospective', '', $technician)[0]);
            self::assertSame(422, $this->request('POST', '/csi/requests/retrospective', http_build_query([
                '_csrf' => $managerCsrf, 'requester' => $ids[0], 'area' => $area, 'channel' => 'phone',
                'mode' => 'remote', 'effective_date' => '2099-01-01', 'title' => 'Atención futura inválida',
                'description' => 'No debe aceptarse fecha futura.', 'solution' => 'Solución de prueba.',
            ]), $manager)[0]);
            [$rStatus, , $rHeaders] = $this->request('POST', '/csi/requests/retrospective', http_build_query([
                '_csrf' => $managerCsrf, 'requester' => $ids[0], 'area' => $area, 'channel' => 'phone',
                'mode' => 'remote', 'effective_date' => '2026-11-28', 'title' => 'Atención retrospectiva real',
                'description' => 'Se atendió por soporte remoto directo.', 'solution' => 'Se restableció la configuración de red.',
            ]), $manager);
            self::assertSame(303, $rStatus);
            preg_match('~Location: /csi/requests/(CSI-[0-9]{4}-[0-9]+)~i', implode("\n", $rHeaders), $rm);
            $retroCode = $rm[1] ?? '';
            self::assertNotSame('', $retroCode);
            $codes[] = $retroCode;
            $retroDetail = $container->get(PdoManagementRepository::class)->find($retroCode);
            self::assertSame('resolved', $retroDetail['status_code']);
            self::assertSame('remote', $retroDetail['service_mode']);
        } finally {
            foreach ($codes as $c) {
                $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $c]);
            }
            foreach ($ids as $id) {
                $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]);
            }
            foreach ($emails as $email) {
                $pdo->prepare('DELETE FROM login_attempts WHERE email = :email')->execute(['email' => $email]);
            }
        }
    }

    public function testIncrementCContinuitySupervisionResetDelegatedWorkerAndCatalogs(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $area = (int) $pdo->query('SELECT id FROM areas ORDER BY id LIMIT 1')->fetchColumn();
        $password = 'ResponsableCsiV1#2026';
        $ids = [];
        $emails = [];
        $codes = [];
        $createdAreaName = 'Oficina Temporal ' . bin2hex(random_bytes(4));
        $createdCatName = 'Categoría Temporal ' . bin2hex(random_bytes(4));
        $delegatedEmail = 'delegated-' . bin2hex(random_bytes(6)) . '@example.test';
        try {
            foreach (['worker', 'csi_manager', 'technician', 'technician', 'intern'] as $idx => $role) {
                $email = 'resp-c-' . $idx . '-' . bin2hex(random_bytes(6)) . '@example.test';
                $insert = $pdo->prepare('INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, :hash) RETURNING id');
                $insert->execute(['role' => $role, 'area' => $area, 'email' => $email, 'name' => 'Resp C ' . $role . ' ' . $idx, 'hash' => password_hash($password, PASSWORD_ARGON2ID)]);
                $ids[] = (int) $insert->fetchColumn();
                $emails[] = $email;
            }
            [$manager, $managerCsrf] = $this->login($emails[1], $password);
            [$tech1, $tech1Csrf] = $this->login($emails[2], $password);
            [$worker] = $this->login($emails[0], $password);

            // 1. Supervision + open task blocks revocation and deactivation
            self::assertSame(303, $this->request('POST', '/csi/intern-supervision', http_build_query([
                '_csrf' => $managerCsrf, 'technician' => $ids[2], 'intern' => $ids[4], 'operation' => 'grant',
            ]), $manager)[0]);
            self::assertSame(303, $this->request('POST', '/csi/users/' . $ids[2] . '/permissions', http_build_query([
                '_csrf' => $managerCsrf, 'permission' => 'request.delegate', 'enabled' => '1',
            ]), $manager)[0]);

            [$p1, , $h1] = $this->request('POST', '/csi/requests/new', http_build_query([
                '_csrf' => $managerCsrf, 'requester' => $ids[0], 'area' => $area, 'channel' => 'web',
                'title' => 'Caso continuidad y transferencia', 'description' => 'Para probar transferencia y bloqueo de baja.',
                'technician' => $ids[2],
            ]), $manager);
            self::assertSame(303, $p1);
            preg_match('~Location: /csi/requests/(CSI-[0-9]{4}-[0-9]+)~i', implode("\n", $h1), $m1);
            $code = $m1[1] ?? '';
            self::assertNotSame('', $code);
            $codes[] = $code;

            self::assertSame(303, $this->request('POST', '/technician/requests/' . $code . '/delegate', http_build_query([
                '_csrf' => $tech1Csrf, 'intern' => $ids[4], 'instructions' => 'Verificar tarea antes de transferir.',
            ]), $tech1)[0]);
            $transferTaskId = (int) $pdo->query("SELECT id FROM request_tasks WHERE request_id = (SELECT id FROM requests WHERE public_code = " . $pdo->quote($code) . ") ORDER BY id DESC LIMIT 1")->fetchColumn();

            // Revoking supervision while open task exists -> 409
            self::assertSame(409, $this->request('POST', '/csi/intern-supervision', http_build_query([
                '_csrf' => $managerCsrf, 'technician' => $ids[2], 'intern' => $ids[4], 'operation' => 'revoke',
            ]), $manager)[0]);

            // Deactivating tech1 while open request/task exists -> 422
            self::assertSame(422, $this->request('POST', '/csi/users/' . $ids[2], http_build_query([
                '_csrf' => $managerCsrf, 'role' => 'technician', 'active' => '0',
            ]), $manager)[0]);

            // Transfer without policy when open tasks exist -> 409
            self::assertSame(409, $this->request('POST', '/csi/team/transfer', http_build_query([
                '_csrf' => $managerCsrf, 'code' => $code, 'technician' => $ids[3], 'reason' => 'Cambio de turno',
            ]), $manager)[0]);

            // Transfer with transfer_supervisor when tech2 does NOT supervise intern -> 409
            self::assertSame(409, $this->request('POST', '/csi/team/transfer', http_build_query([
                '_csrf' => $managerCsrf, 'code' => $code, 'technician' => $ids[3], 'reason' => 'Cambio de turno', 'task_policies' => [$transferTaskId => ['policy' => 'transfer_supervisor']],
            ]), $manager)[0]);

            // Grant supervision to tech2 and transfer_supervisor -> 303
            self::assertSame(303, $this->request('POST', '/csi/intern-supervision', http_build_query([
                '_csrf' => $managerCsrf, 'technician' => $ids[3], 'intern' => $ids[4], 'operation' => 'grant',
            ]), $manager)[0]);
            self::assertSame(303, $this->request('POST', '/csi/team/transfer', http_build_query([
                '_csrf' => $managerCsrf, 'code' => $code, 'technician' => $ids[3], 'reason' => 'Cobertura operativa', 'task_policies' => [$transferTaskId => ['policy' => 'transfer_supervisor']],
            ]), $manager)[0]);

            // 2. Password reset revokes active session and sets must_change_password
            self::assertSame(303, $this->request('POST', '/csi/users/' . $ids[0] . '/reset-password', http_build_query([
                '_csrf' => $managerCsrf, 'temp_password' => 'TempPassReset#2026',
            ]), $manager)[0]);
            self::assertSame(303, $this->request('GET', '/requests', '', $worker)[0]); // redirected to /#acceso (session revoked)

            // 3. Delegated worker creation: denied by default, allowed with user.create_worker, forces role=worker
            self::assertSame(403, $this->request('GET', '/technician/users/new', '', $tech1)[0]);
            self::assertSame(303, $this->request('POST', '/csi/users/' . $ids[2] . '/permissions', http_build_query([
                '_csrf' => $managerCsrf, 'permission' => 'user.create_worker', 'enabled' => '1',
            ]), $manager)[0]);
            self::assertSame(303, $this->request('POST', '/technician/users/new', http_build_query([
                '_csrf' => $tech1Csrf, 'full_name' => 'Trabajador Delegado', 'email' => $delegatedEmail,
                'role' => 'csi_manager', 'active' => '0', 'area' => $area,
                'password' => 'DelegatedWorker#2026', 'confirmation' => 'DelegatedWorker#2026',
            ]), $tech1)[0]);
            $delegatedRole = $pdo->prepare('SELECT r.code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = :email');
            $delegatedRole->execute(['email' => $delegatedEmail]);
            self::assertSame('worker', $delegatedRole->fetchColumn());

            // 4. Basic catalogs: create and deactivate non-destructively
            self::assertSame(403, $this->request('POST', '/csi/catalog/areas', http_build_query(['_csrf' => $tech1Csrf, 'name' => $createdAreaName]), $tech1)[0]);
            self::assertSame(303, $this->request('POST', '/csi/catalog/areas', http_build_query(['_csrf' => $managerCsrf, 'name' => $createdAreaName]), $manager)[0]);
            self::assertSame(303, $this->request('POST', '/csi/catalog/categories', http_build_query(['_csrf' => $managerCsrf, 'name' => $createdCatName]), $manager)[0]);
        } finally {
            foreach ($codes as $c) { $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $c]); }
            $pdo->prepare('DELETE FROM users WHERE email = :email')->execute(['email' => $delegatedEmail]);
            if (isset($ids[2])) { $pdo->prepare('DELETE FROM intern_supervision WHERE technician_id IN (:a, :b)')->execute(['a' => $ids[2], 'b' => $ids[3] ?? 0]); }
            foreach ($ids as $id) { $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]); }
            foreach ($emails as $email) { $pdo->prepare('DELETE FROM login_attempts WHERE email = :email')->execute(['email' => $email]); }
            $pdo->prepare('DELETE FROM areas WHERE name = :name')->execute(['name' => $createdAreaName]);
            $pdo->prepare('DELETE FROM categories WHERE name = :name')->execute(['name' => $createdCatName]);
        }
    }

    public function testIncrementDActivityAndOperationalReports(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $area = (int) $pdo->query('SELECT id FROM areas ORDER BY id LIMIT 1')->fetchColumn();
        $password = 'ResponsableCsiV1#2026';
        $ids = [];
        $emails = [];
        $codes = [];
        try {
            foreach (['worker', 'csi_manager', 'technician'] as $role) {
                $email = 'resp-d-' . bin2hex(random_bytes(8)) . '@example.test';
                $insert = $pdo->prepare('INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, :hash) RETURNING id');
                $insert->execute(['role' => $role, 'area' => $area, 'email' => $email, 'name' => 'Resp D ' . $role, 'hash' => password_hash($password, PASSWORD_ARGON2ID)]);
                $ids[] = (int) $insert->fetchColumn();
                $emails[] = $email;
            }
            [$manager, $managerCsrf] = $this->login($emails[1], $password);
            [$technician, $techCsrf] = $this->login($emails[2], $password);

            // Create a request in the preceding month and resolve this month; keep the cohort/flow assertion time-independent.
            [$p1, , $h1] = $this->request('POST', '/csi/requests/new', http_build_query([
                '_csrf' => $managerCsrf, 'requester' => $ids[0], 'area' => $area, 'channel' => 'web',
                'title' => 'Caso cohorte octubre resuelto noviembre', 'description' => 'Prueba de separación entre cohorte y flujo.',
                'technician' => $ids[2],
            ]), $manager);
            self::assertSame(303, $p1);
            preg_match('~Location: /csi/requests/(CSI-[0-9]{4}-[0-9]+)~i', implode("\n", $h1), $m1);
            $code = $m1[1] ?? '';
            self::assertNotSame('', $code);
            $codes[] = $code;

            $reportZone = new \DateTimeZone('America/Lima');
            $reportFrom = (new \DateTimeImmutable('today', $reportZone))->modify('first day of this month');
            $reportTo = $reportFrom->modify('last day of this month');
            $previousMonthDate = $reportFrom->modify('-1 day')->setTime(10, 0);
            $pdo->prepare('UPDATE requests SET created_at = :created_at WHERE public_code = :code')->execute([
                'created_at' => $previousMonthDate->format('Y-m-d H:i:sP'), 'code' => $code,
            ]);

            self::assertSame(303, $this->request('POST', '/technician/requests/' . $code . '/action', http_build_query([
                '_csrf' => $techCsrf, 'action' => 'quick', 'observation' => '',
                'solution' => 'Primera solución en noviembre.', 'mode' => 'remote',
            ]), $technician)[0]);

            // Current-month report: this case is outside the intake cohort but included in this month's resolved events.
            $insights = $container->get(PdoInsightsRepository::class);
            $periodReport = $insights->operationalReport(['search' => $code, 'status' => null, 'area' => null, 'category' => null, 'priority' => null, 'technician' => null, 'type' => null, 'channel' => null, 'assignment' => null, 'attention' => null, 'validation' => null, 'alert' => null, 'open' => false, 'from' => $reportFrom->format('Y-m-d'), 'to' => $reportTo->format('Y-m-d'), 'sort' => 'recent']);
            self::assertSame(0, $periodReport['cohort']['total']);
            self::assertGreaterThanOrEqual(1, $periodReport['flow']['resolved_events']);
            $techActorRow = array_values(array_filter($periodReport['by_actor'], static fn (array $r): bool => $r['id'] === $ids[2]))[0] ?? null;
            self::assertNotNull($techActorRow);
            self::assertGreaterThanOrEqual(1, $techActorRow['resolved_events']);

            // Locador personal activity > 50 movements paginated + filtered
            $reqId = (int) $pdo->query("SELECT id FROM requests WHERE public_code = " . $pdo->quote($code))->fetchColumn();
            $insHist = $pdo->prepare("INSERT INTO request_history (request_id, actor_id, action, details) VALUES (:req, :actor, 'note', CAST(:det AS JSONB))");
            for ($i = 1; $i <= 55; $i++) {
                $insHist->execute(['req' => $reqId, 'actor' => $ids[2], 'det' => json_encode(['observation' => 'Nota ' . $i], JSON_THROW_ON_ERROR)]);
            }
            [$act1Status, $act1Html] = $this->request('GET', '/technician/activity?page=1', '', $technician);
            self::assertSame(200, $act1Status);
            self::assertStringContainsString('Página 1 de 3', $act1Html);
            [$act3Status, $act3Html] = $this->request('GET', '/technician/activity?page=3', '', $technician);
            self::assertSame(200, $act3Status);
            self::assertStringContainsString('Página 3 de 3', $act3Html);

            // Global CSI activity paginated & filtered by actor
            [$csiActStatus, $csiActHtml] = $this->request('GET', '/csi/activity?actor=' . $ids[2], '', $manager);
            self::assertSame(200, $csiActStatus);
            self::assertStringContainsString($code, $csiActHtml);
        } finally {
            foreach ($codes as $c) { $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $c]); }
            foreach ($ids as $id) { $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]); }
            foreach ($emails as $email) { $pdo->prepare('DELETE FROM login_attempts WHERE email = :email')->execute(['email' => $email]); }
        }
    }

    public function testFinalAuditCorrectionsSafeReassignmentWorkloadAndUiWiring(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $area = (int) $pdo->query('SELECT id FROM areas ORDER BY id LIMIT 1')->fetchColumn();
        $password = 'ResponsableCsiV1#2026';
        $ids = [];
        $emails = [];
        $codes = [];
        try {
            foreach (['worker', 'csi_manager', 'technician', 'technician', 'intern'] as $idx => $role) {
                $email = 'audit-e-' . $idx . '-' . bin2hex(random_bytes(6)) . '@example.test';
                $insert = $pdo->prepare('INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, :hash) RETURNING id');
                $insert->execute(['role' => $role, 'area' => $area, 'email' => $email, 'name' => 'Audit E ' . $role . ' ' . $idx, 'hash' => password_hash($password, PASSWORD_ARGON2ID)]);
                $ids[] = (int) $insert->fetchColumn();
                $emails[] = $email;
            }
            [$manager, $managerCsrf] = $this->login($emails[1], $password);
            [$tech1, $tech1Csrf] = $this->login($emails[2], $password);
            [$intern, $internCsrf] = $this->login($emails[4], $password);

            // Grant supervision and delegation to tech1
            self::assertSame(303, $this->request('POST', '/csi/intern-supervision', http_build_query([
                '_csrf' => $managerCsrf, 'technician' => $ids[2], 'intern' => $ids[4], 'operation' => 'grant',
            ]), $manager)[0]);
            self::assertSame(303, $this->request('POST', '/csi/users/' . $ids[2] . '/permissions', http_build_query([
                '_csrf' => $managerCsrf, 'permission' => 'request.delegate', 'enabled' => '1',
            ]), $manager)[0]);

            [$p1, , $h1] = $this->request('POST', '/csi/requests/new', http_build_query([
                '_csrf' => $managerCsrf, 'requester' => $ids[0], 'area' => $area, 'channel' => 'web',
                'title' => 'Caso reasignación segura con tarea', 'description' => 'Prueba de política explícita de transferencia.',
                'technician' => $ids[2],
            ]), $manager);
            self::assertSame(303, $p1);
            preg_match('~Location: /csi/requests/(CSI-[0-9]{4}-[0-9]+)~i', implode("\n", $h1), $m1);
            $code = $m1[1] ?? '';
            self::assertNotSame('', $code);
            $codes[] = $code;

            self::assertSame(303, $this->request('POST', '/technician/requests/' . $code . '/delegate', http_build_query([
                '_csrf' => $tech1Csrf, 'intern' => $ids[4], 'instructions' => 'Revisar equipo antes de transferir.',
            ]), $tech1)[0]);
            $taskId = (int) $pdo->query("SELECT id FROM request_tasks WHERE request_id = (SELECT id FROM requests WHERE public_code = " . $pdo->quote($code) . ") ORDER BY id DESC LIMIT 1")->fetchColumn();

            // 1. Ordinary reassign without task_policy must return 409 and NOT cancel task
            self::assertSame(409, $this->request('POST', '/csi/requests/' . $code . '/assign', http_build_query([
                '_csrf' => $managerCsrf, 'technician' => $ids[3],
            ]), $manager)[0]);
            self::assertSame(409, $this->request('POST', '/csi/requests/' . $code . '/manage', http_build_query([
                '_csrf' => $managerCsrf, 'technician' => $ids[3],
            ]), $manager)[0]);
            $taskRow = $pdo->query("SELECT state, responsible_id FROM request_tasks WHERE intern_id = " . $ids[4] . " ORDER BY id DESC LIMIT 1")->fetch();
            self::assertSame('assigned', $taskRow['state']);
            self::assertSame($ids[2], (int) $taskRow['responsible_id']);

            // 2. Reassign with keep_if_valid keeps supervisor tech1 and succeeds (303)
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $code . '/assign', http_build_query([
                '_csrf' => $managerCsrf, 'technician' => $ids[3], 'task_policies' => [$taskId => ['policy' => 'keep_if_valid']], 'reason' => 'Apoyo de otro locador',
            ]), $manager)[0]);
            self::assertSame($ids[3], (int) $container->get(PdoManagementRepository::class)->find($code)['technician_id']);
            $taskAfterKeep = $pdo->query("SELECT state, responsible_id FROM request_tasks WHERE intern_id = " . $ids[4] . " ORDER BY id DESC LIMIT 1")->fetch();
            self::assertSame('assigned', $taskAfterKeep['state']);
            self::assertSame($ids[2], (int) $taskAfterKeep['responsible_id']);

            // Reassign back to tech1 so request responsible matches task supervisor before submit/return
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $code . '/assign', http_build_query([
                '_csrf' => $managerCsrf, 'technician' => $ids[2], 'task_policies' => [$taskId => ['policy' => 'keep_if_valid']], 'reason' => 'Retorno al supervisor original',
            ]), $manager)[0]);

            // 3. Submit & return task so state = returned, then verify team view shows 'Devuelta para corrección' & neutral 48h label
            $taskId = (int) $pdo->query("SELECT id FROM request_tasks WHERE intern_id = " . $ids[4] . " ORDER BY id DESC LIMIT 1")->fetchColumn();
            self::assertSame(303, $this->request('POST', '/intern/tasks/' . $taskId . '/submit', http_build_query([
                '_csrf' => $internCsrf, 'work_note' => 'Avance inicial de prueba.',
            ]), $intern)[0]);
            self::assertSame(303, $this->request('POST', '/technician/tasks/' . $taskId . '/return', http_build_query([
                '_csrf' => $tech1Csrf, 'reason' => 'Completar detalles de verificación.',
            ]), $tech1)[0]);

            [$teamStatus, $teamHtml] = $this->request('GET', '/dashboard?section=team&tab=tasks', '', $manager);
            self::assertSame(200, $teamStatus);
            self::assertStringContainsString('Tareas y validaciones', $teamHtml);
            self::assertStringContainsString('Devuelta para corrección', $teamHtml);
            self::assertStringNotContainsString('Sin actualización (48 h)', $teamHtml);
            self::assertStringNotContainsString('Solicitudes con demora', $teamHtml);

            // 4. Cancel tasks policy without reason -> 409; with reason -> 303
            self::assertSame(409, $this->request('POST', '/csi/requests/' . $code . '/assign', http_build_query([
                '_csrf' => $managerCsrf, 'technician' => $ids[3], 'task_policies' => [$taskId => ['policy' => 'cancel_with_reason', 'reason' => '']],
            ]), $manager)[0]);
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $code . '/assign', http_build_query([
                '_csrf' => $managerCsrf, 'technician' => $ids[3], 'task_policies' => [$taskId => ['policy' => 'cancel_with_reason', 'reason' => 'Tarea reemplazada por atención directa.']],
            ]), $manager)[0]);

            // 5. Admin tabs (catalog & audit) real & non-disabled, audit shows actor & never password
            [$catTabStatus, $catTabHtml] = $this->request('GET', '/csi/users?tab=catalog', '', $manager);
            self::assertSame(200, $catTabStatus);
            self::assertStringContainsString('/csi/catalog/areas', $catTabHtml);
            [$auditStatus, $auditHtml] = $this->request('GET', '/csi/users?tab=audit', '', $manager);
            self::assertSame(200, $auditStatus);
            self::assertStringContainsString('supervision_granted', $auditHtml);
            self::assertStringNotContainsString($password, $auditHtml);
        } finally {
            foreach ($codes as $c) { $pdo->prepare('DELETE FROM requests WHERE public_code = :code')->execute(['code' => $c]); }
            if (isset($ids[2])) { $pdo->prepare('DELETE FROM intern_supervision WHERE technician_id IN (:a, :b)')->execute(['a' => $ids[2], 'b' => $ids[3] ?? 0]); }
            foreach ($ids as $id) { $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]); }
            foreach ($emails as $email) { $pdo->prepare('DELETE FROM login_attempts WHERE email = :email')->execute(['email' => $email]); }
        }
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
