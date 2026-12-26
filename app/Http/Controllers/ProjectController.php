<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AutomationRule;
use App\Models\CustomField;
use App\Models\Label;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProgressSnapshot;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkflowColumn;
use App\Services\ActivityService;
use App\Services\ProgressService;
use App\Services\SnapshotService;
use App\Services\SprintService;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function index(Request $request, ProgressService $progress)
    {
        $q = Access::visible($this->user())->with('owner');
        $status = (string) $request->query('status', 'active');
        if ($status !== 'all' && isset(config('devflow.project_statuses')[$status])) {
            $q->where('status', $status);
        } elseif ($status !== 'all') {
            $status = 'active';
            $q->where('status', 'active');
        }
        if ($term = trim((string) $request->query('q'))) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('key', 'like', $like));
        }
        $projects = $q->orderBy('name')->get()->map(fn ($p) => ['project' => $p, 'sum' => $progress->forProject($p)->project()]);

        return view('projects.index', ['projects' => $projects, 'status' => $status, 'q' => $term ?? '']);
    }

    public function create()
    {
        abort_unless(Access::canCreateProject($this->user()), 403, 'Hanya Manajer/Administrator yang boleh membuat proyek.');

        return view('projects.create', ['users' => User::where('id', '!=', $this->user()->id)->orderBy('name')->get(), 'templates' => config('devflow.templates')]);
    }

    public function store(Request $request)
    {
        $me = $this->user();
        abort_unless(Access::canCreateProject($me), 403, 'Hanya Manajer/Administrator yang boleh membuat proyek.');
        $request->merge(['key' => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $request->input('key')))]);
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'key' => ['nullable', 'string', 'min:2', 'max:10', 'regex:/^[A-Z][A-Z0-9]+$/', 'unique:projects,key'],
            'description' => ['nullable', 'string', 'max:5000'],
            'template' => ['required', Rule::in(array_keys(config('devflow.templates')))],
            'method' => ['nullable', Rule::in(array_keys(config('devflow.methods')))],
            'progress_basis' => ['required', Rule::in(array_keys(config('devflow.bases')))],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'members' => ['nullable', 'array', 'max:100'],
            'members.*' => ['integer', 'exists:users,id'],
        ]);
        $tpl = config('devflow.templates.'.$d['template']);
        $key = $d['key'] ?: $this->makeKey($d['name']);

        $project = DB::transaction(function () use ($d, $tpl, $key, $me) {
            $p = Project::create([
                'key' => $key, 'name' => $d['name'], 'description' => $d['description'] ?? null, 'method' => $d['method'] ?: $tpl[2], 'progress_basis' => $d['progress_basis'],
                'color' => $d['color'] ?? '#2563eb', 'owner_id' => $me->id, 'start_date' => $d['start_date'] ?? null, 'due_date' => $d['due_date'] ?? null,
            ]);
            ProjectMember::create(['project_id' => $p->id, 'user_id' => $me->id, 'role' => 'owner']);
            foreach (array_unique($d['members'] ?? []) as $uid) {
                if ((int) $uid !== $me->id) {
                    ProjectMember::create(['project_id' => $p->id, 'user_id' => (int) $uid, 'role' => 'dev']);
                }
            }
            foreach ($tpl[3] as $i => [$name, $cat, $pct, $color, $wip]) {
                WorkflowColumn::create(['project_id' => $p->id, 'name' => $name, 'position' => $i, 'category' => $cat, 'progress' => $pct, 'color' => $color, 'wip_limit' => $wip]);
            }
            foreach ([['Frontend', '#2563eb'], ['Backend', '#7c3aed'], ['Urgent fix', '#dc2626']] as [$n, $c]) {
                Label::create(['project_id' => $p->id, 'name' => $n, 'color' => $c]);
            }
            ActivityService::log($p->id, null, $me->id, 'project', 'Proyek dibuat dari template '.$tpl[0]);

            return $p;
        });

        return redirect()->route('projects.board', $project)->with('success', "Proyek {$project->name} siap dipakai. Tambahkan tugas pertama langsung di papan.");
    }

    private function makeKey(string $name): string
    {
        $base = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', Str::ascii($name)), 0, 4)) ?: 'PRJ';
        $base = strlen($base) < 2 ? $base.'X' : $base;
        $key = $base;
        for ($i = 2; Project::where('key', $key)->exists(); $i++) {
            $key = $base.$i;
        }

        return $key;
    }

    /** Ikhtisar proyek: dashboard per proyek. */
    public function show(Project $project, ProgressService $progress, SprintService $sprints)
    {
        $this->authView($project);
        $project->load('owner', 'members.user');
        $map = $progress->forProject($project);
        $sum = $map->project();
        $items = $map->workItems();
        $users = User::whereIn('id', $items->pluck('assignee_id')->filter()->unique())->get()->keyBy('id');

        $late = $items->filter(fn ($t) => $t->due_date && ! $map->isDone($t) && $t->due_date->isBefore(today()))->sortBy('due_date')->values();
        $blocked = $items->where('blocked', true)->reject(fn ($t) => $map->isDone($t))->values();
        $stale = $items->filter(fn ($t) => ! $map->isDone($t) && $map->columns[$t->column_id]->category === 'doing' && $t->daysInColumn() >= config('devflow.stale_days'))->values();

        $byColumn = $map->columns->map(fn ($c) => ['name' => $c->name, 'color' => $c->color, 'count' => $items->where('column_id', $c->id)->count()])->values();
        $workload = $items->reject(fn ($t) => $map->isDone($t))->groupBy('assignee_id')->map(fn ($g, $uid) => ['name' => $uid ? ($users[$uid]->name ?? '?') : 'Belum ditugaskan', 'count' => $g->count(), 'weight' => $g->sum(fn ($t) => $map->weightOf($t, $sum['basis']))])->values();
        $epics = $map->tasks->where('type', 'epic')->map(fn ($e) => ['epic' => $e, 'sum' => $map->epic($e)])->values();

        $snaps = ProgressSnapshot::where('project_id', $project->id)->where('snap_date', '>=', today()->subDays(29)->toDateString())->orderBy('snap_date')->get();
        $trend = ['labels' => $snaps->map(fn ($s) => $s->snap_date->translatedFormat('d M'))->all(), 'done' => $snaps->pluck('done_tasks')->all(), 'total' => $snaps->pluck('total_tasks')->all()];
        $cfd = ['labels' => $trend['labels'], 'series' => $map->columns->map(fn ($c) => ['name' => $c->name, 'color' => $c->color, 'data' => $snaps->map(fn ($s) => (int) ($s->per_column[$c->id] ?? 0))->all()])->values()->all()];

        $active = $project->activeSprint();
        $burndown = $active ? $sprints->burndown($active) : null;
        $velocity = $project->usesSprints() ? $sprints->velocity($project) : null;

        $history = \App\Models\TaskStatusHistory::where('project_id', $project->id)->whereNotNull('seconds_in_from')->where('moved_at', '>=', now()->subDays(60))->get();
        $dwell = $map->columns->map(fn ($c) => ['name' => $c->name, 'days' => round($history->where('from_column_id', $c->id)->avg('seconds_in_from') / 86400, 1)])->filter(fn ($x) => $x['days'] > 0)->values();
        $cycle = $items->filter(fn ($t) => $t->started_at && $t->completed_at)->avg(fn ($t) => $t->started_at->diffInHours($t->completed_at) / 24);
        $lead = $items->filter(fn ($t) => $t->completed_at)->avg(fn ($t) => $t->created_at->diffInHours($t->completed_at) / 24);

        $activities = ActivityLog::where('project_id', $project->id)->with('user:id,name', 'task:id,project_id,number,title')->orderByDesc('id')->limit(15)->get();
        $standups = \App\Models\DailyUpdate::where('project_id', $project->id)->where('update_date', today()->toDateString())->with('user:id,name')->get();

        return view('projects.show', compact('project', 'sum', 'late', 'blocked', 'stale', 'byColumn', 'workload', 'epics', 'trend', 'cfd', 'active', 'burndown', 'velocity', 'dwell', 'cycle', 'lead', 'activities', 'standups', 'users') + ['map' => $map]);
    }

    public function settings(Project $project)
    {
        $this->authView($project);
        $project->load('members.user', 'columns', 'labels', 'customFields');

        return view('projects.settings', [
            'project' => $project, 'canManage' => Access::canManage($this->user(), $project),
            'automations' => AutomationRule::where('project_id', $project->id)->orderBy('id')->get(), 'columns' => $project->columns,
            'users' => User::whereNotIn('id', $project->members->pluck('user_id'))->orderBy('name')->get(), 'taskCounts' => Task::where('project_id', $project->id)->selectRaw('column_id, count(*) c')->groupBy('column_id')->pluck('c', 'column_id'),
        ]);
    }

    public function update(Request $request, Project $project)
    {
        $this->authManage($project);
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'method' => ['required', Rule::in(array_keys(config('devflow.methods')))],
            'progress_basis' => ['required', Rule::in(array_keys(config('devflow.bases')))],
            'status' => ['required', Rule::in(array_keys(config('devflow.project_statuses')))],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
        $project->update($d);
        ActivityService::log($project->id, null, $this->user()->id, 'project', 'Pengaturan proyek diubah');

        return $this->done($request, 'Pengaturan proyek disimpan.');
    }

    public function destroy(Request $request, Project $project)
    {
        $this->authView($project);
        abort_unless($this->user()->isAdmin(), 403, 'Hanya Administrator yang boleh menghapus proyek. Gunakan Arsip bila hanya ingin menyembunyikan.');
        $name = $project->name;
        $project->delete();

        return redirect()->route('projects.index')->with('success', "Proyek {$name} dihapus.");
    }

    /** Salin struktur (kolom, label, field, otomasi, anggota) menjadi proyek baru tanpa tugas: berfungsi sebagai template. */
    public function duplicate(Request $request, Project $project)
    {
        abort_unless(Access::canCreateProject($this->user()), 403);
        $this->authView($project);
        $d = $request->validate(['name' => ['required', 'string', 'max:120'], 'key' => ['nullable', 'string', 'min:2', 'max:10', 'regex:/^[A-Za-z][A-Za-z0-9]+$/']]);
        $key = strtoupper($d['key'] ?? '') ?: $this->makeKey($d['name']);
        if (Project::where('key', $key)->exists()) {
            return $this->fail($request, "Kode {$key} sudah dipakai proyek lain.");
        }
        $copy = DB::transaction(function () use ($project, $d, $key) {
            $me = $this->user();
            $new = Project::create(['key' => $key, 'name' => $d['name'], 'description' => $project->description, 'method' => $project->method, 'progress_basis' => $project->progress_basis, 'color' => $project->color, 'owner_id' => $me->id]);
            ProjectMember::create(['project_id' => $new->id, 'user_id' => $me->id, 'role' => 'owner']);
            foreach ($project->members()->where('user_id', '!=', $me->id)->get() as $m) {
                ProjectMember::create(['project_id' => $new->id, 'user_id' => $m->user_id, 'role' => $m->role === 'owner' ? 'lead' : $m->role]);
            }
            $map = [];
            foreach ($project->columns as $c) {
                $map[$c->id] = WorkflowColumn::create($c->only(['name', 'position', 'category', 'progress', 'color', 'wip_limit', 'require_assignee', 'require_checklist', 'lead_only']) + ['project_id' => $new->id])->id;
            }
            $labelMap = [];
            foreach ($project->labels as $l) {
                $labelMap[$l->id] = Label::create(['project_id' => $new->id, 'name' => $l->name, 'color' => $l->color])->id;
            }
            foreach ($project->customFields as $f) {
                CustomField::create(['project_id' => $new->id, 'name' => $f->name, 'type' => $f->type, 'options' => $f->options, 'position' => $f->position]);
            }
            foreach ($project->automations as $a) {
                $val = fn ($type, $v) => in_array($type, ['moved_to', 'move_to'], true) ? ($map[(int) $v] ?? null) : ($type === 'add_label' ? ($labelMap[(int) $v] ?? null) : ($type === 'assign' ? null : $v));
                if ($a->action === 'assign') {
                    continue;
                }
                AutomationRule::create(['project_id' => $new->id, 'name' => $a->name, 'trigger' => $a->trigger, 'trigger_value' => $a->trigger === 'moved_to' ? ($map[(int) $a->trigger_value] ?? null) : $a->trigger_value,
                    'action' => $a->action, 'action_value' => $val($a->action, $a->action_value), 'active' => $a->active]);
            }
            ActivityService::log($new->id, null, $me->id, 'project', "Disalin dari {$project->name}");

            return $new;
        });

        return redirect()->route('projects.settings', $copy)->with('success', 'Proyek disalin (struktur saja, tanpa tugas). Periksa anggota dan pengaturannya.');
    }

    // ---- Anggota ------------------------------------------------------------------------------------------------

    public function addMember(Request $request, Project $project)
    {
        $this->authManage($project);
        $d = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id'], 'role' => ['required', Rule::in(array_keys(config('devflow.project_roles')))]]);
        ProjectMember::updateOrCreate(['project_id' => $project->id, 'user_id' => $d['user_id']], ['role' => $d['role']]);
        $u = User::find($d['user_id']);
        app(\App\Services\NotificationService::class)->send([$u], 'member', 'Anda ditambahkan ke proyek '.$project->name, 'Peran: '.config('devflow.project_roles.'.$d['role']), route('projects.board', $project), $this->user());
        ActivityService::log($project->id, null, $this->user()->id, 'project', "Anggota {$u->name} ditambahkan sebagai ".config('devflow.project_roles.'.$d['role']));

        return $this->done($request, "{$u->name} ditambahkan ke proyek.");
    }

    public function updateMember(Request $request, ProjectMember $member)
    {
        $project = $member->project;
        $this->authManage($project);
        $d = $request->validate(['role' => ['required', Rule::in(array_keys(config('devflow.project_roles')))]]);
        if ($member->role === 'owner' && $d['role'] !== 'owner' && $project->members()->where('role', 'owner')->count() < 2) {
            return $this->fail($request, 'Proyek harus punya minimal satu Owner. Jadikan anggota lain Owner dulu.');
        }
        $member->update($d);

        return $this->done($request, 'Peran anggota diperbarui.');
    }

    public function removeMember(Request $request, ProjectMember $member)
    {
        $project = $member->project;
        $this->authManage($project);
        if ($member->role === 'owner' && $project->members()->where('role', 'owner')->count() < 2) {
            return $this->fail($request, 'Owner terakhir tidak bisa dikeluarkan.');
        }
        DB::transaction(function () use ($member, $project) {
            Task::where('project_id', $project->id)->where('assignee_id', $member->user_id)->update(['assignee_id' => null]);
            ActivityService::log($project->id, null, $this->user()->id, 'project', "Anggota {$member->user->name} dikeluarkan; tugasnya menjadi belum ditugaskan");
            $member->delete();
        });

        return $this->done($request, 'Anggota dikeluarkan. Tugasnya menjadi belum ditugaskan.');
    }
}
