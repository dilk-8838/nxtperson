<?php

namespace App\Services;

class CataloguePdfService
{
    private const OFFICIAL_PDF_RELATIVE_PATH = 'app/catalogue/nxtperson-official-catalogue.pdf';

    public function __construct(
        private readonly CatalogueDataService $catalogueDataService
    ) {}

    /**
     * Return either the owner-uploaded official catalogue PDF (fixed safe path)
     * or a dynamically generated branded A4 PDF 1.4 document built from the
     * shared CatalogueDataService dataset.
     *
     * @return array{bytes: string, filename: string, source: string}
     */
    public function getCataloguePdf(): array
    {
        $officialPath = storage_path(self::OFFICIAL_PDF_RELATIVE_PATH);
        if (is_file($officialPath) && is_readable($officialPath)) {
            $bytes = (string) file_get_contents($officialPath);
            if (str_starts_with($bytes, '%PDF-')) {
                return [
                    'bytes' => $bytes,
                    'filename' => 'NxtPerson-Official-Products-Catalogue.pdf',
                    'source' => 'official',
                ];
            }
        }

        return [
            'bytes' => $this->generateDynamicPdf(),
            'filename' => 'NxtPerson-Products-Catalogue.pdf',
            'source' => 'dynamic',
        ];
    }

    /**
     * Zero-dependency pure-PHP A4 PDF 1.4 generator (safe local output,
     * zero remote resource fetches, ASCII/WinAnsi escaped dynamic text).
     */
    private function generateDynamicPdf(): string
    {
        $verticals = $this->catalogueDataService->getVerticals();
        $generatedDate = now()->format('d M Y');
        $pages = [];

        // Page 1: Branded Cover + Table of Contents
        $cover = [];
        $cover[] = $this->pdfRect(0, 742, 595.28, 100, 0.047, 0.212, 0.357); // #0c365b top band
        $cover[] = $this->pdfRect(0, 736, 198.4, 6, 0.114, 0.306, 0.847);     // #1d4ed8 blue (IT)
        $cover[] = $this->pdfRect(198.4, 736, 198.4, 6, 0.0, 0.529, 0.353);   // #00875a green (Agriculture)
        $cover[] = $this->pdfRect(396.8, 736, 198.48, 6, 0.918, 0.345, 0.047); // #ea580c orange (Packaging)
        $cover[] = $this->pdfText(48, 796, 'NXTPERSON PRIVATE LIMITED', 18, 'F2', 1, 1, 1);
        $cover[] = $this->pdfText(48, 772, 'Master Products & Solutions Catalogue', 13, 'F1', 0.80, 0.88, 0.96);

        $cover[] = $this->pdfText(48, 670, 'Corporate Product Directory', 26, 'F2', 0.047, 0.212, 0.357);
        $cover[] = $this->pdfText(48, 642, 'IT & Technology Service  |  Agriculture & Agritech  |  Packaging & Paper Products', 11, 'F1', 0.20, 0.25, 0.33);
        $cover[] = $this->pdfText(48, 616, 'Generated Revision: '.$generatedDate.' (English edition)', 10, 'F1', 0.39, 0.45, 0.55);

        $cover[] = $this->pdfRect(48, 520, 499.28, 72, 0.973, 0.980, 0.988);
        $cover[] = $this->pdfText(64, 568, 'Company Introduction', 12, 'F2', 0.047, 0.212, 0.357);
        foreach ($this->wrapText('Nxtperson Private Limited operates across IT & Technology Service, Agriculture & Agritech, and Packaging & Paper Products to deliver practical, transparent, and scalable commercial solutions.', 82) as $i => $line) {
            $cover[] = $this->pdfText(64, 548 - ($i * 14), $line, 10, 'F1', 0.20, 0.25, 0.33);
        }

        $cover[] = $this->pdfText(48, 480, 'Table of Contents', 14, 'F2', 0.047, 0.212, 0.357);
        $tocY = 452;
        foreach ($verticals as $idx => $v) {
            $pageNum = $idx + 2;
            $cover[] = $this->pdfText(60, $tocY, ($idx + 1).'. '.$v['title'], 11, 'F2', 0.047, 0.212, 0.357);
            $cover[] = $this->pdfText(485, $tocY, 'Page '.$pageNum, 10, 'F1', 0.39, 0.45, 0.55);
            $cover[] = $this->pdfText(74, $tocY - 14, $v['subtitle'], 9, 'F1', 0.39, 0.45, 0.55);
            $tocY -= 40;
        }

        $cover[] = $this->pdfRect(48, 120, 499.28, 100, 0.973, 0.980, 0.988);
        $cover[] = $this->pdfText(64, 196, 'Contact Information', 12, 'F2', 0.047, 0.212, 0.357);
        $cover[] = $this->pdfText(64, 176, 'Head Office: 38/446, Saragam Apartment, C P Nagar Road, Naranpura, Ahmedabad 380063, Gujarat', 9, 'F1', 0.20, 0.25, 0.33);
        $cover[] = $this->pdfText(64, 160, 'Registered Office: CS 5500, Ode Bazar, Ta. Umreth, Dist. Anand 388220, Gujarat', 9, 'F1', 0.20, 0.25, 0.33);
        $cover[] = $this->pdfText(64, 144, 'Email: info@nxtperson.com  |  Website: https://nxtperson.com', 9, 'F1', 0.0, 0.529, 0.353);
        $pages[] = $cover;

        // Vertical Content Pages (one dedicated section page per vertical)
        foreach ($verticals as $v) {
            [$r, $g, $b] = $this->hexToRgb($v['hex']);
            $cmds = [];
            $cmds[] = $this->pdfRect(0, 776, 595.28, 66, 0.047, 0.212, 0.357);
            $cmds[] = $this->pdfRect(0, 770, 595.28, 6, $r, $g, $b);
            $cmds[] = $this->pdfText(48, 804, $v['title'], 16, 'F2', 1, 1, 1);
            $cmds[] = $this->pdfText(48, 787, $v['subtitle'], 9, 'F1', 0.85, 0.90, 0.95);

            $y = 738;
            if (empty($v['items'])) {
                $cmds[] = $this->pdfText(48, $y, 'No published items are currently seeded in this vertical.', 10, 'F1', 0.39, 0.45, 0.55);
            } else {
                foreach ($v['items'] as $item) {
                    if ($y < 95) {
                        $pages[] = $cmds;
                        $cmds = [];
                        $cmds[] = $this->pdfRect(0, 816, 595.28, 26, 0.047, 0.212, 0.357);
                        $cmds[] = $this->pdfText(48, 825, $v['title'].' (continued)', 10, 'F2', 1, 1, 1);
                        $y = 786;
                    }
                    $cmds[] = $this->pdfRect(48, $y - 44, 499.28, 52, 0.973, 0.980, 0.988);
                    $cmds[] = $this->pdfRect(48, $y - 44, 4, 52, $r, $g, $b);
                    $cmds[] = $this->pdfText(62, $y - 6, $item['name'], 11, 'F2', 0.047, 0.212, 0.357);
                    $meta = 'Category: '.$item['category'];
                    if (! empty($item['spec'])) {
                        $meta .= '  |  Pack: '.$item['spec'];
                    }
                    if (! empty($item['brand'])) {
                        $meta .= '  |  Brand: '.$item['brand'];
                    }
                    $cmds[] = $this->pdfText(62, $y - 20, $meta, 8.5, 'F1', $r, $g, $b);
                    $descLine = $this->wrapText($item['description'], 86)[0] ?? '';
                    $cmds[] = $this->pdfText(62, $y - 34, $descLine, 9, 'F1', 0.20, 0.25, 0.33);
                    $y -= 62;
                }
            }

            $pages[] = $cmds;
        }

        $totalPages = count($pages);
        foreach ($pages as $idx => &$cmds) {
            $cmds[] = $this->pdfRect(48, 44, 499.28, 0.75, 0.85, 0.88, 0.91);
            $cmds[] = $this->pdfText(48, 28, 'Nxtperson Private Limited  |  info@nxtperson.com  |  Revised '.$generatedDate, 8, 'F1', 0.45, 0.50, 0.58);
            $cmds[] = $this->pdfText(495, 28, 'Page '.($idx + 1).' of '.$totalPages, 8, 'F2', 0.30, 0.36, 0.44);
        }
        unset($cmds);

        return $this->assemblePdf($pages);
    }

