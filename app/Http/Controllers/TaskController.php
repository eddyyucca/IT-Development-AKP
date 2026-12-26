<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\ChecklistItem;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeLog;
use App\Models\WorkflowColumn;
use App\Services\ActivityService;
use App\Services\NotificationService;
use App\Services\ProgressService;
use App\Services\QuickAddParser;
use App\Services\RuleViolation;
use App\Services\TaskService;
use App\Services\WorkflowService;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    public function __construct(private TaskService $tasks, private WorkflowService $workflow, private ProgressService $progress, private NotificationService $notes) {}

    /** Kartu HTML + ringkasan progres terbaru, supaya papan bisa memperbarui diri tanpa memuat ulang. */
    private function snapshot(Task $task): array
    {
        $project = $task->project;
        $map = $this->progress->forProject($project);
        $fresh = Task::with(['assignee:id,name', 'labels', 'epic:id,title,number,project_id', 'column:id,name,category,color', 'project:id,key'])
            ->withCount(['checklist as check_total', 'checklist as check_done' => fn ($q) => $q->where('done', true), 'comments', 'attachments', 'children', 'children as children_done' => fn ($q) => $q->whereHas('column', fn ($c) => $c->where('category', 'done'))])
            ->find($task->id);
        $s = $map->project();

        return [
            'card' => view('board.partials.card', ['t' => $fresh, 'map' => $map, 'project' => $project, 'canEdit' => Access::canEdit(me(), $project)])->render(),
            'task' => ['id' => $task->id, 'column_id' => $fresh->column_id, 'progress' => $map->progress($fresh), 'key' => $fresh->key(), 'title' => $fresh->title],
            'project' => ['percent' => $s['percent'], 'done' => $s['done_count'], 'count' => $s['count']],
        ];
    }

    public function store(Request $request, Project $project)
    {
        $this->authEdit($project);
        $data = $this->tasks->validate($project, $request->only(array_keys($this->tasks->rules($project))), false);
        $task = $this->tasks->create($project, $data, $this->user());
        if ($request->has('fields')) {
            $this->tasks->saveFields($task, (array) $request->input('fields'));
        }

        return $this->done($request, "Tugas {$task->key()} dibuat.", $this->snapshot($task) + ['url' => route('tasks.show', $task)], $request->input('_next') ? null : route('tasks.show', $task));
    }

    /** Tambah cepat: satu baris teks, mis. "Perbaiki login @budi !tinggi #bug besok 3sp". */
    public function quick(Request $request, Project $project, QuickAddParser $parser)
    {
        $this->authEdit($project);
        $in = $request->validate(['text' => ['required', 'string', 'max:300'], 'column_id' => ['nullable', 'integer'], 'sprint_id' => ['nullable', 'integer'], 'parent_id' => ['nullable', 'integer'], 'epic_id' => ['nullable', 'integer'], 'assignee_id' => ['nullable', 'integer']]);
        $p = $parser->parse($in['text'], $project);
        if ($p['title'] === '') {
            return $this->fail($request, 'Judul tugas tidak boleh kosong.');
        }
        $input = array_filter([
            'title' => $p['title'], 'type' => $p['type'], 'priority' => $p['priority'], 'assignee_id' => $p['assignee_id'] ?? ($in['assignee_id'] ?? null), 'due_date' => $p['due_date'],
            'story_points' => $p['story_points'], 'estimate_hours' => $p['estimate_hours'], 'labels' => $p['label_ids'] ?: null,
            'column_id' => $in['column_id'] ?? null, 'sprint_id' => $in['sprint_id'] ?? null, 'parent_id' => $in['parent_id'] ?? null, 'epic_id' => $in['epic_id'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
        $task = $this->tasks->create($project, $this->tasks->validate($project, $input, false), $this->user());

        return $this->done($request, "Tugas {$task->key()} dibuat.", $this->snapshot($task) + ['url' => route('tasks.show', $task)]);
    }

    public function show(Request $request, Task $task)
    {
        $project = $task->project;
        $this->authView($project);
        $task->load('assignee:id,name', 'reporter:id,name', 'labels', 'epic:id,title,number', 'sprint:id,name,status', 'column', 'parent:id,project_id,number,title,column_id', 'children.assignee:id,name', 'children.column:id,name,category',
            'checklist', 'comments.user:id,name', 'attachments.user:id,name', 'timeLogs.user:id,name', 'history.from', 'history.to', 'history.user:id,name', 'activities.user:id,name', 'fieldValues');
        $project->load('members.user');
        $map = $this->progress->forProject($project);
        $data = [
            'task' => $task, 'project' => $project, 'users' => $project->members->pluck('user')->sortBy('name')->values(), 'delegates' => $project->members->where('role', '!=', 'viewer')->pluck('user')->sortBy('name')->values(), 'columns' => $project->columns()->get(), 'labels' => $project->labels()->get(),
            'epics' => $project->tasks()->where('type', 'epic')->where('id', '!=', $task->id)->get(['id', 'title', 'number']), 'sprints' => $project->sprints()->whereIn('status', ['planned', 'active'])->get(), 'fields' => $project->customFields()->get(),
            'values' => $task->fieldValues->pluck('value', 'custom_field_id'), 'progress' => $map->progress($task), 'canEdit' => Access::canEdit(me(), $project), 'canManage' => Access::canManage(me(), $project),
            'minutes' => $task->timeLogs->sum('minutes'), 'epicSum' => $task->type === 'epic' ? $map->epic($task) : null,
        ];

        return $request->ajax() || $request->expectsJson() ? view('tasks.panel', $data + ['panel' => true]) : view('tasks.show', $data + ['panel' => false]);
    }

    public function update(Request $request, Task $task)
    {
        $project = $task->project;
        $this->authEdit($project);
        $keys = array_keys($this->tasks->rules($project));
        $input = $request->only($keys);
        if ($input) {
            $data = $this->tasks->validate($project, $input, true);
            // Mengisi "blocked" tanpa alasan boleh, tetapi alasan harus berupa teks.
            $this->tasks->update($task, $data, $this->user());
        }
        if ($request->has('fields')) {
            $this->tasks->saveFields($task, (array) $request->input('fields'));
        }
        if ($request->filled('column_id') && (int) $request->input('column_id') !== $task->column_id) {
            return $this->moveTo($request, $task, (int) $request->input('column_id'), null);
        }

        return $this->done($request, 'Tersimpan.', $this->snapshot($task->fresh('project', 'column')));
    }

    public function delegate(Request $request, Task $task)
    {
        $this->authEdit($task->project);
        $d = $request->validate(['assignee_id' => ['required', 'integer'], 'note' => ['nullable', 'string', 'max:300']]);
        try {
            $this->tasks->delegate($task, (int) $d['assignee_id'], $d['note'] ?? null, $this->user());
        } catch (ValidationException $e) {
            return $this->fail($request, collect($e->errors())->flatten()->first());
        }

        return $this->done($request, 'Tugas didelegasikan.', $this->snapshot($task->fresh('project', 'column')));
    }

    public function move(Request $request, Task $task)
    {
        $this->authEdit($task->project);
        $d = $request->validate(['column_id' => ['required', 'integer'], 'index' => ['nullable', 'integer', 'min:0'], 'assignee_id' => ['nullable', 'integer']]);
        if (! empty($d['assignee_id'])) {
            try {
                $this->tasks->update($task, $this->tasks->validate($task->project, ['assignee_id' => $d['assignee_id']], true), $this->user());
            } catch (ValidationException) {
                return $this->fail($request, 'Penerima tugas bukan anggota proyek ini.');
            }
        }

        return $this->moveTo($request, $task, (int) $d['column_id'], $d['index'] ?? null);
    }

    private function moveTo(Request $request, Task $task, int $columnId, ?int $index)
    {
        $col = WorkflowColumn::where('project_id', $task->project_id)->find($columnId);
        if (! $col) {
            return $this->fail($request, 'Kolom tidak ditemukan.');
        }
        $task->loadMissing('column', 'project');
        try {
            $warnings = $this->workflow->move($task, $col, $this->user(), $index);
        } catch (RuleViolation $e) {
            return $this->fail($request, $e->getMessage());
        }

        return $this->done($request, "{$task->key()} dipindah ke {$col->name}.", ['warnings' => $warnings] + $this->snapshot($task->fresh('project', 'column')));
    }

    public function destroy(Request $request, Task $task)
    {
        $project = $task->project;
        $this->authEdit($project);
        abort_unless(Access::canManage(me(), $project) || $task->reporter_id === me()->id, 403, 'Hanya Owner/Lead atau pembuat tugas yang boleh menghapus.');
        $key = $task->key();
        \Illuminate\Support\Facades\DB::transaction(function () use ($task, $project) {
            $task->children()->get()->each->delete();
            $task->epicTasks()->update(['epic_id' => null]);
            ActivityService::log($project->id, null, $this->user()->id, 'deleted', $task->key().' '.$task->title);
            $task->delete();
        });

        return $this->done($request, "{$key} dihapus.", ['undo' => route('tasks.restore', $task->id)], route('projects.board', $project));
    }

    public function restore(Request $request, int $id)
    {
        $task = Task::onlyTrashed()->findOrFail($id);
        $this->authEdit($task->project);
        \Illuminate\Support\Facades\DB::transaction(function () use ($task) {
            $task->restore();
            Task::onlyTrashed()->where('parent_id', $task->id)->restore();
            ActivityService::log($task->project_id, $task, $this->user()->id, 'updated', 'dipulihkan');
        });

        return $this->done($request, "{$task->key()} dipulihkan.", [], route('tasks.show', $task));
    }

    // ---- Komentar ------------------------------------------------------------------------------------------------

    public function comment(Request $request, Task $task)
    {
        $this->authEdit($task->project);
        $d = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $c = Comment::create(['task_id' => $task->id, 'user_id' => $this->user()->id, 'body' => $d['body']]);
        ActivityService::log($task->project_id, $task, $this->user()->id, 'commented', Str::limit($d['body'], 120));
        $url = route('tasks.show', $task);
        $this->notes->send($this->tasks->mentions($d['body'], $task->project), 'mention', $this->user()->name.' menyebut Anda di '.$task->key(), Str::limit($d['body'], 200), $url, $this->user());
        $others = collect([$task->assignee, $task->reporter])->filter();
        $this->notes->send($others, 'comment', 'Komentar baru di '.$task->key(), $this->user()->name.': '.Str::limit($d['body'], 180), $url, $this->user());

        return $this->done($request, 'Komentar ditambahkan.', ['comment' => ['id' => $c->id]]);
    }

    public function deleteComment(Request $request, Comment $comment)
    {
        $project = $comment->task->project;
        $this->authEdit($project);
        abort_unless($comment->user_id === me()->id || Access::canManage(me(), $project), 403);
        $comment->delete();

        return $this->done($request, 'Komentar dihapus.');
    }

    // ---- Checklist ------------------------------------------------------------------------------------------------

    public function addChecklist(Request $request, Task $task)
    {
        $this->authEdit($task->project);
        $d = $request->validate(['body' => ['required', 'string', 'max:250']]);
        $lines = array_slice(array_filter(array_map('trim', preg_split('/\R/', $d['body']))), 0, 30);
        $pos = (int) $task->checklist()->max('position');
        foreach ($lines as $line) {
            ChecklistItem::create(['task_id' => $task->id, 'body' => mb_substr($line, 0, 250), 'position' => ++$pos]);
        }

        return $this->done($request, 'Checklist ditambahkan.', $this->snapshot($task));
    }

    public function toggleChecklist(Request $request, ChecklistItem $item)
    {
        $task = $item->task;
        $this->authEdit($task->project);
        $item->update(['done' => $request->boolean('done')]);

        return $this->done($request, 'Checklist diperbarui.', $this->snapshot($task));
    }

    public function deleteChecklist(Request $request, ChecklistItem $item)
    {
        $task = $item->task;
        $this->authEdit($task->project);
        $item->delete();

        return $this->done($request, 'Item dihapus.', $this->snapshot($task));
    }

    // ---- Waktu ------------------------------------------------------------------------------------------------

    public function logTime(Request $request, Task $task)
    {
        $this->authEdit($task->project);
        $d = $request->validate(['duration' => ['required', 'string', 'max:20'], 'work_date' => ['nullable', 'date', 'before_or_equal:today', 'after:'.today()->subYear()->toDateString()], 'note' => ['nullable', 'string', 'max:250']]);
        $minutes = $this->minutes($d['duration']);
        if ($minutes === null || $minutes < 1 || $minutes > 1440) {
            return $this->fail($request, 'Durasi tidak valid. Contoh: 90, 1.5j, 1j30m, atau 1:30 (maksimal 24 jam per catatan).');
        }
        TimeLog::create(['task_id' => $task->id, 'user_id' => $this->user()->id, 'work_date' => $d['work_date'] ?? today()->toDateString(), 'minutes' => $minutes, 'note' => $d['note'] ?? null]);
        ActivityService::log($task->project_id, $task, $this->user()->id, 'time', hm($minutes));

        return $this->done($request, 'Waktu dicatat: '.hm($minutes).'.');
    }

    /** "90" (menit), "1.5j"/"1,5h", "1j30m", "1:30" -> menit; null bila tidak dikenali. */
    private function minutes(string $s): ?int
    {
        $s = strtolower(trim(str_replace(',', '.', $s)));
        if (preg_match('/^(\d{1,2}):(\d{2})$/', $s, $m)) {
            return (int) $m[1] * 60 + (int) $m[2];
        }
        if (preg_match('/^(?:(\d+(?:\.\d+)?)\s*[jh])?\s*(?:(\d+)\s*m)?$/', $s, $m) && ($m[1] !== '' || ! empty($m[2]))) {
            return (int) round(((float) ($m[1] ?? 0)) * 60 + (int) ($m[2] ?? 0));
        }

        return preg_match('/^\d+$/', $s) ? (int) $s : null;
    }

    public function deleteTime(Request $request, TimeLog $log)
    {
        $project = $log->task->project;
        $this->authEdit($project);
        abort_unless($log->user_id === me()->id || Access::canManage(me(), $project), 403);
        $log->delete();

        return $this->done($request, 'Catatan waktu dihapus.');
    }

    // ---- Lampiran ------------------------------------------------------------------------------------------------

    public function attach(Request $request, Task $task)
    {
        $this->authEdit($task->project);
        $request->validate(['file' => ['required', 'file', 'max:'.config('devflow.max_upload_kb')]]);
        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, config('devflow.upload_ext'), true)) {
            return $this->fail($request, 'Jenis berkas tidak diizinkan. Boleh: '.implode(', ', config('devflow.upload_ext')).'.');
        }
        $name = Str::limit(preg_replace('/[^\pL\pN._ -]+/u', '_', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), 80, '').'.'.$ext;
        $path = $file->storeAs('attachments/'.$task->project_id, Str::random(40).'.'.$ext, 'local');
        Attachment::create(['task_id' => $task->id, 'user_id' => $this->user()->id, 'name' => $name, 'path' => $path, 'size' => $file->getSize(), 'mime' => $file->getClientMimeType()]);
        ActivityService::log($task->project_id, $task, $this->user()->id, 'attached', $name);

        return $this->done($request, 'Berkas dilampirkan.');
    }

    public function download(Attachment $attachment)
    {
        $this->authView($attachment->task->project);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function deleteAttachment(Request $request, Attachment $attachment)
    {
        $project = $attachment->task->project;
        $this->authEdit($project);
        abort_unless($attachment->user_id === me()->id || Access::canManage(me(), $project), 403);
        Storage::disk('local')->delete($attachment->path);
        $attachment->delete();

        return $this->done($request, 'Lampiran dihapus.');
    }
}
