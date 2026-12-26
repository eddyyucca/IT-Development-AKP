<?php

if (! function_exists('tgl')) {
    /** 22 Des 2026 */
    function tgl(?\DateTimeInterface $d, bool $time = false): string
    {
        return $d ? \Illuminate\Support\Carbon::instance($d)->translatedFormat($time ? 'd M Y, H:i' : 'd M Y') : '-';
    }
}

if (! function_exists('me')) {
    /** Pengguna lokal (cermin Portal) yang sedang membuka aplikasi; null di luar sesi login. */
    function me(): ?\App\Models\User
    {
        return app(\App\Support\CurrentUser::class)->get();
    }
}

if (! function_exists('num')) {
    /** 12,5 / 12 (tanpa desimal bila bulat) */
    function num(null|int|float $n, int $dec = 1): string
    {
        if ($n === null) {
            return '-';
        }

        $s = number_format((float) $n, $dec, ',', '.');

        // Pangkas nol di belakang koma saja; angka bulat ("50", "100") tidak boleh ikut terpangkas.
        return str_contains($s, ',') ? rtrim(rtrim($s, '0'), ',') : $s;
    }
}

if (! function_exists('hm')) {
    /** 135 menit -> "2j 15m" */
    function hm(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $h && $m ? "{$h}j {$m}m" : ($h ? "{$h}j" : "{$m}m");
    }
}

if (! function_exists('rel')) {
    /** "3 jam lalu" */
    function rel(?\DateTimeInterface $d): string
    {
        return $d ? \Illuminate\Support\Carbon::instance($d)->locale('id')->diffForHumans() : '-';
    }
}
