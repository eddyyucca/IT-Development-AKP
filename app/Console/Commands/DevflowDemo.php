<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProgressSnapshot;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkflowColumn;
use App\Services\ActivityService;
use App\Services\ProgressService;
use App\Services\SnapshotService;
use App\Services\TaskService;
use App\Services\WorkflowService;
use Illuminate\Console\Command;

/** Mengisi data contoh agar fitur bisa dicoba: php artisan devflow:demo. Hanya untuk lingkungan lokal/uji. */
class DevflowDemo extends Command
{
    protected $signature = 'devflow:demo {--force : jalankan juga di production}';

    protected $description = 'Isi data contoh (proyek, tugas, sprint, riwayat progres)';

    public function handle(TaskService $tasks, WorkflowService $flow, SnapshotService $snapshots): int
    {
        if (app()->isProduction() && ! $this->option('force')) {
            $this->error('Dibatalkan: data contoh tidak boleh dibuat di production.');

            return self::FAILURE;
        }
        if (Project::where('key', 'PORT')->exists()) {
            $this->warn('Proyek PORT sudah ada; melengkapi proyek contoh lainnya.');
            \App\Support\DemoData::run($this);

            return self::SUCCESS;
        }
        $mk = fn (string $id, string $name, string $role) => User::updateOrCreate(['portal_id' => $id], ['name' => $name, 'email' => strtolower(explode(' ', $name)[0]).'@example.test', 'role' => $role]);
        $admin = $mk('local-admin', 'Admin', 'admin');
        [$andi, $budi, $citra, $dewi, $eko] = [$mk('local-andi', 'Andi Manajer', 'manager'), $mk('local-budi', 'Budi Santoso', 'member'), $mk('local-citra', 'Citra Lestari', 'member'), $mk('local-dewi', 'Dewi Anggraini', 'member'), $mk('local-eko', 'Eko Prasetyo', 'member')];

        $tpl = config('devflow.templates.scrum');
        $p = Project::create(['key' => 'PORT', 'name' => 'Portal Pelanggan', 'description' => 'Portal self-service untuk pelanggan: login, tagihan, dan tiket bantuan.', 'method' => 'scrum', 'progress_basis' => 'points', 'color' => '#2563eb', 'owner_id' => $andi->id, 'start_date' => today()->subDays(21), 'due_date' => today()->addDays(45)]);
        foreach ([[$andi, 'owner'], [$admin, 'lead'], [$budi, 'dev'], [$citra, 'dev'], [$dewi, 'qa'], [$eko, 'dev']] as [$u, $r]) {
            ProjectMember::create(['project_id' => $p->id, 'user_id' => $u->id, 'role' => $r]);
        }
        foreach ($tpl[3] as $i => [$name, $cat, $pct, $color, $wip]) {
            WorkflowColumn::create(['project_id' => $p->id, 'name' => $name, 'position' => $i, 'category' => $cat, 'progress' => $pct, 'color' => $color, 'wip_limit' => $wip]);
        }
        foreach ([['Frontend', '#2563eb'], ['Backend', '#7c3aed'], ['Urgent fix', '#dc2626']] as [$n, $c]) {
            $p->labels()->create(['name' => $n, 'color' => $c]);
        }
        $col = fn (string $n) => $p->columns()->where('name', $n)->first();
        $p->automations()->create(['name' => 'Subtask beres → Testing', 'trigger' => 'subtasks_done', 'action' => 'move_to', 'action_value' => (string) $col('Testing')->id]);
        $p->automations()->create(['name' => 'Terlambat → prioritas tinggi + beri tahu Lead', 'trigger' => 'overdue', 'action' => 'set_priority', 'action_value' => 'high']);
        $col('Done')->update(['require_checklist' => true]);

        $sprint1 = $p->sprints()->create(['name' => 'Sprint 1', 'goal' => 'Login dan tagihan dasar', 'status' => 'active', 'start_date' => today()->subDays(8), 'end_date' => today()->addDays(5), 'started_at' => now()->subDays(8)]);
        $sprint2 = $p->sprints()->create(['name' => 'Sprint 2', 'goal' => 'Tiket bantuan', 'status' => 'planned', 'start_date' => today()->addDays(6), 'end_date' => today()->addDays(19)]);

        $make = function (string $title, array $d = []) use ($tasks, $p, $admin) {
            return $tasks->create($p, $tasks->validate($p, ['title' => $title] + $d, false), $admin);
        };
        $epicAuth = $make('Autentikasi & akun', ['type' => 'epic', 'due_date' => today()->addDays(10)->toDateString()]);
        $epicBill = $make('Tagihan & pembayaran', ['type' => 'epic', 'due_date' => today()->addDays(30)->toDateString()]);
        $epicHelp = $make('Tiket bantuan', ['type' => 'epic', 'due_date' => today()->addDays(44)->toDateString()]);

        $rows = [
            ['Halaman login & lupa sandi', $budi, 'story', 'high', 5, 'Done', $sprint1, $epicAuth, -6],
            ['Registrasi akun pelanggan', $citra, 'story', 'high', 8, 'Done', $sprint1, $epicAuth, -3],
            ['Verifikasi email', $budi, 'task', 'medium', 3, 'Testing', $sprint1, $epicAuth, 1],
            ['Daftar tagihan (tabel + filter)', $citra, 'story', 'high', 8, 'In Progress', $sprint1, $epicBill, 2],
            ['Unduh tagihan PDF', $eko, 'task', 'medium', 5, 'In Progress', $sprint1, $epicBill, -1],
            ['Integrasi gateway pembayaran', $budi, 'story', 'urgent', 13, 'In Progress', $sprint1, $epicBill, 4],
            ['Bug: sesi habis saat upload', $eko, 'bug', 'urgent', 2, 'Ready', $sprint1, $epicAuth, 0],
            ['Desain ulang halaman beranda', $citra, 'task', 'low', 3, 'Ready', $sprint1, null, 3],
            ['Notifikasi email tagihan jatuh tempo', null, 'story', 'medium', 5, 'Ready', $sprint1, $epicBill, 5],
            ['Form buat tiket bantuan', null, 'story', 'medium', 8, 'Backlog', $sprint2, $epicHelp, 12],
            ['Balasan & riwayat tiket', null, 'story', 'medium', 8, 'Backlog', $sprint2, $epicHelp, 16],
            ['Lampiran pada tiket', null, 'task', 'low', 3, 'Backlog', null, $epicHelp, null],
            ['Dashboard ringkasan akun', null, 'story', 'low', 5, 'Backlog', null, null, null],
            ['Bug: PDF tagihan terpotong di Safari', $dewi, 'bug', 'high', 2, 'Backlog', null, $epicBill, -2],
        ];
        $created = [];
        foreach ($rows as [$title, $who, $type, $pri, $pts, $colName, $sp, $epic, $due]) {
            $t = $make($title, array_filter(['type' => $type, 'priority' => $pri, 'story_points' => $pts, 'assignee_id' => $who?->id, 'sprint_id' => $sp?->id, 'epic_id' => $epic?->id, 'due_date' => $due !== null ? today()->addDays($due)->toDateString() : null, 'start_date' => $due !== null ? today()->addDays($due - 5)->toDateString() : null], fn ($v) => $v !== null));
            $created[$title] = [$t, $colName];
        }
        foreach ($created as [$t, $colName]) {
            $t->checklist()->createMany([['body' => 'Implementasi', 'done' => in_array($colName, ['Done', 'Testing']), 'position' => 1], ['body' => 'Uji', 'done' => $colName === 'Done', 'position' => 2]]);
            if ($colName !== 'Backlog') {
                try {
                    $flow->move($t->fresh(['column', 'project']), $col($colName), null);
                } catch (\Throwable $e) {
                    $this->warn($t->title.': '.$e->getMessage());
                }
            }
        }
        $t = Task::where('title', 'Integrasi gateway pembayaran')->first();
        $t->update(['blocked' => true, 'blocked_reason' => 'Menunggu kredensial sandbox dari vendor']);
        foreach ([['Rancang skema API', 'Detail endpoint'], ['Bangun klien HTTP', 'Retry & timeout'], ['Uji sandbox', '']] as [$st]) {
            $tasks->create($p, $tasks->validate($p, ['title' => $st, 'parent_id' => $t->id], false), $budi);
        }
        $t->comments()->create(['user_id' => $andi->id, 'body' => '@budi bagaimana status kredensial sandbox?']);
        $t->timeLogs()->create(['user_id' => $budi->id, 'work_date' => today()->subDay()->toDateString(), 'minutes' => 210, 'note' => 'Riset dokumentasi gateway']);
        $p->tasks()->where('title', 'Daftar tagihan (tabel + filter)')->first()->timeLogs()->create(['user_id' => $citra->id, 'work_date' => today()->toDateString(), 'minutes' => 120]);
        \App\Models\DailyUpdate::create(['project_id' => $p->id, 'user_id' => $budi->id, 'update_date' => today()->toDateString(), 'yesterday' => 'Riset gateway pembayaran', 'today' => 'Lanjut klien HTTP', 'blockers' => 'Menunggu kredensial sandbox']);
        ActivityService::log($p->id, null, $andi->id, 'project', 'Proyek contoh dibuat');

        // Riwayat snapshot 14 hari ke belakang (sintetis, untuk grafik) lalu hari ini yang nyata.
        $map = app(ProgressService::class)->forProject($p);
        $now = $map->project();
        for ($i = 14; $i >= 1; $i--) {
            $f = 1 - $i / 16;
            $done = (int) round($now['done_count'] * $f);
            $perCol = $map->columns->mapWithKeys(fn ($c) => [$c->id => (int) round($map->workItems()->where('column_id', $c->id)->count() * ($c->category === 'done' ? $f : 1))])->all();
            ProgressSnapshot::create(['project_id' => $p->id, 'snap_date' => today()->subDays($i)->toDateString(), 'total_points' => $now['total'], 'done_points' => round($now['done'] * $f, 1), 'total_tasks' => max($now['count'] - (int) ($i / 5), 0), 'done_tasks' => $done,
                'sprint_remaining' => $i <= 8 ? round(max(0, 44 - (8 - $i) * 3.2), 1) : null, 'sprint_id' => $i <= 8 ? $sprint1->id : null, 'per_column' => $perCol]);
        }
        $snapshots->take($p);
        \App\Support\DemoData::run($this);
        $this->info('Data contoh siap: 6 proyek (PORT, MOB, BUG, REL, OPS, ARC) lengkap dengan sprint, bug, waktu, komentar, dan riwayat. Masuk lewat /dev-login?role=admin');

        return self::SUCCESS;
    }
}
