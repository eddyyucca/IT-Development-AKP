<?php

namespace App\Http\Controllers;

use App\Models\DailyUpdate;
use App\Models\Project;
use App\Models\SavedFilter;
use App\Models\Task;
use App\Models\User;
use App\Services\ProgressMap;
use App\Services\ProgressService;
use App\Support\Access;
use App\Support\TaskFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Semua tampilan data tugas sebuah proyek: papan, daftar, backlog, timeline, kalender, standup. */
class BoardController extends Controller
{
    public function __construct(private ProgressService $progress) {}

    private function boot(Project $project): array
    {
        $this->authView($project);
        $project->load('members.user');
        $users = $project->members->pluck('user')->sortBy('name')->values();

        return [$users, $project->labels()->get(), $project->tasks()->where('type', 'epic')->orderBy('title')->get(['id', 'title', 'number'])];
    }

    private function with(): array
    {
        return ['assignee:id,name', 'labels', 'epic:id,title,number,project_id', 'column:id,name,category,color'];
    }

    private function cardCounts(): array
    {
        return ['checklist as check_total', 'checklist as check_done' => fn ($q) => $q->where('done', true), 'comments', 'attachments', 'children', 'children as children_done' => fn ($q) => $q->whereHas('column', fn ($c) => $c->where('category', 'done'))];
    }

    public function board(Request $request, Project $project)
    {
        [$users, $labels, $epics] = $this->boot($project);
        $filter = new TaskFilter($request, $project);
        // Proyek Scrum/Hybrid dengan sprint berjalan: papan menampilkan sprint itu, kecuali pengguna memilih lain.
        $sprintDefault = false;
        if ($filter->v['sprint'] === '' && $project->usesSprints() && $project->activeSprint()) {
            $filter->v['sprint'] = 'active';
            $sprintDefault = true;
        }
        $columns = $project->columns()->get();
        $map = $this->progress->forProject($project);
        $tasks = $filter->apply($project->tasks()->whereNull('parent_id')->where('type', '!=', 'epic'))->with($this->with())->withCount($this->cardCounts())->orderBy('position')->orderBy('id')->get();

        $hidden = 0;
        if (! $request->boolean('semua')) {
            $limit = now()->subDays(30);
            $keep = $tasks->reject(fn ($t) => $t->column->category === 'done' && $t->completed_at && $t->completed_at->lt($limit));
            $hidden = $tasks->count() - $keep->count();
            $tasks = $keep;
        }
        $swim = in_array($request->query('lane'), ['assignee', 'epic'], true) ? $request->query('lane') : '';
        $lanes = [];
        if ($swim) {
            $key = $swim === 'assignee' ? 'assignee_id' : 'epic_id';
            $names = $swim === 'assignee' ? $users->pluck('name', 'id') : $epics->pluck('title', 'id');
            foreach ($tasks->groupBy(fn ($t) => (string) ($t->{$key} ?? 0)) as $k => $g) {
                $lanes[] = ['id' => (int) $k, 'name' => (int) $k ? ($names[(int) $k] ?? '—') : ($swim === 'assignee' ? 'Belum ditugaskan' : 'Tanpa epic'), 'tasks' => $g->groupBy('column_id')];
            }
            usort($lanes, fn ($a, $b) => [$a['id'] === 0, $a['name']] <=> [$b['id'] === 0, $b['name']]);
        }

        return view('board.board', [
            'project' => $project, 'columns' => $columns, 'byColumn' => $tasks->groupBy('column_id'), 'map' => $map, 'users' => $users, 'labels' => $labels, 'epics' => $epics,
            'filter' => $filter, 'sprintDefault' => $sprintDefault, 'sprints' => $project->sprints()->whereIn('status', ['planned', 'active'])->get(), 'hidden' => $hidden, 'lane' => $swim, 'lanes' => $lanes,
            'saved' => SavedFilter::where('user_id', $this->user()->id)->where('project_id', $project->id)->get(), 'canEdit' => Access::canEdit($this->user(), $project), 'summary' => $map->project(),
            'activeSprint' => $project->activeSprint(),
        ]);
    }

