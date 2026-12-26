<?php

namespace App\Reports;

/**
 * Model laporan netral-format: dibuat sekali oleh ReportBuilder, lalu dirender ke Excel (XlsxRenderer) dan PDF (view reports.pdf).
 * Sel boleh teks/angka biasa atau hasil helper di bawah (rp, int, dec, pct, date, dt) supaya Excel menyimpan angka asli, bukan teks.
 */
class Report
{
    /** @var array<int, array<string, mixed>> */
    public array $sections = [];

    public function __construct(
        public string $title,
        public string $subtitle = '',
        public array $meta = [],                 // [label => nilai]
        public string $orientation = 'portrait', // portrait | landscape
        public string $filename = 'laporan',
    ) {}

    public static function rp($n): array { return ['v' => $n, 't' => 'rp']; }
    public static function int($n): array { return ['v' => $n, 't' => 'int']; }
    public static function dec($n): array { return ['v' => $n, 't' => 'dec']; }
    public static function pct($n): array { return ['v' => $n, 't' => 'pct']; }
    public static function date($d): array { return ['v' => $d, 't' => 'date']; }
    public static function dt($d): array { return ['v' => $d, 't' => 'dt']; }
    public static function bold($v): array { return ['v' => is_array($v) ? $v['v'] : $v, 't' => is_array($v) ? $v['t'] : 'text', 'b' => true]; }

    /** Kartu angka ringkas: [[label, nilai], ...] */
    public function kpis(array $items): static
    {
        $this->sections[] = ['type' => 'kpi', 'items' => $items];

        return $this;
    }

    /** opts: title, align (array 'l'|'r'|'c' per kolom), total (baris total), note */
    public function table(string $title, array $headers, array $rows, array $opts = []): static
    {
        $this->sections[] = ['type' => 'table', 'title' => $title, 'headers' => $headers, 'rows' => $rows] + $opts;

        return $this;
    }

    public function note(string $text, string $title = ''): static
    {
        $this->sections[] = ['type' => 'note', 'title' => $title, 'text' => $text];

        return $this;
    }

    public function signatures(array $labels): static
    {
        $this->sections[] = ['type' => 'sign', 'labels' => $labels];

        return $this;
    }

    /** Teks tampilan sebuah sel (dipakai PDF, dan untuk menghitung lebar kolom Excel). */
    public static function text($cell): string
    {
        $v = is_array($cell) ? $cell['v'] : $cell;
        $t = is_array($cell) ? $cell['t'] : 'text';
        if ($v === null || $v === '') {
            return '-';
        }

        return match ($t) {
            'rp' => rp((float) $v),
            'int' => number_format((float) $v, 0, ',', '.'),
            'dec' => number_format((float) $v, 1, ',', '.'),
            'pct' => number_format((float) $v, 1, ',', '.').'%',
            'date' => tgl($v),
            'dt' => tgl($v, true),
            default => (string) $v,
        };
    }

    public static function isNumeric($cell): bool
    {
        return is_array($cell) && in_array($cell['t'], ['rp', 'int', 'dec', 'pct'], true);
    }

    public function columnCount(): int
    {
        $n = 4;
        foreach ($this->sections as $s) {
            $n = max($n, match ($s['type']) { 'table' => count($s['headers']), 'kpi' => min(count($s['items']), 6), default => 0 });
        }

        return $n;
    }
}
