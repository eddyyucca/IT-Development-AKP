<?php

namespace App\Services;

use App\Models\AutomationRule;
use App\Models\Label;
use App\Models\Notification;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkflowColumn;

/** Otomasi "Jika ... maka ..." per proyek. Kegagalan satu aturan tidak boleh menggagalkan aksi pengguna. */
class AutomationService
{
    public function fire(string $trigger, Task $task, ?string $value, ?User $actor, int $depth = 1): void
    {
        $rules = AutomationRule::where('project_id', $task->project_id)->where('active', true)->where('trigger', $trigger)->get()
            ->filter(fn (AutomationRule $r) => in_array((string) $r->trigger_value, ['', (string) $value], true) || $r->trigger_value === null);

        foreach ($rules as $rule) {
            try {
                $this->apply($rule, $task, $actor, $depth);
            } catch (RuleViolation $e) {
                ActivityService::log($task->project_id, $task, null, 'automation', "Aturan \"{$rule->name}\" tidak dijalankan: ".$e->getMessage());
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    private function apply(AutomationRule $rule, Task $task, ?User $actor, int $depth): void
    {
        $task->loadMissing('project', 'column');
        $notes = app(NotificationService::class);
        $url = route('tasks.show', $task);
        $note = fn (string $what) => ActivityService::log($task->project_id, $task, null, 'automation', "{$rule->name}: {$what}");

        switch ($rule->action) {
            case 'move_to':
                $col = WorkflowColumn::where('project_id', $task->project_id)->find($rule->action_value);
                if ($col && $col->id !== $task->column_id) {
                    app(WorkflowService::class)->move($task, $col, null, null, $depth);
                    $note("dipindah ke {$col->name}");
                }
                break;
            case 'set_priority':
                if (isset(config('devflow.priorities')[$rule->action_value]) && $task->priority !== $rule->action_value) {
                    $task->update(['priority' => $rule->action_value]);
                    $note('prioritas jadi '.config('devflow.priorities.'.$rule->action_value)[0]);
                }
                break;
            case 'add_label':
                $label = Label::where('project_id', $task->project_id)->find($rule->action_value);
                if ($label && ! $task->labels()->whereKey($label->id)->exists()) {
                    $task->labels()->attach($label->id);
                    $note("label {$label->name} ditambahkan");
                }
                break;
            case 'assign':
                $m = ProjectMember::where('project_id', $task->project_id)->where('user_id', (int) $rule->action_value)->first();
                if ($m && $task->assignee_id !== $m->user_id) {
                    $task->update(['assignee_id' => $m->user_id]);
                    $note('ditugaskan ke '.$m->user->name);
                }
                break;
            case 'notify_lead':
                $leads = User::whereIn('id', ProjectMember::where('project_id', $task->project_id)->whereIn('role', ['owner', 'lead'])->pluck('user_id'))->get();
                $notes->send($leads, 'automation', $task->key().': '.$rule->name, $task->title, $url, $actor);
                break;
            case 'notify_assignee':
                if ($task->assignee) {
                    $notes->send([$task->assignee], 'automation', $task->key().': '.$rule->name, $task->title, $url);
                }
                break;
        }
    }

    /** Dijalankan terjadwal: aturan "melewati due date". Tiap tugas diproses sekali per aturan (idempoten). */
    public function runOverdue(): int
    {
        $count = 0;
        AutomationRule::where('active', true)->where('trigger', 'overdue')->get()->each(function (AutomationRule $rule) use (&$count) {
            Task::where('project_id', $rule->project_id)->whereNotNull('due_date')->where('due_date', '<', today()->toDateString())
                ->whereHas('column', fn ($q) => $q->where('category', '!=', 'done'))->with('project', 'column')->get()
                ->each(function (Task $t) use ($rule, &$count) {
                    // Penanda eksplisit: aksi seperti notifikasi tidak menulis log sendiri, sehingga tanpa penanda akan terkirim ulang tiap hari.
                    $marker = $rule->name.': terpicu karena melewati due date';
                    $already = \App\Models\ActivityLog::where('task_id', $t->id)->where('action', 'automation')->where('detail', mb_substr($marker, 0, 500))->exists();
                    if (! $already) {
                        ActivityService::log($t->project_id, $t, null, 'automation', $marker);
                        $this->fire('overdue', $t, null, null);
                        $count++;
                    }
                });
        });

        return $count;
    }
}