    public function list(Request $request, Project $project)
    {
        [$users, $labels, $epics] = $this->boot($project);
        $filter = new TaskFilter($request, $project);
        $sort = in_array($request->query('sort'), ['number', 'title', 'priority', 'due_date', 'assignee', 'status', 'points'], true) ? $request->query('sort') : 'number';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $q = $filter->apply($project->tasks())->with($this->with())->withCount($this->cardCounts());
        $q = match ($sort) {
            'priority' => $q->orderByRaw("case priority when 'urgent' then 4 when 'high' then 3 when 'medium' then 2 else 1 end ".$dir),
            'due_date' => $q->orderByRaw('due_date is null')->orderBy('due_date', $dir),
            'assignee' => $q->orderBy(User::select('name')->whereColumn('users.id', 'tasks.assignee_id')->limit(1), $dir),
            'status' => $q->orderBy(\App\Models\WorkflowColumn::select('position')->whereColumn('workflow_columns.id', 'tasks.column_id')->limit(1), $dir),
            'points' => $q->orderBy('story_points', $dir),
            default => $q->orderBy($sort, $dir),
        };
        $tasks = $q->paginate(50)->withQueryString();
        $map = $this->progress->forProject($project);

        return view('board.list', ['project' => $project, 'tasks' => $tasks, 'map' => $map, 'users' => $users, 'labels' => $labels, 'epics' => $epics, 'filter' => $filter, 'sort' => $sort, 'dir' => $dir,
            'columns' => $project->columns()->get(), 'sprints' => $project->sprints()->whereIn('status', ['planned', 'active'])->get(), 'canEdit' => Access::canEdit($this->user(), $project),
            'saved' => SavedFilter::where('user_id', $this->user()->id)->where('project_id', $project->id)->get()]);
    }

    public function backlog(Project $project)
    {
        [$users, $labels, $epics] = $this->boot($project);
        $map = $this->progress->forProject($project);
        $load = fn ($q) => $q->whereNull('parent_id')->where('type', '!=', 'epic')->with($this->with())->withCount($this->cardCounts())->orderBy('position')->orderBy('id');
        $sprints = $project->sprints()->whereIn('status', ['planned', 'active'])->orderByRaw("case status when 'active' then 0 else 1 end")->orderBy('id')->get()->map(fn ($s) => ['sprint' => $s, 'tasks' => $load($s->tasks())->get(), 'sum' => $map->sprint($s->id)]);
        $backlog = $load($project->tasks()->whereNull('sprint_id')->whereHas('column', fn ($q) => $q->where('category', '!=', 'done')))->get();
        $closed = $project->sprints()->where('status', 'closed')->limit(10)->get();

        return view('board.backlog', ['project' => $project, 'sprints' => $sprints, 'backlog' => $backlog, 'closed' => $closed, 'map' => $map, 'users' => $users, 'labels' => $labels, 'epics' => $epics,
            'columns' => $project->columns()->get(), 'epicSums' => $map->tasks->where('type', 'epic')->map(fn ($e) => ['epic' => $e, 'sum' => $map->epic($e)])->values(), 'canEdit' => Access::canEdit($this->user(), $project), 'canManage' => Access::canManage($this->user(), $project)]);
    }

    public function timeline(Request $request, Project $project)
    {
        $this->boot($project);
        $map = $this->progress->forProject($project);
        $byEpic = $map->tasks->whereNotNull('epic_id')->groupBy('epic_id');

        // Rentang tiap baris: tanggal mulai/due tugas; epic mengikuti rentang tugas di dalamnya.
        $rows = collect();
        foreach ($map->tasks->whereNull('parent_id') as $t) {
            $dates = collect([$t->start_date, $t->due_date]);
            if ($t->type === 'epic') {
                $dates = $dates->merge($byEpic->get($t->id, collect())->flatMap(fn ($c) => [$c->start_date, $c->due_date]));
            }
            $dates = $dates->filter()->map(fn ($d) => $d->copy()->startOfDay());
            if ($dates->isNotEmpty()) {
                $rows->push(['task' => $t, 'start' => $dates->min(), 'end' => $dates->max()]);
            }
        }
        $from = ($rows->isEmpty() ? today() : $rows->min('start'))->copy()->startOfWeek();
        $from = $from->min(today()->startOfWeek()->subWeek());
        $to = ($rows->isEmpty() ? today() : $rows->max('end'))->copy()->endOfWeek()->max(today()->addWeeks(4)->endOfWeek());
        if ($from->diffInDays($to) > 400) {
            $to = $from->copy()->addDays(400);
        }
        $days = max(1, $from->diffInDays($to) + 1);

        $rows = $rows->sortBy(fn ($r) => [$r['task']->type === 'epic' ? 0 : 1, $r['start']->timestamp])->map(function ($r) use ($from, $days, $map) {
            $t = $r['task'];
            $left = max(0, $from->diffInDays($r['start'], false));
            $width = max(1, min($days - $left, $r['start']->diffInDays($r['end']) + 1));

            return ['task' => $t, 'color' => $map->columns[$t->column_id]->color ?? '#64748b', 'overdue' => $t->isOverdue(), 'start' => $r['start'], 'end' => $r['end'],
                'left' => round($left / $days * 100, 3), 'width' => round($width / $days * 100, 3), 'progress' => $t->type === 'epic' ? $map->epic($t)['percent'] : $map->progress($t)];
        })->values();

        $weeks = [];
        for ($d = $from->copy(); $d->lte($to); $d->addWeek()) {
            $weeks[] = ['label' => $d->translatedFormat('d M'), 'left' => round($from->diffInDays($d) / $days * 100, 3)];
        }

        return view('board.timeline', ['project' => $project, 'rows' => $rows, 'weeks' => $weeks, 'todayLeft' => round(max(0, $from->diffInDays(today(), false)) / $days * 100, 3), 'inRange' => today()->between($from, $to)]);
    }

