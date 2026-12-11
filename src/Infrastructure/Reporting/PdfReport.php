<?php

declare(strict_types=1);

namespace App\Infrastructure\Reporting;

final class PdfReport
{
    private const BOTTOM = 62.0;
    private const LINE_HEIGHT = 10.5;

    /** @param iterable<array<string,mixed>> $rows @param list<array{code:string,name:string,total:int}> $statuses @param list<string> $context */
    public function render(iterable $rows, int $total, array $statuses, string $from, string $to, string $title = 'Reporte de solicitudes', string $descriptorHeading = 'Solicitante / Asunto', string $statusHeading = 'Estado', array $context = []): string
    {
        $statusLines = $this->wrap(implode('  |  ', array_map(
            static fn (array $item): string => $item['name'] . ': ' . $item['total'],
            $statuses,
        )), 108);
        $contextLines = [];
        if ($statusLines !== ['']) {
            $contextLines[] = 'Situación actual por estado:';
            array_push($contextLines, ...$statusLines);
        }
        foreach ($context as $line) {
            array_push($contextLines, ...$this->wrap((string) $line, 108));
        }

        $pages = [];
        $page = $this->newPage();
        $cursor = $page['cursor'];
        foreach ($contextLines as $line) {
            if ($cursor - self::LINE_HEIGHT < self::BOTTOM + 22) {
                $pages[] = $page;
                $page = $this->newPage();
                $cursor = $page['cursor'];
            }
            $page['context'][] = $line;
            $cursor -= self::LINE_HEIGHT;
        }

        if ($cursor - 34 < self::BOTTOM + 12) {
            $pages[] = $page;
            $page = $this->newPage();
            $cursor = $page['cursor'];
        }
        $page['table_header'] = true;
        $cursor -= 27;

        $rowCount = 0;
        foreach ($rows as $row) {
            $rowCount++;
            $columns = [
                $this->wrap((string) ($row['public_code'] ?? ''), 18),
                $this->wrap(substr((string) ($row['created_at'] ?? ''), 0, 10), 12),
                $this->wrap((string) ($row['status_name'] ?? ''), 18),
                $this->wrap(trim((string) ($row['requester_name'] ?? '') . ' / ' . (string) ($row['title'] ?? ''), ' /'), 44),
            ];
            $lineCount = max(1, ...array_map('count', $columns));
            $offset = 0;
            while ($offset < $lineCount) {
                if ($cursor - self::LINE_HEIGHT < self::BOTTOM + 4) {
                    $pages[] = $page;
                    $page = $this->newPage(true);
                    $cursor = $page['cursor'] - 27;
                }
                $available = max(1, (int) floor(($cursor - self::BOTTOM - 4) / self::LINE_HEIGHT));
                $chunkSize = min($lineCount - $offset, $available);
                $page['rows'][] = ['columns' => $columns, 'offset' => $offset, 'count' => $chunkSize];
                $offset += $chunkSize;
                $cursor -= $chunkSize * self::LINE_HEIGHT + 7;
            }
        }

        if ($rowCount === 0) {
            if ($cursor - 28 < self::BOTTOM + 4) {
                $pages[] = $page;
                $page = $this->newPage(true);
                $cursor = $page['cursor'] - 27;
            }
            if (!$page['table_header']) {
                $page['table_header'] = true;
            }
            $page['empty'] = true;
        }
        $pages[] = $page;

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $pageIds = [];
        $nextId = 5;
        foreach ($pages as $index => $page) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageIds[] = $pageId . ' 0 R';
            $content = $this->pageContent($page, $index + 1, count($pages), $total, $from, $to, $title, $descriptorHeading, $statusHeading);
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $contentId . ' 0 R >>';
            $objects[$contentId] = '<< /Length ' . strlen($content) . ">>\nstream\n" . $content . "\nendstream";
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $pageIds) . '] /Count ' . count($pages) . ' >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $size = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        for ($id = 1; $id < $size; $id++) { $pdf .= sprintf('%010d 00000 n ', $offsets[$id]) . "\n"; }
        return $pdf . "trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
    }

    /** @return array{context:list<string>,rows:list<array<string,mixed>>,table_header:bool,empty:bool,cursor:float} */
    private function newPage(bool $repeatTableHeader = false): array
    {
        return ['context' => [], 'rows' => [], 'table_header' => $repeatTableHeader, 'empty' => false, 'cursor' => 724.0];
    }

    /** @param array<string,mixed> $page */
    private function pageContent(array $page, int $pageNumber, int $pageCount, int $total, string $from, string $to, string $title, string $descriptorHeading, string $statusHeading): string
    {
        $commands = [
            '0.071 0.231 0.439 rg 0 785 595 57 re f',
            'BT /F2 17 Tf 40 813 Td (' . $this->pdfText($this->short($title, 66)) . ') Tj ET',
            '0.08 0.20 0.29 rg',
            'BT /F2 10 Tf 40 758 Td (Periodo: ' . $this->pdfText($from . ' al ' . $to) . ') Tj ET',
            'BT /F1 9 Tf 40 742 Td (Total de solicitudes: ' . max(0, $total) . ') Tj ET',
        ];
        $y = 724.0;
        foreach ($page['context'] as $line) {
            $commands[] = 'BT /F1 8 Tf 40 ' . $y . ' Td (' . $this->pdfText($line) . ') Tj ET';
            $y -= self::LINE_HEIGHT;
        }
        if ($page['table_header']) {
            $commands[] = '0.91 0.95 0.97 rg 32 ' . ($y - 7) . ' 531 21 re f';
            $commands[] = '0.12 0.23 0.32 rg';
            $commands[] = 'BT /F2 8 Tf 40 ' . ($y - 1) . ' Td (' . $this->pdfText('Código') . ') Tj ET';
            $commands[] = 'BT /F2 8 Tf 142 ' . ($y - 1) . ' Td (' . $this->pdfText('Registro') . ') Tj ET';
            $commands[] = 'BT /F2 8 Tf 211 ' . ($y - 1) . ' Td (' . $this->pdfText($this->short($statusHeading, 16)) . ') Tj ET';
            $commands[] = 'BT /F2 8 Tf 315 ' . ($y - 1) . ' Td (' . $this->pdfText($this->short($descriptorHeading, 40)) . ') Tj ET';
            $y -= 27;
        }
        if ($page['empty']) {
            $commands[] = '0.34 0.43 0.52 rg BT /F1 9 Tf 40 ' . $y . ' Td (' . $this->pdfText('No hay registros que coincidan con los filtros.') . ') Tj ET';
        }
        foreach ($page['rows'] as $rowIndex => $chunk) {
            $commands[] = '0.84 0.89 0.92 RG 32 ' . ($y - 5) . ' m 563 ' . ($y - 5) . ' l S';
            $x = [40, 142, 211, 315];
            foreach ($chunk['columns'] as $columnIndex => $lines) {
                for ($line = 0; $line < $chunk['count']; $line++) {
                    $text = $lines[$chunk['offset'] + $line] ?? '';
                    if ($columnIndex === 0 && $chunk['offset'] > 0 && $line === 0) { $text .= ' (cont.)'; }
                    if ($text === '') { continue; }
                    $font = $columnIndex === 0 ? '/F2' : '/F1';
                    $commands[] = '0.12 0.23 0.32 rg BT ' . $font . ' 8 Tf ' . $x[$columnIndex] . ' ' . ($y - $line * self::LINE_HEIGHT) . ' Td (' . $this->pdfText($text) . ') Tj ET';
                }
            }
            $y -= $chunk['count'] * self::LINE_HEIGHT + 7;
        }
        $commands[] = '0.84 0.89 0.92 RG 32 43 m 563 43 l S';
        $commands[] = '0.36 0.45 0.52 rg BT /F1 8 Tf 40 28 Td (' . $this->pdfText('CSI GRED Lambayeque  |  Generado ' . date('Y-m-d')) . ') Tj ET';
        $commands[] = 'BT /F2 8 Tf 515 28 Td (' . $pageNumber . ' / ' . $pageCount . ') Tj ET';
        return implode("\n", $commands);
    }

    /** @return list<string> */
    private function wrap(string $value, int $width): array
    {
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
        if ($value === '') { return ['']; }
        $words = preg_split('/\s+/u', $value) ?: [$value];
        $lines = [];
        $line = '';
        foreach ($words as $word) {
            $parts = mb_strwidth($word, 'UTF-8') > $width ? $this->splitWord($word, $width) : [$word];
            foreach ($parts as $part) {
                $candidate = $line === '' ? $part : $line . ' ' . $part;
                if ($line !== '' && mb_strwidth($candidate, 'UTF-8') > $width) {
                    $lines[] = $line;
                    $line = $part;
                } else {
                    $line = $candidate;
                }
            }
        }
        if ($line !== '') { $lines[] = $line; }
        return $lines === [] ? [''] : $lines;
    }

    /** @return list<string> */
    private function splitWord(string $word, int $width): array
    {
        $parts = [];
        $part = '';
        foreach (preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $character) {
            if ($part !== '' && mb_strwidth($part . $character, 'UTF-8') > $width) {
                $parts[] = $part;
                $part = '';
            }
            $part .= $character;
        }
        if ($part !== '') { $parts[] = $part; }
        return $parts;
    }

    private function short(string $value, int $max): string
    {
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
        return mb_strimwidth($value, 0, $max, '…', 'UTF-8');
    }

    private function pdfText(string $value): string
    {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded === false ? '' : $encoded);
    }
}
