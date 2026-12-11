<?php

declare(strict_types=1);

namespace App\Tests\Integration\Http;

use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\PdoManagementRepository;
use App\Infrastructure\Persistence\PdoInsightsRepository;
use App\Infrastructure\Persistence\PdoAssignedRequestRepository;
use App\Infrastructure\Persistence\PdoRequestRepository;
use App\Infrastructure\Persistence\PdoWorkerCommunicationRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class CsiManagementFlowTest extends TestCase
{
    public function testManagerCanClassifyAndAssignWhileWorkerCannotAccessCsiRoutes(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $dashboardBaseline = $container->get(PdoInsightsRepository::class)->managerDashboardSummary();
        $area = $container->get(PdoRequestRepository::class)->activeAreas()[0]['id'];
        $users = [];
        $emails = [];
        $password = bin2hex(random_bytes(16));
        $code = null;
        $secondCode = null;
        try {
            foreach (['worker', 'csi_manager', 'technician'] as $role) {
                $email = 'csi-http-' . bin2hex(random_bytes(8)) . '@example.test';
                $statement = $pdo->prepare("INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, :hash) RETURNING id");
                $statement->execute(['role' => $role, 'area' => $area, 'email' => $email, 'name' => 'Http ' . $role, 'hash' => password_hash($password, PASSWORD_ARGON2ID)]);
                $users[] = (int) $statement->fetchColumn();
                $emails[] = $email;
            }
            $code = $container->get(PdoRequestRepository::class)->create($users[0], $area, '=SUM(1,2) Sin Internet', 'No hay Internet en la oficina principal.', []);
            self::assertTrue($container->get(PdoWorkerCommunicationRepository::class)->recordOwn($code, $users[0], 'urgent_follow_up', 'El trabajador solicita seguimiento sintético.'));
            $workerCookie = $this->login($emails[0], $password);
            [$status] = $this->request('GET', '/csi/requests', '', $workerCookie);
            self::assertSame(403, $status);
            self::assertSame(403, $this->request('POST', '/csi/requests/' . $code . '/classify-category', 'category=1', $workerCookie)[0]);
            self::assertSame(403, $this->request('POST', '/csi/requests/' . $code . '/classify-priority', 'priority=1', $workerCookie)[0]);
            self::assertSame(403, $this->request('GET', '/csi/activity', '', $workerCookie)[0]);
            [$status] = $this->request('POST', '/csi/requests/' . $code . '/assign', 'technician=' . $users[2], $workerCookie);
            self::assertSame(403, $status);

            $managerCookie = $this->login($emails[1], $password);
            [$status, $managerDashboard] = $this->request('GET', '/dashboard', '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString('href="/profile">Perfil</a>', $managerDashboard);
            self::assertStringContainsString('aria-label="Men&uacute; lateral del Responsable CSI"', $managerDashboard);
            self::assertStringContainsString('Vista general', $managerDashboard);
            self::assertStringContainsString('class="manager-breadcrumb"', $managerDashboard);
            self::assertStringContainsString('class="manager-institution"', $managerDashboard);
            self::assertStringContainsString('id="manager-global-search"', $managerDashboard);
            self::assertStringContainsString('class="manager-activity__summary"', $managerDashboard);
            self::assertStringContainsString('action="/logout" method="post"', $managerDashboard);
            self::assertSame(303, $this->request('GET', '/profile')[0]);
            [$status, $profile] = $this->request('GET', '/profile', '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString('class="manager-sidebar"', $profile);
            self::assertStringContainsString($emails[1], $profile);
            self::assertStringContainsString('Http csi_manager', $profile);
            self::assertSame(405, $this->request('POST', '/profile', '', $managerCookie)[0]);
            [$mineStatus, $managerMine] = $this->request('GET', '/technician/requests', '', $managerCookie);
            self::assertSame(200, $mineStatus);
            self::assertStringContainsString('class="manager-sidebar"', $managerMine);
            self::assertStringContainsString('<strong>Mis atenciones</strong>', $managerMine);
            self::assertStringContainsString('aria-current="page"', $managerMine);
            self::assertStringNotContainsString('<small>Locador CSI</small>', $managerMine);
            [$createStatus, $createPage] = $this->request('GET', '/csi/requests/new', '', $managerCookie);
            self::assertSame(200, $createStatus);
            self::assertStringContainsString('class="manager-sidebar"', $createPage);
            self::assertStringContainsString('Nueva solicitud', $createPage);
            [$retroStatus, $retroPage] = $this->request('GET', '/csi/requests/retrospective', '', $managerCookie);
            self::assertSame(200, $retroStatus);
            self::assertStringContainsString('class="manager-sidebar"', $retroPage);
            self::assertStringContainsString('Registro retrospectivo', $retroPage);
            self::assertStringContainsString('Sin asignar', $managerDashboard);
            self::assertStringContainsString('En espera', $managerDashboard);
            self::assertStringContainsString('Resoluciones hoy', $managerDashboard);
            self::assertStringContainsString('solicitudes únicas', $managerDashboard);
            self::assertStringContainsString('href="/assets/app.css?v=', $managerDashboard);
            self::assertStringContainsString('event=resolved%2Cretrospective_resolved', $managerDashboard);
            self::assertStringContainsString('Solicitudes que requieren mi intervenci&oacute;n', $managerDashboard);
            self::assertStringContainsString('Mensajes de trabajadores pendientes', $managerDashboard);
            self::assertStringContainsString('Comunicaciones por revisar, sin necesidad de buscar cada expediente.', $managerDashboard);
            self::assertStringContainsString('/csi/requests/' . $code . '#comunicaciones-trabajador', $managerDashboard);
            self::assertStringContainsString('/assets/csp-interactions.js?v=', $managerDashboard);
            self::assertDoesNotMatchRegularExpression('/<script\b(?![^>]*\bsrc=)[^>]*>/i', $managerDashboard);
            self::assertStringNotContainsString('Ã', $managerDashboard);
            self::assertStringNotContainsString('De la solicitud al resultado', $managerDashboard);
            self::assertStringContainsString('Actividad reciente', $managerDashboard);
            self::assertStringContainsString('Alertas prioritarias', $managerDashboard);
            self::assertStringNotContainsString('Accesos rápidos', $managerDashboard);
            self::assertStringNotContainsString('Indicadores del período', $managerDashboard);
            self::assertStringContainsString('Se registró la solicitud', $managerDashboard);
            self::assertStringContainsString('href="/csi/activity"', $managerDashboard);
            [$status, $activityPage] = $this->request('GET', '/csi/activity', '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString('class="manager-sidebar"', $activityPage);
            self::assertStringContainsString('Historial de actividad', $activityPage);
            self::assertStringContainsString($code, $activityPage);
            self::assertStringContainsString('Carga de trabajo del equipo', $managerDashboard);
            self::assertStringContainsString('Ver equipo', $managerDashboard);
            self::assertStringContainsString('Por atender', $managerDashboard);
            self::assertStringContainsString('En atenci&oacute;n', $managerDashboard);
            self::assertStringContainsString('Http technician', $managerDashboard);
            [$notificationsStatus, $managerNotifications] = $this->request('GET', '/notifications', '', $managerCookie);
            self::assertSame(200, $notificationsStatus);
            self::assertStringContainsString('class="manager-sidebar"', $managerNotifications);
            self::assertStringContainsString('Notificaciones', $managerNotifications);
            self::assertStringContainsString('open=1', $managerDashboard);
            [$rolesStatus, $rolesPage] = $this->request('GET', '/csi/users?tab=roles', '', $managerCookie);
            self::assertSame(200, $rolesStatus);
            self::assertStringContainsString('Roles y permisos', $rolesPage);
            self::assertStringContainsString('Permisos definidos por el sistema', $rolesPage);
            self::assertStringNotContainsString('Listado de usuarios', $rolesPage);
            [$reportsStatus, $reportsPage] = $this->request('GET', '/csi/reports', '', $managerCookie);
            self::assertSame(200, $reportsStatus);
            self::assertStringContainsString('/assets/manager-v1.css?v=', $reportsPage);
            self::assertStringContainsString('class="manager-sidebar"', $reportsPage);
            self::assertStringContainsString('aria-current="page"', $reportsPage);
            self::assertStringContainsString('status=', $managerDashboard);
            self::assertStringContainsString('Solicitudes que necesitan atenci&oacute;n', $managerDashboard);
            self::assertStringContainsString('/csi/requests?attention=needed', $managerDashboard);
            self::assertStringContainsString($code, $managerDashboard);
            self::assertStringContainsString('/csi/requests/' . $code . '/assign', $managerDashboard);
            self::assertStringContainsString('/csi/requests/' . $code . '/classify', $managerDashboard);
            self::assertStringNotContainsString('id="manager-period"', $managerDashboard);
            self::assertStringContainsString('Sin asignar', $managerDashboard);
            self::assertStringContainsString('En espera', $managerDashboard);
            self::assertStringContainsString('Resoluciones hoy', $managerDashboard);
            [$teamStatus, $teamPage] = $this->request('GET', '/dashboard?section=team', '', $managerCookie);
            self::assertSame(200, $teamStatus);
            self::assertStringContainsString('Carga y disponibilidad del equipo', $teamPage);
            self::assertStringContainsString('Sin actualización (48 h)', $teamPage);
            self::assertStringContainsString('En espera', $teamPage);
            self::assertStringContainsString('Ver solicitudes en espera de', $teamPage);
            self::assertStringContainsString('Solo personal con carga', $teamPage);
            self::assertSame(200, $this->request('GET', '/dashboard?section=team&team_selection=all&team_scope=loaded', '', $managerCookie)[0]);
            self::assertStringContainsString('tareas asignadas', $teamPage);
            self::assertStringNotContainsString('Tareas por validar', $teamPage);
            [$tasksStatus, $tasksPage] = $this->request('GET', '/dashboard?section=team&tab=tasks', '', $managerCookie);
            self::assertSame(200, $tasksStatus);
            self::assertStringContainsString('Tareas delegadas', $tasksPage);
            self::assertStringContainsString('Mis validaciones', $tasksPage);
            self::assertSame(200, $this->request('GET', '/dashboard?section=team&tab=validation', '', $managerCookie)[0]);
            self::assertStringContainsString('validation=pending', $managerDashboard);
            self::assertSame(200, $this->request('GET', '/dashboard?period=today', '', $managerCookie)[0]);
            [$status, $unassigned] = $this->request('GET', '/csi/requests?assignment=unassigned', '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString($code, $unassigned);
            self::assertStringContainsString('Asignación: Sin asignar', $unassigned);
            self::assertSame(422, $this->request('GET', '/csi/requests?assignment=invalid', '', $managerCookie)[0]);
            [$status, $attentionList] = $this->request('GET', '/csi/requests?attention=needed', '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString($code, $attentionList);
            [$status, $list] = $this->request('GET', '/csi/requests', '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString($code, $list);
            foreach (['Todas', 'Activas', 'Canceladas'] as $viewName) {
                self::assertStringContainsString($viewName, $list);
            }
            self::assertStringContainsString('/csi/requests?view=all', $list);
            self::assertStringContainsString('/csi/requests?view=active&amp;open=1', $list);
            self::assertStringContainsString('/csi/requests?view=cancelled', $list);
            self::assertStringContainsString('urgentes sin asignar', $list);
            self::assertStringContainsString('alert=stale', $list);
            self::assertStringContainsString('alert=missing_priority', $list);
            self::assertStringContainsString('alert=missing_category', $list);
            self::assertStringNotContainsString('Detalle de solicitud prioritaria', $list);
            self::assertStringNotContainsString('id="detalle-solicitud"', $list);
            self::assertStringContainsString('href="/csi/requests/' . $code . '?return=', $list);
            self::assertStringContainsString('> Registrar solicitud</a>', $list);
            self::assertStringContainsString('id="manager-global-search"', $list);
            self::assertStringContainsString('data-submit-on-change', $list);
            self::assertStringNotContainsString('onchange=', $list);
            self::assertStringContainsString('#asignar-responsable', $list);
            self::assertStringContainsString('#clasificar-solicitud', $list);
            self::assertStringContainsString('#priorizar-solicitud', $list);
            self::assertStringContainsString('Exportar', $list);
            [$exportStatus, $exportFiltered] = $this->request('GET', '/csi/requests?view=active&search=' . rawurlencode($code) . '&page=1&per_page=1', '', $managerCookie);
            self::assertSame(200, $exportStatus);
            self::assertStringContainsString('href="/csi/requests.csv?view=active&amp;search=' . rawurlencode($code), $exportFiltered);
            self::assertStringContainsString('href="/csi/requests.pdf?view=active&amp;search=' . rawurlencode($code), $exportFiltered);
            self::assertStringNotContainsString('href="/csi/requests.csv?page=', $exportFiltered);
            self::assertStringNotContainsString('href="/csi/requests.csv?view=active&amp;search=' . rawurlencode($code) . '&amp;page=', $exportFiltered);
            $secondCode = $container->get(PdoRequestRepository::class)->create($users[0], $area, 'Sin Internet - segunda solicitud', 'Caso sintético para validar el alcance completo de la exportación.', []);
            [$queueCsvStatus, $queueCsv] = $this->request('GET', '/csi/requests.csv?view=active&search=' . rawurlencode('Sin Internet') . '&page=1&per_page=1', '', $managerCookie);
            self::assertSame(200, $queueCsvStatus);
            self::assertStringStartsWith("\xEF\xBB\xBF", $queueCsv);
            self::assertStringContainsString($code, $queueCsv);
            self::assertStringContainsString($secondCode, $queueCsv);
            self::assertStringContainsString("'=SUM(1,2) Sin Internet", $queueCsv);
            self::assertGreaterThanOrEqual(3, count(array_filter(preg_split('/\r?\n/', trim(substr($queueCsv, 3))) ?: [])), 'CSV export must contain its header and both matching rows despite per_page=1.');
            $this->capturePhase3Evidence('phase-4-queue', $queueCsv);
            [$queuePdfStatus, $queuePdf] = $this->request('GET', '/csi/requests.pdf?view=active&search=' . rawurlencode('Sin Internet') . '&page=1&per_page=1', '', $managerCookie);
            self::assertSame(200, $queuePdfStatus);
            self::assertStringStartsWith('%PDF-1.4', $queuePdf);
            self::assertStringContainsString('sin paginaci', $queuePdf);
            $this->capturePhase3Evidence('phase-4-queue', $queuePdf, 'pdf');
            $this->capturePhase3Evidence('request-list', $exportFiltered);
            self::assertStringContainsString('Filas por página:', $list);
            self::assertStringContainsString('Última actualización', $list);
            self::assertSame(200, $this->request('GET', '/requests/new', '', $managerCookie)[0]);
            [$status, $searched] = $this->request('GET', '/csi/requests?search=Http%20worker', '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString($code, $searched);
            [$status, $oldest] = $this->request('GET', '/csi/requests?sort=oldest&search=' . rawurlencode($code), '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString('sort=oldest', $oldest);
            self::assertStringContainsString($code, $oldest);
            [$status, $sorted] = $this->request('GET', '/csi/requests?sort=updated_desc&per_page=10&search=' . rawurlencode($code), '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString('<option value="10" selected>', $sorted);
            self::assertStringContainsString($code, $sorted);
            self::assertSame(422, $this->request('GET', '/csi/requests?sort=invalid', '', $managerCookie)[0]);
            self::assertSame(422, $this->request('GET', '/csi/requests?alert=invalid', '', $managerCookie)[0]);
            self::assertSame(200, $this->request('GET', '/csi/requests?alert=stale', '', $managerCookie)[0]);
            [$status, $detail] = $this->request('GET', '/csi/requests/' . $code, '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString('request-detail-header', $detail);
            self::assertStringContainsString('aria-label="Secciones del expediente"', $detail);
            self::assertStringContainsString('<details id="gestion-combinada"', $detail);
            self::assertStringContainsString('<details id="clasificar-solicitud"', $detail);
            self::assertStringContainsString('<details id="asignar-responsable"', $detail);
            self::assertStringContainsString('<details id="apoyo-csi"', $detail);
            self::assertStringContainsString('<details id="tareas-colaboracion-disclosure"', $detail);
            self::assertStringContainsString('<details id="historial-solicitud-panel"', $detail);
            self::assertStringContainsString('class="manager-sidebar"', $detail);
            self::assertStringContainsString('aria-current="page"', $detail);
            self::assertStringContainsString('id="clasificar-solicitud"', $detail);
            self::assertStringContainsString('id="priorizar-solicitud"', $detail);
            self::assertStringContainsString('/classify-category" method="post"', $detail);
            self::assertStringContainsString('/classify-priority" method="post"', $detail);
            preg_match('/name="_csrf" value="([a-f0-9]+)"/', $detail, $match);
            $csrf = $match[1] ?? '';
            self::assertNotSame('', $csrf);
            [$status] = $this->request('POST', '/csi/requests/' . $code . '/assign', 'technician=' . $users[2], $managerCookie);
            self::assertSame(419, $status);
            $category = $container->get(PdoManagementRepository::class)->categories()[0]['id'];
            $priority = (int) $pdo->query("SELECT id FROM priorities WHERE code = 'urgent'")->fetchColumn();
            self::assertStringContainsString('data-modal-open="clasificar-' . $code . '"', $managerDashboard);
            self::assertStringContainsString('data-modal-open="priorizar-' . $code . '"', $managerDashboard);
            [$status, , $actionHeaders] = $this->request('POST', '/csi/requests/' . $code . '/classify-category', http_build_query(['_csrf' => $csrf, 'category' => $category, 'return_to' => 'dashboard']), $managerCookie);
            self::assertSame(303, $status);
            self::assertStringContainsString('/dashboard?saved=classify-category', implode(' ', $actionHeaders));
            self::assertSame($category, (int) $container->get(PdoManagementRepository::class)->find($code)['category_id']);
            self::assertNull($container->get(PdoManagementRepository::class)->find($code)['priority_id']);
            [$status] = $this->request('POST', '/csi/requests/' . $code . '/classify-priority', http_build_query(['_csrf' => $csrf, 'priority' => $priority]), $managerCookie);
            self::assertSame(303, $status);
            self::assertSame($priority, (int) $container->get(PdoManagementRepository::class)->find($code)['priority_id']);
            [$status, $urgentList] = $this->request('GET', '/csi/requests?priority=' . $priority . '&open=1', '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString($code, $urgentList);
            self::assertStringContainsString('value="' . $priority . '" selected', $urgentList);
            [$status] = $this->request('POST', '/csi/requests/' . $code . '/classify', http_build_query(['_csrf' => $csrf, 'category' => $category, 'priority' => $priority]), $managerCookie);
            self::assertSame(303, $status);
            [$status] = $this->request('POST', '/csi/requests/' . $code . '/classify-type', http_build_query(['_csrf' => $csrf, 'type' => 'incident']), $managerCookie);
            self::assertSame(303, $status);
            [$status, , $actionHeaders] = $this->request('POST', '/csi/requests/' . $code . '/assign', http_build_query(['_csrf' => $csrf, 'technician' => $users[2], 'return_to' => 'dashboard']), $managerCookie);
            self::assertSame(303, $status);
            self::assertStringContainsString('/dashboard?saved=assign', implode(' ', $actionHeaders));
            self::assertStringContainsString('La lista de intervención se actualizó', $this->request('GET', '/dashboard?saved=assign', '', $managerCookie)[1]);
            [$status, $detail] = $this->request('GET', '/csi/requests/' . $code, '', $managerCookie);
            self::assertSame(200, $status);
            [$status, $unassigned] = $this->request('GET', '/csi/requests?assignment=unassigned', '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringNotContainsString($code, $unassigned);
            self::assertStringContainsString('Http technician', $detail);
            $this->capturePhase3Evidence('request-detail', $detail);
            self::assertStringContainsString('href="/technician/requests/' . $code . '">', $detail);
            self::assertStringContainsString('Historial de acciones', $detail);
            self::assertStringContainsString('Responsable de atención asignado', $detail);
            self::assertStringContainsString('Estado de atención', $detail);
            self::assertStringContainsString('Asignada · Http technician', $detail);
            [$status, $attentionList] = $this->request('GET', '/csi/requests?attention=needed', '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringNotContainsString($code, $attentionList);
            [$status, $workloadDashboard] = $this->request('GET', '/dashboard', '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString('/csi/requests?technician=' . $users[2], $workloadDashboard);
            self::assertStringContainsString('/csi/requests/' . $code . '#asignar-responsable', $workloadDashboard);
            self::assertStringContainsString('id="asignar-responsable"', $detail);
            [$status, $technicianCases] = $this->request('GET', '/csi/requests?technician=' . $users[2], '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString($code, $technicianCases);
            self::assertSame(303, $this->request('POST', '/csi/requests/' . $code . '/assign', http_build_query(['_csrf' => $csrf, 'technician' => $users[1]]), $managerCookie)[0]);
            $reassigned = $container->get(PdoInsightsRepository::class)->managerFollowUp(50)['reassigned'];
            self::assertContains($code, array_column($reassigned, 'public_code'));
            $reassignment = $reassigned[array_search($code, array_column($reassigned, 'public_code'), true)];
            self::assertSame('Http technician', $reassignment['previous_name']);
            self::assertSame('Http csi_manager', $reassignment['next_name']);
            self::assertStringContainsString('Solicitud reasignada', $this->request('GET', '/dashboard', '', $managerCookie)[1]);
            self::assertStringNotContainsString($code, $this->request('GET', '/csi/requests?technician=' . $users[2], '', $managerCookie)[1]);
            self::assertStringContainsString($code, $this->request('GET', '/csi/requests?technician=' . $users[1], '', $managerCookie)[1]);
            [$status, $workerDetail] = $this->request('GET', '/requests/' . $code, '', $workerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString('Acontecimientos de la solicitud', $workerDetail);
            [$status, $filtered] = $this->request('GET', '/csi/requests?search=' . rawurlencode($code), '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString($code, $filtered);
            $pdo->prepare("UPDATE requests SET updated_at = NOW() - INTERVAL '3 days' WHERE public_code = :code")->execute(['code' => $code]);
            $pdo->prepare("UPDATE request_assignments SET assigned_at = NOW() - INTERVAL '3 days' WHERE request_id = (SELECT id FROM requests WHERE public_code = :code) AND ended_at IS NULL")->execute(['code' => $code]);
            $pdo->prepare("UPDATE request_history SET created_at = NOW() - INTERVAL '3 days' WHERE request_id = (SELECT id FROM requests WHERE public_code = :code)")->execute(['code' => $code]);
            self::assertStringContainsString($code, $this->request('GET', '/csi/requests?alert=stale', '', $managerCookie)[1]);
            [$status] = $this->request('GET', '/csi/requests?from=2026-02-30', '', $managerCookie);
            self::assertSame(422, $status);
            [$status] = $this->request('GET', '/csi/reports', '', $workerCookie);
            self::assertSame(403, $status);
            self::assertSame(403, $this->request('GET', '/csi/reports.csv', '', $workerCookie)[0]);
            self::assertSame(403, $this->request('GET', '/csi/reports.pdf', '', $workerCookie)[0]);
            self::assertSame(422, $this->request('GET', '/csi/reports.csv?from=2024-01-01&to=2026-01-01', '', $managerCookie)[0]);
            self::assertSame(422, $this->request('GET', '/csi/reports.pdf?from=2024-01-01&to=2026-01-01', '', $managerCookie)[0]);
            [$status, $report] = $this->request('GET', '/csi/reports?search=' . rawurlencode($code), '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString('<h1>Informes</h1>', $report);
            self::assertStringContainsString('id="report-period"', $report);
            self::assertStringContainsString('Rango personalizado', $report);
            self::assertStringContainsString('data-open-report-period', $report);
            self::assertStringContainsString('Exportar reporte', $report);
            self::assertStringContainsString('class="manager-sidebar"', $report);
            self::assertStringContainsString('href="/csi/reports" aria-current="page"', $report);
            self::assertStringContainsString('Evolución de solicitudes y resoluciones', $report);
            self::assertStringContainsString('Concentración por categoría', $report);
            self::assertStringContainsString('Oficinas con mayor demanda', $report);
            self::assertStringContainsString('Seguimiento técnico', $report);
            self::assertStringContainsString($code, $this->request('GET', '/csi/reports?tab=attention&search=' . rawurlencode($code), '', $managerCookie)[1]);
            self::assertStringContainsString('Solicitudes por oficina', $this->request('GET', '/csi/reports?tab=office&search=' . rawurlencode($code), '', $managerCookie)[1]);
            [$status, $csv, $csvHeaders] = $this->request('GET', '/csi/reports.csv?search=' . rawurlencode($code), '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString($code, $csv);
            self::assertStringContainsString("'=SUM(1,2)", $csv);
            self::assertStringContainsString('text/csv', implode(' ', $csvHeaders));
            self::assertStringStartsWith("\xEF\xBB\xBF", $csv);
            $this->capturePhase3Evidence('phase-4-cohort', $csv, 'csv');
            [$status, $pdf, $pdfHeaders] = $this->request('GET', '/csi/reports.pdf?search=' . rawurlencode($code), '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringStartsWith('%PDF-1.4', $pdf);
            self::assertStringContainsString($code, $pdf);
            self::assertStringContainsString('application/pdf', implode(' ', $pdfHeaders));
            self::assertStringContainsString('%%EOF', $pdf);
            $this->capturePhase3Evidence('phase-4-operational', $pdf, 'pdf');
            $progress = $container->get(PdoAssignedRequestRepository::class);
            self::assertTrue($progress->updateProgress($code, $users[1], 'in_progress', 'Atención iniciada.', null));
            self::assertStringNotContainsString($code, $this->request('GET', '/csi/requests?alert=stale', '', $managerCookie)[1]);
            self::assertTrue($progress->updateProgress($code, $users[1], 'resolved', 'Atención completada.', 'Servicio restablecido.'));
            $technicianActions = $container->get(\App\Application\Support\RecordTechnicianAction::class);
            self::assertTrue($technicianActions->execute($users[1], $code, 'reopen', 'La incidencia volvió a presentarse.'));
            self::assertTrue($progress->updateProgress($code, $users[1], 'resolved', 'Se completó la segunda atención.', 'Se restableció nuevamente el servicio.'));
            [$dashboardStatus, $resolvedDashboard] = $this->request('GET', '/dashboard', '', $managerCookie);
            self::assertSame(200, $dashboardStatus);
            self::assertStringContainsString('Resoluciones hoy', $resolvedDashboard);
            self::assertSame($dashboardBaseline['resolved_events_today'] + 2, (int) $container->get(PdoInsightsRepository::class)->managerDashboardSummary()['resolved_events_today']);
            self::assertSame($dashboardBaseline['resolved_cases_today'] + 1, (int) $container->get(PdoInsightsRepository::class)->managerDashboardSummary()['resolved_cases_today']);
            self::assertMatchesRegularExpression('/<strong class="manager-kpi__value">' . ($dashboardBaseline['resolved_events_today'] + 2) . '<\/strong>.*?<span class="manager-kpi__title">Resoluciones hoy<\/span>.*?<span class="manager-kpi__caption">' . ($dashboardBaseline['resolved_cases_today'] + 1) . ' solicitudes únicas/s', $resolvedDashboard);
            $this->capturePhase3Evidence('phase-4-dashboard', $resolvedDashboard, 'html');
            [$reportStatus, $resolvedReport] = $this->request('GET', '/csi/reports?search=' . rawurlencode($code), '', $managerCookie);
            self::assertSame(200, $reportStatus);
            self::assertStringContainsString('2 acontecimientos de resolución', $resolvedReport);
            $this->capturePhase3Evidence('phase-4-report', $resolvedReport, 'html');
            [$activityCsvStatus, $activityCsv] = $this->request('GET', '/csi/reports/activity.csv?search=' . rawurlencode($code), '', $managerCookie);
            self::assertSame(200, $activityCsvStatus);
            self::assertStringContainsString('METADATOS', $activityCsv);
            $this->capturePhase3Evidence('phase-4-activity', $activityCsv, 'csv');
            self::assertStringContainsString('Recepción a primera resolución', $resolvedReport);
            self::assertStringContainsString('Promedio de 1 solicitud; tiempo transcurrido e incluye esperas.', $resolvedReport);
            self::assertStringNotContainsString($code, $this->request('GET', '/csi/requests?priority=' . $priority . '&open=1', '', $managerCookie)[1]);
            [$status, $finishedDetail] = $this->request('GET', '/csi/requests/' . $code, '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString('La atención terminó', $finishedDetail);
            self::assertStringNotContainsString('/classify" method="post"', $finishedDetail);
            self::assertStringNotContainsString('/assign" method="post"', $finishedDetail);
            [$status, $terminalError] = $this->request('POST', '/csi/requests/' . $code . '/assign', http_build_query(['_csrf' => $csrf, 'technician' => $users[2]]), $managerCookie);
            self::assertSame(409, $status);
            self::assertStringContainsString('No se puede asignar, reasignar ni clasificar', $terminalError);
            self::assertSame(409, $this->request('POST', '/csi/requests/' . $code . '/classify', http_build_query(['_csrf' => $csrf, 'category' => $category, 'priority' => $priority]), $managerCookie)[0]);
            self::assertStringContainsString("Estado: Solucionada", $this->request("GET", "/requests/" . $code, "", $workerCookie)[1]);
            [$status] = $this->request('GET', '/csi/users', '', $workerCookie);
            self::assertSame(403, $status);
            [$status, $accounts] = $this->request('GET', '/csi/users', '', $managerCookie);
            self::assertSame(200, $status);
            self::assertStringContainsString($emails[0], $accounts);
            preg_match('/name="_csrf" value="([a-f0-9]+)"/', $accounts, $userCsrfMatch);
            $userCsrf = $userCsrfMatch[1] ?? '';
            self::assertNotSame('', $userCsrf);
            [$status] = $this->request('POST', '/csi/users/' . $users[0], 'role=technician&active=1', $managerCookie);
            self::assertSame(419, $status);
            [$status] = $this->request('POST', '/csi/users/' . $users[1], http_build_query(['_csrf' => $userCsrf, 'role' => 'worker', 'active' => '1']), $managerCookie);
            self::assertSame(422, $status);
            [$status] = $this->request('POST', '/csi/users/' . $users[0], http_build_query(['_csrf' => $userCsrf, 'role' => 'technician', 'active' => '1']), $managerCookie);
            self::assertSame(303, $status);
            [$status] = $this->request('GET', '/requests', '', $workerCookie);
            self::assertSame(403, $status);
            [$status] = $this->request('POST', '/csi/users/' . $users[0], http_build_query(['_csrf' => $userCsrf, 'role' => 'worker', 'active' => '1']), $managerCookie);
            self::assertSame(303, $status);
        } finally {
            if ($secondCode !== null) {
                $statement = $pdo->prepare('DELETE FROM requests WHERE public_code = :code');
                $statement->execute(['code' => $secondCode]);
            }
            if ($code !== null) {
                $statement = $pdo->prepare('DELETE FROM requests WHERE public_code = :code');
                $statement->execute(['code' => $code]);
            }
            foreach ($users as $id) {
                $statement = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $statement->execute(['id' => $id]);
            }
            foreach ($emails as $email) {
                $statement = $pdo->prepare('DELETE FROM login_attempts WHERE email = :email');
                $statement->execute(['email' => $email]);
            }
        }
    }

    private function login(string $email, string $password): string
    {
        [$status, $home, $headers] = $this->request('GET', '/');
        self::assertSame(200, $status);
        preg_match('/name="_csrf" value="([a-f0-9]+)"/', $home, $match);
        $cookie = $this->cookie($headers);
        [$status, , $headers] = $this->request('POST', '/login', http_build_query(['_csrf' => $match[1] ?? '', 'email' => $email, 'password' => $password]), $cookie);
        self::assertSame(303, $status);
        return $this->cookie($headers);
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
        foreach ($headers as $line) {
            if (stripos($line, 'Set-Cookie:') === 0) { return explode(';', trim(substr($line, 11)))[0]; }
        }
        return '';
    }

    private function capturePhase3Evidence(string $name, string $html, string $extension = 'html'): void
    {
        $directory = getenv('CSI_PHASE3_EVIDENCE_DIR');
        if (!is_string($directory) || trim($directory) === '') {
            return;
        }
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new \RuntimeException('Could not create the Phase 3 evidence directory.');
        }
        $safeHtml = preg_replace('/(name="_csrf"\s+value=")[^"]*(")/i', '$1[REDACTED]$2', $html) ?? $html;
        $saved = file_put_contents(rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name . '.' . $extension, $safeHtml, LOCK_EX);
        if ($saved === false) {
            throw new \RuntimeException('Could not save authenticated synthetic evidence.');
        }
    }
}