    public function calendar(Request $request, Project $project)
    {
        $this->boot($project);
        try {
            $month = Carbon::createFromFormat('Y-m', (string) $request->query('bulan', now()->format('Y-m')))->startOfMonth();
        } catch (\Throwable) {
            $month = now()->startOfMonth();
        }
        $start = $month->copy()->startOfWeek();
        $end = $month->copy()->endOfMonth()->endOfWeek();
        $tasks = $project->tasks()->whereNotNull('due_date')->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])->with('assignee:id,name', 'column:id,category')->get()->groupBy(fn ($t) => $t->due_date->toDateString());

        return view('board.calendar', ['project' => $project, 'month' => $month, 'start' => $start, 'end' => $end, 'tasks' => $tasks]);
    }

    public function standup(Project $project)
    {
        [$users] = $this->boot($project);
        $me = $this->user();
        $today = DailyUpdate::where('project_id', $project->id)->where('update_date', today()->toDateString())->with('user:id,name')->get()->keyBy('user_id');
        $history = DailyUpdate::where('project_id', $project->id)->where('update_date', '<', today()->toDateString())->where('update_date', '>=', today()->subDays(7)->toDateString())->with('user:id,name')->orderByDesc('update_date')->get()->groupBy(fn ($u) => $u->update_date->toDateString());
        $members = $project->members->filter(fn ($m) => in_array($m->role, ['owner', 'lead', 'dev', 'qa'], true));
        $prefill = $today->get($me->id) ?? DailyUpdate::where('project_id', $project->id)->where('user_id', $me->id)->orderByDesc('update_date')->first();
        $doneYesterday = Task::where('project_id', $project->id)->where('assignee_id', $me->id)->where('completed_at', '>=', today()->subDay()->startOfDay())->pluck('title');

        return view('board.standup', ['project' => $project, 'today' => $today, 'history' => $history, 'members' => $members, 'mine' => $today->get($me->id), 'prefill' => $prefill, 'doneYesterday' => $doneYesterday, 'canEdit' => Access::canEdit($me, $project)]);
    }

    public function saveStandup(Request $request, Project $project)
    {
        $this->authEdit($project);
        $d = $request->validate(['yesterday' => ['nullable', 'string', 'max:3000'], 'today' => ['nullable', 'string', 'max:3000'], 'blockers' => ['nullable', 'string', 'max:3000']]);
        if (! array_filter($d)) {
            return $this->fail($request, 'Isi minimal satu bagian update.');
        }
        DailyUpdate::updateOrCreate(['project_id' => $project->id, 'user_id' => $this->user()->id, 'update_date' => today()->toDateString()], $d);
        if (! empty(trim((string) ($d['blockers'] ?? '')))) {
            $leads = User::whereIn('id', $project->members()->whereIn('role', ['owner', 'lead'])->pluck('user_id'))->get();
            app(\App\Services\NotificationService::class)->send($leads, 'blocker', $this->user()->name.' melaporkan hambatan di '.$project->name, $d['blockers'], route('projects.standup', $project), $this->user());
        }

        return $this->done($request, 'Update harian tersimpan.');
    }
}
