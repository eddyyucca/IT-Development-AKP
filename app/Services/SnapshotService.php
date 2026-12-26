<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProgressSnapshot;

/** Snapshot progres harian per proyek: bahan grafik burndown, tren, dan cumulative flow. */
class SnapshotService
{
    /** @var array<int, true> */
    private static array $queued = [];

    public function __construct(private ProgressService $progress) {}

    public function take(Project $p, ?\DateTimeInterface $date = null): ProgressSnapshot
    {
        $map = $this->progress->forProject($p);
        $s = $map->project();
        $items = $map->workItems();
        $sprint = $p->activeSprint();
        $perColumn = $items->groupBy('column_id')->map->count()->all();

        return ProgressSnapshot::updateOrCreate(
            ['project_id' => $p->id, 'snap_date' => ($date ?? today())->format('Y-m-d')],
            [
                'sprint_id' => $sprint?->id, 'total_points' => $s['total'], 'done_points' => $s['done'], 'total_tasks' => $s['count'], 'done_tasks' => $s['done_count'],
                'sprint_remaining' => $sprint ? $map->sprint($sprint->id)['remaining'] : null, 'per_column' => $perColumn,
            ],
        );
    }

    /** Perbarui snapshot hari ini setelah respons dikirim (satu kali per proyek per permintaan), agar grafik selalu mutakhir tanpa cron. */
    public function refreshLater(Project $p): void
    {
        if (isset(self::$queued[$p->id])) {
            return;
        }
        self::$queued[$p->id] = true;
        app()->terminating(function () use ($p) {
            try {
                $this->take($p->fresh());
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }
}
