<?php

declare(strict_types=1);

namespace App\Infrastructure\Reporting;

final class PdfReport
{
    /** @param iterable<array<string,mixed>> $rows @param list<array{code:string,name:string,total:int}> $statuses @param list<string> $context */
    public function render(iterable $rows, int $total, array $statuses, string $from, string $to, string $title = 'Reporte de solicitudes', string $descriptorHeading = 'Solicitante / Asunto', string $statusHeading = 'Estado', array $context = []): string
    {
        $pages = [];
        $pageRows = [];
        foreach ($rows as $row) {
            $pageRows[] = $row;
            if (count($pageRows) >= 22) {
                $pages[] = $pageRows;
                $pageRows = [];
            }
        }
        if ($pageRows !== [] || $pages === []) { $pages[] = $pageRows; }

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
        ];
        $pageIds = [];
        $nextId = 5;
        foreach ($pages as $pageNumber => $pageRows) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageIds[] = $pageId . ' 0 R';
            $content = $this->pageContent($pageRows, $pageNumber + 1, count($pages), $total, $statuses, $from, $to, $title, $descriptorHeading, $statusHeading, $context);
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

    /** @param list<array<string,mixed>> $rows @param list<array{code:string,name:string,total:int}> $statuses @param list<string> $context */
    private function pageContent(array $rows, int $page, int $pageCount, int $total, array $statuses, string $from, string $to, string $title, string $descriptorHeading, string $statusHeading, array $context): string
    {
        $commands = [
            '0.035 0.29 0.38 rg 0 785 595 57 re f',
            'BT /F2 17 Tf 40 813 Td (' . $this->pdfText($this->short($title, 64)) . ') Tj ET',
            '0.08 0.20 0.29 rg',
            'BT /F2 10 Tf 40 758 Td (Periodo: ' . $this->pdfText($from . ' al ' . $to) . ') Tj ET',
            'BT /F1 9 Tf 40 742 Td (Total de solicitudes: ' . $total . ') Tj ET',
        ];
        $statusText = implode('  |  ', array_map(static fn (array $item): string => $item['name'] . ': ' . $item['total'], $statuses));
        $commands[] = 'BT /F1 8 Tf 40 727 Td (' . $this->pdfText($this->short($statusText, 112)) . ') Tj ET';
        $y = 706;
        foreach ($context as $line) {
            foreach ($this->wrap((string) $line, 104) as $wrapped) {
                $commands[] = 'BT /F1 8 Tf 40 ' . $y . ' Td (' . $this->pdfText($wrapped) . ') Tj ET';
                $y -= 12;
            }
        }
        $y -= 6;
        $commands[] = '0.91 0.95 0.97 rg 32 ' . ($y - 7) . ' 531 20 re f';
        $commands[] = '0.12 0.23 0.32 rg';
        $header = sprintf('%-18s %-11s %-15s %s', 'Codigo', 'Registro', $this->short($statusHeading, 15), $this->short($descriptorHeading, 30));
        $commands[] = 'BT /F2 8 Tf 40 ' . ($y - 1) . ' Td (' . $this->pdfText($header) . ') Tj ET';
        $y -= 28;
        foreach ($rows as $row) {
            $text = sprintf('%-18s %-11s %-15s %s',
                $this->short((string) ($row['public_code'] ?? ''), 18),
                substr((string) ($row['created_at'] ?? ''), 0, 10),
                $this->short((string) ($row['status_name'] ?? ''), 15),
                $this->short((string) ($row['requester_name'] ?? '') . ' / ' . (string) ($row['title'] ?? ''), 43)
            );
            $commands[] = '0.84 0.89 0.92 RG 32 ' . ($y - 5) . ' m 563 ' . ($y - 5) . ' l S';
            $commands[] = '0.12 0.23 0.32 rg BT /F1 8 Tf 40 ' . $y . ' Td (' . $this->pdfText($text) . ') Tj ET';
            $y -= 19;
        }
        $commands[] = '0.84 0.89 0.92 RG 32 43 m 563 43 l S';
        $commands[] = '0.36 0.45 0.52 rg BT /F1 8 Tf 40 28 Td (CSI GRED Lambayeque  |  Generado ' . date('Y-m-d') . ') Tj ET';
        $commands[] = 'BT /F2 8 Tf 515 28 Td (' . $page . ' / ' . $pageCount . ') Tj ET';
        return implode("\n", $commands);
    }

    /** @return list<string> */
    private function wrap(string $value, int $width): array
    {
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
        if ($value === '') { return ['']; }
        return explode("\n", wordwrap($value, $width, "\n", true));
    }

    private function short(string $value, int $max): string
    {
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
        return mb_strimwidth($value, 0, $max, '…');
    }

    private function pdfText(string $value): string
    {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded === false ? '' : $encoded);
    }
}
