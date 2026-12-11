<?php

declare(strict_types=1);

namespace App\Infrastructure\Bootstrap;

use App\Infrastructure\Persistence\MigrationRunner;
use App\Application\Authentication\Login;
use App\Application\Authorization\CanAccess;
use App\Domain\Authentication\UserRepository;
use App\Infrastructure\Persistence\PdoUserRepository;
use App\Application\Support\CreateRequest;
use App\Application\Support\GetOwnRequest;
use App\Application\Support\ListOwnRequests;
use App\Domain\Support\PrivateFileStore;
use App\Domain\Support\RequestRepository;
use App\Infrastructure\Persistence\PdoRequestRepository;
use App\Infrastructure\Storage\LocalPrivateFileStore;
use App\Application\Support\AssignRequest;
use App\Application\Support\ClassifyRequest;
use App\Application\Support\GetRequestForManagement;
use App\Application\Support\ViewAllRequests;
use App\Domain\Support\ManagementRepository;
use App\Infrastructure\Persistence\PdoManagementRepository;
use App\Domain\Support\AssignedRequestRepository;
use App\Infrastructure\Persistence\PdoAssignedRequestRepository;
use App\Application\Support\ListAssignedRequests;
use App\Application\Support\GetAssignedRequest;
use App\Application\Support\GetTechnicianWorkspace;
use App\Application\Support\RecordTechnicianAction;
use App\Application\Support\CreateRequestForOther;
use App\Application\Support\UpdateAssignedRequest;
use App\Domain\Support\InsightsRepository;
use App\Infrastructure\Persistence\PdoInsightsRepository;
use App\Infrastructure\Persistence\PdoNotificationRepository;
use App\Application\Support\GetRequestHistory;
use App\Application\Support\RequestFilters;
use App\Application\Support\SearchRequests;
use App\Application\Support\ReportRequests;
use App\Infrastructure\Reporting\PdfReport;
use App\Domain\Authentication\UserAdministrationRepository;
use App\Infrastructure\Persistence\PdoUserAdministrationRepository;
use App\Application\Authentication\ListUsers;
use App\Application\Authentication\ChangeUserAccess;
use App\Domain\Authentication\UserPermissionRepository;
use App\Infrastructure\Persistence\PdoUserPermissionRepository;
use App\Application\Authentication\ChangeUserPermission;
use App\Application\Authentication\CreateUser;
use App\Application\Authentication\ChangeInitialPassword;
use App\Domain\Support\TaskRepository;
use App\Domain\Support\WorkerCommunicationRepository;
use App\Infrastructure\Persistence\PdoTaskRepository;
use App\Infrastructure\Persistence\PdoWorkerCommunicationRepository;
use App\Application\Support\ListInternTasks;
use App\Application\Support\GetInternTask;
use App\Application\Support\DelegateTask;
use App\Application\Support\SubmitTaskWork;
use App\Application\Support\ApproveTaskWork;
use App\Application\Support\RecordSupervisedParticipation;
use App\Application\Support\CancelTaskWork;
use PDO;
use RuntimeException;

