<?php

namespace App\Reports;

use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\TimeLog;
use App\Models\User;
use App\Services\ProgressService;
use App\Services\SprintService;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Menyusun isi tiap laporan dari data yang sama dengan halaman di layar. Hanya proyek yang boleh dilihat pengguna yang ikut dihitung. */
class ReportBuilder
{
    public const REPORTS = [
        'portofolio' => ['Ringkasan Portofolio', 'Semua proyek: progres, tugas, keterlambatan, dan sprint berjalan.', false],
        'proyek' => ['Ringkasan Proyek', 'Progres, status per kolom, beban per anggota, dan epic satu proyek.', true],
        'sprint' => ['Laporan Sprint', 'Rencana vs selesai, daftar tugas, dan burndown sebuah sprint.', true],
        'produktivitas' => ['Produktivitas Tim', 'Tugas selesai, poin, jam kerja, dan waktu penyelesaian per anggota.', false],
        'terlambat' => ['Tugas Terlambat & Blocked', 'Tugas melewati due date atau sedang terblokir.', false],
        'timesheet' => ['Log Waktu (Timesheet)', 'Catatan jam kerja per anggota dan tugas pada periode.', false],
        'bug' => ['Laporan Bug', 'Jumlah, usia, dan waktu penyelesaian bug.', false],
    ];

    private int $cap = 20000;

    public function __construct(private ProgressService $progress, private SprintService $sprints) {}

    public function capRows(int $n): self
    {
        $this->cap = $n;

        return $this;
    }

