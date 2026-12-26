<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskStatusHistory;
use App\Models\User;
use App\Models\WorkflowColumn;
use App\Support\Access;
use Illuminate\Support\Facades\DB;

class WorkflowService
{
    public function __construct(private AutomationService $automation, private NotificationService $notes, private SnapshotService $snapshots) {}

    /**
     * Memindahkan tugas ke kolom lain (dan/atau mengubah urutannya).
     * Melempar RuleViolation bila melanggar aturan kolom tujuan. Mengembalikan daftar peringatan (mis. batas WIP terlampaui).
     *
     * @return string[]
     */
    public function move(Task $task, WorkflowColumn $to, ?User $by, ?int $index = null, int $depth = 0): array
    {
        abort_unless($to->project_id === $task->project_id, 422, 'Kolom bukan milik proyek ini.');
        $warnings = [];
        $from = $task->column;
        $moved = $from->id !== $to->id;

        if ($moved) {
            $this->assertRules($task, $to, $by);
            if ($to->wip_limit && $to->tasks()->where('id', '!=', $task->id)->count() >= $to->wip_limit) {
                $warnings[] = "Batas WIP kolom \"{$to->name}\" ({$to->wip_limit}) terlampaui.";
            }
        }

        DB::transaction(function () use ($task, $to, $from, $by, $index, $moved) {
            if ($moved) {
                $now = now();
                TaskStatusHistory::create([
                    'task_id' => $task->id, 'project_id' => $task->project_id, 'from_column_id' => $from->id, 'to_column_id' => $to->id, 'user_id' => $by?->id,
                    'seconds_in_from' => max(0, (int) ($task->column_entered_at ?? $task->created_at)->diffInSeconds($now)), 'moved_at' => $now,
                ]);
                $task->column_id = $to->id;
                $task->column_entered_at = $now;
                if ($to->category !== 'todo' && ! $task->started_at) {
                    $task->started_at = $now;
                }
                $task->completed_at = $to->category === 'done' ? $now : null;
                if ($to->category === 'done') {
                    $task->blocked = false;
                    $task->blocked_reason = null;
                }
            }
            $this->place($task, $to, $index);
            $task->save();
            if ($moved) {
                ActivityService::log($task->project_id, $task, $by?->id, 'moved', "{$from->name} → {$to->name}");
            }
        });
        $task->setRelation('column', $to);

        if ($moved) {
            $project = $task->project;
            if ($task->assignee_id && $task->assignee_id !== $by?->id) {
                $this->notes->send([$task->assignee], 'moved', $task->key().' dipindah ke '.$to->name, $task->title, route('tasks.show', $task), $by);
            }
            if ($depth < 3) {
                $this->automation->fire('moved_to', $task, (string) $to->id, $by, $depth + 1);
                if ($task->parent_id && $to->category === 'done') {
                    $parent = $task->parent()->with('column', 'project')->first();
                    if ($parent && ! $parent->isDone() && ! $parent->children()->whereHas('column', fn ($q) => $q->where('category', '!=', 'done'))->exists()) {
                        $this->automation->fire('subtasks_done', $parent, null, $by, $depth + 1);
                    }
                }
            }
            $this->snapshots->refreshLater($project);
        }

        return $warnings;
    }

    private function assertRules(Task $task, WorkflowColumn $to, ?User $by): void
    {
        if ($to->lead_only && $by && ! Access::canManage($by, $task->project)) {
            throw new RuleViolation("Hanya Owner/Lead yang boleh memindahkan tugas ke \"{$to->name}\".");
        }
        if ($to->require_assignee && ! $task->assignee_id) {
            throw new RuleViolation("Tugas harus punya assignee sebelum masuk \"{$to->name}\".");
        }
        if ($to->require_checklist && $task->checklist()->where('done', false)->exists()) {
            throw new RuleViolation("Semua checklist harus selesai sebelum masuk \"{$to->name}\".");
        }
        if ($to->category === 'done') {
            if ($task->blocked) {
                throw new RuleViolation('Tugas masih ditandai blocked. Buka blokirnya dulu.');
            }
            if ($task->children()->whereHas('column', fn ($q) => $q->where('category', '!=', 'done'))->exists()) {
                throw new RuleViolation('Selesaikan semua subtask terlebih dahulu.');
            }
        }
    }

    /** Menyisipkan tugas pada indeks tertentu di kolom tujuan dan merapikan urutan kolom itu (dan kolom asal). */
    private function place(Task $task, WorkflowColumn $to, ?int $index): void
    {
        $ids = Task::where('column_id', $to->id)->where('id', '!=', $task->id)->orderBy('position')->orderBy('id')->pluck('id')->all();
        $index = $index === null ? count($ids) : max(0, min($index, count($ids)));
        array_splice($ids, $index, 0, [$task->id]);
        foreach ($ids as $i => $id) {
            if ($id === $task->id) {
                $task->position = $i;
            } else {
                Task::where('id', $id)->where('position', '!=', $i)->update(['position' => $i]);
            }
        }
    }

    /** Kolom awal proyek untuk tugas baru (kolom pertama). */
    public function firstColumn(Project $p): WorkflowColumn
    {
        return $p->columns()->orderBy('position')->firstOrFail();
    }
}
