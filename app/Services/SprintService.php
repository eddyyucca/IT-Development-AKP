<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SprintService
{
    public function __construct(private ProgressService $progress, private SnapshotService $snapshots) {}

    public function start(Sprint $s, ?User $by): void
    {
        if (! $s->project->usesSprints()) {
            throw new RuleViolation('Proyek Kanban murni tidak memakai sprint. Ubah metode proyek di Pengaturan.');
        }
        if ($s->status !== 'planned') {
            throw new RuleViolation('Hanya sprint yang direncanakan yang bisa dimulai.');
        }
        if (Sprint::where('project_id', $s->project_id)->where('status', 'active')->exists()) {
            throw new RuleViolation('Masih ada sprint yang berjalan. Tutup dulu sebelum memulai sprint baru.');
        }
        if (! $s->end_date) {
            throw new RuleViolation('Isi tanggal selesai sprint terlebih dahulu.');
        }
        $map = $this->progress->forProject($s->project);
        $sum = $map->sprint($s->id);
        $s->update(['status' => 'active', 'started_at' => now(), 'start_date' => $s->start_date ?? today(), 'committed_points' => $sum['total']]);
        ActivityService::log($s->project_id, null, $by?->id, 'sprint', "Sprint \"{$s->name}\" dimulai (komitmen ".num($sum['total']).' '.config('devflow.units.'.$sum['basis']).')');
        $this->snapshots->take($s->project);
    }

    /** @param 'backlog'|'next' $leftover tugas belum selesai: kembali ke backlog atau pindah ke sprint berikutnya */
    public function close(Sprint $s, string $leftover, ?User $by): Sprint
    {
        if ($s->status !== 'active') {
            throw new RuleViolation('Hanya sprint yang berjalan yang bisa ditutup.');
        }

        return DB::transaction(function () use ($s, $leftover, $by) {
            $map = $this->progress->forProject($s->project);
            $sum = $map->sprint($s->id);
            $open = $map->workItems($map->tasks->where('sprint_id', $s->id))->reject(fn ($t) => $map->isDone($t));
            $target = null;
            if ($leftover === 'next' && $open->isNotEmpty()) {
                $target = Sprint::where('project_id', $s->project_id)->where('status', 'planned')->orderBy('id')->first()
                    ?? Sprint::create(['project_id' => $s->project_id, 'name' => 'Sprint '.(Sprint::where('project_id', $s->project_id)->count() + 1), 'status' => 'planned',
                        'start_date' => today()->addDay(), 'end_date' => today()->addDays(14)]);
            }
            $ids = $open->pluck('id')->all();
            if ($ids) {
                // Subtask ikut induknya; sprint hanya melekat pada tugas kerja.
                \App\Models\Task::whereIn('id', $ids)->update(['sprint_id' => $target?->id]);
            }
            $s->update(['status' => 'closed', 'closed_at' => now(), 'completed_points' => $sum['done'], 'committed_points' => $s->committed_points ?? $sum['total']]);
            ActivityService::log($s->project_id, null, $by?->id, 'sprint', "Sprint \"{$s->name}\" ditutup: selesai ".num($sum['done']).' dari '.num($sum['total']).'; '.count($ids).' tugas '.($target ? "dipindah ke {$target->name}" : 'kembali ke backlog'));
            $this->snapshots->take($s->project);

            return $s;
        });
    }

    /** Data burndown: garis ideal vs sisa pekerjaan aktual per hari. @return array{labels: string[], ideal: float[], actual: array<int, ?float>, unit: string} */
    public function burndown(Sprint $s): array
    {
        $start = Carbon::parse($s->start_date ?? $s->started_at ?? $s->created_at)->startOfDay();
        $end = Carbon::parse($s->end_date ?? $start->copy()->addDays(13))->startOfDay();
        if ($end->lt($start)) {
            $end = $start->copy();
        }
        $map = $this->progress->forProject($s->project);
        $live = $map->sprint($s->id);
        $committed = (float) ($s->committed_points ?? $live['total']);
        $snaps = \App\Models\ProgressSnapshot::where('project_id', $s->project_id)->whereBetween('snap_date', [$start->toDateString(), $end->toDateString()])->get()->keyBy(fn ($x) => $x->snap_date->toDateString());

        $labels = $ideal = $actual = [];
        $days = max(1, $start->diffInDays($end));
        $lastKnown = $committed;
        $stop = $s->status === 'closed' && $s->closed_at ? $s->closed_at->copy()->startOfDay() : today();
        for ($d = $start->copy(), $i = 0; $d->lte($end); $d->addDay(), $i++) {
            $labels[] = $d->translatedFormat('d M');
            $ideal[] = round($committed * (1 - $i / $days), 1);
            $key = $d->toDateString();
            if ($d->gt($stop)) {
                $actual[] = null;
            } elseif ($d->isSameDay(today()) && $s->status === 'active') {
                $actual[] = round($live['remaining'], 1);
            } elseif (isset($snaps[$key]) && $snaps[$key]->sprint_remaining !== null) {
                $lastKnown = (float) $snaps[$key]->sprint_remaining;
                $actual[] = $lastKnown;
            } else {
                $actual[] = $lastKnown;
            }
        }

        return ['labels' => $labels, 'ideal' => $ideal, 'actual' => $actual, 'unit' => config('devflow.units.'.$live['basis'])];
    }

    /** Velocity sprint yang sudah ditutup (terbaru terakhir). */
    public function velocity(Project $p, int $limit = 8): array
    {
        $sprints = Sprint::where('project_id', $p->id)->where('status', 'closed')->orderByDesc('closed_at')->limit($limit)->get()->reverse()->values();

        return [
            'labels' => $sprints->pluck('name')->all(),
            'committed' => $sprints->map(fn ($s) => (float) $s->committed_points)->all(),
            'completed' => $sprints->map(fn ($s) => (float) $s->completed_points)->all(),
            'average' => $sprints->count() ? round($sprints->avg('completed_points'), 1) : 0.0,
        ];
    }
}
