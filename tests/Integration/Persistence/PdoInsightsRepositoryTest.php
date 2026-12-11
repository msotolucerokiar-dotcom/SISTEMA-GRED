<?php

declare(strict_types=1);

namespace App\Tests\Integration\Persistence;

use App\Application\Support\RequestFilters;
use App\Infrastructure\Bootstrap\ContainerFactory;
use App\Infrastructure\Persistence\PdoInsightsRepository;
use App\Infrastructure\Persistence\PdoAssignedRequestRepository;
use App\Infrastructure\Persistence\PdoManagementRepository;
use App\Infrastructure\Persistence\PdoRequestRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class PdoInsightsRepositoryTest extends TestCase
{
    public function testOperationalReportCoversCrossMonthRetrospectiveCancellationAndDistinctAggregation(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $insights = $container->get(PdoInsightsRepository::class);
        $requests = $container->get(PdoRequestRepository::class);
        $management = $container->get(PdoManagementRepository::class);
        $assigned = $container->get(PdoAssignedRequestRepository::class);
        $suffix = bin2hex(random_bytes(6));
        $areaNames = ['Insights Alpha ' . $suffix, 'Insights Beta ' . $suffix];
        $categoryNames = ['Insights Network ' . $suffix, 'Insights Devices ' . $suffix];
        $areaIds = [];
        $categoryIds = [];
        $userIds = [];
        $codes = [];

        try {
            foreach ($areaNames as $name) {
                $insert = $pdo->prepare('INSERT INTO areas (name) VALUES (:name) RETURNING id');
                $insert->execute(['name' => $name]);
                $areaIds[] = (int) $insert->fetchColumn();
            }
            foreach ($categoryNames as $name) {
                $insert = $pdo->prepare('INSERT INTO categories (name) VALUES (:name) RETURNING id');
                $insert->execute(['name' => $name]);
                $categoryIds[] = (int) $insert->fetchColumn();
            }
            foreach ([['worker', 'Reporter'], ['csi_manager', 'Analyst'], ['technician', 'Technician One'], ['technician', 'Technician Two']] as [$role, $name]) {
                $insert = $pdo->prepare("INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, 'test-hash') RETURNING id");
                $insert->execute(['role' => $role, 'area' => $areaIds[0], 'email' => 'analytics-' . $suffix . '-' . count($userIds) . '@example.test', 'name' => $name . ' ' . $suffix]);
                $userIds[] = (int) $insert->fetchColumn();
            }
            [$worker, $manager, $technicianOne, $technicianTwo] = $userIds;
            $high = (int) $pdo->query("SELECT id FROM priorities WHERE code = 'high'")->fetchColumn();
            $low = (int) $pdo->query("SELECT id FROM priorities WHERE code = 'low'")->fetchColumn();
            $prefix = 'InsightsScenario-' . $suffix;

            // A January cohort crosses into February and is assigned twice, worked twice, resolved twice and reopened once.
            $crossMonth = $requests->create($worker, $areaIds[0], $prefix . '-cross-month', 'Synthetic cross month case', []);
            $codes[] = $crossMonth;
            $pdo->prepare('UPDATE requests SET category_id=:category, priority_id=:priority, effective_at=CAST(:effective AS TIMESTAMPTZ), created_at=CAST(:created AS TIMESTAMPTZ) WHERE public_code=:code')->execute([
                'category' => $categoryIds[0], 'priority' => $high, 'effective' => '2026-01-31 09:00:00-05', 'created' => '2026-01-31 09:00:00-05', 'code' => $crossMonth,
            ]);
            self::assertTrue($management->classify($crossMonth, $categoryIds[0], $high, $manager));
            self::assertTrue($management->assign($crossMonth, $technicianOne, $manager));
            self::assertTrue($management->assign($crossMonth, $technicianTwo, $manager, 'Synthetic reassignment'));
            self::assertTrue($assigned->updateProgress($crossMonth, $technicianTwo, 'in_progress', 'Started.', null));
            self::assertTrue($assigned->updateProgress($crossMonth, $technicianTwo, 'resolved', 'Resolved once.', 'First solution.'));
            self::assertTrue($assigned->recordAction($crossMonth, $technicianTwo, 'reopen', 'Reopened.', null, 'Synthetic follow-up', null));
            self::assertTrue($assigned->updateProgress($crossMonth, $technicianTwo, 'resolved', 'Resolved again.', 'Second solution.'));
            $pdo->prepare("UPDATE request_history h SET occurred_at = CASE
                WHEN h.action IN ('created','classified','assigned','reassigned') THEN CAST('2026-01-31 10:00:00-05' AS TIMESTAMPTZ)
                WHEN h.action = 'started' AND h.id = (SELECT MIN(h2.id) FROM request_history h2 JOIN requests r2 ON r2.id=h2.request_id WHERE r2.public_code=:code AND h2.action='started') THEN CAST('2026-02-01 09:00:00-05' AS TIMESTAMPTZ)
                WHEN h.action = 'started' THEN CAST('2026-02-05 09:00:00-05' AS TIMESTAMPTZ)
                WHEN h.action = 'resolved' AND h.id = (SELECT MIN(h3.id) FROM request_history h3 JOIN requests r3 ON r3.id=h3.request_id WHERE r3.public_code=:code AND h3.action='resolved') THEN CAST('2026-02-03 12:00:00-05' AS TIMESTAMPTZ)
                WHEN h.action = 'resolved' THEN CAST('2026-02-06 12:00:00-05' AS TIMESTAMPTZ)
                ELSE CAST('2026-02-05 08:00:00-05' AS TIMESTAMPTZ) END
                FROM requests r WHERE h.request_id=r.id AND r.public_code=:code")->execute(['code' => $crossMonth]);

            // A February cancellation has no effective date, exercising fallback and incomplete historical context.
            $cancelled = $requests->create($worker, $areaIds[1], $prefix . '-cancelled', 'Synthetic cancelled case', []);
            $codes[] = $cancelled;
            $pdo->prepare('UPDATE requests SET category_id=:category, priority_id=:priority, effective_at=NULL, created_at=CAST(:created AS TIMESTAMPTZ) WHERE public_code=:code')->execute([
                'category' => $categoryIds[1], 'priority' => $low, 'created' => '2026-02-04 09:00:00-05', 'code' => $cancelled,
            ]);
            self::assertTrue($management->assign($cancelled, $technicianOne, $manager));
            self::assertTrue($assigned->recordAction($cancelled, $technicianOne, 'cancel', 'Cancelled.', null, 'Synthetic cancellation', null));
            $cancelId = $pdo->prepare('SELECT id FROM requests WHERE public_code=:code');
            $cancelId->execute(['code' => $cancelled]);
            $pdo->prepare("UPDATE request_history SET occurred_at=CAST('2026-02-04 10:00:00-05' AS TIMESTAMPTZ) WHERE request_id=:id")->execute(['id' => (int) $cancelId->fetchColumn()]);
            $pdo->prepare("UPDATE request_history SET area_id_snapshot=NULL, category_id_snapshot=NULL, status_code_snapshot=NULL WHERE request_id=(SELECT id FROM requests WHERE public_code=:code) AND action='created'")->execute(['code' => $cancelled]);

            // A retrospectively resolved case is counted on its effective date, not its later capture date.
            $retrospective = $requests->createRetrospective($worker, $technicianOne, $areaIds[1], $prefix . '-retrospective', 'Synthetic retrospective case', 'web', null, 'Synthetic solution.', 'remote', '2026-02-10T10:00:00-05:00', [
                'type' => 'incident', 'category_id' => $categoryIds[1], 'priority_id' => $low,
            ]);
            $codes[] = $retrospective;
            $pdo->prepare("UPDATE requests SET created_at=CAST('2026-03-01 10:00:00-05' AS TIMESTAMPTZ) WHERE public_code=:code")->execute(['code' => $retrospective]);
            $pdo->prepare("UPDATE request_history SET created_at=CAST('2026-03-01 10:00:00-05' AS TIMESTAMPTZ) WHERE request_id=(SELECT id FROM requests WHERE public_code=:code)")->execute(['code' => $retrospective]);

            $januaryFilters = (new RequestFilters())->fromInput(['search' => $prefix, 'from' => '2026-01-01', 'to' => '2026-01-31'], true);
            $january = $insights->operationalReport($januaryFilters);
            self::assertSame(1, $january['cohort']['total']);
            self::assertSame(0, $january['flow']['resolved_events'], 'La resolución ocurrida en febrero no debe aparecer en el informe de enero.');

            $februaryFilters = (new RequestFilters())->fromInput(['search' => $prefix, 'from' => '2026-02-01', 'to' => '2026-02-28'], true);
            $february = $insights->operationalReport($februaryFilters);
            self::assertSame(2, $february['cohort']['total']);
            self::assertSame(1, $february['flow']['cancelled_events']);
            self::assertSame(3, $february['flow']['resolved_events'], 'Dos resoluciones reales y una retrospectiva son tres eventos sobre dos casos resueltos.');
            self::assertSame(2, $february['flow']['resolved_cases']);
            self::assertSame(1, $february['flow']['retrospective_events']);
            self::assertSame(1, $february['cohort']['effective_date_fallback_count']);
            self::assertSame(1, $february['flow']['events_with_incomplete_snapshots']);

            $allTimeFilters = (new RequestFilters())->fromInput(['search' => $prefix]);
            self::assertSame(3, $insights->countFiltered($allTimeFilters), 'Sin límites de fecha, la búsqueda conserva los casos históricos coincidentes.');

            $allFilters = (new RequestFilters())->fromInput(['search' => $prefix, 'from' => '2026-01-01', 'to' => '2026-03-31'], true);
            $all = $insights->operationalReport($allFilters);
            self::assertSame([2, 1], array_column($all['cohort']['by_area'], 'total'));
            self::assertSame([2, 1], array_column($all['cohort']['by_category'], 'total'));
            self::assertSame([2, 1], array_column($all['cohort']['by_priority'], 'total'));
            $technicianActivity = array_values(array_filter($all['by_actor'], static fn (array $actor): bool => $actor['id'] === $technicianTwo));
            self::assertCount(1, $technicianActivity);
            self::assertSame(4, $technicianActivity[0]['total_events']);
            self::assertSame(1, $technicianActivity[0]['unique_cases'], 'Cuatro movimientos del técnico sobre un caso deben seguir siendo una sola solicitud única.');
            self::assertSame(1, $technicianActivity[0]['started_events']);
            self::assertSame(2, $technicianActivity[0]['resolved_events']);
            self::assertSame(1, $technicianActivity[0]['reopened_events']);
            self::assertSame(1, $all['flow']['reopened_cases']);
            self::assertSame(1, $all['flow']['reopened_events']);
            $currentResponsibility = array_values(array_filter($all['cohort']['by_responsible'], static fn (array $item): bool => $item['name'] === 'Technician Two ' . $suffix));
            $managerActivity = array_values(array_filter($all['by_actor'], static fn (array $actor): bool => $actor['id'] === $manager));
            self::assertCount(1, $currentResponsibility);
            self::assertSame(1, $currentResponsibility[0]['total']);
            self::assertNotEmpty($managerActivity, 'El responsable que registró clasificaciones y asignaciones conserva autoría aunque no sea el responsable técnico actual.');
        } finally {
            if ($codes !== []) {
                $delete = $pdo->prepare('DELETE FROM requests WHERE public_code = :code');
                foreach ($codes as $code) { $delete->execute(['code' => $code]); }
            }
            foreach ($userIds as $id) { $pdo->prepare('DELETE FROM users WHERE id=:id')->execute(['id' => $id]); }
            foreach ($categoryIds as $id) { $pdo->prepare('DELETE FROM categories WHERE id=:id')->execute(['id' => $id]); }
            foreach ($areaIds as $id) { $pdo->prepare('DELETE FROM areas WHERE id=:id')->execute(['id' => $id]); }
        }
    }

    public function testCombinedFiltersCountsExportsAndHistoryScopes(): void
    {
        $container = ContainerFactory::build();
        $pdo = $container->get(PDO::class);
        $repo = $container->get(PdoInsightsRepository::class);
        $requests = $container->get(PdoRequestRepository::class);
        $management = $container->get(PdoManagementRepository::class);
        $area = $requests->activeAreas()[0]['id'];
        $users = [];
        $code = null;
        try {
            foreach (['worker', 'worker', 'csi_manager', 'technician', 'technician'] as $role) {
                $statement = $pdo->prepare("INSERT INTO users (role_id, area_id, email, full_name, password_hash) VALUES ((SELECT id FROM roles WHERE code = :role), :area, :email, :name, 'test-hash') RETURNING id");
                $statement->execute(['role' => $role, 'area' => $area, 'email' => 'insights-' . bin2hex(random_bytes(8)) . '@example.test', 'name' => 'Test ' . $role]);
                $users[] = (int) $statement->fetchColumn();
            }
            $title = 'Unique-' . bin2hex(random_bytes(8));
            $code = $requests->create($users[0], $area, $title, 'Sin conexión.', []);
            $category = $management->categories()[0]['id'];
            $priority = (int) $pdo->query("SELECT id FROM priorities WHERE code = 'high'")->fetchColumn();
            self::assertTrue($management->classify($code, $category, $priority, $users[2]));
            self::assertTrue($management->assign($code, $users[3], $users[2]));
            $recent = array_values(array_filter($repo->recentActivityForManager(10), static fn (array $event): bool => $event['public_code'] === $code));
            self::assertSame(['assigned', 'classified', 'created'], array_column($recent, 'action'));
            self::assertSame('Test technician', $recent[0]['technician_name']);
            self::assertGreaterThanOrEqual(3, $repo->countActivityForManager());
            self::assertSame('classified', $repo->recentActivityForManager(1, 1)[0]['action']);
            $workload = array_column($repo->technicianWorkload(), null, 'id');
            self::assertSame(1, $workload[$users[3]]['open_count']);
            self::assertSame(1, $workload[$users[3]]['high_priority_count']);
            $status = (int) $pdo->query("SELECT id FROM statuses WHERE code = 'pending'")->fetchColumn();
            $filters = (new RequestFilters())->fromInput(['search' => $title, 'status' => (string) $status, 'area' => (string) $area, 'category' => (string) $category, 'technician' => (string) $users[3]]);
            self::assertSame(1, $repo->countFiltered($filters));
            self::assertSame($code, $repo->listFiltered($filters, 10, 0)[0]['public_code']);
            self::assertSame($code, iterator_to_array($repo->exportFiltered($filters))[0]['public_code']);
            self::assertSame(1, $repo->countByStatus($filters)[0]['total']);
            self::assertCount(3, $repo->historyForManager($code));
            self::assertCount(3, $repo->historyForWorker($code, $users[0]));
            self::assertSame([], $repo->historyForWorker($code, $users[1]));
            self::assertCount(3, $repo->historyForTechnician($code, $users[3]));
            self::assertSame([], $repo->historyForTechnician($code, $users[4]));
            self::assertTrue($management->assign($code, $users[4], $users[2]));
            self::assertSame('reassigned', $repo->recentActivityForManager(1)[0]['action']);
            $workload = array_column($repo->technicianWorkload(), null, 'id');
            self::assertSame(0, $workload[$users[3]]['high_priority_count']);
            self::assertSame(1, $workload[$users[4]]['high_priority_count']);
            self::assertSame([], $repo->historyForTechnician($code, $users[3]));
            self::assertCount(4, $repo->historyForTechnician($code, $users[4]));
            self::assertSame(0, $repo->countFiltered($filters));
            $assigned = $container->get(PdoAssignedRequestRepository::class);
            self::assertTrue($assigned->updateProgress($code, $users[4], 'in_progress', 'Inicio de atención.', null));
            self::assertTrue($assigned->updateProgress($code, $users[4], 'resolved', 'Atención terminada.', 'Equipo operativo.'));
            $workload = array_column($repo->technicianWorkload(), null, 'id');
            self::assertSame(0, $workload[$users[4]]['open_count']);
            self::assertSame(1, $workload[$users[4]]['resolved_count']);
            self::assertNotEmpty($repo->filterOptions()['statuses']);

            $pdo->prepare('UPDATE requests SET effective_at = CAST(:effective_at AS TIMESTAMPTZ) WHERE public_code = :code')->execute([
                'effective_at' => '2026-01-04 09:00:00-05', 'code' => $code,
            ]);
            $pdo->prepare("UPDATE request_history h SET occurred_at = CASE h.action WHEN 'created' THEN CAST('2026-01-04 09:05:00-05' AS TIMESTAMPTZ) WHEN 'resolved' THEN CAST('2026-01-06 10:00:00-05' AS TIMESTAMPTZ) ELSE CAST('2026-01-05 09:00:00-05' AS TIMESTAMPTZ) END FROM requests r WHERE h.request_id = r.id AND r.public_code = :code")->execute(['code' => $code]);
            $assetCode = 'SYNTHETIC-' . bin2hex(random_bytes(4));
            $pdo->prepare('UPDATE requests SET asset_code = :asset WHERE public_code = :code')->execute(['asset' => $assetCode, 'code' => $code]);
            $requestLookup = $pdo->prepare('SELECT id FROM requests WHERE public_code = :code');
            $requestLookup->execute(['code' => $code]);
            $requestId = (int) $requestLookup->fetchColumn();
            $pdo->prepare("INSERT INTO request_history (request_id, actor_id, action, occurred_at, details) VALUES (:request, :actor, 'reopen', CAST('2026-01-07 11:00:00-05' AS TIMESTAMPTZ), CAST('{}' AS JSONB))")
                ->execute(['request' => $requestId, 'actor' => $users[2]]);
            $reportFilters = (new RequestFilters())->fromInput(['from' => '2026-01-01', 'to' => '2026-01-10'], true);
            $operationalReport = $repo->operationalReport($reportFilters);
            $trend = $operationalReport['trend'];
            self::assertSame([
                ['date' => '2026-01-04', 'received' => 1, 'resolved_events' => 0, 'resolved_cases' => 0],
                ['date' => '2026-01-06', 'received' => 0, 'resolved_events' => 1, 'resolved_cases' => 1],
            ], $trend, 'La consulta debe devolver fechas diarias exactas para que los intervalos no distribuyan semanas artificialmente.');
            self::assertContains([
                'asset_code' => $assetCode,
                'requests' => 1,
                'reopen_events' => 1,
            ], $operationalReport['by_asset'], 'La analítica debe distinguir las solicitudes recurrentes de las reaperturas del mismo activo.');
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
}
