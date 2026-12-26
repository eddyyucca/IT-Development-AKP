<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\DailyUpdate;
use App\Models\Notification;
use App\Models\Task;
use App\Models\User;
use App\Services\ProgressService;
use App\Support\Access;

/** Beranda: "Pekerjaan saya" untuk semua orang, ditambah dashboard lintas proyek (KPI + chart) yang hanya memuat proyek yang boleh dilihat. */
class HomeController extends Controller
{
    public function index(ProgressService $progress)
    {
        $me = $this->user();
        $projects = Access::visible($me)->where('status', '!=', 'archived')->with('owner')->orderBy('name')->get();
        $ids = $projects->pluck('id');

        // Satu kali muat semua tugas kerja (bukan epic/subtask) yang terlihat; semua angka dashboard dihitung dari sini.
        $work = Task::whereIn('project_id', $ids)->whereNull('parent_id')->where('type', '!=', 'epic')
            ->get(['id', 'project_id', 'column_id', 'assignee_id', 'priority', 'type', 'due_date', 'blocked', 'created_at', 'completed_at']);
        $cats = \App\Models\WorkflowColumn::whereIn('project_id', $ids)->pluck('category', 'id');
        $isDone = fn ($t) => ($cats[$t->column_id] ?? null) === 'done';
        $open = $work->reject($isDone)->values();

        $mine = Task::whereIn('id', $open->where('assignee_id', $me->id)->pluck('id'))
            ->with('project:id,key,name,color', 'column:id,name,color,category', 'labels')->orderByRaw('due_date is null')->orderBy('due_date')->get();
        $groups = [
            'Terlambat' => $mine->filter(fn ($t) => $t->due_date && $t->due_date->isBefore(today())),
            'Hari ini' => $mine->filter(fn ($t) => $t->due_date && $t->due_date->isToday()),
            'Minggu ini' => $mine->filter(fn ($t) => $t->due_date && $t->due_date->isAfter(today()) && $t->due_date->lte(today()->endOfWeek())),
            'Nanti' => $mine->filter(fn ($t) => $t->due_date && $t->due_date->gt(today()->endOfWeek())),
            'Tanpa tanggal' => $mine->filter(fn ($t) => ! $t->due_date),
        ];

        // Ringkasan tiap proyek (progres dihitung dari tugas, tanpa input manual).
        $cards = $projects->map(function ($p) use ($progress) {
            $map = $progress->forProject($p);
            $s = $map->project();
            $late = $map->workItems()->filter(fn ($t) => $t->due_date && ! $map->isDone($t) && $t->due_date->isBefore(today()))->count();

            return ['project' => $p, 'sum' => $s, 'late' => $late];
        });

        // KPI
        $overdue = $open->filter(fn ($t) => $t->due_date && $t->due_date->isBefore(today()));
        $kpi = [
            'projects' => $projects->count(),
            'open' => $open->count(),
            'overdue' => $overdue->count(),
            'blocked' => $open->where('blocked', true)->count(),
            'due_soon' => $open->filter(fn ($t) => $t->due_date && $t->due_date->between(today(), today()->addDays(7)))->count(),
            'done_week' => $work->filter(fn ($t) => $t->completed_at && $t->completed_at->gte(today()->subDays(6)))->count(),
            'avg' => $cards->isEmpty() ? 0 : round($cards->avg(fn ($c) => $c['sum']['percent'])),
        ];

        // Chart 1: dibuat vs selesai per minggu (8 minggu).
        $weeks = collect(range(7, 0))->map(fn ($i) => today()->startOfWeek()->subWeeks($i));
        $inWeek = fn ($col, $w) => $work->filter(fn ($t) => $t->{$col} && $t->{$col}->gte($w) && $t->{$col}->lt($w->copy()->addWeek()))->count();
        $created = $weeks->map(fn ($w) => $inWeek('created_at', $w))->all();
        $throughput = $weeks->map(fn ($w) => $inWeek('completed_at', $w))->all();

        // Chart 2-4: prioritas, status alur, tipe.
        $priority = $open->countBy('priority');
        $status = $work->countBy(fn ($t) => $cats[$t->column_id] ?? 'todo');
        $types = $open->countBy('type');

        // Chart 5: beban kerja (tugas terbuka per anggota, 8 teratas) dan chart 6: jatuh tempo 14 hari ke depan.
        $load = $open->whereNotNull('assignee_id')->countBy('assignee_id')->sortDesc()->take(8);
        $names = User::whereIn('id', $load->keys())->pluck('name', 'id');
        $unassigned = $open->whereNull('assignee_id')->count();
        $dueDays = collect(range(0, 13))->map(fn ($i) => today()->addDays($i));
        $dueData = $dueDays->map(fn ($d) => $open->filter(fn ($t) => $t->due_date && $t->due_date->isSameDay($d))->count())->all();

        // Delegasi: yang masuk ke saya dan yang saya limpahkan (masih berjalan).
        $delegatedToMe = $mine->filter(fn ($t) => $t->delegated_by_id && $t->delegated_at && $t->delegated_at->gte(now()->subDays(14)))->load('delegator:id,name');
        $delegatedByMe = Task::whereIn('project_id', $ids)->where('delegated_by_id', $me->id)->where('assignee_id', '!=', $me->id)
            ->whereHas('column', fn ($q) => $q->where('category', '!=', 'done'))->with('project:id,key,color', 'assignee:id,name', 'column:id,name,color')->orderByDesc('delegated_at')->limit(8)->get();

        $activity = ActivityLog::whereIn('project_id', $ids)->with('user:id,name', 'task:id,number,title,project_id', 'project:id,key,color')->orderByDesc('id')->limit(12)->get();

        return view('home', [
            'groups' => $groups, 'mineCount' => $mine->count(), 'cards' => $cards, 'kpi' => $kpi,
            'weekLabels' => $weeks->map(fn ($w) => $w->translatedFormat('d M'))->all(), 'throughput' => $throughput, 'created' => $created,
            'priority' => $priority, 'status' => $status, 'types' => $types,
            'loadLabels' => $load->keys()->map(fn ($id) => $names[$id] ?? '-')->all(), 'loadData' => $load->values()->all(), 'unassigned' => $unassigned,
            'dueLabels' => $dueDays->map(fn ($d) => $d->translatedFormat('d M'))->all(), 'dueData' => $dueData,
            'delegatedToMe' => $delegatedToMe, 'delegatedByMe' => $delegatedByMe, 'activity' => $activity,
            'unread' => Notification::where('user_id', $me->id)->whereNull('read_at')->count(), 'standupMissing' => $this->standupMissing($projects, $me->id),
        ]);
    }

    private function standupMissing($projects, int $userId)
    {
        $mine = \App\Models\ProjectMember::where('user_id', $userId)->whereIn('role', ['owner', 'lead', 'dev', 'qa'])->pluck('project_id');
        $done = DailyUpdate::where('user_id', $userId)->where('update_date', today()->toDateString())->pluck('project_id');

        return $projects->filter(fn ($p) => $mine->contains($p->id) && ! $done->contains($p->id))->values();
    }
}
