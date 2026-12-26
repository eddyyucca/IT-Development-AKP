<?php

namespace App\Http\Controllers;

use App\Models\DailyUpdate;
use App\Models\Notification;
use App\Models\Task;
use App\Services\ProgressService;
use App\Support\Access;

/** Beranda: "Pekerjaan saya" untuk semua orang, ditambah ringkasan lintas proyek. */
class HomeController extends Controller
{
    public function index(ProgressService $progress)
    {
        $me = $this->user();
        $projects = Access::visible($me)->where('status', '!=', 'archived')->with('owner')->orderBy('name')->get();
        $ids = $projects->pluck('id');

        $mine = Task::whereIn('project_id', $ids)->where('assignee_id', $me->id)->whereNull('parent_id')->where('type', '!=', 'epic')
            ->whereHas('column', fn ($q) => $q->where('category', '!=', 'done'))
            ->with('project:id,key,name,color', 'column:id,name,color,category', 'labels')->orderByRaw('due_date is null')->orderBy('due_date')->get();
        $groups = [
            'Terlambat' => $mine->filter(fn ($t) => $t->due_date && $t->due_date->isBefore(today())),
            'Hari ini' => $mine->filter(fn ($t) => $t->due_date && $t->due_date->isToday()),
            'Minggu ini' => $mine->filter(fn ($t) => $t->due_date && $t->due_date->isAfter(today()) && $t->due_date->lte(today()->endOfWeek())),
            'Nanti' => $mine->filter(fn ($t) => $t->due_date && $t->due_date->gt(today()->endOfWeek())),
            'Tanpa tanggal' => $mine->filter(fn ($t) => ! $t->due_date),
        ];
        $blocked = $mine->where('blocked', true);

        // Ringkasan tiap proyek (progres dihitung dari tugas, tanpa input manual).
        $cards = $projects->map(function ($p) use ($progress) {
            $map = $progress->forProject($p);
            $s = $map->project();
            $late = $map->workItems()->filter(fn ($t) => $t->due_date && ! $map->isDone($t) && $t->due_date->isBefore(today()))->count();

            return ['project' => $p, 'sum' => $s, 'late' => $late];
        });

        // Tugas selesai per minggu (8 minggu) dan distribusi prioritas, lintas proyek yang boleh dilihat.
        $weeks = collect(range(7, 0))->map(fn ($i) => today()->startOfWeek()->subWeeks($i));
        $completed = Task::whereIn('project_id', $ids)->whereNull('parent_id')->where('type', '!=', 'epic')->where('completed_at', '>=', $weeks->first())->pluck('completed_at');
        $throughput = $weeks->map(fn ($w) => $completed->filter(fn ($d) => $d->gte($w) && $d->lt($w->copy()->addWeek()))->count())->all();
        $priority = Task::whereIn('project_id', $ids)->whereNull('parent_id')->where('type', '!=', 'epic')->whereHas('column', fn ($q) => $q->where('category', '!=', 'done'))
            ->selectRaw('priority, count(*) c')->groupBy('priority')->pluck('c', 'priority');

        $standupMissing = $this->standupMissing($projects, $me->id);

        return view('home', [
            'groups' => $groups, 'mineCount' => $mine->count(), 'blocked' => $blocked, 'cards' => $cards,
            'weekLabels' => $weeks->map(fn ($w) => $w->translatedFormat('d M'))->all(), 'throughput' => $throughput,
            'priority' => $priority, 'unread' => Notification::where('user_id', $me->id)->whereNull('read_at')->count(), 'standupMissing' => $standupMissing,
        ]);
    }

    private function standupMissing($projects, int $userId)
    {
        $mine = \App\Models\ProjectMember::where('user_id', $userId)->whereIn('role', ['owner', 'lead', 'dev', 'qa'])->pluck('project_id');
        $done = DailyUpdate::where('user_id', $userId)->where('update_date', today()->toDateString())->pluck('project_id');

        return $projects->filter(fn ($p) => $mine->contains($p->id) && ! $done->contains($p->id))->values();
    }
}