    public function make(string $name, Request $request, User $user): Report
    {
        abort_unless(isset(self::REPORTS[$name]), 404);
        [$from, $to] = $this->period($request);

        return match ($name) {
            'portofolio' => $this->portfolio($user),
            'proyek' => $this->projectReport($this->project($request, $user, true)),
            'sprint' => $this->sprint($request, $user),
            'produktivitas' => $this->productivity($request, $user, $from, $to),
            'terlambat' => $this->late($request, $user),
            'timesheet' => $this->timesheet($request, $user, $from, $to),
            'bug' => $this->bugs($request, $user, $from, $to),
        };
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function period(Request $request): array
    {
        $from = $this->date($request->query('from')) ?? today()->subDays(29);
        $to = $this->date($request->query('to')) ?? today();

        return $from->gt($to) ? [$to->copy()->startOfDay(), $from->copy()->endOfDay()] : [$from->startOfDay(), $to->copy()->endOfDay()];
    }

    private function date(mixed $v): ?Carbon
    {
        try {
            return is_string($v) && $v !== '' ? Carbon::createFromFormat('Y-m-d', $v)->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Proyek yang dipilih lewat ?project=ID (wajib bila $required), selalu dibatasi hak akses. */
    private function project(Request $r, User $u, bool $required = false): ?Project
    {
        $id = (int) $r->query('project');
        if (! $id) {
            abort_if($required, 422, 'Pilih proyek untuk laporan ini.');

            return null;
        }

        return Access::visible($u)->findOrFail($id);
    }

    /** @return int[] */
    private function scope(Request $r, User $u): array
    {
        $p = $this->project($r, $u);

        return $p ? [$p->id] : Access::visible($u)->pluck('id')->all();
    }

    private function suffix(Request $r, User $u): string
    {
        $p = $this->project($r, $u);

        return $p ? $p->name : 'Semua proyek';
    }

    private function cap(Report $r, int $total): void
    {
        if ($total > $this->cap) {
            $r->note('Laporan menampilkan '.number_format($this->cap, 0, ',', '.').' data terbaru dari total '.number_format($total, 0, ',', '.').'. Persempit dengan filter proyek/periode, atau unduh Excel untuk data lebih lengkap.');
        }
    }

    // ---- Laporan ---------------------------------------------------------------------------------------------

    private function portfolio(User $u): Report
    {
        $projects = Access::visible($u)->where('status', '!=', 'archived')->with('owner')->orderBy('name')->get();
        $rows = [];
        $tot = ['tasks' => 0, 'done' => 0, 'late' => 0, 'blocked' => 0];
        foreach ($projects as $p) {
            $map = $this->progress->forProject($p);
            $s = $map->project();
            $items = $map->workItems();
            $late = $items->filter(fn (Task $t) => $t->due_date && ! $map->isDone($t) && $t->due_date->isBefore(today()))->count();
            $blocked = $items->where('blocked', true)->reject(fn ($t) => $map->isDone($t))->count();
            $sprint = $p->activeSprint();
            $rows[] = [$p->key, $p->name, $p->owner?->name ?? '-', $p->methodLabel(), $p->statusLabel(), Report::pct($s['percent']), Report::int($s['count']), Report::int($s['done_count']), Report::int($late), Report::int($blocked), $sprint?->name ?? '-', Report::date($p->due_date)];
            $tot['tasks'] += $s['count'];
            $tot['done'] += $s['done_count'];
            $tot['late'] += $late;
            $tot['blocked'] += $blocked;
        }
        $r = new Report('Ringkasan Portofolio Proyek', 'Per '.tgl(now()), ['Jumlah proyek' => $projects->count()], 'landscape', 'portofolio');
        $r->kpis([['Proyek', Report::int($projects->count())], ['Total tugas', Report::int($tot['tasks'])], ['Selesai', Report::int($tot['done'])], ['Terlambat', Report::int($tot['late'])], ['Blocked', Report::int($tot['blocked'])]]);
        $r->table('Daftar proyek', ['Kode', 'Proyek', 'Owner', 'Metode', 'Status', 'Progres', 'Tugas', 'Selesai', 'Terlambat', 'Blocked', 'Sprint aktif', 'Target selesai'], $rows, ['align' => ['l', 'l', 'l', 'l', 'l', 'r', 'r', 'r', 'r', 'r', 'l', 'l']]);

        return $r;
    }

    private function projectReport(Project $p): Report
    {
        $map = $this->progress->forProject($p);
        $s = $map->project();
        $items = $map->workItems();
        $late = $items->filter(fn (Task $t) => $t->due_date && ! $map->isDone($t) && $t->due_date->isBefore(today()))->count();
        $unit = config('devflow.units.'.$s['basis']);
        $r = new Report('Ringkasan Proyek: '.$p->name, $p->description ?: '', ['Kode' => $p->key, 'Owner' => $p->owner?->name ?? '-', 'Metode' => $p->methodLabel(), 'Status' => $p->statusLabel(),
            'Target selesai' => Report::date($p->due_date), 'Dasar progres' => config('devflow.bases.'.$p->progress_basis).($s['basis'] !== $p->progress_basis ? ' (dihitung per tugas karena belum ada estimasi)' : '')], 'portrait', 'proyek-'.$p->key);
        $r->kpis([['Progres', Report::pct($s['percent'])], ['Tugas', Report::int($s['count'])], ['Selesai', Report::int($s['done_count'])], ['Terlambat', Report::int($late)], ['Sisa ('.$unit.')', Report::dec($s['remaining'])]]);

        $byCol = $items->groupBy('column_id');
        $r->table('Status per kolom', ['Kolom', 'Kategori', 'Tugas', 'Bobot ('.$unit.')'], $map->columns->map(fn ($c) => [$c->name, config('devflow.categories.'.$c->category), Report::int($byCol->get($c->id, collect())->count()), Report::dec($byCol->get($c->id, collect())->sum(fn ($t) => $map->weightOf($t, $s['basis'])))])->values()->all());

        $byUser = $items->groupBy('assignee_id');
        $users = User::whereIn('id', $items->pluck('assignee_id')->filter()->unique())->get()->keyBy('id');
        $rows = [];
        foreach ($byUser as $uid => $tasks) {
            $sum = $map->summarize($tasks);
            $rows[] = [$uid ? ($users[$uid]->name ?? '?') : '(Belum ditugaskan)', Report::int($sum['count']), Report::int($sum['done_count']), Report::int($tasks->filter(fn ($t) => $t->due_date && ! $map->isDone($t) && $t->due_date->isBefore(today()))->count()), Report::pct($sum['percent'])];
        }
        $r->table('Beban kerja per anggota', ['Anggota', 'Tugas', 'Selesai', 'Terlambat', 'Progres'], $rows);

        $epics = $map->tasks->where('type', 'epic');
        $r->table('Epic', ['Epic', 'Tugas', 'Selesai', 'Progres'], $epics->map(function ($e) use ($map) {
            $sum = $map->epic($e);

            return [$e->title, Report::int($sum['count']), Report::int($sum['done_count']), Report::pct($sum['percent'])];
        })->values()->all());

        $r->signatures(['Project Lead', 'Manajer', 'Mengetahui']);

        return $r;
    }

    private function sprint(Request $req, User $u): Report
    {
        $sprint = Sprint::with('project')->findOrFail((int) $req->query('sprint'));
        abort_unless(Access::canView($u, $sprint->project), 404);
        $p = $sprint->project;
        $map = $this->progress->forProject($p);
        $sum = $map->sprint($sprint->id);
        $unit = config('devflow.units.'.$sum['basis']);
        $items = $map->workItems($map->tasks->where('sprint_id', $sprint->id));
        $users = User::whereIn('id', $items->pluck('assignee_id')->filter())->get()->keyBy('id');
        $b = $this->sprints->burndown($sprint);

        $r = new Report('Laporan Sprint: '.$sprint->name, 'Proyek '.$p->name, ['Status' => $sprint->statusLabel(), 'Periode' => tgl($sprint->start_date).' – '.tgl($sprint->end_date), 'Tujuan' => $sprint->goal ?: '-'], 'portrait', 'sprint-'.$p->key.'-'.$sprint->id);
        $r->kpis([['Komitmen ('.$unit.')', Report::dec($sprint->committed_points ?? $sum['total'])], ['Selesai ('.$unit.')', Report::dec($sprint->status === 'closed' ? $sprint->completed_points : $sum['done'])], ['Progres', Report::pct($sum['percent'])], ['Tugas', Report::int($sum['count'])], ['Tugas selesai', Report::int($sum['done_count'])]]);
        $r->table('Daftar tugas sprint', ['Kode', 'Judul', 'Tipe', 'Assignee', 'Status', 'Poin', 'Progres'], $items->map(fn (Task $t) => [$p->key.'-'.$t->number, $t->title, $t->typeMeta()[0], $users->get($t->assignee_id)?->name ?? '-', $map->columns[$t->column_id]->name ?? '-', Report::dec($t->story_points), Report::pct($map->progress($t))])->values()->all(), ['align' => ['l', 'l', 'l', 'l', 'l', 'r', 'r']]);
        $r->table('Burndown (sisa pekerjaan per hari)', ['Tanggal', 'Ideal ('.$b['unit'].')', 'Aktual ('.$b['unit'].')'], collect($b['labels'])->map(fn ($l, $i) => [$l, Report::dec($b['ideal'][$i]), $b['actual'][$i] === null ? '-' : Report::dec($b['actual'][$i])])->all());
        foreach (['good' => 'Yang berjalan baik', 'improve' => 'Perlu diperbaiki', 'action' => 'Aksi lanjutan'] as $k => $title) {
            $rows = $sprint->retros()->where('kind', $k)->with('user')->get();
            if ($rows->isNotEmpty()) {
                $r->table('Retrospektif: '.$title, ['Catatan', 'Oleh'], $rows->map(fn ($x) => [$x->body, $x->user?->name ?? '-'])->all());
            }
        }

        return $r;
    }

    private function productivity(Request $req, User $u, Carbon $from, Carbon $to): Report
    {
        $ids = $this->scope($req, $u);
        $done = Task::whereIn('project_id', $ids)->whereNull('parent_id')->where('type', '!=', 'epic')->whereBetween('completed_at', [$from, $to])->get();
        $assigned = Task::whereIn('project_id', $ids)->whereNull('parent_id')->where('type', '!=', 'epic')->whereHas('column', fn ($q) => $q->where('category', '!=', 'done'))->get()->groupBy('assignee_id');
        $minutes = TimeLog::whereIn('task_id', Task::whereIn('project_id', $ids)->select('id'))->whereBetween('work_date', [$from->toDateString(), $to->toDateString()])->selectRaw('user_id, sum(minutes) as m')->groupBy('user_id')->pluck('m', 'user_id');
        $uids = $done->pluck('assignee_id')->merge($assigned->keys())->merge($minutes->keys())->filter()->unique();
        $users = User::whereIn('id', $uids)->orderBy('name')->get();
        $rows = [];
        foreach ($users as $x) {
            $mine = $done->where('assignee_id', $x->id);
            $cycle = $mine->filter(fn ($t) => $t->started_at && $t->completed_at)->avg(fn ($t) => $t->started_at->diffInHours($t->completed_at) / 24);
            $rows[] = [$x->name, Report::int($mine->count()), Report::dec($mine->sum('story_points')), Report::int($assigned->get($x->id, collect())->count()), Report::dec(($minutes[$x->id] ?? 0) / 60), $cycle === null ? '-' : Report::dec($cycle)];
        }
        $r = new Report('Produktivitas Tim', $this->suffix($req, $u), ['Periode' => $from->format('d/m/Y').' – '.$to->format('d/m/Y')], 'portrait', 'produktivitas');
        $r->kpis([['Tugas selesai', Report::int($done->count())], ['Total poin', Report::dec($done->sum('story_points'))], ['Total jam', Report::dec($minutes->sum() / 60)], ['Anggota aktif', Report::int($users->count())]]);
        $r->table('Per anggota', ['Anggota', 'Selesai', 'Poin selesai', 'Sedang dikerjakan', 'Jam tercatat', 'Rata-rata hari penyelesaian'], $rows);
        $r->note('"Rata-rata hari penyelesaian" = jarak dari tugas mulai dikerjakan sampai selesai (cycle time). "Sedang dikerjakan" = tugas yang belum selesai pada saat laporan dibuat.');

        return $r;
    }

    private function late(Request $req, User $u): Report
    {
        $ids = $this->scope($req, $u);
        $q = Task::whereIn('project_id', $ids)->whereHas('column', fn ($c) => $c->where('category', '!=', 'done'))
            ->where(fn ($w) => $w->where('blocked', true)->orWhere(fn ($x) => $x->whereNotNull('due_date')->where('due_date', '<', today()->toDateString())));
        $total = (clone $q)->count();
        $tasks = $q->with('project:id,key,name', 'assignee:id,name', 'column:id,name')->orderBy('due_date')->limit($this->cap)->get();
        $r = new Report('Tugas Terlambat & Blocked', $this->suffix($req, $u), ['Per tanggal' => tgl(now())], 'landscape', 'terlambat');
        $r->kpis([['Terlambat', Report::int($tasks->filter(fn ($t) => $t->due_date && $t->due_date->isBefore(today()))->count())], ['Blocked', Report::int($tasks->where('blocked', true)->count())], ['Total', Report::int($total)]]);
        $r->table('Daftar', ['Kode', 'Judul', 'Proyek', 'Assignee', 'Kolom', 'Prioritas', 'Due date', 'Terlambat (hari)', 'Blocked', 'Alasan blocked'],
            $tasks->map(fn (Task $t) => [$t->project->key.'-'.$t->number, $t->title, $t->project->name, $t->assignee?->name ?? '-', $t->column->name, $t->priorityMeta()[0], Report::date($t->due_date),
                $t->due_date && $t->due_date->isBefore(today()) ? Report::int((int) $t->due_date->diffInDays(today())) : '-', $t->blocked ? 'Ya' : '-', $t->blocked_reason ?: '-'])->all(), ['align' => ['l', 'l', 'l', 'l', 'l', 'l', 'l', 'r', 'c', 'l']]);
        $this->cap($r, $total);

        return $r;
    }

    private function timesheet(Request $req, User $u, Carbon $from, Carbon $to): Report
    {
        $ids = $this->scope($req, $u);
        $q = TimeLog::whereIn('task_id', Task::whereIn('project_id', $ids)->select('id'))->whereBetween('work_date', [$from->toDateString(), $to->toDateString()]);
        $total = (clone $q)->count();
        $sum = (int) (clone $q)->sum('minutes');
        $logs = $q->with(['user:id,name', 'task:id,project_id,number,title', 'task.project:id,key'])->orderByDesc('work_date')->orderByDesc('id')->limit($this->cap)->get();
        $r = new Report('Log Waktu (Timesheet)', $this->suffix($req, $u), ['Periode' => $from->format('d/m/Y').' – '.$to->format('d/m/Y')], 'portrait', 'timesheet');
        $r->kpis([['Total jam', Report::dec($sum / 60)], ['Entri', Report::int($total)], ['Anggota', Report::int($logs->pluck('user_id')->unique()->count())]]);
        $per = $logs->groupBy('user_id')->map(fn ($g) => [$g->first()->user?->name ?? '-', Report::dec($g->sum('minutes') / 60)])->values()->all();
        $r->table('Total per anggota', ['Anggota', 'Jam'], $per);
        $r->table('Rincian', ['Tanggal', 'Anggota', 'Tugas', 'Judul', 'Jam', 'Catatan'], $logs->map(fn ($l) => [Report::date($l->work_date), $l->user?->name ?? '-', $l->task->project->key.'-'.$l->task->number, $l->task->title, Report::dec($l->minutes / 60), $l->note ?: '-'])->all(), ['align' => ['l', 'l', 'l', 'l', 'r', 'l']]);
        $this->cap($r, $total);

        return $r;
    }

    private function bugs(Request $req, User $u, Carbon $from, Carbon $to): Report
    {
        $ids = $this->scope($req, $u);
        $bugs = Task::whereIn('project_id', $ids)->where('type', 'bug')->whereBetween('created_at', [$from, $to])->with('project:id,key', 'assignee:id,name', 'column:id,name,category')->orderByDesc('id')->limit($this->cap)->get();
        $open = $bugs->filter(fn ($t) => $t->column->category !== 'done');
        $closed = $bugs->filter(fn ($t) => $t->completed_at);
        $r = new Report('Laporan Bug', $this->suffix($req, $u), ['Periode dibuat' => $from->format('d/m/Y').' – '.$to->format('d/m/Y')], 'landscape', 'bug');
        $r->kpis([['Total bug', Report::int($bugs->count())], ['Masih terbuka', Report::int($open->count())], ['Terselesaikan', Report::int($closed->count())], ['Rata-rata hari selesai', $closed->isEmpty() ? '-' : Report::dec($closed->avg(fn ($t) => $t->created_at->diffInHours($t->completed_at) / 24))]]);
        $r->table('Menurut prioritas', ['Prioritas', 'Terbuka', 'Selesai'], collect(config('devflow.priorities'))->map(fn ($m, $k) => [$m[0], Report::int($open->where('priority', $k)->count()), Report::int($closed->where('priority', $k)->count())])->values()->all());
        $r->table('Daftar bug', ['Kode', 'Judul', 'Prioritas', 'Assignee', 'Kolom', 'Dibuat', 'Selesai', 'Usia/Durasi (hari)'], $bugs->map(fn ($t) => [$t->project->key.'-'.$t->number, $t->title, $t->priorityMeta()[0], $t->assignee?->name ?? '-', $t->column->name, Report::date($t->created_at), $t->completed_at ? Report::date($t->completed_at) : '-', Report::int((int) $t->created_at->diffInDays($t->completed_at ?? now()))])->all(), ['align' => ['l', 'l', 'l', 'l', 'l', 'l', 'l', 'r']]);

        return $r;
    }
}
