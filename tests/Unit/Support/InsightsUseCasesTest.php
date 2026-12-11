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
            'times' => ['avg_to_assignment_seconds' => null, 'assignment_sample' => 0, 'avg_to_first_attention_seconds' => null, 'attention_sample' => 0, 'avg_from_reception_to_first_resolution_seconds' => null, 'reception_resolution_sample' => 0, 'avg_from_attention_to_first_resolution_seconds' => null, 'attention_resolution_sample' => 0],
            'task_states' => [],
            'flow_scope' => ['unsupported_filters' => []],
            'flow' => ['events_with_incomplete_snapshots' => 0],
        ]);
        $result = (new ReportRequests($repo, new RequestFilters()))->summary(['from' => '2026-01-01', 'to' => '2026-02-01']);
        self::assertSame(4, $result['total']);
        self::assertSame(4, $result['statuses'][0]['total']);
    }

    public function testDailyTrendKeepsPeriodBoundariesAndTimeUnits(): void
    {
        $repo = $this->createMock(InsightsRepository::class);
        $repo->method('countFiltered')->willReturn(55);
        $repo->method('countByStatus')->willReturn([['code' => 'resolved', 'name' => 'Resuelta', 'total' => 55]]);
        $daily = [];
        for ($day = 1; $day <= 10; $day++) {
            $date = sprintf('2026-01-%02d', $day);
            $daily[] = ['date' => $date, 'received' => $day, 'resolved_events' => 11 - $day, 'resolved_cases' => 0];
        }
        $repo->method('operationalReport')->willReturn([
            'trend' => $daily,
            'cohort' => ['total' => 55, 'statuses' => [['code' => 'resolved', 'total' => 55]], 'by_category' => [], 'by_area' => [], 'by_priority' => [], 'by_responsible' => [], 'by_type' => [], 'by_channel' => [], 'by_mode' => [], 'waiting_cases' => [], 'effective_date_fallback_count' => 0],
            'by_actor' => [],
            'times' => ['avg_to_assignment_seconds' => 125.0, 'assignment_sample' => 2, 'avg_to_first_attention_seconds' => 7200.0, 'attention_sample' => 3, 'avg_from_reception_to_first_resolution_seconds' => 172800.0, 'reception_resolution_sample' => 4, 'avg_from_attention_to_first_resolution_seconds' => 420.0, 'attention_resolution_sample' => 1],
            'task_states' => [],
            'flow_scope' => ['unsupported_filters' => []],
            'flow' => ['events_with_incomplete_snapshots' => 0],
        ]);

        $summary = (new ReportRequests($repo, new RequestFilters()))->summary(['from' => '2026-01-01', 'to' => '2026-01-10']);
        $bins = $summary['analytics']['bins'];
        self::assertSame([3, 7, 11, 15, 19], array_column($bins, 'received'));
        self::assertSame([19, 15, 11, 7, 3], array_column($bins, 'resolved_events'));
        self::assertSame(55, array_sum(array_column($bins, 'received')));
        self::assertSame(55, array_sum(array_column($bins, 'resolved_events')));
        self::assertSame('2,1 min', $summary['analytics']['time_metrics'][0]['value']);
        self::assertSame('2 h', $summary['analytics']['time_metrics'][1]['value']);
        self::assertSame('2 días', $summary['analytics']['time_metrics'][2]['value']);
        self::assertSame('7 min', $summary['analytics']['time_metrics'][3]['value']);
    }

    public function testPdfHasValidHeaderPageAndSummary(): void
    {
        $pdf = (new PdfReport())->render([['public_code' => 'SOL-2026-000001', 'created_at' => '2026-01-02', 'status_name' => 'Pendiente', 'requester_name' => 'Ana', 'title' => 'Impresora']], 1, [['code' => 'pending', 'name' => 'Pendiente', 'total' => 1]], '2026-01-01', '2026-02-01');
        self::assertStringStartsWith('%PDF-1.4', $pdf);
        self::assertStringContainsString('/Type /Page', $pdf);
        self::assertStringContainsString('/BaseFont /Helvetica-Bold', $pdf);
        self::assertStringContainsString('0.071 0.231 0.439 rg', $pdf);
        self::assertStringContainsString('SOL-2026-000001', $pdf);
        self::assertStringContainsString(iconv('UTF-8', 'Windows-1252', 'Código'), $pdf, 'El texto acentuado debe guardarse en WinAnsi para las fuentes PDF Type 1.');
        self::assertStringContainsString('%%EOF', $pdf);
    }

    public function testPdfPaginatesEmptyNormalAndLargeExportsWithoutDroppingRows(): void
    {
        $report = new PdfReport();
        $previousPageCount = 0;
        foreach ([0, 1, 22, 23, 100] as $count) {
            $rows = [];
            for ($index = 1; $index <= $count; $index++) {
                $rows[] = [
                    'public_code' => sprintf('SOL-2026-%06d', $index),
                    'created_at' => '2026-11-02 09:30:00',
                    'status_name' => 'In progress',
                    'requester_name' => 'Solicitante de prueba ' . $index,
                    'title' => 'Synthetic case ' . $index,
                ];
            }
            $pdf = $report->render($rows, $count, [], '2026-11-01', '2026-11-30');
            $pageCount = substr_count($pdf, '/Type /Page /Parent 2 0 R');
            self::assertGreaterThanOrEqual(1, $pageCount, "Debe generar una página para {$count} filas.");
            self::assertGreaterThanOrEqual($previousPageCount, $pageCount, 'Agregar filas no debe reducir la cantidad de páginas.');
            self::assertSame($count, substr_count($pdf, 'SOL-2026-'), "No deben perderse códigos para {$count} filas.");
            self::assertStringContainsString($count === 0 ? 'No hay registros que coincidan con los filtros.' : 'Synthetic case 1', $pdf);
            self::assertStringContainsString('%%EOF', $pdf);
            $previousPageCount = $pageCount;
        }
    }

    public function testPdfWrapsLongContextAndDescriptorAndKeepsAllContent(): void
    {
        $longTitle = 'INICIO-' . str_repeat('connectivity-network-', 180) . '-FIN';
        $longContext = 'CONTEXT-START ' . str_repeat('operational note ', 100) . ' CONTEXT-END';
        $pdf = (new PdfReport())->render([[
            'public_code' => 'SOL-2026-900001',
            'created_at' => '2026-11-02 09:30:00',
            'status_name' => 'In progress',
            'requester_name' => 'Solicitante de prueba',
            'title' => $longTitle,
        ]], 1, [['code' => 'waiting', 'name' => 'En espera', 'total' => 1]], '2026-11-01', '2026-11-30', context: [$longContext]);

        self::assertStringContainsString('SOL-2026-900001', $pdf);
        self::assertStringContainsString('INICIO-', $pdf);
        self::assertStringContainsString('-FIN', $pdf);
        self::assertStringContainsString('CONTEXT-START', $pdf);
        self::assertStringContainsString('CONTEXT-END', $pdf);
        self::assertGreaterThan(1, substr_count($pdf, '/Type /Page /Parent 2 0 R'));
        preg_match_all('/\b\d+(?:\.\d+)?\s+(-?\d+(?:\.\d+)?)\s+Td\b/', $pdf, $coordinates);
        self::assertNotEmpty($coordinates[1]);
        foreach ($coordinates[1] as $y) {
            self::assertGreaterThanOrEqual(20, (float) $y, 'El contenido textual debe permanecer dentro de la página.');
            self::assertLessThanOrEqual(820, (float) $y, 'El contenido textual debe permanecer dentro de la página.');
        }
    }
}
