<?php
/**
 * Generator PDF Native Sederhana (PDF 1.4 tanpa library eksternal)
 * Digunakan untuk mengekspor Laporan Seleksi SPK Asisten Laboratorium ke file .pdf
 */

declare(strict_types=1);

class SimpleReportPDF
{
    private array $pages = [];
    private string $currentStream = '';
    private float $y = 790.0;
    private float $left = 42.0;
    private float $right = 553.0; // A4 width 595 - 42
    private float $bottomMargin = 50.0;

    public function __construct()
    {
        $this->addPage();
    }

    public function addPage(): void
    {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
        }
        $this->currentStream = '';
        $this->y = 792.0;
    }

    private function checkPageBreak(float $neededHeight): void
    {
        if ($this->y - $neededHeight < $this->bottomMargin) {
            $this->addPage();
        }
    }

    private function esc(string $text): string
    {
        $map = [
            '–' => '-',
            '—' => '-',
            '•' => '-',
            'λ' => 'Lambda',
            '≤' => '<=',
            '≥' => '>=',
            '×' => 'x',
        ];
        $text = strtr($text, $map);
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($ascii === false) {
            $ascii = preg_replace('/[^\x20-\x7E]/', ' ', $text);
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $ascii);
    }

    public function text(float $x, float $y, string $text, string $font = 'F1', float $size = 10.0, array $rgb = [0.1, 0.1, 0.12]): void
    {
        $r = sprintf('%.3f', $rgb[0]);
        $g = sprintf('%.3f', $rgb[1]);
        $b = sprintf('%.3f', $rgb[2]);
        $this->currentStream .= sprintf(
            "BT /%s %.2f Tf %s %s %s rg 1 0 0 1 %.2f %.2f Tm (%s) Tj ET\n",
            $font,
            $size,
            $r,
            $g,
            $b,
            $x,
            $y,
            $this->esc($text)
        );
    }

    public function rect(float $x, float $y, float $w, float $h, ?array $fillRgb = null, ?array $strokeRgb = null, float $lineWidth = 0.6): void
    {
        $this->currentStream .= "q\n";
        if ($fillRgb !== null) {
            $this->currentStream .= sprintf("%.3f %.3f %.3f rg\n", $fillRgb[0], $fillRgb[1], $fillRgb[2]);
        }
        if ($strokeRgb !== null) {
            $this->currentStream .= sprintf("%.3f %.3f %.3f RG %.2f w\n", $strokeRgb[0], $strokeRgb[1], $strokeRgb[2], $lineWidth);
        }
        $op = ($fillRgb !== null && $strokeRgb !== null) ? 'B' : ($fillRgb !== null ? 'f' : 'S');
        $this->currentStream .= sprintf("%.2f %.2f %.2f %.2f re %s\n", $x, $y, $w, $h, $op);
        $this->currentStream .= "Q\n";
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $rgb = [0.75, 0.77, 0.8], float $w = 0.8): void
    {
        $this->currentStream .= sprintf(
            "q %.3f %.3f %.3f RG %.2f w %.2f %.2f m %.2f %.2f l S Q\n",
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $w,
            $x1,
            $y1,
            $x2,
            $y2
        );
    }

    public function addHeader(): void
    {
        $this->text($this->left, $this->y, 'UNIVERSITAS NEGERI GORONTALO - FAKULTAS TEKNIK', 'F2', 9, [0.0, 0.318, 0.835]);
        $this->y -= 16;
        $this->text($this->left, $this->y, 'Laporan Seleksi Asisten Laboratorium Komputer', 'F2', 15, [0.0, 0.078, 0.184]);
        $this->y -= 14;
        $this->text($this->left, $this->y, 'Jurusan Teknik Informatika | Metode Analytical Hierarchy Process (AHP)', 'F1', 9, [0.27, 0.28, 0.31]);
        $this->y -= 10;
        $this->line($this->left, $this->y, $this->right, $this->y, [0.0, 0.078, 0.184], 1.5);
        $this->y -= 18;
    }

    public function addSectionTitle(string $title): void
    {
        $this->checkPageBreak(36);
        $this->text($this->left, $this->y, $title, 'F2', 11, [0.0, 0.078, 0.184]);
        $this->y -= 14;
    }

    public function addParagraph(string $text, float $size = 9.0): void
    {
        $this->checkPageBreak(18);
        $this->text($this->left, $this->y, $text, 'F1', $size, [0.22, 0.24, 0.28]);
        $this->y -= 13;
    }

    public function addSpace(float $pts = 10.0): void
    {
        $this->y -= $pts;
    }

    public function addTable(array $headers, array $widths, array $rows, array $alignments = [], float $fontSize = 8.3): void
    {
        $rowHeight = 18.0;
        $totalWidth = array_sum($widths);
        $lineHeight = $fontSize + 1.2;

        $drawHeader = function () use ($headers, $widths, $rowHeight, $totalWidth, $alignments) {
            $this->checkPageBreak($rowHeight * 2);
            $this->rect($this->left, $this->y - $rowHeight + 4, $totalWidth, $rowHeight, [0.94, 0.95, 0.97], [0.77, 0.78, 0.81], 0.5);
            $cx = $this->left;
            foreach ($headers as $i => $h) {
                $tx = $cx + 5;
                $this->text($tx, $this->y - 9, (string) $h, 'F2', 8.5, [0.0, 0.078, 0.184]);
                $cx += $widths[$i];
            }
            $this->y -= $rowHeight;
        };

        $drawHeader();

        foreach ($rows as $rIdx => $row) {
            $wrappedRow = [];
            $maxLines = 1;
            foreach ($row as $i => $cell) {
                $maxChars = max(1, (int) floor(($widths[$i] - 10) / max(1, $fontSize * 0.55)));
                $paragraphs = explode("\n", (string) $cell);
                $lines = [];
                foreach ($paragraphs as $paragraph) {
                    $wrapped = wordwrap($paragraph, $maxChars, "\n", false);
                    array_push($lines, ...explode("\n", $wrapped));
                }
                $wrappedRow[$i] = $lines;
                $maxLines = max($maxLines, count($lines));
            }
            $currentRowHeight = max($rowHeight, 12.0 + ($maxLines * $lineHeight));

            if ($this->y - $currentRowHeight < $this->bottomMargin) {
                $this->addPage();
                $drawHeader();
            }
            $bg = ($rIdx % 2 === 1) ? [0.98, 0.98, 0.99] : [1.0, 1.0, 1.0];
            $rowTop = $this->y;
            $this->rect($this->left, $rowTop - $currentRowHeight + 4, $totalWidth, $currentRowHeight, $bg, [0.82, 0.83, 0.86], 0.4);
            $cx = $this->left;
            foreach ($row as $i => $cell) {
                $align = $alignments[$i] ?? 'L';
                foreach ($wrappedRow[$i] as $lineIndex => $line) {
                    $tx = $cx + 5;
                    if ($align === 'R') {
                        $approxW = strlen($line) * $fontSize * 0.54;
                        $tx = max($cx + 4, $cx + $widths[$i] - $approxW - 6);
                    }
                    $this->text($tx, $rowTop - 9 - ($lineIndex * $lineHeight), $line, 'F1', $fontSize, [0.11, 0.11, 0.13]);
                }
                $cx += $widths[$i];
            }
            $this->y -= $currentRowHeight;
        }
        $this->y -= 10;
    }

    public function output(string $filename): void
    {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
            $this->currentStream = '';
        }

        $objects = [];
        // 1: Catalog, 2: Pages, 3: F1 Helvetica, 4: F2 Helvetica-Bold
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";

        $pageIds = [];
        $nextId = 5;
        foreach ($this->pages as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $pageIds[] = $pageId . ' 0 R';
            $len = strlen($stream);
            $objects[$contentId] = "<< /Length $len >>\nstream\n{$stream}endstream";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents $contentId 0 R >>";
        }
        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $pageIds) . "] /Count " . count($pageIds) . " >>";

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "$id 0 obj\n$body\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 $count\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n$xrefOffset\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }
}
