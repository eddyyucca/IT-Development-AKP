<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Membaca tugas dari satu baris teks, mis.  "Perbaiki login @budi !tinggi #bug besok 5sp"
 *   @nama  -> assignee (kata pertama nama anggota proyek)    !prioritas -> mendesak/tinggi/sedang/rendah (atau urgent/high/medium/low)
 *   #bug / #story / #task / #epic -> tipe;  #label -> label yang sudah ada
 *   hari ini / besok / lusa / minggu depan / senin..minggu / 25/12 / 2026-12-25 -> due date
 *   5sp / 5pt / 5 poin -> story point;  3j / 3jam -> estimasi jam
 * Bagian yang dikenali dibuang dari judul; yang tidak dikenali tetap menjadi bagian judul.
 */
class QuickAddParser
{
    private const PRIORITY = ['mendesak' => 'urgent', 'urgent' => 'urgent', 'tinggi' => 'high', 'high' => 'high', 'sedang' => 'medium', 'medium' => 'medium', 'normal' => 'medium', 'rendah' => 'low', 'low' => 'low'];

    private const DAYS = ['senin' => 1, 'selasa' => 2, 'rabu' => 3, 'kamis' => 4, 'jumat' => 5, "jum'at" => 5, 'sabtu' => 6, 'minggu' => 0];

    public function parse(string $text, Project $p): array
    {
        $out = ['title' => '', 'assignee_id' => null, 'priority' => null, 'type' => null, 'label_ids' => [], 'due_date' => null, 'story_points' => null, 'estimate_hours' => null];
        $members = $p->members()->with('user')->get();
        $labels = $p->labels()->get();
        $text = ' '.trim(preg_replace('/\s+/', ' ', $text)).' ';

        // Frasa tanggal bertingkat lebih dulu agar "minggu depan" tidak terbaca sebagai hari Minggu.
        $phrases = ['hari ini' => today(), 'besok' => today()->addDay(), 'lusa' => today()->addDays(2), 'minggu depan' => today()->addWeek()];
        foreach ($phrases as $phrase => $date) {
            if (preg_match('/\s'.preg_quote($phrase, '/').'(?=\s)/iu', $text)) {
                $out['due_date'] = $date->toDateString();
                $text = preg_replace('/\s'.preg_quote($phrase, '/').'(?=\s)/iu', ' ', $text, 1);
                break;
            }
        }
        if (! $out['due_date'] && preg_match('/\s(\d{4}-\d{2}-\d{2})(?=\s)/', $text, $m) && $this->validDate($m[1])) {
            $out['due_date'] = $m[1];
            $text = str_replace($m[0], ' ', $text);
        }
        if (! $out['due_date'] && preg_match('/\s(\d{1,2})\/(\d{1,2})(?:\/(\d{4}))?(?=\s)/', $text, $m)) {
            $y = (int) ($m[3] ?? today()->year);
            if (checkdate((int) $m[2], (int) $m[1], $y)) {
                $d = Carbon::create($y, (int) $m[2], (int) $m[1]);
                if (empty($m[3]) && $d->lt(today())) {
                    $d->addYear();
                }
                $out['due_date'] = $d->toDateString();
                $text = str_replace($m[0], ' ', $text);
            }
        }
        if (! $out['due_date']) {
            foreach (self::DAYS as $name => $dow) {
                if (preg_match('/\s(?:hari\s)?'.preg_quote($name, '/').'(?=\s)/iu', $text, $m)) {
                    $d = today()->next($dow);
                    $out['due_date'] = $d->toDateString();
                    $text = preg_replace('/\s(?:hari\s)?'.preg_quote($name, '/').'(?=\s)/iu', ' ', $text, 1);
                    break;
                }
            }
        }

        $text = preg_replace_callback('/\s@([\pL\d_.-]+)(?=\s)/u', function ($m) use (&$out, $members) {
            $h = Str::lower($m[1]);
            $hit = $members->first(fn ($mem) => $mem->user->handle() === $h) ?? $members->first(fn ($mem) => Str::startsWith($mem->user->handle(), $h));
            if ($hit && ! $out['assignee_id']) {
                $out['assignee_id'] = $hit->user_id;

                return ' ';
            }

            return $m[0];
        }, $text);

        $text = preg_replace_callback('/\s!([\pL]+)(?=\s)/u', function ($m) use (&$out) {
            $k = self::PRIORITY[Str::lower($m[1])] ?? null;
            if ($k && ! $out['priority']) {
                $out['priority'] = $k;

                return ' ';
            }

            return $m[0];
        }, $text);

        $text = preg_replace_callback('/\s#([\pL\d_-]+)(?=\s)/u', function ($m) use (&$out, $labels) {
            $n = Str::lower($m[1]);
            if (! $out['type'] && isset(config('devflow.types')[$n]) && $n !== 'subtask') {
                $out['type'] = $n;

                return ' ';
            }
            $label = $labels->first(fn ($l) => Str::lower($l->name) === $n);
            if ($label) {
                $out['label_ids'][] = $label->id;

                return ' ';
            }

            return $m[0];
        }, $text);

        $text = preg_replace_callback('/\s(\d+(?:[.,]\d+)?)\s?(sp|pts?|poin)(?=\s)/iu', function ($m) use (&$out) {
            $out['story_points'] ??= (float) str_replace(',', '.', $m[1]);

            return ' ';
        }, $text);
        $text = preg_replace_callback('/\s(\d+(?:[.,]\d+)?)\s?(jam|j)(?=\s)/iu', function ($m) use (&$out) {
            $out['estimate_hours'] ??= (float) str_replace(',', '.', $m[1]);

            return ' ';
        }, $text);

        $out['title'] = trim(preg_replace('/\s+/', ' ', $text));
        $out['label_ids'] = array_values(array_unique($out['label_ids']));

        return $out;
    }

    private function validDate(string $s): bool
    {
        try {
            return Carbon::createFromFormat('Y-m-d', $s)->format('Y-m-d') === $s;
        } catch (\Throwable) {
            return false;
        }
    }
}
