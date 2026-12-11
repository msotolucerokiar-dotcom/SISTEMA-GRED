<?php

declare(strict_types=1);

use App\Application\Authentication\Login;
use App\Application\Authentication\Logout;
use App\Application\Authorization\CanAccess;
use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Http\Session;
use App\Application\Support\CreateRequest;
use App\Application\Support\RecordWorkerCommunication;
use App\Application\Support\ReviewWorkerCommunication;
use App\Domain\Support\WorkerCommunicationRepository;
use App\Application\Support\GetOwnRequest;
use App\Application\Support\InvalidRequest;
use App\Application\Support\ListOwnRequests;
use App\Domain\Support\PrivateFileStore;
use App\Domain\Support\RequestRepository;
use App\Application\Support\AssignRequest;
use App\Application\Support\ClassifyRequest;
use App\Application\Support\GetRequestForManagement;
use App\Application\Support\ViewAllRequests;
use App\Domain\Support\ManagementRepository;
use App\Domain\Support\FinishedRequest;
use App\Domain\Support\AssignedRequestRepository;
use App\Application\Support\ListAssignedRequests;
use App\Application\Support\GetAssignedRequest;
use App\Application\Support\UpdateAssignedRequest;
use App\Application\Support\GetRequestHistory;
use App\Application\Support\SearchRequests;
use App\Application\Support\ReportRequests;
use App\Domain\Support\InsightsRepository;
use App\Infrastructure\Reporting\PdfReport;
use App\Infrastructure\Persistence\PdoNotificationRepository;
use App\Domain\Authentication\UserRepository;
use App\Application\Authentication\ListUsers;
use App\Application\Authentication\ChangeUserAccess;
use App\Application\Authentication\ChangeUserPermission;
use App\Application\Authentication\CreateUser;
use App\Application\Authentication\ChangeInitialPassword;
use App\Domain\Authentication\UserPermissionRepository;
use App\Domain\Support\TaskRepository;
use App\Application\Support\ListInternTasks;
use App\Application\Support\GetInternTask;
use App\Application\Support\DelegateTask;
use App\Application\Support\SubmitTaskWork;
use App\Application\Support\ApproveTaskWork;
use App\Application\Support\CancelTaskWork;

require dirname(__DIR__) . '/vendor/autoload.php';

header('Cache-Control: no-store, private');
header('Pragma: no-cache');

$container = ContainerFactory::build();
$session = new Session();
$login = $container->get(Login::class);
$canAccess = $container->get(CanAccess::class);
$logout = new Logout();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$user = $session->user();
if ($user !== null) {
    $current = $container->get(UserRepository::class)->findActiveById($user->id);
    $expectedVersion = $session->sessionVersion();
    if ($current === null || ($expectedVersion !== null && $current->sessionVersion !== $expectedVersion)) {
        $session->destroy();
        $session = new Session();
        $user = null;
    } else {
        $session->refresh($current);
        $user = $current;
    }
}
$error = null;
$loginEmail = '';
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

if ($path === '/login' && $method === 'POST') {
    $loginEmail = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) {
        http_response_code(419);
        $error = 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.';
    } else {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if ($loginEmail === '') {
            http_response_code(422);
            $error = 'Ingresa tu correo electrónico.';
        } elseif (strlen($loginEmail) > 254 || !filter_var($loginEmail, FILTER_VALIDATE_EMAIL)) {
            http_response_code(422);
            $error = 'Ingresa un correo electrónico válido.';
        } elseif ($password === '') {
            http_response_code(422);
            $error = 'Ingresa tu contraseña.';
        } else {
            $result = $login->execute(
                $loginEmail,
                $password,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            );
            if ($result->succeeded() && $result->user !== null) {
                $session->authenticate($result->user);
                header('Location: ' . ($result->user->mustChangePassword ? '/change-password' : '/dashboard'), true, 303);
                exit;
            }
            http_response_code(401);
            $error = $result->rateLimited
                ? 'Se han realizado varios intentos fallidos. Inténtalo nuevamente más tarde.'
                : 'Verifica los datos de acceso e inténtalo nuevamente.';
        }
    }
    $user = $session->user();
}

if ($path === '/logout') {
    if ($method !== 'POST' || !$session->verifyCsrf($_POST['_csrf'] ?? null)) {
        http_response_code($method === 'POST' ? 419 : 405);
        header('Allow: POST');
        $error = 'No se pudo cerrar la sesión. Recarga la página e inténtalo de nuevo.';
        require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php';
        exit;
    } else {
        $logout->execute();
        $session->destroy();
        header('Location: /', true, 303);
        exit;
    }
}

if ($path === '/login' && $method !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    $error = 'Usa el formulario de acceso para iniciar sesión.';
    require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php';
    exit;
}

if ($path === '/login' && $method === 'POST') {
    require dirname(__DIR__) . '/src/Presentation/Views/home.php';
    exit;
}

if ($user !== null && $user->mustChangePassword && !in_array($path, ['/change-password', '/logout'], true)) {
    header('Location: /change-password', true, 303);
    exit;
}

if ($path === '/change-password') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if (!$user->mustChangePassword) { header('Location: /dashboard', true, 303); exit; }
    if (!in_array($method, ['GET', 'POST'], true)) { http_response_code(405); header('Allow: GET, POST'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $formErrors = [];
    if ($method === 'POST') {
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); $formErrors['form'] = 'El formulario venció. Recarga la página.'; }
        else {
            try {
                $container->get(ChangeInitialPassword::class)->execute(
                    $user->id,
                    is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '',
                    is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '',
                    is_string($_POST['confirmation'] ?? null) ? $_POST['confirmation'] : ''
                );
                $refreshedUser = $container->get(UserRepository::class)->findActiveById($user->id);
                if ($refreshedUser === null) { $session->destroy(); header('Location: /#acceso', true, 303); exit; }
                $session->authenticate($refreshedUser);
                header('Location: /dashboard?password_changed=1', true, 303); exit;
            } catch (InvalidRequest $exception) { http_response_code(422); $formErrors = $exception->errors; }
        }
    }
    require dirname(__DIR__) . '/src/Presentation/Views/change-password.php';
    exit;
}

if ($path === '/profile') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if ($method !== 'GET') { http_response_code(405); header('Allow: GET'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    require dirname(__DIR__) . '/src/Presentation/Views/profile.php';
    exit;
}

if ($path === '/notifications/open') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); $error = 'La sesión venció. Recarga la página e inténtalo nuevamente.'; require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $notificationId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $target = is_int($notificationId) ? $container->get(PdoNotificationRepository::class)->open($notificationId, $user->id) : null;
    if ($target === null) { http_response_code(404); require dirname(__DIR__) . '/src/Presentation/Views/not-found.php'; exit; }
    header('Location: ' . (str_starts_with($target, '/') && !str_starts_with($target, '//') ? $target : '/notifications'), true, 303);
    exit;
}