    /**
     * @param  array<int, array<int, string>>  $pages
     */
    private function assemblePdf(array $pages): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $pageRefs = [];
        $nextId = 5;
        foreach ($pages as $cmds) {
            $content = implode("\n", $cmds);
            $contentId = $nextId++;
            $pageId = $nextId++;
            $objects[$contentId] = '<< /Length '.strlen($content)." >>\nstream\n{$content}\nendstream";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >>";
            $pageRefs[] = "{$pageId} 0 R";
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageRefs).'] /Count '.count($pageRefs).' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $maxId = max(array_keys($objects));
        $pdf .= "xref\n0 ".($maxId + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxId; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size ".($maxId + 1)." /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        return $pdf;
    }

    private function pdfRect(float $x, float $y, float $w, float $h, float $r, float $g, float $b): string
    {
        return sprintf('%.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f', $r, $g, $b, $x, $y, $w, $h);
    }

    private function pdfText(float $x, float $y, string $text, float $size, string $font, float $r, float $g, float $b): string
    {
        $safe = $this->escapePdfText($text);

        return sprintf('BT %.3f %.3f %.3f rg /%s %.2f Tf %.2f %.2f Td (%s) Tj ET', $r, $g, $b, $font, $size, $x, $y, $safe);
    }

    private function escapePdfText(string $text): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($ascii === false) {
            $ascii = preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
        }

        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $ascii);
    }

    /**
     * @return array<int, string>
     */
    private function wrapText(string $text, int $width): array
    {
        return explode("\n", wordwrap(trim($text), $width, "\n", true));
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private function hexToRgb(string $hex): array
    {
        $h = ltrim($hex, '#');

        return [
            round(hexdec(substr($h, 0, 2)) / 255, 3),
            round(hexdec(substr($h, 2, 2)) / 255, 3),
            round(hexdec(substr($h, 4, 2)) / 255, 3),
        ];
    }
}
