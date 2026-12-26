<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkflowColumn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function __construct(private NotificationService $notes, private SnapshotService $snapshots, private AutomationService $automation) {}

    /** Aturan validasi; semua referensi (kolom, parent, epic, assignee, sprint, label) wajib milik proyek yang sama. */
    public function rules(Project $p): array
    {
        $own = fn (string $table) => Rule::exists($table, 'id')->where('project_id', $p->id);

        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:20000'],
            'type' => ['nullable', Rule::in(array_keys(config('devflow.types')))],
            'priority' => ['nullable', Rule::in(array_keys(config('devflow.priorities')))],
            'column_id' => ['nullable', 'integer', $own('workflow_columns')],
            'parent_id' => ['nullable', 'integer', $own('tasks')],
            'epic_id' => ['nullable', 'integer', Rule::exists('tasks', 'id')->where('project_id', $p->id)->where('type', 'epic')],
            'assignee_id' => ['nullable', 'integer', Rule::exists('project_members', 'user_id')->where('project_id', $p->id)],
            'sprint_id' => ['nullable', 'integer', Rule::exists('sprints', 'id')->where(fn ($q) => $q->where('project_id', $p->id)->where('status', '!=', 'closed'))],
            'story_points' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'estimate_hours' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'blocked' => ['nullable', 'boolean'],
            'blocked_reason' => ['nullable', 'string', 'max:250'],
            'labels' => ['nullable', 'array', 'max:20'],
            'labels.*' => ['integer', $own('labels')],
        ];
    }

    /** Validasi hanya kolom yang dikirim (untuk edit sebagian / inline). */
    public function validate(Project $p, array $input, bool $partial): array
    {
        $rules = $this->rules($p);
        if ($partial) {
            $rules = array_intersect_key($rules, $input) + (array_key_exists('labels', $input) ? ['labels.*' => $rules['labels.*']] : []);
        }

        return Validator::make($input, $rules)->validate();
    }

    public function create(Project $p, array $d, User $by): Task
    {
        $d = $this->normalize($p, $d);
        $labels = $d['labels'] ?? [];
        unset($d['labels']);
        $column = isset($d['column_id']) ? WorkflowColumn::where('project_id', $p->id)->find($d['column_id']) : null;
        $column ??= app(WorkflowService::class)->firstColumn($p);

        $task = DB::transaction(function () use ($p, $d, $by, $column, $labels) {
            $task = new Task($d);
            $task->project_id = $p->id;
            $task->number = $p->nextNumber();
            $task->column_id = $column->id;
            $task->type = $d['type'] ?? 'task';
            $task->priority = $d['priority'] ?? 'medium';
            $task->reporter_id = $by->id;
            $task->position = (int) Task::where('column_id', $column->id)->max('position') + 1;
            $task->column_entered_at = now();
            if ($column->category !== 'todo') {
                $task->started_at = now();
            }
            if ($column->category === 'done') {
                $task->completed_at = now();
            }
            $task->save();
            if ($labels) {
                $task->labels()->sync($labels);
            }
            ActivityService::log($p->id, $task, $by->id, 'created', $task->title);

            return $task;
        });
        $task->setRelation('project', $p);
        $task->setRelation('column', $column);

        if ($task->assignee_id && $task->assignee_id !== $by->id) {
            $this->notes->send([$task->assignee], 'assigned', 'Anda ditugaskan: '.$task->key(), $task->title, route('tasks.show', $task), $by);
        }
        $this->snapshots->refreshLater($p);

        return $task;
    }

    /**
     * Delegasikan tugas ke anggota lain: mengganti assignee, mencatat siapa yang melimpahkan + pesannya, memberi tahu penerima
     * (dan penerima lama). Penerima harus anggota proyek yang boleh mengerjakan (bukan viewer).
     */
    public function delegate(Task $task, int $toUserId, ?string $note, User $by): Task
    {
        $p = $task->project;
        $member = $p->members()->where('user_id', $toUserId)->first();
        if (! $member || $member->role === 'viewer') {
            throw ValidationException::withMessages(['assignee_id' => 'Penerima harus anggota proyek yang bisa mengerjakan tugas (bukan viewer).']);
        }
        if ($task->assignee_id === $toUserId) {
            throw ValidationException::withMessages(['assignee_id' => 'Tugas ini sudah dipegang orang tersebut.']);
        }
        $to = User::findOrFail($toUserId);
        $from = $task->assignee;
        $note = $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 300) : null;

        $task->forceFill(['assignee_id' => $to->id, 'delegated_by_id' => $by->id, 'delegated_at' => now(), 'delegation_note' => $note])->save();
        ActivityService::log($p->id, $task, $by->id, 'delegated', ($from ? $from->name.' → ' : 'ke ').$to->name.($note ? ': '.$note : ''));

        $body = $task->title.($note ? "\nPesan: ".$note : '');
        $this->notes->send([$to], 'assigned', $by->name.' mendelegasikan '.$task->key().' kepada Anda', $body, route('tasks.show', $task), $by);
        if ($from && $from->id !== $by->id) {
            $this->notes->send([$from], 'assigned', $task->key().' dialihkan ke '.$to->name, $task->title, route('tasks.show', $task), $by);
        }
        $this->snapshots->refreshLater($p);

        return $task;
    }

    /** Perbarui kolom selain pindah kolom. Mengembalikan daftar kolom yang berubah. @return string[] */
    public function update(Task $task, array $d, User $by): array
    {
        $p = $task->project;
        $d = $this->normalize($p, $d, $task);
        $labels = array_key_exists('labels', $d) ? $d['labels'] : null;
        unset($d['labels']);
        $oldAssignee = $task->assignee_id;

        $task->fill($d);
        if ($task->isDirty('assignee_id')) {
            $task->forceFill(['delegated_by_id' => null, 'delegated_at' => null, 'delegation_note' => null]);   // penugasan biasa menghapus jejak delegasi lama
        }
        $changed = array_values(array_diff(array_keys($task->getDirty()), ['delegated_by_id', 'delegated_at', 'delegation_note']));
        if (array_key_exists('blocked', $d) && ! $d['blocked']) {
            $task->blocked_reason = null;
        }
        DB::transaction(function () use ($task, $labels, &$changed) {
            $task->save();
            if ($labels !== null) {
                $changes = $task->labels()->sync($labels);
                if (array_filter($changes)) {
                    $changed[] = 'labels';
                }
            }
        });

        if ($changed) {
            ActivityService::log($p->id, $task, $by->id, 'updated', implode(', ', array_map(fn ($c) => $this->fieldName($c), array_unique($changed))));
        }
        if (in_array('assignee_id', $changed, true) && $task->assignee_id && $task->assignee_id !== $by->id) {
            $this->notes->send([$task->assignee], 'assigned', 'Anda ditugaskan: '.$task->key(), $task->title, route('tasks.show', $task), $by);
        }
        if (in_array('blocked', $changed, true)) {
            ActivityService::log($p->id, $task, $by->id, $task->blocked ? 'blocked' : 'unblocked', $task->blocked_reason);
            if ($task->blocked) {
                $leads = User::whereIn('id', $p->members()->whereIn('role', ['owner', 'lead'])->pluck('user_id'))->get();
                $this->notes->send($leads, 'blocked', $task->key().' diblokir', trim(($task->blocked_reason ?: 'Tanpa alasan').' — '.$task->title), route('tasks.show', $task), $by);
                $this->automation->fire('blocked', $task->loadMissing('column'), null, $by);
            }
        }
        if (array_intersect($changed, ['story_points', 'estimate_hours', 'sprint_id', 'type', 'parent_id'])) {
            $this->snapshots->refreshLater($p);
        }

        return $changed;
    }

    /** Menjaga konsistensi: subtask mengikuti induknya, epic tidak punya sprint/induk, dsb. */
    private function normalize(Project $p, array $d, ?Task $task = null): array
    {
        foreach (['assignee_id', 'sprint_id', 'epic_id', 'parent_id', 'column_id', 'story_points', 'estimate_hours', 'start_date', 'due_date', 'description'] as $k) {
            if (array_key_exists($k, $d) && $d[$k] === '') {
                $d[$k] = null;
            }
        }
        $type = $d['type'] ?? $task?->type ?? 'task';
        $parentId = array_key_exists('parent_id', $d) ? $d['parent_id'] : $task?->parent_id;

        if ($parentId) {
            $parent = Task::where('project_id', $p->id)->find($parentId);
            if (! $parent || $parent->parent_id || $parent->type === 'epic' || ($task && ($parent->id === $task->id || $task->children()->exists()))) {
                throw ValidationException::withMessages(['parent_id' => 'Induk tidak valid: subtask hanya satu tingkat di bawah tugas biasa.']);
            }
            $d['parent_id'] = $parent->id;
            $d['type'] = 'subtask';
            $d['epic_id'] = $parent->epic_id;
            $d['sprint_id'] = null;
        } elseif ($type === 'subtask') {
            $d['type'] = 'task';
        }
        if (($d['type'] ?? $type) === 'epic') {
            if ($task && $task->children()->exists()) {
                throw ValidationException::withMessages(['type' => 'Tugas yang punya subtask tidak bisa dijadikan epic.']);
            }
            $d['parent_id'] = null;
            $d['epic_id'] = null;
            $d['sprint_id'] = null;
        }
        if (isset($d['epic_id']) && $task && (int) $d['epic_id'] === $task->id) {
            throw ValidationException::withMessages(['epic_id' => 'Epic tidak boleh menunjuk dirinya sendiri.']);
        }
        $start = array_key_exists('start_date', $d) ? $d['start_date'] : $task?->start_date?->toDateString();
        $due = array_key_exists('due_date', $d) ? $d['due_date'] : $task?->due_date?->toDateString();
        if ($start && $due && substr((string) $due, 0, 10) < substr((string) $start, 0, 10)) {
            throw ValidationException::withMessages(['due_date' => 'Due date tidak boleh sebelum tanggal mulai.']);
        }

        return $d;
    }

    /** Menyimpan nilai custom field; hanya field milik proyek dan nilai sesuai tipenya yang diterima. */
    public function saveFields(Task $task, array $values): void
    {
        $fields = $task->project->customFields()->get()->keyBy('id');
        foreach ($values as $id => $val) {
            $f = $fields->get((int) $id);
            if (! $f) {
                continue;
            }
            $val = is_scalar($val) ? trim((string) $val) : '';
            if ($val !== '') {
                $ok = match ($f->type) {
                    'number' => is_numeric($val),
                    'date' => (bool) strtotime($val),
                    'select' => in_array($val, $f->options ?? [], true),
                    default => mb_strlen($val) <= 500,
                };
                if (! $ok) {
                    throw ValidationException::withMessages(['fields.'.$id => "Nilai untuk \"{$f->name}\" tidak valid."]);
                }
            }
            if ($val === '') {
                DB::table('custom_field_values')->where('task_id', $task->id)->where('custom_field_id', $f->id)->delete();
            } else {
                DB::table('custom_field_values')->updateOrInsert(['task_id' => $task->id, 'custom_field_id' => $f->id], ['value' => $val]);
            }
        }
    }

    public function fieldName(string $col): string
    {
        return [
            'title' => 'judul', 'description' => 'deskripsi', 'type' => 'tipe', 'priority' => 'prioritas', 'assignee_id' => 'assignee', 'sprint_id' => 'sprint', 'epic_id' => 'epic',
            'story_points' => 'story point', 'estimate_hours' => 'estimasi jam', 'start_date' => 'tanggal mulai', 'due_date' => 'due date', 'blocked' => 'status blocked',
            'blocked_reason' => 'alasan blocked', 'parent_id' => 'induk', 'labels' => 'label',
        ][$col] ?? $col;
    }

    /** @return User[] anggota proyek yang disebut lewat @nama pada teks. */
    public function mentions(string $text, Project $p): array
    {
        if (! preg_match_all('/@([\pL\d_.-]+)/u', $text, $m)) {
            return [];
        }
        $handles = array_map('mb_strtolower', array_unique($m[1]));

        return $p->members()->with('user')->get()->pluck('user')->filter(fn (User $u) => in_array($u->handle(), $handles, true))->values()->all();
    }
}
