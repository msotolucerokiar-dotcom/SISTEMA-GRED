<?php

declare(strict_types=1);

namespace App\Application\Support;

use App\Domain\Support\InsightsRepository;

final class ReportRequests
{
    public function __construct(private readonly InsightsRepository $insights, private readonly RequestFilters $parser) {}

    /** @param array<string,mixed> $input @return array{filters:array<string,mixed>,total:int,statuses:list<array{code:string,name:string,total:int}>,operational:array<string,mixed>} */
    public function summary(array $input): array
    {
        $filters = $this->parser->fromInput($input, true);
        $operational = $this->insights->operationalReport($filters);
        $analytics = $this->analytics($filters, $operational);
        $registeredFilters = $filters;
        $registeredFilters['date_basis'] = 'captured';
        return [
            'filters' => $filters,
            'total' => $this->insights->countFiltered($filters),
            'registered_total' => $this->insights->countFiltered($registeredFilters),
            'statuses' => $this->insights->countByStatus($filters),
            'operational' => $operational,
            'analytics' => $analytics,
            'sample' => $this->insights->listFiltered($filters, 10, 0),
        ];
    }

    /** @param array<string,mixed> $filters @param array<string,mixed> $operational @return array<string,mixed> */
    private function analytics(array $filters, array $operational): array
    {
        $zone = new \DateTimeZone('America/Lima');
        $start = new \DateTimeImmutable((string) $filters['from'], $zone);
        $end = new \DateTimeImmutable((string) $filters['to'], $zone);
        $days = max(1, (int) $start->diff($end)->days + 1);
        $count = min(5, $days);
        $bins = [];
        for ($index = 0; $index < $count; $index++) {
            $from = $start->modify('+' . (int) floor($index * $days / $count) . ' days');
            $to = $start->modify('+' . ((int) floor(($index + 1) * $days / $count) - 1) . ' days');
            $bins[$index] = ['label' => $from->format('d/m') . ($from->format('Y-m-d') === $to->format('Y-m-d') ? '' : '–' . $to->format('d/m')), 'received' => 0, 'resolved_events' => 0];
        }
        foreach ($operational['trend'] as $day) {
            $trendDate = new \DateTimeImmutable($day['date'], $zone);
            $offset = max(0, (int) $start->diff($trendDate)->format('%r%a'));
            if ($offset >= $days) { continue; }
            $index = min($count - 1, (int) floor($offset * $count / $days));
            $bins[$index]['received'] += $day['received'];
            $bins[$index]['resolved_events'] += $day['resolved_events'];
        }
        $asMap = static function (array $rows, string $value): array {
            $result = [];
            foreach ($rows as $row) { $result[$row['name']] = (int) $row[$value]; }
            return $result;
        };
        $statusCounts = array_column($operational['cohort']['statuses'], 'total', 'code');
        $times = $operational['times'];
        $timeMetrics = [
            ['key' => 'avg_to_assignment_seconds', 'sample' => 'assignment_sample', 'label' => 'Recepción a primera asignación', 'description' => 'Tiempo transcurrido; no equivale a horas de trabajo.'],
            ['key' => 'avg_to_first_attention_seconds', 'sample' => 'attention_sample', 'label' => 'Recepción a primer inicio de atención', 'description' => 'Tiempo transcurrido desde la fecha efectiva o la fecha de registro alternativa.'],
            ['key' => 'avg_from_reception_to_first_resolution_seconds', 'sample' => 'reception_resolution_sample', 'label' => 'Recepción a primera resolución', 'description' => 'Tiempo transcurrido; incluye esperas.'],
            ['key' => 'avg_from_attention_to_first_resolution_seconds', 'sample' => 'attention_resolution_sample', 'label' => 'Inicio de atención a primera resolución', 'description' => 'Tiempo transcurrido entre el primer inicio y la primera resolución; incluye esperas.'],
        ];
        foreach ($timeMetrics as &$metric) {
            $metric['value'] = self::formatElapsed($times[$metric['key']] ?? null);
            $metric['sample_size'] = (int) ($times[$metric['sample']] ?? 0);
            $metric['sample_label'] = $metric['sample_size'] . ' ' . ($metric['sample_size'] === 1 ? 'solicitud' : 'solicitudes');
        }
        unset($metric);
        $leadingCategories = array_slice($operational['cohort']['by_category'], 0, 2);
        $leadingAreas = array_slice($operational['cohort']['by_area'], 0, 2);
        $peakBin = null;
        foreach ($bins as $bin) { if ($peakBin === null || $bin['received'] > $peakBin['received']) { $peakBin = $bin; } }
        $leadingCategoryCount = array_sum(array_column($leadingCategories, 'total'));
        $leadingAreaCount = array_sum(array_column($leadingAreas, 'total'));
        return [
            'bins' => $bins,
            'areas' => $asMap($operational['cohort']['by_area'], 'total'),
            'categories' => $asMap($operational['cohort']['by_category'], 'total'),
            'priorities' => $asMap($operational['cohort']['by_priority'], 'total'),
            'responsibles' => $asMap($operational['cohort']['by_responsible'], 'total'),
            'types' => $operational['cohort']['by_type'],
            'channels' => $operational['cohort']['by_channel'],
            'modalities' => $operational['cohort']['by_mode'],
            'authors' => $operational['by_actor'],
            'recent' => $this->insights->listFiltered($filters, 10, 0),
            'status_counts' => array_map('intval', $statusCounts),
            'open_at_cutoff' => (int) ($statusCounts['pending'] ?? 0) + (int) ($statusCounts['in_progress'] ?? 0) + (int) ($statusCounts['waiting'] ?? 0),
            'times' => $operational['times'],
            'time_metrics' => $timeMetrics,
            'wait_cases' => $operational['cohort']['waiting_cases'] ?? [],
            'task_states' => $operational['task_states'],
            'fallback_effective_dates' => $operational['cohort']['effective_date_fallback_count'],
            'unsupported_event_filters' => $operational['flow_scope']['unsupported_filters'],
            'events_with_incomplete_snapshots' => (int) ($operational['flow']['events_with_incomplete_snapshots'] ?? 0),
            'analysis' => [
                'category_names' => implode(' y ', array_column($leadingCategories, 'name')),
                'category_count' => $leadingCategoryCount,
                'category_share' => number_format(100 * $leadingCategoryCount / max(1, (int) $operational['cohort']['total']), 1, ',', '') . ' %',
                'area_names' => implode(' y ', array_column($leadingAreas, 'name')),
                'area_count' => $leadingAreaCount,
                'area_share' => number_format(100 * $leadingAreaCount / max(1, (int) $operational['cohort']['total']), 1, ',', '') . ' %',
                'peak_bin' => $peakBin,
                'leading_category' => $operational['cohort']['by_category'][0]['name'] ?? null,
            ],
        ];
    }

