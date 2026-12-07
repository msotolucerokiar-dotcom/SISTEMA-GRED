<?php

declare(strict_types=1);

namespace App\Tests\Unit\Support;

use App\Application\Support\GetRequestHistory;
use App\Application\Support\InvalidRequest;
use App\Application\Support\ReportRequests;
use App\Application\Support\RequestFilters;
use App\Application\Support\SearchRequests;
use App\Domain\Support\InsightsRepository;
use App\Infrastructure\Reporting\PdfReport;
use PHPUnit\Framework\TestCase;

final class InsightsUseCasesTest extends TestCase
{
    public function testSearchPaginatesAndPassesValidatedFilters(): void
    {
        $repo = $this->createMock(InsightsRepository::class);
        $repo->method('countFiltered')->willReturn(23);
        $repo->expects(self::once())->method('listFiltered')->with(self::callback(static fn (array $filters): bool => $filters['status'] === 2 && $filters['search'] === 'SOL'), 10, 20)->willReturn([]);
        $result = (new SearchRequests($repo, new RequestFilters()))->execute(['status' => '2', 'search' => ' SOL '], 99);
        self::assertSame(3, $result['page']);
        self::assertSame(23, $result['total']);
    }

    public function testRejectsInvalidDateAndLongReportRange(): void
    {
        $filters = new RequestFilters();
        try {
            $filters->fromInput(['from' => '2026-02-30']);
            self::fail('Expected invalid date');
        } catch (InvalidRequest $exception) {
            self::assertArrayHasKey('from', $exception->errors);
        }
        $this->expectException(InvalidRequest::class);
        $filters->fromInput(['from' => '2024-01-01', 'to' => '2026-01-01'], true);
    }

    public function testUrgentOpenFiltersAreValidated(): void
    {
        $filters = (new RequestFilters())->fromInput(['priority' => '4', 'open' => '1']);
        self::assertSame(4, $filters['priority']);
        self::assertTrue($filters['open']);
        foreach ([['priority' => 'abc'], ['open' => 'wrong']] as $input) {
            try { (new RequestFilters())->fromInput($input); self::fail('El filtro inválido debe rechazarse.'); }
            catch (InvalidRequest $exception) { self::assertNotEmpty($exception->errors); }
        }
    }

    public function testReportCountsAndHistoryScope(): void
    {
        $repo = $this->createMock(InsightsRepository::class);
        $repo->expects(self::once())->method('historyForWorker')->with('SOL-2026-000001', 7)->willReturn([['action' => 'created']]);
        self::assertCount(1, (new GetRequestHistory($repo))->forWorker('SOL-2026-000001', 7));
        $repo->method('countFiltered')->willReturn(4);
        $repo->method('countByStatus')->willReturn([['code' => 'pending', 'name' => 'Pendiente', 'total' => 4]]);
        $repo->method('operationalReport')->willReturn([
            'trend' => [],
            'cohort' => ['total' => 4, 'statuses' => [['code' => 'pending', 'total' => 4]], 'by_category' => [], 'by_area' => [], 'by_priority' => [], 'by_responsible' => [], 'by_type' => [], 'by_channel' => [], 'by_mode' => [], 'waiting_cases' => [], 'effective_date_fallback_count' => 0],
            'by_actor' => [],
            'times' => ['avg_to_assignment_seconds' => null, 'assignment_sample' => 0, 'avg_to_first_attention_seconds' => null, 'attention_sample' => 0, 'avg_to_first_resolution_seconds' => null, 'resolution_sample' => 0],
            'task_states' => [],
            'flow_scope' => ['unsupported_filters' => []],
            'flow' => ['events_with_incomplete_snapshots' => 0],
        ]);
        $result = (new ReportRequests($repo, new RequestFilters()))->summary(['from' => '2026-01-01', 'to' => '2026-02-01']);
        self::assertSame(4, $result['total']);
        self::assertSame(4, $result['statuses'][0]['total']);
    }

    public function testPdfHasValidHeaderPageAndSummary(): void
    {
        $pdf = (new PdfReport())->render([['public_code' => 'SOL-2026-000001', 'created_at' => '2026-01-02', 'status_name' => 'Pendiente', 'requester_name' => 'Ana', 'title' => 'Impresora']], 1, [['code' => 'pending', 'name' => 'Pendiente', 'total' => 1]], '2026-01-01', '2026-02-01');
        self::assertStringStartsWith('%PDF-1.4', $pdf);
        self::assertStringContainsString('/Type /Page', $pdf);
        self::assertStringContainsString('/BaseFont /Helvetica-Bold', $pdf);
        self::assertStringContainsString('0.035 0.29 0.38 rg', $pdf);
        self::assertStringContainsString('SOL-2026-000001', $pdf);
        self::assertStringContainsString('%%EOF', $pdf);
    }
}