/** The single composition root for application adapters. */
final class ContainerFactory
{
    /** @return SimpleContainer<object> */
    public static function build(): SimpleContainer
    {
        $host = self::env('DB_HOST', 'db');
        $port = self::env('DB_PORT', '5432');
        $name = self::env('DB_NAME', 'gred_support');
        $user = self::env('DB_USER', 'gred_app');
        $password = self::env('DB_PASSWORD', 'change-me-local');
        $pdo = new PDO(
            "pgsql:host={$host};port={$port};dbname={$name}",
            $user,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        $pdo->exec("SET TIME ZONE 'UTC'");

        $users = new PdoUserRepository($pdo);
        $userAdministration = new PdoUserAdministrationRepository($pdo);
        $userPermissions = new PdoUserPermissionRepository($pdo);
        $requests = new PdoRequestRepository($pdo);
        $management = new PdoManagementRepository($pdo);
        $assigned = new PdoAssignedRequestRepository($pdo);
        $tasks = new PdoTaskRepository($pdo);
        $workerCommunications = new PdoWorkerCommunicationRepository($pdo);
        $insights = new PdoInsightsRepository($pdo);
        $notifications = new PdoNotificationRepository($pdo);
        $filterParser = new RequestFilters();
        $files = new LocalPrivateFileStore(dirname(__DIR__, 3) . '/storage/private');

        return new SimpleContainer([
            PDO::class => $pdo,
            MigrationRunner::class => new MigrationRunner($pdo),
            UserRepository::class => $users,
            PdoUserRepository::class => $users,
            Login::class => new Login($users),
            UserAdministrationRepository::class => $userAdministration,
            PdoUserAdministrationRepository::class => $userAdministration,
            ListUsers::class => new ListUsers($userAdministration),
            ChangeUserAccess::class => new ChangeUserAccess($userAdministration),
            CreateUser::class => new CreateUser($userAdministration),
            ChangeInitialPassword::class => new ChangeInitialPassword($users),
            UserPermissionRepository::class => $userPermissions,
            PdoUserPermissionRepository::class => $userPermissions,
            ChangeUserPermission::class => new ChangeUserPermission($userPermissions),
            CanAccess::class => new CanAccess(),
            RequestRepository::class => $requests,
            PdoRequestRepository::class => $requests,
            WorkerCommunicationRepository::class => $workerCommunications,
            PdoWorkerCommunicationRepository::class => $workerCommunications,
            PrivateFileStore::class => $files,
            CreateRequest::class => new CreateRequest($requests, $files),
            ListOwnRequests::class => new ListOwnRequests($requests),
            GetOwnRequest::class => new GetOwnRequest($requests),
            \App\Application\Support\RecordWorkerCommunication::class => new \App\Application\Support\RecordWorkerCommunication($workerCommunications),
            \App\Application\Support\ReviewWorkerCommunication::class => new \App\Application\Support\ReviewWorkerCommunication($workerCommunications),
            ManagementRepository::class => $management,
            PdoManagementRepository::class => $management,
            ViewAllRequests::class => new ViewAllRequests($management),
            GetRequestForManagement::class => new GetRequestForManagement($management),
            ClassifyRequest::class => new ClassifyRequest($management),
            AssignRequest::class => new AssignRequest($management),
            AssignedRequestRepository::class => $assigned,
            PdoAssignedRequestRepository::class => $assigned,
            ListAssignedRequests::class => new ListAssignedRequests($assigned),
            GetAssignedRequest::class => new GetAssignedRequest($assigned),
             GetTechnicianWorkspace::class => new GetTechnicianWorkspace($assigned),
             RecordTechnicianAction::class => new RecordTechnicianAction($assigned),
             CreateRequestForOther::class => new CreateRequestForOther($requests),
             \App\Application\Support\RegisterRetrospectiveRequest::class => new \App\Application\Support\RegisterRetrospectiveRequest($requests),
            UpdateAssignedRequest::class => new UpdateAssignedRequest($assigned),
            TaskRepository::class => $tasks,
            PdoTaskRepository::class => $tasks,
            ListInternTasks::class => new ListInternTasks($tasks),
            GetInternTask::class => new GetInternTask($tasks),
            DelegateTask::class => new DelegateTask($tasks),
            SubmitTaskWork::class => new SubmitTaskWork($tasks),
            ApproveTaskWork::class => new ApproveTaskWork($tasks),
            RecordSupervisedParticipation::class => new RecordSupervisedParticipation($tasks),
            CancelTaskWork::class => new CancelTaskWork($tasks),
            InsightsRepository::class => $insights,
            PdoInsightsRepository::class => $insights,
            PdoNotificationRepository::class => $notifications,
            RequestFilters::class => $filterParser,
            GetRequestHistory::class => new GetRequestHistory($insights),
            SearchRequests::class => new SearchRequests($insights, $filterParser),
            ReportRequests::class => new ReportRequests($insights, $filterParser),
            PdfReport::class => new PdfReport(),
        ]);
    }

    private static function env(string $key, string $default): string
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            return $default;
        }

        return $value;
    }
}

/** @template T of object */
final class SimpleContainer
{
    /** @param array<class-string, object> $services */
    public function __construct(private readonly array $services)
    {
    }

    /** @template S of object @param class-string<S> $id @return S */
    public function get(string $id): object
    {
        $service = $this->services[$id] ?? null;
        if ($service === null) {
            throw new RuntimeException("Service not configured: {$id}");
        }

        return $service;
    }
}