if ($path === '/notifications') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if ($method !== 'GET') { http_response_code(405); header('Allow: GET'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $notifications = $container->get(PdoNotificationRepository::class);
    $notificationPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
    $notificationTotal = $notifications->totalCount($user->id);
    $notificationPages = max(1, (int) ceil($notificationTotal / 20));
    $notificationPage = min($notificationPage, $notificationPages);
    $notificationItems = $notifications->listFor($user->id, 20, ($notificationPage - 1) * 20);
    require dirname(__DIR__) . '/src/Presentation/Views/notifications.php';
    exit;
}

if ($path === '/dashboard') {
    if ($user === null) {
        header('Location: /#acceso', true, 303);
        exit;
    }
    if (!$canAccess->execute($user, 'request.view_own')
        && !$canAccess->execute($user, 'request.view_assigned')
        && !$canAccess->execute($user, 'request.view_all')
        && !$canAccess->execute($user, 'task.view_own')) {
        http_response_code(403);
        $error = 'Tu cuenta no tiene permisos para acceder a este panel.';
        require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
        exit;
    }
    $notifications = $container->get(PdoNotificationRepository::class);
    $notificationUnread = $notifications->unreadCount($user->id);
    $notificationRecent = $notifications->listFor($user->id, 5);
    if ($user->roleCode === 'worker' && $canAccess->execute($user, 'request.view_own')) {
        $requests = $container->get(RequestRepository::class);
        $ownStatusCounts = $requests->countOwnByStatus($user->id);
        $recentOwnRequests = $requests->listOwn($user->id, 5, 0);
    }
    if ($user->roleCode === 'intern' && $canAccess->execute($user, 'task.view_own')) {
        $internTaskRepository = $container->get(TaskRepository::class);
        $internSummary = $internTaskRepository->summaryForIntern($user->id);
        $internTasks = $internTaskRepository->listForIntern($user->id);
        $internRecentActivity = $internTaskRepository->activityForIntern($user->id, 8);
    }
    if ($user->roleCode === 'technician' && $canAccess->execute($user, 'request.view_assigned')) {
        $technicianWorkspace = $container->get(\App\Application\Support\GetTechnicianWorkspace::class)->execute($user->id, $_GET);
        $selectedCode = is_string($_GET['selected'] ?? null) ? $_GET['selected'] : '';
        $visibleCodes = array_column($technicianWorkspace['items'], 'public_code');
        if (!in_array($selectedCode, $visibleCodes, true)) {
            $selectedCode = (string) ($technicianWorkspace['items'][0]['public_code'] ?? '');
        }
        $technicianSelected = $selectedCode !== ''
            ? $container->get(GetAssignedRequest::class)->execute($user->id, $selectedCode) : null;
        $technicianHistory = $technicianSelected !== null
            ? $container->get(\App\Application\Support\GetRequestHistory::class)->forTechnician($selectedCode, $user->id) : [];
    }
    if ($user->roleCode === 'csi_manager' && $canAccess->execute($user, 'request.view_all')) {
        $insights = $container->get(InsightsRepository::class);
        $managerPeriod = is_string($_GET['period'] ?? null) && in_array($_GET['period'], ['all', 'today', '7days', 'month'], true) ? $_GET['period'] : 'all';
        $managerToday = new \DateTimeImmutable('today', new \DateTimeZone('America/Lima'));
        $managerFrom = match ($managerPeriod) {
            'all' => null,
            'today' => $managerToday,
            'month' => $managerToday->modify('first day of this month'),
            default => $managerToday->modify('-6 days'),
        };
        $managerPeriodLabel = match ($managerPeriod) { 'all' => 'Todas las solicitudes', 'today' => 'Hoy', 'month' => 'Este mes', default => 'Últimos siete días' };
        $managerDateRange = $managerFrom === null ? [] : ['from' => $managerFrom->format('Y-m-d'), 'to' => $managerToday->format('Y-m-d')];
        $managerFilters = $container->get(\App\Application\Support\RequestFilters::class)->fromInput($managerDateRange);
        $managerFilterOptions = $insights->filterOptions();
        $managerStatuses = array_values(array_filter(
            $managerFilterOptions['statuses'],
            static fn (array $status): bool => in_array($status['code'], ['pending', 'in_progress', 'waiting', 'resolved'], true),
        ));
        $managerCounts = array_column($insights->countByStatus($managerFilters), 'total', 'code');
        $managerDashboardSummary = $insights->managerDashboardSummary();
        $managerWeeklyTrend = $insights->managerWeeklyTrend();
        $managerTotal = array_sum($managerCounts);
        $managerOpen = $insights->countFiltered([...$managerFilters, 'open' => true]);
        $managerPendingValidation = $insights->countFiltered([...$managerFilters, 'validation' => 'pending']);
        $managerUnassigned = $insights->countFiltered([...$managerFilters, 'assignment' => 'unassigned']);
        $pendingStatusId = null;
        foreach ($managerStatuses as $status) {
            if ($status['code'] === 'pending') { $pendingStatusId = $status['id']; break; }
        }
        $managerPendingAssigned = $pendingStatusId === null ? 0 : $insights->countFiltered([
            ...$managerFilters, 'status' => $pendingStatusId, 'assignment' => 'assigned',
        ]);
        $managerNewToReview = $pendingStatusId === null ? 0 : $insights->countFiltered([
            ...$managerFilters, 'status' => $pendingStatusId, 'assignment' => 'unassigned',
        ]);
        $managerDecisionsPending = $insights->countFiltered([...$managerFilters, 'attention' => 'needed']);
        $managerAttentionTotal = $insights->countFiltered([...$managerFilters, 'from' => null, 'to' => null, 'attention' => 'needed']);
        $urgentPriorityId = array_column($managerFilterOptions['priorities'], 'id', 'code')['urgent'] ?? null;
        $managerUrgent = $urgentPriorityId === null ? 0 : $insights->countFiltered([
            ...$managerFilters, 'priority' => $urgentPriorityId, 'open' => true,
        ]);
        $managerPriorityUnassigned = $urgentPriorityId === null ? 0 : $insights->countFiltered([
            ...$managerFilters, 'priority' => (int) $urgentPriorityId, 'assignment' => 'unassigned', 'open' => true,
        ]);
        $managerAttention = $insights->attentionNeeded(5);
        $managerImpediments = $insights->waitingImpediments(5);
        $managerPendingCommunications = $container->get(WorkerCommunicationRepository::class)->pendingForManager($user->id, 5);
        $managerWorkload = $insights->technicianWorkload();
        $managerValidationCount = count($container->get(TaskRepository::class)->pendingValidationGlobal());
        if (($_GET['section'] ?? null) === 'team') {
            $teamTab = in_array($_GET['tab'] ?? null, ['workload', 'tasks', 'validation'], true) ? $_GET['tab'] : 'workload';
            $teamFollowUp = $insights->managerFollowUp(20);
            $teamTaskRepo = $container->get(TaskRepository::class);
            $teamTaskFilters = [
                'state' => is_string($_GET['task_state'] ?? null) ? trim($_GET['task_state']) : '',
                'intern' => filter_var($_GET['task_intern'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0,
                'supervisor' => filter_var($_GET['task_supervisor'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0,
            ];
            $teamTasks = $teamTaskRepo->allTasksForManager($teamTaskFilters, 50, 0);
            $teamValidationsOwn = $teamTaskRepo->pendingValidationFor($user->id);
            $teamValidationsGlobal = $teamTaskRepo->pendingValidationGlobal();
            $teamInterns = $teamTaskRepo->interns();
            $teamSupervisions = $teamTaskRepo->supervision();
            $transferFrom = filter_var($_GET['transfer_from'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $teamTransferCandidates = [];
            if ($transferFrom > 0) {
                $teamTransferCandidates = $insights->listFiltered([...$managerFilters, 'from' => null, 'to' => null, 'technician' => $transferFrom, 'open' => true], 1000, 0);
                foreach ($teamTransferCandidates as &$candidate) {
                    $candidate['open_tasks'] = array_values(array_filter($teamTaskRepo->tasksForRequest((string) $candidate['public_code']), static fn (array $task): bool => in_array($task['state'], ['assigned', 'submitted', 'returned'], true)));
                }
                unset($candidate);
            }
            $teamStaleCount = $insights->countFiltered([...$managerFilters, 'alert' => 'stale']);
            $teamStaleExample = $teamStaleCount > 0 ? ($insights->listFiltered([...$managerFilters, 'alert' => 'stale'], 1, 0)[0] ?? null) : null;
        }
        $managerActivity = $insights->recentActivityForManager(5);
        $managementOptions = $container->get(ManagementRepository::class);
        $managerCategories = $managementOptions->categories();
        $managerPriorities = $managementOptions->priorities();
        $managerTechnicians = $managementOptions->technicians();
    }
    require dirname(__DIR__) . '/src/Presentation/Views/dashboard.php';
    exit;
}

if ($path === '/intern/tasks' || preg_match('~^/intern/tasks/([0-9]+)(?:/(submit))?$~D', $path, $internMatch)) {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if (!$canAccess->execute($user, 'task.view_own')) {
        http_response_code(403);
        require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
        exit;
    }
    if ($path === '/intern/tasks') {
        if ($method !== 'GET') { http_response_code(405); header('Allow: GET'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
        $tasks = $container->get(ListInternTasks::class)->execute($user->id);
        require dirname(__DIR__) . '/src/Presentation/Views/intern-task-list.php';
        exit;
    }
    $taskId = (int) $internMatch[1];
    $submitting = ($internMatch[2] ?? null) === 'submit';
    if (($submitting && $method !== 'POST') || (!$submitting && $method !== 'GET')) {
        http_response_code(405); header('Allow: ' . ($submitting ? 'POST' : 'GET'));
        require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit;
    }
    $formErrors = [];
    $workNote = is_string($_POST['work_note'] ?? null) ? $_POST['work_note'] : '';
    if ($submitting) {
        if (!$canAccess->execute($user, 'task.record_work')) { http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit; }
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); $formErrors['form'] = 'El formulario venció. Recarga la página.'; }
        else {
            try {
                if ($container->get(SubmitTaskWork::class)->execute($taskId, $user->id, $workNote)) {
                    header('Location: /intern/tasks/' . $taskId . '?saved=1', true, 303); exit;
                }
                http_response_code(409); $formErrors['form'] = 'La tarea ya no permite registrar trabajo. Revisa su estado.';
            } catch (InvalidRequest $exception) { http_response_code(422); $formErrors = $exception->errors; }
        }
    }
    $detail = $container->get(GetInternTask::class)->execute($taskId, $user->id);
    if ($detail === null) { http_response_code(404); require dirname(__DIR__) . '/src/Presentation/Views/not-found.php'; exit; }
    require dirname(__DIR__) . '/src/Presentation/Views/intern-task-detail.php';
    exit;
}

if ($path === '/intern/activity') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if (!$canAccess->execute($user, 'task.view_own')) { http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit; }
    if ($method !== 'GET') { http_response_code(405); header('Allow: GET'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $internActivity = $container->get(TaskRepository::class)->activityForIntern($user->id, 100);
    $notifications = $container->get(PdoNotificationRepository::class);
    $notificationUnread = $notifications->unreadCount($user->id);
    $notificationRecent = $notifications->listFor($user->id, 5);
    $csrfToken = $session->csrfToken();
    $e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    require dirname(__DIR__) . '/src/Presentation/Views/intern-activity.php';
    exit;
}

if (preg_match('~^/intern/attachments/([0-9]+)$~D', $path, $internAttachmentMatch)) {
    if ($user === null || $method !== 'GET' || !$canAccess->execute($user, 'task.view_own')) { http_response_code(404); exit; }
    $attachment = $container->get(TaskRepository::class)->attachmentForIntern((int) $internAttachmentMatch[1], $user->id);
    if ($attachment === null) { http_response_code(404); exit; }
    $filePath = $container->get(PrivateFileStore::class)->path($attachment['storage_key']);
    if (!is_file($filePath)) { http_response_code(404); exit; }
    header('Content-Type: ' . $attachment['mime_type']);
    header('Content-Disposition: attachment; filename="evidencia"; filename*=UTF-8\'\'' . rawurlencode($attachment['original_name']));
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($filePath));
    readfile($filePath); exit;
}

if ($path === '/csi/intern-supervision') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if ($user->roleCode !== 'csi_manager' || !$canAccess->execute($user, 'user.manage_roles')) { http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit; }
    if (!in_array($method, ['GET', 'POST'], true)) { http_response_code(405); header('Allow: GET, POST'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $taskRepository = $container->get(TaskRepository::class);
    $formErrors = [];
    if ($method === 'POST') {
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); $formErrors[] = 'El formulario venció. Recarga la página.'; }
        else {
            $technicianId = filter_var($_POST['technician'] ?? null, FILTER_VALIDATE_INT);
            $internId = filter_var($_POST['intern'] ?? null, FILTER_VALIDATE_INT);
            $grant = ($_POST['operation'] ?? null) === 'grant';
            $revoke = ($_POST['operation'] ?? null) === 'revoke';
            if (!$technicianId || !$internId || (!$grant && !$revoke)) { http_response_code(422); $formErrors[] = 'Selecciona un locador, un practicante y una acción válida.'; }
            elseif (!$taskRepository->changeSupervision($user->id, $technicianId, $internId, $grant)) { http_response_code(409); $formErrors[] = 'No se pudo actualizar la supervisión. Revisa si existen tareas pendientes bajo esa relación.'; }
            else {
                $container->get(\App\Domain\Authentication\UserAdministrationRepository::class)->recordAdminAudit(
                    $user->id, $technicianId, $grant ? 'supervision_granted' : 'supervision_revoked', 'success', ['intern_id' => $internId]
                );
                header('Location: /csi/intern-supervision?saved=1', true, 303); exit;
            }
        }
    }
    $supervision = $taskRepository->supervision();
    $technicians = $taskRepository->technicians();
    $interns = $taskRepository->interns();
    require dirname(__DIR__) . '/src/Presentation/Views/csi-intern-supervision.php'; exit;
}

if ($path === '/technician/activity') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if (!$canAccess->execute($user, 'request.view_assigned')) { http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit; }
    if ($method !== 'GET') { http_response_code(405); header('Allow: GET'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $activitySearch = is_string($_GET['search'] ?? null) ? mb_substr(trim($_GET['search']), 0, 100) : '';
    $activityType = is_string($_GET['type'] ?? null) ? trim($_GET['type']) : '';
    $activityPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
    $activityResult = $container->get(AssignedRequestRepository::class)->personalActivityPaginated(
        $user->id,
        ['search' => $activitySearch, 'type' => $activityType],
        $activityPage,
        20
    );
    $activity = $activityResult['items'];
    require dirname(__DIR__) . '/src/Presentation/Views/technician-activity.php'; exit;
}

if (in_array($path, ['/technician/reports', '/technician/reports.csv', '/technician/reports.pdf'], true)) {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if ($user->roleCode !== 'technician' || !$canAccess->execute($user, 'report.personal')) {
        http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit;
    }
    if ($method !== 'GET') { http_response_code(405); header('Allow: GET'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $repo = $container->get(AssignedRequestRepository::class);
    $filterErrors = [];
    $rawFilters = [];
    foreach (['from', 'to', 'category', 'area', 'status'] as $filterKey) {
        $value = $_GET[$filterKey] ?? '';
        if (!is_string($value)) {
            $filterErrors[] = 'Revisa los filtros indicados.';
            $value = '';
        }
        $rawFilters[$filterKey] = $value;
    }
    foreach (['from', 'to'] as $dateKey) {
        if ($rawFilters[$dateKey] !== '' && (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/D', $rawFilters[$dateKey]) || !checkdate((int) substr($rawFilters[$dateKey], 5, 2), (int) substr($rawFilters[$dateKey], 8, 2), (int) substr($rawFilters[$dateKey], 0, 4)))) { $filterErrors[] = 'Revisa el período indicado.'; }
    }
    if ($rawFilters['from'] !== '' && $rawFilters['to'] !== '' && preg_match('/^\\d{4}-\\d{2}-\\d{2}$/D', $rawFilters['from']) && preg_match('/^\\d{4}-\\d{2}-\\d{2}$/D', $rawFilters['to']) && $rawFilters['from'] > $rawFilters['to']) { $filterErrors[] = 'La fecha inicial no puede ser posterior a la fecha final.'; }
    foreach (['category', 'area'] as $numericFilter) {
        if ($rawFilters[$numericFilter] !== '' && (!ctype_digit($rawFilters[$numericFilter]) || (int) $rawFilters[$numericFilter] < 1)) { $filterErrors[] = 'Selecciona una oficina o categoría válida.'; }
    }
    if ($rawFilters['status'] !== '' && !in_array($rawFilters['status'], ['pending', 'in_progress', 'waiting', 'resolved', 'closed', 'cancelled'], true)) { $filterErrors[] = 'Selecciona un estado válido.'; }
    $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
    $report = $repo->personalReport($user->id, $rawFilters, $page);
    $filterOptions = $container->get(InsightsRepository::class)->filterOptions();
    $personalActionLabels = require dirname(__DIR__) . '/src/Presentation/Views/partials/history-action-labels.php';
    if ($filterErrors !== [] && $path === '/technician/reports') { http_response_code(422); }
    if ($filterErrors === [] && $path !== '/technician/reports') {
        $allRows = [];
        for ($n = 1; $n <= $report['pages']; $n++) { $allRows = [...$allRows, ...$repo->personalReport($user->id, $rawFilters, $n)['items']]; }
        if ($path === '/technician/reports.csv') {
            header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="informe-personal-locador.csv"'); header('X-Content-Type-Options: nosniff');
            $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF"); fputcsv($out, ['Fecha efectiva de actividad', 'Código', 'Solicitud', 'Oficina', 'Categoría', 'Estado al registrar', 'Acción'], ';');
            $safe = static fn (string $v): string => preg_match('/^[\\s]*[=+\\-@]/u', $v) === 1 ? "'" . $v : $v;
            foreach ($allRows as $row) { fputcsv($out, array_map($safe, [$row['event_at'], $row['public_code'], $row['title'], $row['area_name'] ?? '', $row['category_name'] ?? '', $row['status_name'], $personalActionLabels[$row['action']] ?? 'Movimiento registrado']), ';'); }
            fclose($out); exit;
        }
        $labels = $personalActionLabels;
        $pdfRows = array_map(static fn (array $row): array => ['public_code' => $row['public_code'], 'created_at' => $row['event_at'], 'status_name' => $labels[$row['action']] ?? $row['action'], 'requester_name' => $row['area_name'] ?? '', 'title' => $row['title']], $allRows);
        $pdf = $container->get(PdfReport::class)->render($pdfRows, count($pdfRows), [], (string) ($rawFilters['from'] ?: '—'), (string) ($rawFilters['to'] ?: '—'), 'Informe personal de actividad', 'Oficina / asunto', 'Actividad');
        header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename="informe-personal-locador.pdf"'); header('Content-Length: ' . strlen($pdf)); header('X-Content-Type-Options: nosniff'); echo $pdf; exit;
    }
    $techActive = 'reports'; $techTitle = 'Mis informes';
    require dirname(__DIR__) . '/src/Presentation/Views/technician-reports.php'; exit;
}

if ($path === '/technician/validations') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    $taskRepo = $container->get(TaskRepository::class);
    $canValidate = $canAccess->execute($user, 'request.view_assigned')
        && ($canAccess->execute($user, 'request.delegate') || $taskRepo->internsForSupervisor($user->id) !== [] || $taskRepo->pendingValidationFor($user->id) !== []);
    if (!$canValidate) { http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit; }
    if ($method !== 'GET') { http_response_code(405); header('Allow: GET'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $validations = $taskRepo->pendingValidationFor($user->id);
    require dirname(__DIR__) . '/src/Presentation/Views/technician-validations.php'; exit;
}

if (preg_match('~^/technician/tasks/([0-9]+)/(approve|cancel|return)$~D', $path, $approveMatch)) {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    $taskRepo = $container->get(TaskRepository::class);
    $canValidate = $canAccess->execute($user, 'request.view_assigned')
        && ($canAccess->execute($user, 'request.delegate') || $taskRepo->internsForSupervisor($user->id) !== [] || $taskRepo->pendingValidationFor($user->id) !== []);
    if (!$canValidate || $method !== 'POST') {
        http_response_code($method === 'POST' ? 403 : 405);
        require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit;
    }
    if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $taskUpdated = match ($approveMatch[2]) {
        'approve' => $container->get(ApproveTaskWork::class)->execute((int) $approveMatch[1], $user->id, $user->roleCode === 'csi_manager'),
        'cancel' => $container->get(CancelTaskWork::class)->execute((int) $approveMatch[1], $user->id, $user->roleCode === 'csi_manager'),
        'return' => is_string($_POST['reason'] ?? null) && mb_strlen(trim($_POST['reason'])) >= 5 && mb_strlen(trim($_POST['reason'])) <= 2000
            && $container->get(TaskRepository::class)->returnForCorrection((int) $approveMatch[1], $user->id, $user->roleCode === 'csi_manager', trim($_POST['reason'])),
    };
    if (!$taskUpdated) {
        http_response_code(409); $error = 'La tarea no puede modificarse o ya no corresponde a tu atención.';
        require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit;
    }
    $managerReturnTo = is_string($_POST['return_to'] ?? null) ? $_POST['return_to'] : '';
    $safeManagerReturn = $user->roleCode === 'csi_manager' && preg_match('~^/csi/requests/[A-Za-z0-9-]+\?panel=tasks$~D', $managerReturnTo) === 1 ? $managerReturnTo . '&task_updated=1' : '/csi/requests?task_updated=1';
    header('Location: ' . ($user->roleCode === 'csi_manager' ? $safeManagerReturn : '/technician/validations?task_updated=1'), true, 303); exit;
}

if ($path === '/technician/users/new') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if (!$canAccess->execute($user, 'user.create_worker')) {
        http_response_code(403);
        $error = 'Tu cuenta no tiene permiso para crear cuentas de trabajadores.';
        require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
        exit;
    }
    if (!in_array($method, ['GET', 'POST'], true)) { http_response_code(405); header('Allow: GET, POST'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $areas = $container->get(RequestRepository::class)->activeAreas();
    $form = ['full_name' => '', 'email' => '', 'area' => ''];
    $formErrors = [];
    if ($method === 'POST') {
        foreach ($form as $field => $_) { $form[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : ''; }
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            $formErrors['form'] = 'El formulario venció. Recarga la página.';
        } else {
            $areaId = filter_var($form['area'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
            if ($areaId !== null && !in_array($areaId, array_column($areas, 'id'), true)) {
                http_response_code(422);
                $formErrors['area'] = 'Selecciona una oficina válida.';
            } else {
                try {
                    // Alta delegada estrictamente limitada a worker activo desde servidor
                    $container->get(CreateUser::class)->execute(
                        $form['full_name'], $form['email'], 'worker', '1',
                        is_string($_POST['password'] ?? null) ? $_POST['password'] : '',
                        is_string($_POST['confirmation'] ?? null) ? $_POST['confirmation'] : '',
                        $areaId,
                        $user->id
                    );
                    header('Location: /technician/users/new?created=1', true, 303);
                    exit;
                } catch (InvalidRequest $exception) {
                    http_response_code(422);
                    $formErrors = $exception->errors;
                }
            }
        }
    }
    require dirname(__DIR__) . '/src/Presentation/Views/technician-user-create.php';
    exit;
}

if ($path === '/csi/team/transfer') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if ($user->roleCode !== 'csi_manager' || !$canAccess->execute($user, 'request.assign')) {
        http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit;
    }
    if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $code = is_string($_POST['code'] ?? null) ? trim($_POST['code']) : '';
    $toTech = filter_var($_POST['technician'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    $reason = is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
    $taskPolicies = is_array($_POST['task_policies'] ?? null) ? $_POST['task_policies'] : [];
    if (!preg_match('/^(?:SOL|CSI)-[0-9]{4}-[0-9]+$/D', $code) || $toTech < 1 || mb_strlen($reason) < 5) {
        http_response_code(422);
        $error = 'Selecciona una solicitud, un destinatario válido y un motivo de al menos 5 caracteres.';
        require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit;
    }
    $res = $container->get(ManagementRepository::class)->transferRequest($code, $toTech, $user->id, $reason, $taskPolicies);
    if ($res !== 'transferred') {
        http_response_code($res === 'not_found' ? 404 : 409);
        $error = match ($res) {
            'needs_task_policy' => 'La solicitud tiene tareas abiertas. Elige una decisión explícita por tarea.',
            'invalid_supervisor' => 'El destinatario o supervisor no cuenta con relación de supervisión vigente para las tareas abiertas.',
            default => 'No se pudo transferir la solicitud.',
        };
        require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit;
    }
    header('Location: /dashboard?section=team&saved=transfer', true, 303);
    exit;
}

if ($path === '/csi/team/transfer-batch') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if ($user->roleCode !== 'csi_manager' || !$canAccess->execute($user, 'request.assign')) {
        http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit;
    }
    if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $codes = is_array($_POST['codes'] ?? null) ? array_values(array_filter($_POST['codes'], 'is_string')) : [];
    $toTech = filter_var($_POST['technician'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    $reason = is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
    $policies = is_array($_POST['task_policies'] ?? null) ? $_POST['task_policies'] : [];
    $result = $container->get(ManagementRepository::class)->transferRequests($codes, $toTech, $user->id, $reason, $policies);
    if ($result !== 'transferred') {
        http_response_code(409);
        $error = match ($result) {
            'invalid_task_policy' => 'Revisa que cada tarea abierta tenga una decisión explícita y un supervisor autorizado.',
            'invalid_target' => 'El responsable elegido ya no está disponible. Actualiza la lista e inténtalo nuevamente.',
            'same_target' => 'La selección contiene solicitudes que ya están asignadas al destinatario.',
            default => 'No se pudo completar la transferencia. Ninguna solicitud del lote fue modificada.',
        };
        require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit;
    }
    header('Location: /dashboard?section=team&tab=workload&saved=transfer', true, 303); exit;
}

if ($path === '/csi/catalog/areas' || $path === '/csi/catalog/categories') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if ($user->roleCode !== 'csi_manager' || !$canAccess->execute($user, 'catalog.manage')) {
        http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit;
    }
    if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $mgmt = $container->get(ManagementRepository::class);
    $isArea = $path === '/csi/catalog/areas';
    $op = is_string($_POST['operation'] ?? null) ? $_POST['operation'] : 'create';
    if ($op === 'toggle') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $active = ($_POST['active'] ?? '') === '1';
        $ok = $id > 0 && ($isArea ? $mgmt->setAreaActive($id, $active) : $mgmt->setCategoryActive($id, $active));
        if (!$ok) { http_response_code(404); require dirname(__DIR__) . '/src/Presentation/Views/not-found.php'; exit; }
        $container->get(\App\Domain\Authentication\UserAdministrationRepository::class)->recordAdminAudit(
            $user->id, null, $isArea ? 'catalog_area_toggled' : 'catalog_category_toggled', 'success', ['id' => $id, 'active' => $active]
        );
    } elseif ($op === 'update') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        if ($id < 1 || mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            http_response_code(422); $error = 'Ingresa un nombre válido (3 a 120 caracteres).';
            require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit;
        }
        $ok = $isArea ? $mgmt->updateArea($id, $name) : $mgmt->updateCategory($id, $name);
        if (!$ok) {
            http_response_code(409); $error = 'No se pudo actualizar el registro o el nombre ya existe.';
            require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit;
        }
        $container->get(\App\Domain\Authentication\UserAdministrationRepository::class)->recordAdminAudit(
            $user->id, null, $isArea ? 'catalog_area_updated' : 'catalog_category_updated', 'success', ['id' => $id, 'name' => $name]
        );
    } else {
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            http_response_code(422); $error = 'Ingresa un nombre válido (3 a 120 caracteres).';
            require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit;
        }
        $ok = $isArea ? $mgmt->createArea($name) : $mgmt->createCategory($name);
        if (!$ok) {
            http_response_code(409); $error = 'Ya existe un registro con ese nombre.';
            require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit;
        }
        $container->get(\App\Domain\Authentication\UserAdministrationRepository::class)->recordAdminAudit(
            $user->id, null, $isArea ? 'catalog_area_created' : 'catalog_category_created', 'success', ['name' => $name]
        );
    }
    header('Location: /csi/users?tab=catalog&saved=catalog', true, 303);
    exit;
}

if ($path === '/csi/users/new') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if ($user->roleCode !== 'csi_manager' || !$canAccess->execute($user, 'user.manage_roles')) { http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit; }
    if (!in_array($method, ['GET', 'POST'], true)) { http_response_code(405); header('Allow: GET, POST'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $newUserForm = ['full_name' => '', 'email' => '', 'role' => '', 'active' => '1'];
    $formErrors = [];
    if ($method === 'POST') {
        foreach ($newUserForm as $field => $_) { $newUserForm[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : ''; }
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); $formErrors['form'] = 'El formulario venció. Recarga la página.'; }
        else {
            try {
                $areaId = filter_var($_POST['area'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
                $container->get(CreateUser::class)->execute(
                    $newUserForm['full_name'], $newUserForm['email'], $newUserForm['role'], $newUserForm['active'],
                    is_string($_POST['password'] ?? null) ? $_POST['password'] : '',
                    is_string($_POST['confirmation'] ?? null) ? $_POST['confirmation'] : '',
                    $areaId,
                    $user->id
                );
                header('Location: /csi/users?created=1', true, 303); exit;
            } catch (InvalidRequest $exception) { http_response_code(422); $formErrors = $exception->errors; }
        }
    }
    require dirname(__DIR__) . '/src/Presentation/Views/csi-user-create.php';
    exit;
}

if ($path === '/csi/users' || preg_match('~^/csi/users/([0-9]+)(?:/(permissions|reset-password))?$~D', $path, $userManagementMatch)) {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if ($user->roleCode !== 'csi_manager' || !$canAccess->execute($user, 'user.manage_roles')) {
        http_response_code(403);
        require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
        exit;
    }
    $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
    $editing = $path !== '/csi/users';
    $permissionAction = ($userManagementMatch[2] ?? null) === 'permissions';
    $resetAction = ($userManagementMatch[2] ?? null) === 'reset-password';
    if ((!$editing && $method !== 'GET') || ($editing && $method !== 'POST')) {
        http_response_code(405);
        header('Allow: ' . ($editing ? 'POST' : 'GET'));
        require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php';
        exit;
    }
    $formErrors = [];
    if ($editing) {
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            $formErrors['form'] = 'El formulario venció. Recarga la página e inténtalo de nuevo.';
        } elseif ($resetAction) {
            $targetId = (int) $userManagementMatch[1];
            $tempPassword = is_string($_POST['temp_password'] ?? null) ? $_POST['temp_password'] : '';
            if ($targetId === $user->id) {
                http_response_code(422);
                $formErrors['user'] = 'Usa Perfil / Cambiar contraseña para tu propia cuenta.';
            } elseif (strlen($tempPassword) < 12 || strlen($tempPassword) > 128) {
                http_response_code(422);
                $formErrors['password'] = 'La contraseña temporal debe tener entre 12 y 128 caracteres.';
            } else {
                $res = $container->get(\App\Domain\Authentication\UserAdministrationRepository::class)->resetPassword($user->id, $targetId, password_hash($tempPassword, PASSWORD_ARGON2ID));
                if ($res === 'reset') {
                    header('Location: /csi/users?page=' . $page . '&saved=reset', true, 303); exit;
                }
                http_response_code(404);
                require dirname(__DIR__) . '/src/Presentation/Views/not-found.php';
                exit;
            }
        } else {
            try {
                $areaId = filter_var($_POST['area'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
                $updated = $permissionAction
                    ? $container->get(ChangeUserPermission::class)->execute(
                        $user->id, (int) $userManagementMatch[1],
                        is_string($_POST['permission'] ?? null) ? $_POST['permission'] : '',
                        is_string($_POST['enabled'] ?? null) ? $_POST['enabled'] : ''
                    )
                    : $container->get(ChangeUserAccess::class)->execute(
                        $user->id, (int) $userManagementMatch[1],
                        is_string($_POST['role'] ?? null) ? $_POST['role'] : '',
                        is_string($_POST['active'] ?? null) ? $_POST['active'] : '',
                        $areaId
                    );
                if ($updated) { header('Location: /csi/users?page=' . $page . '&saved=1', true, 303); exit; }
                http_response_code(404);
                require dirname(__DIR__) . '/src/Presentation/Views/not-found.php';
                exit;
            } catch (InvalidRequest $exception) {
                http_response_code(422);
                $formErrors = $exception->errors;
            }
        }
    }
    $userSearch = is_string($_GET['search'] ?? null) ? mb_substr(trim($_GET['search']), 0, 100) : '';
    $userRole = is_string($_GET['role'] ?? null) && in_array($_GET['role'], ['worker', 'technician', 'csi_manager', 'intern'], true) ? $_GET['role'] : '';
    $userStatus = is_string($_GET['status'] ?? null) && in_array($_GET['status'], ['active', 'inactive'], true) ? $_GET['status'] : '';
    $officeOptions = $container->get(InsightsRepository::class)->filterOptions()['areas'];
    $requestedOffice = filter_var($_GET['office'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    $userOffice = in_array($requestedOffice, array_column($officeOptions, 'id'), true) ? $requestedOffice : 0;
    $listing = $container->get(ListUsers::class)->execute($page, $userSearch, $userRole, $userStatus, $userOffice);
    $permissionRepository = $container->get(UserPermissionRepository::class);
    $grantsByUser = [];
    $permissionHistoryByUser = [];
    foreach ($listing['items'] as $account) {
        if ($account['role_code'] === 'technician') {
            $grantsByUser[$account['id']] = $permissionRepository->grantsFor($account['id']);
            $permissionHistoryByUser[$account['id']] = $permissionRepository->historyFor($account['id']);
        }
    }
    $adminTab = in_array($_GET['tab'] ?? null, ['users', 'roles', 'catalog', 'audit'], true) ? $_GET['tab'] : 'users';
    $managementCatalogs = $container->get(ManagementRepository::class);
    $catalogAreas = $managementCatalogs->allAreas();
    $catalogCategories = $managementCatalogs->allCategories();
    $adminAudit = $container->get(\App\Domain\Authentication\UserAdministrationRepository::class)->adminAuditLog(50);
    $notifications = $container->get(PdoNotificationRepository::class);
    $notificationUnread = $notifications->unreadCount($user->id);
    $notificationRecent = $notifications->listFor($user->id, 5);
    require dirname(__DIR__) . '/src/Presentation/Views/csi-users.php';
    exit;
}

if ($path === '/technician/requests/new') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if (!$canAccess->execute($user, 'request.register_for_other')) {
        http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit;
    }
    if (!in_array($method, ['GET', 'POST'], true)) {
        http_response_code(405); header('Allow: GET, POST'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit;
    }
    $requestRepository = $container->get(RequestRepository::class);
    $workers = $requestRepository->activeWorkers();
    $areas = $requestRepository->activeAreas();
    $form = ['requester' => '', 'area' => '', 'title' => '', 'description' => '', 'channel' => '', 'asset' => '', 'assign_to_self' => ''];
    $formErrors = [];
    if ($method === 'POST') {
        foreach ($form as $key => $_) { $form[$key] = is_string($_POST[$key] ?? null) ? $_POST[$key] : ''; }
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); $formErrors['form'] = 'El formulario venció. Recarga la página.'; }
        elseif ($form['assign_to_self'] === '1' && !$canAccess->execute($user, 'request.self_assign_registered')) { http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit; }
        else {
            try {
                $code = $container->get(\App\Application\Support\CreateRequestForOther::class)->execute(
                    $user->id, (int) $form['requester'], (int) $form['area'], $form['title'], $form['description'], $form['channel'], $form['asset'], [
                        'assign_to_actor' => $form['assign_to_self'] === '1',
                        'can_self_assign_registered' => $canAccess->execute($user, 'request.self_assign_registered'),
                    ]
                );
                header('Location: /dashboard?registered=' . rawurlencode($code), true, 303); exit;
            } catch (InvalidRequest $exception) { http_response_code(422); $formErrors = $exception->errors; }
            catch (InvalidArgumentException) { http_response_code(409); $formErrors['form'] = 'No se pudo registrar la solicitud con los datos actuales. Actualiza la página y vuelve a intentarlo.'; }
        }
    }
    require dirname(__DIR__) . '/src/Presentation/Views/technician-request-new.php';
    exit;
}

if ($path === '/technician/requests' || preg_match('~^/technician/requests/((?:SOL|CSI)-[0-9]{4}-[0-9]+)(?:/(progress|delegate|action|asset|record-participation))?$~D', $path, $technicalMatch)) {
    if ($user === null) {
        header('Location: /#acceso', true, 303);
        exit;
    }
    if (!$canAccess->execute($user, 'request.view_assigned')) {
        http_response_code(403);
        require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
        exit;
    }
    if ($path === '/technician/requests') {
        if ($method !== 'GET') {
            http_response_code(405);
            header('Allow: GET');
            require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php';
            exit;
        }
        $listing = $container->get(\App\Application\Support\GetTechnicianWorkspace::class)->execute($user->id, [
            'tab' => is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'all',
            'search' => is_string($_GET['search'] ?? null) ? $_GET['search'] : '',
            'sort' => is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'recent',
            'page' => $_GET['page'] ?? 1,
        ]);
        require dirname(__DIR__) . '/src/Presentation/Views/technician-request-list.php';
        exit;
    }
    $code = $technicalMatch[1];
    $updating = str_ends_with($path, '/progress');
    $delegating = str_ends_with($path, '/delegate');
    $actioning = str_ends_with($path, '/action');
    $recordingAsset = str_ends_with($path, '/asset');
    $recordingParticipation = str_ends_with($path, '/record-participation');
    if ((($updating || $delegating || $actioning || $recordingAsset || $recordingParticipation) && $method !== 'POST') || (!$updating && !$delegating && !$actioning && !$recordingAsset && !$recordingParticipation && $method !== 'GET')) {
        http_response_code(405);
        header('Allow: ' . (($updating || $delegating || $actioning || $recordingAsset || $recordingParticipation) ? 'POST' : 'GET'));
        require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php';
        exit;
    }
    if (($updating || $recordingAsset) && !$canAccess->execute($user, 'request.update_status')) {
        http_response_code(403);
        require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
        exit;
    }
    if (($delegating || $recordingParticipation) && !$canAccess->execute($user, 'request.delegate')) {
        http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit;
    }
    if ($recordingParticipation) {
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); $formErrors['participation'] = 'El formulario venció. Recarga la página.'; }
        else {
            try {
                $savedParticipation = $container->get(\App\Application\Support\RecordSupervisedParticipation::class)->execute(
                    $code, $user->id, (int) (filter_var($_POST['intern'] ?? null, FILTER_VALIDATE_INT) ?: 0),
                    is_string($_POST['participation'] ?? null) ? $_POST['participation'] : '', false
                );
                if ($savedParticipation) { header('Location: /technician/requests/' . rawurlencode($code) . '?participation=recorded#tareas-colaboracion', true, 303); exit; }
                http_response_code(409); $formErrors['participation'] = 'No se pudo registrar. Revisa la asignación, supervisión, estado del caso y si ya existe una participación verificada.';
            } catch (InvalidRequest $exception) { http_response_code(422); $formErrors = $exception->errors; }
        }
    }
    if ($actioning) {
        $operation = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $neededPermission = match ($operation) { 'cancel' => 'request.cancel', 'reopen' => 'request.reopen', 'close' => 'request.close', 'retroactive' => 'request.record_retroactive', default => 'request.update_status' };
        if (!$canAccess->execute($user, $neededPermission)) {
            http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit;
        }
    }
    $formErrors = [];
    $form = ['observation' => '', 'solution' => ''];
    if ($recordingAsset) {
        $assetCode = is_string($_POST['asset'] ?? null) ? trim($_POST['asset']) : '';
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); $formErrors['asset'] = 'El formulario venció. Recarga la página.'; }
        elseif ($assetCode === '' || mb_strlen($assetCode) > 80) { http_response_code(422); $formErrors['asset'] = 'Ingresa un código patrimonial de hasta 80 caracteres.'; }
        elseif ($container->get(AssignedRequestRepository::class)->recordAssetCode($code, $user->id, $assetCode)) { header('Location: /technician/requests/' . $code . '?saved=1#resumen', true, 303); exit; }
        else { http_response_code(409); $formErrors['asset'] = 'La solicitud cambió de estado o ya no está asignada a tu cuenta.'; }
    }
    if ($actioning) {
        $form = ['observation' => is_string($_POST['observation'] ?? null) ? $_POST['observation'] : '',
            'solution' => is_string($_POST['solution'] ?? null) ? $_POST['solution'] : ''];
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419); $formErrors['action'] = 'El formulario venció. Recarga la página.';
        } else {
            try {
                $saved = $container->get(\App\Application\Support\RecordTechnicianAction::class)->execute(
                    $user->id, $code, $operation, $form['observation'], $form['solution'],
                    is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '',
                    is_string($_POST['mode'] ?? null) ? $_POST['mode'] : '',
                    $operation === 'retroactive' && is_string($_POST['occurred_at'] ?? null) ? $_POST['occurred_at'] : null
                );
                if ($saved) { header('Location: /technician/requests/' . $code . '?saved=1', true, 303); exit; }
                http_response_code(409); $formErrors['action'] = 'La solicitud cambió de estado, fue reasignada o tiene tareas pendientes. Actualiza la página y revisa el expediente.';
            } catch (InvalidRequest $exception) { http_response_code(422); $formErrors = $exception->errors; }
        }
    }
    if ($delegating) {
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); $formErrors['delegate'] = 'El formulario venció. Recarga la página.'; }
        else {
            try {
                if ($container->get(DelegateTask::class)->execute($code, $user->id, (int) ($_POST['intern'] ?? 0), is_string($_POST['instructions'] ?? null) ? $_POST['instructions'] : '', $user->roleCode === 'csi_manager')) {
                    header('Location: /technician/requests/' . $code . '?delegated=1', true, 303); exit;
                }
                http_response_code(409); $formErrors['delegate'] = 'No se pudo delegar: verifica la asignación, el estado y las tareas pendientes.';
            } catch (InvalidRequest $exception) { http_response_code(422); $formErrors = $exception->errors; }
        }
    }
    if ($updating) {
        $form = [
            'observation' => is_string($_POST['observation'] ?? null) ? $_POST['observation'] : '',
            'solution' => is_string($_POST['solution'] ?? null) ? $_POST['solution'] : '',
        ];
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            $formErrors['form'] = 'El formulario venció. Recarga la página e inténtalo de nuevo.';
        } else {
            try {
                $updated = $container->get(UpdateAssignedRequest::class)->execute(
                    $user->id, $code,
                    is_string($_POST['status'] ?? null) ? $_POST['status'] : '',
                    $form['observation'], $form['solution'],
                    is_string($_POST['mode'] ?? null) ? $_POST['mode'] : ''
                );
                if ($updated) {
                    header('Location: /technician/requests/' . $code . '?saved=1', true, 303);
                    exit;
                }
                http_response_code(409);
                $formErrors['form'] = 'La solicitud cambió de estado o fue reasignada. Revisa la información actual.';
            } catch (InvalidRequest $exception) {
                http_response_code(422);
                $formErrors = $exception->errors;
            }
        }
    }
    $detail = $container->get(GetAssignedRequest::class)->execute($user->id, $code);
    if ($detail === null) {
        http_response_code(404);
        require dirname(__DIR__) . '/src/Presentation/Views/not-found.php';
        exit;
    }
    $history = $container->get(GetRequestHistory::class)->forTechnician($code, $user->id);
    $workerCommunications = $container->get(WorkerCommunicationRepository::class)->forTechnician($code, $user->id);
    $taskRepository = $container->get(TaskRepository::class);
    $caseTasks = $taskRepository->tasksForRequest($code);
    $interns = $user->can('request.delegate') ? ($user->roleCode === 'csi_manager' ? $taskRepository->interns() : $taskRepository->internsForSupervisor($user->id)) : [];
    require dirname(__DIR__) . '/src/Presentation/Views/technician-request-detail.php';
    exit;
}

if (in_array($path, ['/csi/requests.csv', '/csi/requests.pdf'], true)) {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if (!$canAccess->execute($user, 'report.view')) { http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit; }
    if ($method !== 'GET') { http_response_code(405); header('Allow: GET'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $rawQueueFilters = $_GET;
    $requestedView = is_string($rawQueueFilters['view'] ?? null) ? $rawQueueFilters['view'] : '';
    if ($requestedView !== '' && !in_array($requestedView, ['all', 'active', 'cancelled'], true)) { http_response_code(422); header('Content-Type: text/plain; charset=UTF-8'); echo 'Selecciona una vista de solicitudes válida.'; exit; }
    $queuePeriod = is_string($rawQueueFilters['period'] ?? null) ? $rawQueueFilters['period'] : '';
    unset($rawQueueFilters['page'], $rawQueueFilters['per_page'], $rawQueueFilters['period'], $rawQueueFilters['view']);
    if ($queuePeriod === 'all') { unset($rawQueueFilters['from'], $rawQueueFilters['to']); }
    if (in_array($queuePeriod, ['today', '7days', 'month'], true)) {
        $queueToday = new DateTimeImmutable('today', new DateTimeZone('America/Lima'));
        $rawQueueFilters['from'] = match ($queuePeriod) { 'today' => $queueToday->format('Y-m-d'), '7days' => $queueToday->modify('-6 days')->format('Y-m-d'), default => $queueToday->format('Y-m-01') };
        $rawQueueFilters['to'] = $queueToday->format('Y-m-d');
    }
    if ($requestedView === 'all') { unset($rawQueueFilters['open']); }
    if ($requestedView === 'active') { $rawQueueFilters['open'] = '1'; }
    if ($requestedView === 'cancelled') {
        $options = $container->get(InsightsRepository::class)->filterOptions();
        $rawQueueFilters['status'] = (string) (array_column($options['statuses'], 'id', 'code')['cancelled'] ?? '');
        unset($rawQueueFilters['open']);
    }
    if ($requestedView === '' && !array_key_exists('open', $rawQueueFilters) && !array_key_exists('status', $rawQueueFilters)) { $rawQueueFilters['open'] = '1'; }
    $reports = $container->get(ReportRequests::class);
    try { $export = $reports->queueExport($rawQueueFilters); }
    catch (InvalidRequest $exception) { http_response_code(422); header('Content-Type: text/plain; charset=UTF-8'); echo implode(' ', $exception->errors); exit; }
    if ($path === '/csi/requests.csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="solicitudes-filtradas-csi.csv"');
        header('X-Content-Type-Options: nosniff');
        $output = fopen('php://output', 'w'); fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Código', 'Fecha de registro', 'Fecha efectiva', 'Fecha efectiva utilizada', 'Asunto', 'Solicitante', 'Oficina actual', 'Categoría actual', 'Prioridad actual', 'Estado actual', 'Responsable actual', 'Tipo', 'Canal', 'Modalidad', 'Código patrimonial'], ';');
        $safe = static fn (string $value): string => preg_match('/^[\s]*[=+\-@]/u', $value) === 1 ? "'" . $value : $value;
        foreach ($export['rows'] as $row) {
            fputcsv($output, array_map($safe, [$row['public_code'], $row['created_at'], $row['effective_at'] ?? '', $row['effective_at'] ?? $row['created_at'], $row['title'], $row['requester_name'], $row['area_name'], $row['category_name'] ?? '', $row['priority_name'] ?? '', $row['status_name'], $row['technician_name'] ?? 'Sin asignar', $row['request_type'] ?? '', $row['origin_channel'] ?? '', $row['service_mode'] ?? '', $row['asset_code'] ?? '']), ';');
        }
        fclose($output); exit;
    }
    $from = $export['filters']['from'] ?? 'Todo el tiempo'; $to = $export['filters']['to'] ?? 'Todo el tiempo';
    $pdf = $container->get(PdfReport::class)->render($export['rows'], $export['total'], $export['statuses'], (string) $from, (string) $to, 'Solicitudes filtradas de la bandeja', 'Solicitante / Asunto', 'Estado actual', [
        'Fecha utilizada para el período: fecha de registro.',
        'Todos los resultados coincidentes se incluyen sin paginación.',
        'Las áreas, categorías, prioridades, estados y responsables describen valores actuales.',
    ]);
    header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename="solicitudes-filtradas-csi.pdf"'); header('Content-Length: ' . strlen($pdf)); header('X-Content-Type-Options: nosniff'); echo $pdf; exit;
}

if (in_array($path, ['/csi/reports', '/csi/reports.csv', '/csi/reports.pdf', '/csi/reports/activity.csv'], true)) {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if (!$canAccess->execute($user, 'report.view')) {
        http_response_code(403);
        require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
        exit;
    }
    if ($method !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php';
        exit;
    }
    $reports = $container->get(ReportRequests::class);
    $filterErrors = [];
    try {
        $summary = $reports->summary($_GET);
    } catch (InvalidRequest $exception) {
        http_response_code(422);
        $filterErrors = $exception->errors;
        $summary = ['filters' => [], 'total' => 0, 'statuses' => []];
    }
    if ($filterErrors !== []) {
        if ($path !== '/csi/reports') { header('Content-Type: text/plain; charset=UTF-8'); echo implode(' ', $filterErrors); exit; }
    } elseif ($path === '/csi/reports/activity.csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="actividad-operativa-csi.csv"');
        header('X-Content-Type-Options: nosniff');
        $output = fopen('php://output', 'w'); fwrite($output, "\xEF\xBB\xBF");
        $unsupportedFilters = $summary['operational']['flow_scope']['unsupported_filters'] ?? [];
        $scopeNote = $unsupportedFilters === [] ? 'Filtros compatibles aplicados al historial.' : 'Filtros no aplicados al historial: ' . implode(', ', $unsupportedFilters) . '. Se aplican fecha y dimensiones con snapshot.';
        fputcsv($output, ['METADATOS', 'Periodo por fecha efectiva del acontecimiento', 'Alcance: ' . $scopeNote, '', '', '', '', 'Eventos con snapshots incompletos: ' . (string) ($summary['operational']['flow']['events_with_incomplete_snapshots'] ?? 0)], ';');
        fputcsv($output, ['Fecha efectiva del acontecimiento', 'Fecha de captura', 'Código de solicitud', 'Acontecimiento', 'Autor', 'Oficina según historial', 'Categoría según historial', 'Estado según historial'], ';');
        $labels = ['assigned' => 'Asignación', 'reassigned' => 'Reasignación', 'self_assigned' => 'Autoasignación', 'started' => 'Inicio de atención', 'quick_started' => 'Inicio de atención rápida', 'resolved' => 'Resolución', 'retrospective_resolved' => 'Resolución retrospectiva', 'wait' => 'Inicio de espera', 'resume' => 'Reanudación', 'reopen' => 'Reapertura', 'close' => 'Cierre', 'cancel' => 'Cancelación', 'task_approved' => 'Validación de tarea', 'retroactive' => 'Atención retrospectiva'];
        $safe = static fn (string $value): string => preg_match('/^[\s]*[=+\-@]/u', $value) === 1 ? "'" . $value : $value;
        foreach ($container->get(InsightsRepository::class)->exportActivity($summary['filters']) as $row) {
            fputcsv($output, array_map($safe, [$row['event_at'], $row['captured_at'], $row['public_code'], $labels[$row['action']] ?? $row['action'], $row['actor_name'], $row['area_name'] ?? '', $row['category_name'] ?? '', $row['status_code'] ?? 'Sin registro']), ';');
        }
        fclose($output); exit;
    } elseif ($path === '/csi/reports.csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="solicitudes-csi.csv"');
        header('X-Content-Type-Options: nosniff');
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Código', 'Fecha efectiva', 'Fecha de registro', 'Fecha efectiva utilizada', 'Asunto', 'Solicitante', 'Oficina actual', 'Categoría actual', 'Prioridad actual', 'Estado actual', 'Responsable actual', 'Tipo', 'Canal', 'Modalidad', 'Código patrimonial'], ';');
        $safe = static fn (string $value): string => preg_match('/^[\s]*[=+\-@]/u', $value) === 1 ? "'" . $value : $value;
        foreach ($reports->rows($summary['filters']) as $row) {
            fputcsv($output, array_map($safe, [$row['public_code'], $row['effective_at'] ?? '', $row['created_at'], $row['effective_at'] ?? $row['created_at'], $row['title'], $row['requester_name'], $row['area_name'], $row['category_name'] ?? '', $row['priority_name'] ?? '', $row['status_name'], $row['technician_name'] ?? 'Sin asignar', $row['request_type'] ?? '', $row['origin_channel'] ?? '', $row['service_mode'] ?? '', $row['asset_code'] ?? '']), ';');
        }        fclose($output);
        exit;
    } elseif ($path === '/csi/reports.pdf') {
        $op = $summary['operational'];
        $topNames = static fn (array $rows, string $valueKey): string => implode(', ', array_map(static fn (array $row): string => (string) ($row['name'] ?? '') . ' (' . (int) ($row[$valueKey] ?? 0) . ')', array_slice($rows, 0, 3)));
        $currentStatuses = implode(', ', array_map(static fn (array $row): string => $row['name'] . ': ' . $row['total'], $summary['statuses']));
        $recurringAssets = implode(', ', array_map(static fn (array $row): string => $row['asset_code'] . ' (' . $row['requests'] . ' solicitudes, ' . $row['reopen_events'] . ' reaperturas)', array_slice($op['by_asset'], 0, 3)));
        $waitingCases = implode(', ', array_map(static fn (array $row): string => $row['public_code'] . ' — ' . ($row['last_reason'] ?: 'motivo no estructurado'), array_slice($op['cohort']['waiting_cases'], 0, 3)));
        $filterParts = [];
        foreach ($summary['filters'] as $filterKey => $filterValue) {
            if ($filterValue === null || $filterValue === '' || $filterValue === false || $filterValue === 'effective') { continue; }
            $filterParts[] = $filterKey . '=' . (is_scalar($filterValue) ? (string) $filterValue : '[selecciÃ³n]');
        }
        $filterSummary = implode('; ', $filterParts);
        $pdf = $container->get(PdfReport::class)->render($reports->rows($summary['filters']), $summary['total'], $summary['statuses'], $summary['filters']['from'], $summary['filters']['to'], 'Informe operativo CSI', 'Solicitante / Asunto', 'Estado actual', [
            'Filtros aplicados: ' . ($filterSummary === '' ? 'ninguno adicional' : $filterSummary),
            'Solicitudes del período: ' . $summary['total'] . ' por fecha efectiva; ' . ($summary['registered_total'] ?? 0) . ' capturadas en el intervalo; ' . $op['cohort']['effective_date_fallback_count'] . ' fechas efectivas sustituidas.',
            'Estado actual del período: ' . $currentStatuses,
            'Resoluciones en el periodo: ' . $op['flow']['resolved_cases'] . ' solicitudes unicas en ' . $op['flow']['resolved_events'] . ' acontecimientos.',
            'Asignaciones: ' . $op['flow']['assignments_events'] . '; reaperturas: ' . $op['flow']['reopened_events'] . '; esperas: ' . $op['flow']['waiting_events'] . '; reanudaciones: ' . $op['flow']['resumed_events'] . '.',
            'Oficinas con mÃ¡s solicitudes: ' . $topNames($op['cohort']['by_area'], 'total'),
            'CategorÃ­as principales: ' . $topNames($op['cohort']['by_category'], 'total') . '; autores por acontecimientos: ' . $topNames($op['by_actor'], 'total_events'),
            'Responsables actuales: ' . $topNames($op['cohort']['by_responsible'], 'total') . '; solicitudes en espera: ' . ($waitingCases === '' ? 'ninguna' : $waitingCases) . '.',
            'Tareas por estado: ' . implode(', ', array_map(static fn (array $task): string => $task['state'] . ': ' . $task['total'], $op['task_states'])) . '; reincidencia por cÃ³digo patrimonial: ' . ($recurringAssets === '' ? 'sin coincidencias' : $recurringAssets) . '.',
            'Los estados y dimensiones actuales no reconstruyen por sÃ­ solos el historial; los snapshots incompletos afectan las dimensiones histÃ³ricas.',
            'Generado: ' . (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->format('Y-m-d H:i T'),
        ]);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="solicitudes-csi.pdf"');
        header('Content-Length: ' . strlen($pdf));
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
        exit;
    }
    $filterOptions = $container->get(InsightsRepository::class)->filterOptions();
    $notifications = $container->get(PdoNotificationRepository::class);
    $notificationUnread = $notifications->unreadCount($user->id);
    $notificationRecent = $notifications->listFor($user->id, 5);
    require dirname(__DIR__) . '/src/Presentation/Views/csi-report.php';
    exit;
}

if (preg_match('~^/technician/attachments/([0-9]+)$~D', $path, $technicalAttachmentMatch)) {
    if ($user === null || $method !== 'GET' || !$canAccess->execute($user, 'request.view_assigned')) {
        http_response_code(404);
        exit;
    }
    $attachment = $container->get(AssignedRequestRepository::class)->attachment((int) $technicalAttachmentMatch[1], $user->id);
    if ($attachment === null) {
        http_response_code(404);
        exit;
    }
    $filePath = $container->get(PrivateFileStore::class)->path($attachment['storage_key']);
    if (!is_file($filePath)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $attachment['mime_type']);
    header('Content-Disposition: attachment; filename="evidencia"; filename*=UTF-8\'\'' . rawurlencode($attachment['original_name']));
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($filePath));
    readfile($filePath);
    exit;
}

if ($path === '/csi/activity') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if ($user->roleCode !== 'csi_manager' || !$canAccess->execute($user, 'request.view_all')) {
        http_response_code(403);
        $error = 'Tu cuenta no tiene permiso para consultar este historial.';
        require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
        exit;
    }
    if ($method !== 'GET') { http_response_code(405); header('Allow: GET'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $insights = $container->get(InsightsRepository::class);
    $activityFilters = [
        'search' => is_string($_GET['search'] ?? null) ? mb_substr(trim($_GET['search']), 0, 100) : '',
        'action' => is_string($_GET['event'] ?? null)
            ? array_values(array_intersect(explode(',', trim($_GET['event'])), ['resolved', 'retrospective_resolved']))
            : [],
        'actor' => filter_var($_GET['actor'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0,
        'from' => is_string($_GET['from'] ?? null) ? trim($_GET['from']) : '',
        'to' => is_string($_GET['to'] ?? null) ? trim($_GET['to']) : '',
    ];
    $activityTotal = $insights->countActivityForManager($activityFilters);
    $activityPages = max(1, (int) ceil($activityTotal / 20));
    $activityPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
    $activityPage = min($activityPage, $activityPages);
    $managerActivity = $insights->recentActivityForManager(20, ($activityPage - 1) * 20, $activityFilters);
    $activityFullPage = true;
    require dirname(__DIR__) . '/src/Presentation/Views/manager-activity-page.php';
    exit;
}

if ($path === '/technician/available' || preg_match('~^/technician/available/((?:SOL|CSI)-[0-9]{4}-[0-9]+)/take$~D', $path, $availableMatch)) {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if (!$canAccess->execute($user, 'request.self_assign') || !$canAccess->execute($user, 'request.view_assigned')) {
        http_response_code(403);
        $error = 'Tu cuenta no tiene permiso para autoasignarse solicitudes.';
        require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
        exit;
    }
    $managementRepo = $container->get(ManagementRepository::class);
    $availableError = '';
    if (isset($availableMatch[1])) {
        if ($method !== 'POST') {
            http_response_code(405); header('Allow: POST');
            require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit;
        }
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            $availableError = 'El formulario venció. Recarga la página.';
        } elseif ($managementRepo->selfAssign($availableMatch[1], $user->id)) {
            header('Location: /technician/requests/' . rawurlencode($availableMatch[1]) . '?saved=1', true, 303);
            exit;
        } else {
            http_response_code(409);
            $availableError = 'La solicitud ya fue asignada a otro integrante o dejó de estar disponible.';
        }
    } elseif ($method !== 'GET') {
        http_response_code(405); header('Allow: GET');
        require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit;
    }
    $available = $managementRepo->listAvailableForSelfAssign(30);
    require dirname(__DIR__) . '/src/Presentation/Views/technician-available.php';
    exit;
}

if ($path === '/csi/team/availability') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $targetId = filter_var($_POST['user_id'] ?? $user->id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    $isSelf = $targetId === $user->id && in_array($user->roleCode, ['technician', 'csi_manager'], true);
    if (!$isSelf && !$canAccess->execute($user, 'request.assign') && !$canAccess->execute($user, 'user.manage_roles')) {
        http_response_code(403); require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit;
    }
    if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $available = ($_POST['available'] ?? '') === '1';
    $note = is_string($_POST['note'] ?? null) ? mb_substr(trim($_POST['note']), 0, 160) : '';
    if (!$container->get(ManagementRepository::class)->setAvailability($targetId, $available, $note === '' ? null : $note)) {
        http_response_code(409); require dirname(__DIR__) . '/src/Presentation/Views/not-found.php'; exit;
    }
    header('Location: ' . (($_POST['return_to'] ?? '') === 'available' ? '/technician/available?saved=availability' : '/dashboard?section=team&saved=availability'), true, 303);
    exit;
}

if ($path === '/csi/requests/retrospective') {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if (!$canAccess->execute($user, 'request.retrospective')) {
        http_response_code(403);
        $error = 'Tu cuenta no tiene permiso para registrar atenciones retrospectivas.';
        require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
        exit;
    }
    if (!in_array($method, ['GET', 'POST'], true)) { http_response_code(405); header('Allow: GET, POST'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
    $requestRepo = $container->get(RequestRepository::class);
    $managementRepo = $container->get(ManagementRepository::class);
    $workers = $requestRepo->activeWorkers();
    $areas = $requestRepo->activeAreas();
    $categories = $managementRepo->categories();
    $priorities = $managementRepo->priorities();
    $form = ['requester' => '', 'area' => '', 'channel' => '', 'mode' => '', 'effective_date' => '', 'asset' => '', 'title' => '', 'description' => '', 'solution' => '', 'type' => '', 'category' => '', 'priority' => ''];
    $formErrors = [];
    if ($method === 'POST') {
        foreach ($form as $field => $_) { $form[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : ''; }
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            $formErrors['form'] = 'El formulario venció. Recarga la página.';
        } else {
            try {
                $code = $container->get(\App\Application\Support\RegisterRetrospectiveRequest::class)->execute(
                    $user->id, (int) $form['requester'], (int) $form['area'],
                    $form['title'], $form['description'], $form['channel'], $form['asset'],
                    $form['solution'], $form['mode'], $form['effective_date'],
                    [
                        'type' => $form['type'],
                        'category_id' => $form['category'],
                        'priority_id' => $form['priority'],
                        'can_classify' => $canAccess->execute($user, 'request.classify'),
                        'valid_categories' => array_column($categories, 'id'),
                        'valid_priorities' => array_column($priorities, 'id'),
                        'confirm_duplicate' => ($_POST['confirm_duplicate'] ?? '') === '1',
                    ]
                );
                header('Location: /csi/requests/' . rawurlencode($code) . '?saved=retrospective', true, 303);
                exit;
            } catch (InvalidRequest $exception) {
                http_response_code(422);
                $formErrors = $exception->errors;
            }
        }
    }
    require dirname(__DIR__) . '/src/Presentation/Views/csi-request-retrospective.php';
    exit;
}

if ($path === '/csi/requests/new') {
    if ($user === null) {
        header('Location: /#acceso', true, 303);
        exit;
    }
    if (!$canAccess->execute($user, 'request.register_for_other')) {
        http_response_code(403);
        $error = 'Tu cuenta no tiene permiso para registrar solicitudes por terceros.';
        require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
        exit;
    }
    if (!in_array($method, ['GET', 'POST'], true)) {
        http_response_code(405);
        header('Allow: GET, POST');
        require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php';
        exit;
    }
    $requestRepo = $container->get(RequestRepository::class);
    $managementRepo = $container->get(ManagementRepository::class);
    $workers = $requestRepo->activeWorkers();
    $areas = $requestRepo->activeAreas();
    $categories = $managementRepo->categories();
    $priorities = $managementRepo->priorities();
    $technicians = $managementRepo->technicians();
    $form = ['requester' => '', 'area' => '', 'channel' => '', 'asset' => '', 'title' => '', 'description' => '', 'type' => '', 'category' => '', 'priority' => '', 'technician' => '', 'initial_note' => ''];
    $formErrors = [];
    if ($method === 'POST') {
        foreach ($form as $field => $_) {
            $form[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
        }
        $subToken = is_string($_POST['_submission_token'] ?? null) ? $_POST['_submission_token'] : null;
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            $formErrors['form'] = 'El formulario venció. Recarga la página e inténtalo de nuevo.';
        } elseif ($subToken !== null && !$session->consumeSubmissionToken('csi_request_new', $subToken)) {
            http_response_code(409);
            $formErrors['form'] = 'Esta solicitud ya fue enviada. Verifica la bandeja antes de registrar nuevamente.';
        } else {
            try {
                $code = $container->get(\App\Application\Support\CreateRequestForOther::class)->execute(
                    $user->id,
                    (int) $form['requester'],
                    (int) $form['area'],
                    $form['title'],
                    $form['description'],
                    $form['channel'],
                    $form['asset'],
                    [
                        'type' => $form['type'],
                        'category_id' => $form['category'],
                        'priority_id' => $form['priority'],
                        'technician_id' => $form['technician'],
                        'initial_note' => $form['initial_note'],
                        'can_classify' => $canAccess->execute($user, 'request.classify'),
                        'can_assign' => $canAccess->execute($user, 'request.assign'),
                        'valid_categories' => array_column($categories, 'id'),
                        'valid_priorities' => array_column($priorities, 'id'),
                        'valid_technicians' => array_column($technicians, 'id'),
                    ]
                );
                header('Location: /csi/requests/' . rawurlencode($code) . '?saved=created', true, 303);
                exit;
            } catch (InvalidRequest $exception) {
                http_response_code(422);
                $formErrors = $exception->errors;
            }
        }
    }
    require dirname(__DIR__) . '/src/Presentation/Views/csi-request-new.php';
    exit;
}

if (preg_match('~^/csi/requests/((?:SOL|CSI)-[0-9]{4}-[0-9]+)/recommendation\.pdf$~D', $path, $recommendationMatch)) {
    if ($user === null) { header('Location: /#acceso', true, 303); exit; }
    if ($method !== 'GET' || !$canAccess->execute($user, 'request.view_all')) { http_response_code($method !== 'GET' ? 405 : 403); if ($method !== 'GET') { header('Allow: GET'); } require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php'; exit; }
    $code = $recommendationMatch[1];
    $events = $container->get(GetRequestHistory::class)->forManager($code);
    $event = null;
    foreach (array_reverse($events) as $item) { if (($item['action'] ?? '') === 'support_note' && ($item['details']['support_type'] ?? '') === 'technical_recommendation') { $event = $item; break; } }
    if ($event === null) { http_response_code(404); require dirname(__DIR__) . '/src/Presentation/Views/not-found.php'; exit; }
    $details = $event['details'];
    $fields = [
        'Equipo o servicio' => $details['asset_or_service'] ?? '', 'Codigo patrimonial' => $details['asset_code'] ?? 'No consignado',
        'Diagnostico' => $details['diagnosis'] ?? '', 'Limitacion tecnica' => $details['technical_limit'] ?? '',
        'Acciones realizadas' => $details['actions_taken'] ?? '', 'Recomendacion' => $details['recommendation'] ?? '',
        'Condicion para continuar' => $details['continuation_condition'] ?? '', 'Autor' => $event['actor_name'] ?? '',
        'Fecha de registro' => $event['created_at'] ?? '',
    ];
    $pdfRows = [];
    foreach ($fields as $label => $value) {
        $value = trim((string) $value);
        do { $part = mb_strimwidth($value, 0, 40, ''); $pdfRows[] = ['public_code' => $code, 'created_at' => substr((string) $event['created_at'], 0, 10), 'status_name' => strip_tags($label), 'requester_name' => $part !== '' ? $part : 'No consignado', 'title' => '']; $value = mb_substr($value, mb_strlen($part)); } while ($value !== '');
    }
    $pdf = $container->get(PdfReport::class)->render($pdfRows, count($pdfRows), [], 'No aplica', 'No aplica', 'Resumen de recomendaci&oacute;n t&eacute;cnica ' . $code, 'Dato', 'Campo');
    header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename="recomendacion-tecnica-' . rawurlencode($code) . '.pdf"'); header('Content-Length: ' . strlen($pdf)); header('X-Content-Type-Options: nosniff'); echo $pdf; exit;
}

if ($path === '/csi/requests' || preg_match('~^/csi/requests/((?:SOL|CSI)-[0-9]{4}-[0-9]+)(?:/(classify|classify-category|classify-priority|classify-type|assign|manage|support|take|resume|delegate|record-participation|worker-communications/[0-9]+/review))?$~D', $path, $managerMatch)) {
    if ($user === null) {
        header('Location: /#acceso', true, 303);
        exit;
    }
    $canViewAll = $canAccess->execute($user, 'request.view_all');
    $canAssign = $canAccess->execute($user, 'request.assign');
    $canClassify = $canAccess->execute($user, 'request.classify');
    if (!$canViewAll && !$canAssign && !$canClassify) {
        http_response_code(403);
        $error = 'Tu cuenta no tiene permiso para supervisar solicitudes.';
        require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
        exit;
    }
    $action = $managerMatch[2] ?? null;
    $workerCommunicationId = null;
    if (is_string($action) && preg_match('~^worker-communications/([0-9]+)/review$~D', $action, $communicationRouteMatch) === 1) {
        if ($user->roleCode !== 'csi_manager' || !$canViewAll) {
            http_response_code(403);
            $error = 'Solo el Responsable CSI puede revisar mensajes de trabajadores.';
            require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
            exit;
        }
        $workerCommunicationId = (int) $communicationRouteMatch[1];
        $action = 'worker-communication-review';
    }
    $actionPermission = match ($action) {
        'classify', 'classify-category', 'classify-priority', 'classify-type' => 'request.classify',
        'delegate' => 'request.delegate',
        'record-participation' => 'request.delegate',
        'worker-communication-review' => 'request.view_all',
        'support', 'resume' => 'request.view_all',
        'manage' => ($canClassify ? 'request.classify' : 'request.assign'),
        default => 'request.assign',
    };
    if ($action !== null && (!$canAccess->execute($user, $actionPermission) || $method !== 'POST')) {
        http_response_code($method === 'POST' ? 403 : 405);
        if ($method !== 'POST') { header('Allow: POST'); }
        require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php';
        exit;
    }
    if ($action === null && $method !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php';
        exit;
    }
    if ($path === '/csi/requests') {
        if (!$canViewAll && !$canAssign) {
            http_response_code(403);
            $error = 'Tu cuenta no tiene permiso para consultar todas las solicitudes.';
            require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
            exit;
        }
        $listView = is_string($_GET['view'] ?? null) ? $_GET['view'] : '';
        $filterOptions = $container->get(InsightsRepository::class)->filterOptions();
        $listViewError = $listView !== '' && !in_array($listView, ['all', 'active', 'cancelled'], true);
        if ($listView === 'all') { unset($_GET['open']); }
        if ($listView === 'active') { $_GET['open'] = '1'; }
        if ($listView === 'cancelled') {
            unset($_GET['open']);
            $_GET['status'] = (string) (array_column($filterOptions['statuses'], 'id', 'code')['cancelled'] ?? '');
        }
        $listPeriod = is_string($_GET['period'] ?? null) ? $_GET['period'] : '';
        if ($listPeriod === 'all') { unset($_GET['from'], $_GET['to']); }
        if (in_array($listPeriod, ['today', '7days', 'month'], true)) {
            $periodToday = new DateTimeImmutable('today', new DateTimeZone('America/Lima'));
            $_GET['from'] = match ($listPeriod) {
                'today' => $periodToday->format('Y-m-d'),
                '7days' => $periodToday->modify('-6 days')->format('Y-m-d'),
                default => $periodToday->format('Y-m-01'),
            };
            $_GET['to'] = $periodToday->format('Y-m-d');
        }
        $hasExplicitState = array_key_exists('open', $_GET) || array_key_exists('status', $_GET);
        if ($listView === '' && !$hasExplicitState) { $_GET['open'] = '1'; }
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $filterErrors = $listViewError ? ['Selecciona una vista de solicitudes válida.'] : [];
        $perPage = filter_var($_GET['per_page'] ?? 10, FILTER_VALIDATE_INT);
        if (!in_array($perPage, [5, 10, 20], true)) { $perPage = 10; }
        try {
            $listing = $container->get(SearchRequests::class)->execute($_GET, $page, $perPage);
        } catch (InvalidRequest $exception) {
            http_response_code(422);
            $filterErrors = $exception->errors;
            $listing = ['filters' => [], 'items' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'per_page' => $perPage];
        }
        $listCountFilters = $listing['filters'];
        $listCountFilters['status'] = null;
        $listCountFilters['assignment'] = null;
        $listCountFilters['attention'] = null;
        $listCountFilters['open'] = false;
        $listInsights = $container->get(InsightsRepository::class);
        $listStatusCounts = $filterErrors === [] ? $listInsights->countByStatus($listCountFilters) : [];
        $listAllCount = $filterErrors === [] ? $listInsights->countFiltered($listCountFilters) : 0;
        $listUnassignedCount = $filterErrors === [] ? $listInsights->countFiltered([...$listCountFilters, 'assignment' => 'unassigned', 'open' => true]) : 0;
        $listAttentionCount = $filterErrors === [] ? $listInsights->countFiltered([...$listCountFilters, 'attention' => 'needed']) : 0;
        $listMetricFilters = $listCountFilters;
        foreach (['search', 'status', 'priority', 'technician', 'assignment', 'attention', 'validation', 'alert', 'open', 'area', 'category'] as $key) { $listMetricFilters[$key] = $key === 'search' ? '' : ($key === 'open' ? false : null); }
        $listAlertCounts = $filterErrors === [] ? [
            'urgent_unassigned' => $listInsights->countFiltered([...$listMetricFilters, 'priority' => (int) (array_column($filterOptions['priorities'], 'id', 'code')['urgent'] ?? 0), 'assignment' => 'unassigned', 'open' => true]),
            'stale' => $listInsights->countFiltered([...$listMetricFilters, 'alert' => 'stale']),
            'missing_priority' => $listInsights->countFiltered([...$listMetricFilters, 'alert' => 'missing_priority']),
            'missing_category' => $listInsights->countFiltered([...$listMetricFilters, 'alert' => 'missing_category']),
        ] : ['urgent_unassigned' => 0, 'stale' => 0, 'missing_priority' => 0, 'missing_category' => 0];
        $listMetrics = $filterErrors === [] ? [
            'total' => $listInsights->countFiltered($listMetricFilters),
            'active' => $listInsights->countFiltered([...$listMetricFilters, 'open' => true]),
            'urgent' => $listInsights->countFiltered([...$listMetricFilters, 'priority' => (int) (array_column($filterOptions['priorities'], 'id', 'code')['urgent'] ?? 0), 'open' => true]),
            'in_progress' => $listInsights->countFiltered([...$listMetricFilters, 'status' => (int) (array_column($filterOptions['statuses'], 'id', 'code')['in_progress'] ?? 0)]),
            'resolved' => $listInsights->countFiltered([...$listMetricFilters, 'status' => (int) (array_column($filterOptions['statuses'], 'id', 'code')['resolved'] ?? 0)]),
            'unassigned' => $listInsights->countFiltered([...$listMetricFilters, 'assignment' => 'unassigned', 'open' => true]),
            'closed' => $listInsights->countFiltered([...$listMetricFilters, 'status' => (int) (array_column($filterOptions['statuses'], 'id', 'code')['closed'] ?? 0)]),
        ] : ['total' => 0, 'active' => 0, 'urgent' => 0, 'in_progress' => 0, 'resolved' => 0, 'unassigned' => 0, 'closed' => 0];
        require dirname(__DIR__) . '/src/Presentation/Views/csi-request-list.php';
        exit;
    }
    $code = $managerMatch[1];
    if (!$canViewAll && !$canAssign && $container->get(AssignedRequestRepository::class)->findAssigned($code, $user->id) === null) {
        http_response_code(403);
        $error = 'Solo puedes clasificar solicitudes asignadas a tu cuenta.';
        require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
        exit;
    }
    $formErrors = [];
    if ($action !== null) {
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            $formErrors[$action] = 'El formulario venció. Recarga la página e inténtalo de nuevo.';
        } else {
            try {
                $updated = match ($action) {
                    'classify' => $container->get(ClassifyRequest::class)->execute(
                        $code,
                        (int) (filter_var($_POST['category'] ?? null, FILTER_VALIDATE_INT) ?: 0),
                        (int) (filter_var($_POST['priority'] ?? null, FILTER_VALIDATE_INT) ?: 0),
                        $user->id
                    ),
                    'classify-category' => $container->get(ClassifyRequest::class)->executePartial(
                        $code, (int) (filter_var($_POST['category'] ?? null, FILTER_VALIDATE_INT) ?: 0), null, $user->id
                    ),
                    'classify-priority' => $container->get(ClassifyRequest::class)->executePartial(
                        $code, null, (int) (filter_var($_POST['priority'] ?? null, FILTER_VALIDATE_INT) ?: 0), $user->id
                    ),
                    'classify-type' => $container->get(ClassifyRequest::class)->executeType(
                        $code, is_string($_POST['type'] ?? null) ? $_POST['type'] : '', $user->id
                    ),
                    'delegate' => $container->get(DelegateTask::class)->execute(
                        $code, $user->id,
                        (int) (filter_var($_POST['intern'] ?? null, FILTER_VALIDATE_INT) ?: 0),
                        is_string($_POST['instructions'] ?? null) ? $_POST['instructions'] : '', $user->roleCode === 'csi_manager'
                    ),
                    'record-participation' => $container->get(\App\Application\Support\RecordSupervisedParticipation::class)->execute(
                        $code, $user->id,
                        (int) (filter_var($_POST['intern'] ?? null, FILTER_VALIDATE_INT) ?: 0),
                        is_string($_POST['participation'] ?? null) ? $_POST['participation'] : '', true
                    ),
                    'worker-communication-review' => $container->get(ReviewWorkerCommunication::class)->execute(
                        $code, (int) $workerCommunicationId, $user->id,
                        is_string($_POST['observation'] ?? null) ? $_POST['observation'] : ''
                    ),
                    'support' => (function () use ($container, $code, $user): bool {
                        $note = is_string($_POST['observation'] ?? null) ? trim($_POST['observation']) : '';
                        $mode = is_string($_POST['support_mode'] ?? null) ? trim($_POST['support_mode']) : '';
                        $supportType = is_string($_POST['support_type'] ?? null) ? trim($_POST['support_type']) : 'guidance';
                        if (mb_strlen($note) < 5 || mb_strlen($note) > 2000) {
                            throw new InvalidRequest(['support' => 'Escribe la orientación o apoyo técnico en 5 a 2000 caracteres.']);
                        }
                        if ($mode !== '' && !in_array($mode, ['remote', 'in_person'], true)) {
                            throw new InvalidRequest(['support' => 'Selecciona una modalidad de apoyo válida.']);
                        }
                        $allowedTypes = ['guidance', 'additional_instruction', 'technical_support', 'coordination', 'technical_recommendation'];
                        if (!in_array($supportType, $allowedTypes, true)) { throw new InvalidRequest(['support' => 'Selecciona un tipo de apoyo válido.']); }
                        $recommendation = [];
                        if ($supportType === 'technical_recommendation') {
                            foreach (['asset_or_service', 'asset_code', 'diagnosis', 'technical_limit', 'actions_taken', 'recommendation', 'continuation_condition'] as $field) {
                                $recommendation[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
                            }
                            foreach (['asset_or_service', 'diagnosis', 'technical_limit', 'actions_taken', 'recommendation', 'continuation_condition'] as $field) {
                                if (mb_strlen($recommendation[$field]) < 3 || mb_strlen($recommendation[$field]) > 2000) { throw new InvalidRequest(['support' => 'Completa todos los campos de la recomendación técnica (3 a 2000 caracteres por campo).']); }
                            }
                            if (mb_strlen($recommendation['asset_code']) > 80) { throw new InvalidRequest(['support' => 'El código patrimonial admite hasta 80 caracteres.']); }
                        }
                        return $container->get(ManagementRepository::class)->recordSupportNote($code, $user->id, $note, $mode === '' ? null : $mode, $supportType, $recommendation);
                    })(),
                    'resume' => (function () use ($container, $code, $user): bool {
                        $note = is_string($_POST['observation'] ?? null) ? trim($_POST['observation']) : '';
                        if (mb_strlen($note) < 5 || mb_strlen($note) > 2000) {
                            throw new InvalidRequest(['resume' => 'Indica el motivo o coordinación para reanudar en 5 a 2000 caracteres.']);
                        }
                        return $container->get(ManagementRepository::class)->resumeWaitingAsManager($code, $user->id, $note);
                    })(),
                    'take' => (function () use ($container, $code, $user): bool {
                        $reason = is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
                        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 500) {
                            throw new InvalidRequest(['assignment' => 'Indica el motivo para asumir la atención (5 a 500 caracteres).']);
                        }
                        return $container->get(AssignRequest::class)->execute($code, $user->id, $user->id, $reason);
                    })(),
                    'manage' => (function () use ($container, $code, $user, $canClassify, $canAssign): bool {
                        $type = is_string($_POST['type'] ?? null) ? trim($_POST['type']) : '';
                        $categoryId = filter_var($_POST['category'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
                        $priorityId = filter_var($_POST['priority'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
                        $technicianId = filter_var($_POST['technician'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
                        $reason = is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
                        $taskPolicies = is_array($_POST['task_policies'] ?? null) ? $_POST['task_policies'] : [];
                        $managementRepo = $container->get(ManagementRepository::class);
                        if (($type !== '' || $categoryId !== null || $priorityId !== null) && !$canClassify) {
                            throw new InvalidRequest(['classification' => 'No tienes permiso para clasificar solicitudes.']);
                        }
                        if ($type !== '' && !in_array($type, ['incident', 'service', 'consultation'], true)) {
                            throw new InvalidRequest(['classification' => 'Selecciona un tipo de solicitud válido.']);
                        }
                        if ($categoryId !== null && !in_array($categoryId, array_column($managementRepo->categories(), 'id'), true)) {
                            throw new InvalidRequest(['classification' => 'Selecciona una categoría válida.']);
                        }
                        if ($priorityId !== null && !in_array($priorityId, array_column($managementRepo->priorities(), 'id'), true)) {
                            throw new InvalidRequest(['classification' => 'Selecciona una prioridad válida.']);
                        }
                        if ($technicianId !== null) {
                            if (!$canAssign) {
                                throw new InvalidRequest(['assignment' => 'No tienes permiso para asignar solicitudes.']);
                            }
                            if (!in_array($technicianId, array_column($managementRepo->technicians(), 'id'), true)) {
                                throw new InvalidRequest(['assignment' => 'Selecciona un responsable activo válido.']);
                            }
                        }
                        if ($type === '' && $categoryId === null && $priorityId === null && $technicianId === null) {
                            throw new InvalidRequest(['form' => 'Selecciona al menos un dato para actualizar.']);
                        }
                        return $managementRepo->manage($code, $user->id, $type === '' ? null : $type, $categoryId, $priorityId, $technicianId, $reason, $taskPolicies);
                    })(),
                    default => $container->get(AssignRequest::class)->execute(
                        $code,
                        (int) (filter_var($_POST['technician'] ?? null, FILTER_VALIDATE_INT) ?: 0),
                        $user->id,
                        is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '',
                        is_array($_POST['task_policies'] ?? null) ? $_POST['task_policies'] : []
                    ),
                };
                if ($updated) {
                    $returnToDashboard = $user->roleCode === 'csi_manager' && in_array($action, ['assign', 'classify', 'classify-category', 'classify-priority', 'classify-type', 'manage'], true) && ($_POST['return_to'] ?? null) === 'dashboard';
                    $returnQuery = is_string($_POST['return_query'] ?? null) ? trim($_POST['return_query']) : '';
                    $suffix = $returnQuery !== '' ? '&return=' . rawurlencode($returnQuery) : '';
                    $location = $action === 'worker-communication-review'
                        ? '/csi/requests/' . rawurlencode($code) . '?communication=reviewed#comunicaciones-trabajador'
                        : ($action === 'record-participation'
                        ? '/csi/requests/' . rawurlencode($code) . '?participation=recorded#tareas-colaboracion'
                        : ($returnToDashboard ? '/dashboard?saved=' . $action : '/csi/requests/' . $code . '?saved=' . $action . $suffix));
                    header('Location: ' . $location, true, 303);
                    exit;
                }
                if ($action === 'worker-communication-review') { http_response_code(409); $formErrors['worker_communication_review'] = 'El mensaje ya fue revisado o no pertenece a esta solicitud.'; }
                elseif ($action === 'delegate') { http_response_code(409); $formErrors['delegate'] = 'No se pudo delegar: verifica la asignación, el estado y las tareas pendientes.'; }
                elseif (in_array($action, ['assign', 'manage'], true) && $container->get(ManagementRepository::class)->find($code) !== null) {
                    http_response_code(409);
                    $formErrors['assignment'] = 'No se pudo reasignar: si existen tareas abiertas, selecciona una decisión explícita de transferencia (y motivo si se cancelan).';
                }
                else { http_response_code(404); require dirname(__DIR__) . '/src/Presentation/Views/not-found.php'; exit; }
            } catch (\InvalidArgumentException $exception) {
                if ($action !== 'worker-communication-review') { throw $exception; }
                http_response_code(403);
                $error = 'Solo el Responsable CSI puede revisar mensajes de trabajadores.';
                require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
                exit;
            } catch (FinishedRequest $exception) {
                http_response_code(409);
                $formErrors['form'] = 'La solicitud ya terminó. No se puede asignar, reasignar ni clasificar sin un procedimiento de reapertura autorizado.';
            } catch (InvalidRequest $exception) {
                http_response_code(422);
                $formErrors = $exception->errors;
            }
        }
    }
    $detail = $container->get(GetRequestForManagement::class)->execute($code);
    if ($detail === null) {
        http_response_code(404);
        require dirname(__DIR__) . '/src/Presentation/Views/not-found.php';
        exit;
    }
    $management = $container->get(ManagementRepository::class);
    $categories = $management->categories();
    $priorities = $management->priorities();
    $technicians = $management->technicians();
    $history = $container->get(GetRequestHistory::class)->forManager($code);
    $workerCommunications = $user->roleCode === 'csi_manager' && $canViewAll
        ? $container->get(WorkerCommunicationRepository::class)->forManager($code)
        : [];
    $taskRepository = $container->get(TaskRepository::class);
    $caseTasks = $taskRepository->tasksForRequest($code);
    $interns = $user->can('request.delegate') ? ($user->roleCode === 'csi_manager' ? $taskRepository->interns() : $taskRepository->internsForSupervisor($user->id)) : [];
    require dirname(__DIR__) . '/src/Presentation/Views/csi-request-detail.php';
    exit;
}

if (preg_match('~^/csi/attachments/([0-9]+)$~D', $path, $managerAttachmentMatch)) {
    if ($user === null || $method !== 'GET' || !$canAccess->execute($user, 'request.view_all')) {
        http_response_code(404);
        exit;
    }
    $attachment = $container->get(ManagementRepository::class)->attachment((int) $managerAttachmentMatch[1]);
    if ($attachment === null) {
        http_response_code(404);
        exit;
    }
    $filePath = $container->get(PrivateFileStore::class)->path($attachment['storage_key']);
    if (!is_file($filePath)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $attachment['mime_type']);
    header('Content-Disposition: attachment; filename="evidencia"; filename*=UTF-8\'\'' . rawurlencode($attachment['original_name']));
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($filePath));
    readfile($filePath);
    exit;
}

if ($path === '/requests' || $path === '/requests/new' || preg_match('~^/requests/((?:SOL|CSI)-[0-9]{4}-[0-9]+)(?:/(communications))?$~D', $path, $requestMatch)) {
    if ($user === null) {
        header('Location: /#acceso', true, 303);
        exit;
    }
    $permission = $path === '/requests/new' ? 'request.create' : 'request.view_own';
    if (!$canAccess->execute($user, $permission)) {
        http_response_code(403);
        require dirname(__DIR__) . '/src/Presentation/Views/forbidden.php';
        exit;
    }
    if ($path === '/requests/new') {
        if (!in_array($method, ['GET', 'POST'], true)) {
            http_response_code(405);
            header('Allow: GET, POST');
            require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php';
            exit;
        }
        $requestRepository = $container->get(RequestRepository::class);
        $areas = $requestRepository->activeAreas();
        $formErrors = [];
        $form = ['title' => '', 'description' => '', 'area' => (string) ($requestRepository->activeAreaForUser($user->id) ?? ''), 'work_impact' => '', 'submission_token' => bin2hex(random_bytes(32))];
        if ($method === 'POST') {
            $form = [
                'title' => is_string($_POST['title'] ?? null) ? $_POST['title'] : '',
                'description' => is_string($_POST['description'] ?? null) ? $_POST['description'] : '',
                'area' => is_string($_POST['area'] ?? null) ? $_POST['area'] : '',
                'work_impact' => is_string($_POST['work_impact'] ?? null) ? $_POST['work_impact'] : '',
                'submission_token' => is_string($_POST['submission_token'] ?? null) ? $_POST['submission_token'] : '',
            ];
            if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) {
                http_response_code(419);
                $formErrors['form'] = 'El formulario venció. Recarga la página e inténtalo de nuevo.';
            } else {
                $uploads = [];
                if (isset($_FILES['evidence']) && is_array($_FILES['evidence']['name'] ?? null)) {
                    foreach ($_FILES['evidence']['name'] as $index => $name) {
                        if (($_FILES['evidence']['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                            continue;
                        }
                        $uploads[] = [
                            'name' => (string) $name,
                            'tmp_name' => (string) ($_FILES['evidence']['tmp_name'][$index] ?? ''),
                            'error' => (int) ($_FILES['evidence']['error'][$index] ?? UPLOAD_ERR_NO_FILE),
                            'size' => (int) ($_FILES['evidence']['size'][$index] ?? 0),
                        ];
                    }
                }
                try {
                    if ($user->roleCode === 'worker' && !preg_match('/^[a-f0-9]{64}$/D', $form['submission_token'])) {
                        $form['submission_token'] = bin2hex(random_bytes(32));
                        throw new InvalidRequest(['form' => 'El formulario vencio. Revisa tus datos y vuelve a intentarlo.']);
                    }
                    $code = $container->get(CreateRequest::class)->execute(
                        $user->id, (int) $form['area'], $form['title'], $form['description'], $uploads,
                        $form['submission_token'], $form['work_impact'] === '' ? null : $form['work_impact']
                    );
                    header('Location: ' . ($user->roleCode === 'csi_manager' ? '/csi/requests/' : '/requests/') . rawurlencode($code) . ($user->roleCode === 'worker' ? '?registered=1' : ''), true, 303);
                    exit;
                } catch (InvalidRequest $exception) {
                    http_response_code(422);
                    $formErrors = $exception->errors;
                    if ($user->roleCode === 'worker' && !preg_match('/^[a-f0-9]{64}$/D', $form['submission_token'])) {
                        $form['submission_token'] = bin2hex(random_bytes(32));
                    }
                }
            }
        }
        require dirname(__DIR__) . '/src/Presentation/Views/request-new.php';
        exit;
    }
    $requestAction = $requestMatch[2] ?? null;
    $formErrors = [];
    if ($requestAction === 'communications') {
        if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit; }
        if (!$session->verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(419); $formErrors['form'] = 'El formulario venció. Recarga la página e inténtalo de nuevo.'; $formErrors[is_string($_POST['type'] ?? null) ? $_POST['type'] : 'form'] = $formErrors['form']; }
        else {
            $type = is_string($_POST['type'] ?? null) ? $_POST['type'] : '';
            $observation = is_string($_POST['observation'] ?? null) ? $_POST['observation'] : null;
            try {
                $recorded = $container->get(RecordWorkerCommunication::class)->execute($requestMatch[1], $user->id, $type, $observation);
                header('Location: /requests/' . rawurlencode($requestMatch[1]) . '?communication=' . ($recorded ? 'sent' : 'pending') . '#comunicaciones', true, 303);
                exit;
            } catch (InvalidRequest $exception) {
                http_response_code(422);
                $formErrors = $exception->errors;
                $formErrors[$type] = $exception->errors['observation'] ?? $exception->errors['type'] ?? $exception->errors['form'] ?? 'No se pudo enviar este mensaje.';
            } catch (\InvalidArgumentException $exception) {
                http_response_code(409);
                $formErrors[$type] = $exception->getMessage();
            }
        }
    } elseif ($method !== 'GET') {
        http_response_code(405); header('Allow: GET'); require dirname(__DIR__) . '/src/Presentation/Views/method-not-allowed.php'; exit;
    }
    if ($path === '/requests') {
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $listing = $container->get(ListOwnRequests::class)->execute($user->id, $page, $_GET);
        require dirname(__DIR__) . '/src/Presentation/Views/request-list.php';
        exit;
    }
    $detail = $container->get(GetOwnRequest::class)->execute($user->id, $requestMatch[1]);
    if ($detail === null) {
        http_response_code(404);
        require dirname(__DIR__) . '/src/Presentation/Views/not-found.php';
        exit;
    }
    $solution = $container->get(AssignedRequestRepository::class)->solution($requestMatch[1], $user->id);
    $history = $container->get(GetRequestHistory::class)->forWorker($requestMatch[1], $user->id);
    $workerCommunications = $container->get(WorkerCommunicationRepository::class)->forWorker($requestMatch[1], $user->id);
    require dirname(__DIR__) . '/src/Presentation/Views/request-detail.php';
    exit;
}

if (preg_match('~^/attachments/([0-9]+)$~D', $path, $attachmentMatch)) {
    if ($user === null) {
        http_response_code(404);
        exit;
    }
    if ($method !== 'GET' || !$canAccess->execute($user, 'request.view_own')) {
        http_response_code(404);
        exit;
    }
    $attachment = $container->get(RequestRepository::class)->attachmentForOwn((int) $attachmentMatch[1], $user->id);
    if ($attachment === null) {
        http_response_code(404);
        exit;
    }
    $filePath = $container->get(PrivateFileStore::class)->path($attachment['storage_key']);
    if (!is_file($filePath)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $attachment['mime_type']);
    header('Content-Disposition: attachment; filename="evidencia"; filename*=UTF-8\'\'' . rawurlencode($attachment['original_name']));
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($filePath));
    readfile($filePath);
    exit;
}

if ($path !== '/' || $method !== 'GET') {
    http_response_code(404);
    require dirname(__DIR__) . '/src/Presentation/Views/not-found.php';
    exit;
}

require dirname(__DIR__) . '/src/Presentation/Views/home.php';
