<?php

declare(strict_types=1);

namespace App\Tests\Unit\Support;

use App\Application\Support\InvalidRequest;
use App\Application\Support\RecordWorkerCommunication;
use App\Application\Support\ReviewWorkerCommunication;
use App\Domain\Support\WorkerCommunicationRepository;
use PHPUnit\Framework\TestCase;

final class WorkerCommunicationTest extends TestCase
{
    public function testRecordTrimsObservationAndDelegatesOwnRequestCommunication(): void
    {
        $repository = new FakeWorkerCommunicationRepository();
        $result = (new RecordWorkerCommunication($repository))->execute('SOL-2026-000010', 8, 'urgent_follow_up', '  No puedo atender al publico.  ');

        self::assertTrue($result);
        self::assertSame(['SOL-2026-000010', 8, 'urgent_follow_up', 'No puedo atender al publico.'], $repository->recorded);
    }

    public function testRejectsUnsupportedCommunicationTypes(): void
    {
        $repository = new FakeWorkerCommunicationRepository();
        try {
            (new RecordWorkerCommunication($repository))->execute('SOL-2026-000010', 8, 'change_priority', null);
            self::fail('Expected communication validation error.');
        } catch (InvalidRequest $exception) {
            self::assertArrayHasKey('type', $exception->errors);
            self::assertNull($repository->recorded);
        }
    }

    public function testReviewRequiresAUsefulDecisionAndDelegatesToRepository(): void
    {
        $repository = new FakeWorkerCommunicationRepository();
        self::assertTrue((new ReviewWorkerCommunication($repository))->execute('SOL-2026-000010', 21, 3, '  Se coordinara con el tecnico.  '));
        self::assertSame(['SOL-2026-000010', 21, 3, 'Se coordinara con el tecnico.'], $repository->reviewed);

        try {
            (new ReviewWorkerCommunication($repository))->execute('SOL-2026-000010', 21, 3, 'no');
            self::fail('Expected review validation error.');
        } catch (InvalidRequest $exception) {
            self::assertArrayHasKey('observation', $exception->errors);
        }
    }
}

final class FakeWorkerCommunicationRepository implements WorkerCommunicationRepository
{
    public ?array $recorded = null;
    public ?array $reviewed = null;

    public function recordOwn(string $code, int $workerId, string $type, ?string $observation): bool
    {
        $this->recorded = [$code, $workerId, $type, $observation];
        return true;
    }

    public function review(string $code, int $communicationId, int $managerId, string $observation): bool
    {
        $this->reviewed = [$code, $communicationId, $managerId, $observation];
        return true;
    }

    public function forManager(string $code): array { return []; }
    public function pendingForManager(int $managerId, int $limit = 5): array { return ['items' => [], 'total' => 0]; }
    public function forWorker(string $code, int $workerId): array { return []; }
    public function forTechnician(string $code, int $technicianId): array { return []; }
}