    /** @param array<string,mixed> $input @return array{filters:array<string,mixed>,total:int,statuses:list<array{code:string,name:string,total:int}>,rows:iterable<array<string,mixed>>} */
    public function queueExport(array $input): array
    {
        $filters = $this->parser->fromInput($input);
        return [
            'filters' => $filters,
            'total' => $this->insights->countFiltered($filters),
            'statuses' => $this->insights->countByStatus($filters),
            'rows' => $this->insights->exportFiltered($filters),
        ];
    }

    /** @param array<string,mixed> $filters @return iterable<array<string,mixed>> */
    public function rows(array $filters): iterable { return $this->insights->exportFiltered($filters); }

    private static function formatElapsed(mixed $seconds): string
    {
        if (!is_numeric($seconds) || (float) $seconds < 0) { return 'Sin datos'; }
        $seconds = (float) $seconds;
        if ($seconds < 3600) { return self::formatNumber($seconds / 60, 'min'); }
        if ($seconds < 86400) { return self::formatNumber($seconds / 3600, 'h'); }
        return self::formatNumber($seconds / 86400, 'días');
    }

    private static function formatNumber(float $value, string $unit): string
    {
        $formatted = number_format($value, $value < 10 ? 1 : 0, ',', '');
        if (str_contains($formatted, ',')) { $formatted = rtrim(rtrim($formatted, '0'), ','); }
        return ($formatted === '' ? '0' : $formatted) . ' ' . $unit;
    }
}
