<?php

namespace App\Services;

use App\Models\Task;
use Illuminate\Support\Collection;

/**
 * Peta progres satu proyek: dihitung sekali dari tugas + kolom + checklist yang sudah dimuat, lalu dipakai ulang
 * untuk kartu, epic, sprint, dan proyek (tanpa kueri tambahan per tugas).
 *
 * Aturan progres tugas:
 *  - kolom "done" = 100%
 *  - punya subtask = rata-rata progres subtask
 *  - selain itu = persen bawaan kolom; bila ada checklist (dan bukan di kolom "todo") dipakai yang lebih besar dari
 *    persen bawaan dan (checklist selesai x 95%)
 * Progres kumpulan tugas = rata-rata tertimbang (bobot: story point / jumlah / jam) dari tugas "kerja" (bukan epic, bukan subtask).
 */
class ProgressMap
{
    /** @var array<int, float> */
    private array $cache = [];

    /** @var Collection<int, Collection<int, Task>> */
    private Collection $byParent;

    /** @param Collection<int, Task> $tasks keyed by id; @param Collection<int, \App\Models\WorkflowColumn> $columns keyed by id */
    public function __construct(public readonly Collection $tasks, public readonly Collection $columns, public readonly string $basis)
    {
        $this->byParent = $tasks->whereNotNull('parent_id')->groupBy('parent_id');
    }

    public function progress(Task $t): float
    {
        return $this->cache[$t->id] ??= $this->compute($t);
    }

    private function compute(Task $t): float
    {
        $col = $this->columns->get($t->column_id);
        if ($col?->category === 'done') {
            return 100.0;
        }
        $kids = $this->byParent->get($t->id);
        if ($kids && $kids->isNotEmpty()) {
            return round($kids->avg(fn (Task $k) => $this->progress($k)), 1);
        }
        $base = (float) ($col?->progress ?? 0);
        $total = (int) ($t->check_total ?? 0);
        if ($total > 0 && $col?->category !== 'todo') {
            $base = max($base, round(((int) ($t->check_done ?? 0)) / $total * 95, 1));
        }

        return $base;
    }

    public function isDone(Task $t): bool
    {
        return $this->columns->get($t->column_id)?->category === 'done';
    }

    /** Tugas yang dihitung sebagai pekerjaan: bukan epic dan bukan subtask. */
    public function workItems(?Collection $from = null): Collection
    {
        return ($from ?? $this->tasks)->filter(fn (Task $t) => $t->type !== 'epic' && $t->parent_id === null)->values();
    }

    /** Dasar bobot yang dipakai: dasar proyek, atau jumlah tugas bila tak satu pun tugas punya nilai pada dasar itu. */
    public function effectiveBasis(Collection $items): string
    {
        if ($this->basis !== 'count' && $items->sum(fn (Task $t) => $this->weightOf($t, $this->basis)) > 0) {
            return $this->basis;
        }

        return 'count';
    }

    public function weightOf(Task $t, string $basis): float
    {
        return match ($basis) {
            'points' => (float) ($t->story_points ?? 0),
            'hours' => (float) ($t->estimate_hours ?? 0),
            default => 1.0,
        };
    }

    /**
     * Ringkasan sekumpulan tugas kerja.
     *
     * @return array{percent: float, basis: string, total: float, done: float, count: int, done_count: int, remaining: float}
     */
    public function summarize(Collection $items): array
    {
        $items = $this->workItems($items);
        $basis = $this->effectiveBasis($items);
        $total = $done = $weighted = 0.0;
        $doneCount = 0;
        foreach ($items as $t) {
            $w = $this->weightOf($t, $basis);
            $total += $w;
            $weighted += $w * $this->progress($t);
            if ($this->isDone($t)) {
                $done += $w;
                $doneCount++;
            }
        }

        return [
            'percent' => $total > 0 ? round($weighted / $total, 1) : 0.0,
            'basis' => $basis,
            'total' => $total,
            'done' => $done,
            'count' => $items->count(),
            'done_count' => $doneCount,
            'remaining' => $total - $done,
        ];
    }

    public function project(): array
    {
        return $this->summarize($this->tasks);
    }

    public function epic(Task $epic): array
    {
        return $this->summarize($this->tasks->where('epic_id', $epic->id));
    }

    public function sprint(int $sprintId): array
    {
        return $this->summarize($this->tasks->where('sprint_id', $sprintId));
    }
}
