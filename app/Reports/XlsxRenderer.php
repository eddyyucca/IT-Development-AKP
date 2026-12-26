<?php

namespace App\Reports;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Menulis Report ke berkas Excel dengan logo AKP, judul, tabel ber-header navy, angka asli (bisa dijumlah), dan pengaturan cetak. */
class XlsxRenderer
{
    private const NAVY = '203868';
    private const SKY = '28A8E0';
    private const FORMATS = ['rp' => '"Rp" #,##0', 'int' => '#,##0', 'dec' => '#,##0.0', 'pct' => '0.0"%"'];

    public function render(Report $r, string $generatedBy): string
    {
        $cols = $r->columnCount();
        $last = $this->col($cols);
        $ss = new Spreadsheet;
        $ss->getProperties()->setCreator('DevFlow')->setTitle($r->title);
        $ws = $ss->getActiveSheet();
        $ws->setTitle(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', '', $r->title) ?: 'Laporan', 0, 31));
        $ws->setShowGridlines(false);
        $ws->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        // Lebar kolom dari isi terpanjang (dibatasi)
        $widths = array_fill(1, $cols, 11);
        $consider = function (int $c, string $text) use (&$widths) {
            $widths[$c] = max($widths[$c], min(46, mb_strlen($text) + 3));
        };
        foreach ($r->sections as $s) {
            if ($s['type'] === 'table') {
                foreach ($s['headers'] as $i => $h) { $consider($i + 1, $h); }
                foreach (array_merge($s['rows'], isset($s['total']) ? [$s['total']] : []) as $row) {
                    foreach ($row as $i => $cell) { $consider($i + 1, Report::text($cell)); }
                }
            } elseif ($s['type'] === 'kpi') {
                foreach (array_slice($s['items'], 0, 6) as $i => [$l, $v]) { $consider($i + 1, Report::text($v)); }
            }
        }
        foreach ($r->meta as $k => $v) { $consider(1, $k); }
        foreach ($widths as $c => $w) { $ws->getColumnDimension($this->col($c))->setWidth($w); }
        $total = array_sum($widths);

        // Kop: logo, garis aksen, tanggal cetak
        foreach ([1 => 20, 2 => 20, 3 => 14] as $row => $h) { $ws->getRowDimension($row)->setRowHeight($h); }
        $logo = new Drawing;
        $logo->setPath(public_path('assets/images/akp.png'))->setCoordinates('A1')->setHeight(52)->setOffsetX(2)->setOffsetY(3)->setWorksheet($ws);
        $ws->setCellValue($last.'1', 'Dicetak '.now()->format('d/m/Y H:i'));
        $ws->setCellValue($last.'2', 'oleh '.$generatedBy);
        $ws->getStyle($last.'1:'.$last.'2')->getFont()->setSize(9)->getColor()->setRGB('6B7280');
        $ws->getStyle($last.'1:'.$last.'2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $ws->getRowDimension(4)->setRowHeight(3);
        $ws->getStyle("A4:{$last}4")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::SKY);

        $row = 6;
        $ws->setCellValue("A{$row}", $r->title);
        $ws->getStyle("A{$row}")->getFont()->setBold(true)->setSize(16)->getColor()->setRGB(self::NAVY);
        $ws->getRowDimension($row)->setRowHeight(24);
        $row++;
        if ($r->subtitle !== '') {
            $ws->setCellValue("A{$row}", $r->subtitle);
            $ws->getStyle("A{$row}")->getFont()->setSize(10)->getColor()->setRGB('6B7280');
            $row++;
        }
        $row++;
        foreach ($r->meta as $label => $value) {
            $ws->setCellValue("A{$row}", $label);
            $ws->getStyle("A{$row}")->getFont()->setBold(true)->getColor()->setRGB('4B5563');
            $this->put($ws, "B{$row}", $value);
            $ws->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $row++;
        }
        $row++;

        foreach ($r->sections as $s) {
            $row = match ($s['type']) {
                'kpi' => $this->kpi($ws, $s, $row),
                'table' => $this->table($ws, $s, $row, $cols),
                'note' => $this->note($ws, $s, $row, $cols, $total),
                'sign' => $this->sign($ws, $s, $row, $cols),
            };
            $row++;
        }

        // Pengaturan cetak
        $ws->getPageSetup()->setOrientation($r->orientation === 'landscape' ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);
        $ws->getSheetView()->setZoomScale(100);
        $ws->getPageSetup()->setFitToPage(true);
        $ws->getPageMargins()->setTop(.5)->setBottom(.6)->setLeft(.4)->setRight(.4);
        $ws->getHeaderFooter()->setOddFooter('&L&8DevFlow&C&8Halaman &P dari &N&R&8'.$r->title);

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        (new Xlsx($ss))->save($tmp);
        $bytes = file_get_contents($tmp);
        @unlink($tmp);

        return $bytes;
    }

    private function kpi($ws, array $s, int $row): int
    {
        foreach (array_slice($s['items'], 0, 6) as $i => [$label, $value]) {
            $c = $this->col($i + 1);
            $ws->setCellValue("{$c}{$row}", $label);
            $this->put($ws, "{$c}".($row + 1), $value);
            $ws->getStyle("{$c}{$row}")->getFont()->setSize(9)->getColor()->setRGB('6B7280');
            $ws->getStyle("{$c}".($row + 1))->getFont()->setBold(true)->setSize(13)->getColor()->setRGB(self::NAVY);
            $ws->getStyle("{$c}{$row}:{$c}".($row + 1))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F4FA');
            $ws->getStyle("{$c}{$row}:{$c}".($row + 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
            $ws->getStyle("{$c}{$row}:{$c}".($row + 1))->getBorders()->getRight()->setBorderStyle(Border::BORDER_THICK)->getColor()->setRGB('FFFFFF');
        }
        $ws->getRowDimension($row + 1)->setRowHeight(22);

        return $row + 1;
    }

    private function table($ws, array $s, int $row, int $cols): int
    {
        $n = count($s['headers']);
        $lastCol = $this->col($n);
        if (($s['title'] ?? '') !== '') {
            $ws->setCellValue("A{$row}", $s['title']);
            $ws->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12)->getColor()->setRGB(self::NAVY);
            $row++;
        }
        $head = $row;
        foreach ($s['headers'] as $i => $h) {
            $ws->setCellValue($this->col($i + 1).$row, $h);
        }
        $hs = $ws->getStyle("A{$row}:{$lastCol}{$row}");
        $hs->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $hs->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::NAVY);
        $hs->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $ws->getRowDimension($row)->setRowHeight(22);
        $row++;

        $align = $s['align'] ?? [];
        $body = $row;
        foreach ($s['rows'] as $k => $data) {
            foreach (array_values($data) as $i => $cell) {
                $this->put($ws, $this->col($i + 1).$row, $cell);
            }
            if ($k % 2 === 1) {
                $ws->getStyle("A{$row}:{$lastCol}{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F6F8FC');
            }
            $row++;
        }
        if (isset($s['total'])) {
            foreach (array_values($s['total']) as $i => $cell) {
                $this->put($ws, $this->col($i + 1).$row, $cell);
            }
            $ts = $ws->getStyle("A{$row}:{$lastCol}{$row}");
            $ts->getFont()->setBold(true);
            $ts->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E4EAF5');
            $ts->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::NAVY);
            $row++;
        }
        if ($row === $body) {
            $ws->setCellValue("A{$row}", 'Tidak ada data.');
            $ws->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setRGB('6B7280');
            $row++;
        }
        $end = $row - 1;
        $ws->getStyle("A{$head}:{$lastCol}{$end}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('DDE3EE');
        $ws->getStyle("A{$body}:{$lastCol}{$end}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        // Perataan: kolom angka rata kanan, header mengikuti kolomnya
        foreach ($s['headers'] as $i => $h) {
            $c = $this->col($i + 1);
            $firstCell = $s['rows'][0][$i] ?? null;
            $a = $align[$i] ?? (Report::isNumeric($firstCell) ? 'r' : 'l');
            $ws->getStyle("{$c}{$head}:{$c}{$end}")->getAlignment()->setHorizontal(['l' => Alignment::HORIZONTAL_LEFT, 'r' => Alignment::HORIZONTAL_RIGHT, 'c' => Alignment::HORIZONTAL_CENTER][$a]);
        }

        return $end;
    }

    private function note($ws, array $s, int $row, int $cols, float $total): int
    {
        $last = $this->col($cols);
        if ($s['title'] !== '') {
            $ws->setCellValue("A{$row}", $s['title']);
            $ws->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12)->getColor()->setRGB(self::NAVY);
            $row++;
        }
        $ws->mergeCells("A{$row}:{$last}{$row}");
        $ws->setCellValue("A{$row}", $s['text']);
        $ws->getStyle("A{$row}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $ws->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setRGB('4B5563');
        $ws->getRowDimension($row)->setRowHeight(15 * max(1, (int) ceil(mb_strlen($s['text']) / max(30, $total * 1.05))));

        return $row;
    }

    private function sign($ws, array $s, int $row, int $cols): int
    {
        $row++;
        foreach ($s['labels'] as $i => $label) {
            $c = $this->col(min($cols, $i * 2 + 1));
            $ws->setCellValue("{$c}{$row}", $label);
            $ws->setCellValue("{$c}".($row + 4), '( ____________________ )');
        }

        return $row + 4;
    }

    private function put($ws, string $addr, $cell): void
    {
        $v = is_array($cell) ? $cell['v'] : $cell;
        $t = is_array($cell) ? $cell['t'] : 'text';
        if ($v === null || $v === '') {
            $ws->setCellValue($addr, '-');
            $ws->getStyle($addr)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            return;
        }
        if (isset(self::FORMATS[$t])) {
            $ws->setCellValueExplicit($addr, (float) $v, DataType::TYPE_NUMERIC);
            $ws->getStyle($addr)->getNumberFormat()->setFormatCode(self::FORMATS[$t]);
        } else {
            $ws->setCellValueExplicit($addr, Report::text($cell), DataType::TYPE_STRING);
        }
        if (is_array($cell) && ! empty($cell['b'])) {
            $ws->getStyle($addr)->getFont()->setBold(true);
        }
    }

    private function col(int $i): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
    }
}
