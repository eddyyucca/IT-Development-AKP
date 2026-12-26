@extends('layouts.app')
@section('title', 'Beranda')
@section('breadcrumb')@endsection

@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div><div class="fs-4 fw-bold">Halo, {{ \Illuminate\Support\Str::before(me()->name, ' ') }} 👋</div>
        <div class="text-muted">{{ $mineCount ? "Anda punya {$mineCount} tugas yang sedang berjalan." : 'Tidak ada tugas yang menunggu Anda.' }}@if ($unread) <a href="{{ route('notifications.index') }}">{{ $unread }} notifikasi baru</a>@endif</div></div>
    <div class="ms-auto d-flex gap-2">
        @if (\App\Support\Access::canCreateProject(me()))<a href="{{ route('projects.create') }}" class="btn btn-primary btn-primary-rounded btn-sm"><i class="bi bi-plus-lg me-1"></i>Proyek baru</a>@endif
        <a href="{{ route('reports.index') }}" class="btn btn-light btn-sm"><i class="bi bi-file-earmark-bar-graph me-1"></i>Laporan</a>
    </div>
</div>

@if ($standupMissing->isNotEmpty())
    <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center"><i class="bi bi-chat-square-text"></i><span>Update harian belum diisi:</span>
        @foreach ($standupMissing as $p)<a class="btn btn-sm btn-light" href="{{ route('projects.standup', $p) }}">{{ $p->name }}</a>@endforeach</div>
@endif

@php
    $chart = fn (array $c) => json_encode($c);
    $priLabels = collect(config('devflow.priorities')); $typeCfg = collect(config('devflow.types'));
    $tiles = [
        ['Proyek aktif', $kpi['projects'], 'bi-kanban', 'primary', route('projects.index')],
        ['Tugas terbuka', $kpi['open'], 'bi-list-task', 'info', null],
        ['Terlambat', $kpi['overdue'], 'bi-alarm', $kpi['overdue'] ? 'danger' : 'secondary', null],
        ['Blocked', $kpi['blocked'], 'bi-slash-circle', $kpi['blocked'] ? 'danger' : 'secondary', null],
        ['Jatuh tempo 7 hari', $kpi['due_soon'], 'bi-calendar-event', 'warning', null],
        ['Selesai 7 hari', $kpi['done_week'], 'bi-check2-circle', 'success', null],
    ];
@endphp
<div class="row g-3 mb-3">
    @foreach ($tiles as [$label, $value, $icon, $tone, $href])
        @php($tag = $href ? 'a' : 'div')
        <div class="col-6 col-md-4 col-xl-2"><{{ $tag }} @if ($href) href="{{ $href }}" @endif class="erp-card d-block text-reset h-100"><div class="erp-card-body py-3">
            <div class="d-flex align-items-center gap-2 mb-1"><span class="kpi-icon bg-{{ $tone }}-subtle text-{{ $tone }}" style="width:34px;height:34px;font-size:1rem"><i class="bi {{ $icon }}"></i></span><span class="kpi-label">{{ $label }}</span></div>
            <div class="kpi-value" style="font-size:1.6rem">{{ $value }}</div></div></{{ $tag }}></div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="erp-card h-100"><div class="erp-card-body">
            <div class="fw-bold mb-2"><i class="bi bi-person-check me-1"></i>Pekerjaan saya</div>
            @if ($mineCount === 0)<div class="text-center text-muted py-4"><i class="bi bi-emoji-smile fs-1 d-block mb-1"></i>Semua beres. Ambil tugas dari papan proyek.</div>@endif
            @foreach ($groups as $label => $tasks)
                @continue($tasks->isEmpty())
                <div class="small fw-semibold mt-3 mb-1 {{ $label === 'Terlambat' ? 'text-danger' : 'text-muted' }}">{{ $label }} · {{ $tasks->count() }}</div>
                @foreach ($tasks->take(8) as $t)
                    <a href="{{ route('tasks.show', $t->id) }}" data-task-link="{{ route('tasks.show', $t->id) }}" class="mine-row">
                        <span class="proj-chip sm" style="background:{{ $t->project->color }}">{{ $t->project->key }}</span>
                        <span class="flex-grow-1 text-truncate">{{ $t->title }}@if ($t->blocked) <i class="bi bi-slash-circle-fill text-danger"></i>@endif</span>
                        <span class="badge" style="background:{{ $t->column->color }}22;color:{{ $t->column->color }}">{{ $t->column->name }}</span>
                        <span class="small {{ $label === 'Terlambat' ? 'text-danger fw-semibold' : 'text-muted' }} text-nowrap">{{ $t->due_date ? $t->due_date->translatedFormat('d M') : '' }}</span>
                    </a>
                @endforeach
                @if ($tasks->count() > 8)<div class="small text-muted ps-2">+{{ $tasks->count() - 8 }} lagi</div>@endif
            @endforeach
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="erp-card mb-3"><div class="erp-card-body">
            <div class="fw-bold mb-1"><i class="bi bi-arrow-left-right me-1"></i>Delegasi</div>
            <div class="small text-muted mb-2">Tugas yang dilimpahkan kepada Anda (14 hari terakhir) dan yang Anda limpahkan ke orang lain.</div>
            @forelse ($delegatedToMe as $t)
                <a href="{{ route('tasks.show', $t->id) }}" data-task-link="{{ route('tasks.show', $t->id) }}" class="mine-row">
                    <span class="badge badge-soft-primary">Masuk</span><span class="proj-chip sm" style="background:{{ $t->project->color }}">{{ $t->project->key }}</span>
                    <span class="flex-grow-1 text-truncate">{{ $t->title }}</span><span class="small text-muted text-nowrap">dari {{ $t->delegator?->name ?? '-' }}</span></a>
            @empty @endforelse
            @foreach ($delegatedByMe as $t)
                <a href="{{ route('tasks.show', $t->id) }}" data-task-link="{{ route('tasks.show', $t->id) }}" class="mine-row">
                    <span class="badge badge-soft-secondary">Keluar</span><span class="proj-chip sm" style="background:{{ $t->project->color }}">{{ $t->project->key }}</span>
                    <span class="flex-grow-1 text-truncate">{{ $t->title }}</span><span class="small text-muted text-nowrap">ke {{ $t->assignee?->name }}</span></a>
            @endforeach
            @if ($delegatedToMe->isEmpty() && $delegatedByMe->isEmpty())<div class="text-muted small text-center py-3">Belum ada delegasi. Buka tugas → menu ⋯ → <b>Delegasikan</b>.</div>@endif
        </div></div>
        <div class="erp-card"><div class="erp-card-body"><div class="fw-bold mb-2">Dibuat vs selesai per minggu</div>
            <div class="chart-box" style="height:190px"><canvas data-chart="{{ $chart(['type' => 'line', 'integer' => true, 'labels' => $weekLabels, 'datasets' => [
                ['label' => 'Dibuat', 'data' => $created, 'borderColor' => '#2563eb', 'backgroundColor' => '#2563eb22', 'tension' => .3, 'fill' => true],
                ['label' => 'Selesai', 'data' => $throughput, 'borderColor' => '#16a34a', 'backgroundColor' => '#16a34a22', 'tension' => .3, 'fill' => true]]]) }}"></canvas></div></div></div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6 col-xl-3"><div class="erp-card h-100"><div class="erp-card-body"><div class="fw-bold mb-2">Status pekerjaan</div>
        @if ($status->sum() === 0)<div class="text-muted small text-center py-4">Belum ada data.</div>@else
        <div class="chart-box" style="height:200px"><canvas data-chart="{{ $chart(['type' => 'doughnut', 'labels' => collect(config('devflow.categories'))->values(), 'datasets' => [['data' => collect(array_keys(config('devflow.categories')))->map(fn ($k) => $status[$k] ?? 0)->values(), 'backgroundColor' => ['#94a3b8', '#2563eb', '#16a34a']]]]) }}"></canvas></div>@endif</div></div></div>
    <div class="col-md-6 col-xl-3"><div class="erp-card h-100"><div class="erp-card-body"><div class="fw-bold mb-2">Terbuka menurut prioritas</div>
        @if ($priority->sum() === 0)<div class="text-muted small text-center py-4">Belum ada data.</div>@else
        <div class="chart-box" style="height:200px"><canvas data-chart="{{ $chart(['type' => 'doughnut', 'labels' => $priLabels->map(fn ($m) => $m[0])->values(), 'datasets' => [['data' => $priLabels->keys()->map(fn ($k) => $priority[$k] ?? 0)->values(), 'backgroundColor' => $priLabels->map(fn ($m) => $m[1])->values()]]]) }}"></canvas></div>@endif</div></div></div>
    <div class="col-md-6 col-xl-3"><div class="erp-card h-100"><div class="erp-card-body"><div class="fw-bold mb-2">Terbuka menurut tipe</div>
        @if ($types->sum() === 0)<div class="text-muted small text-center py-4">Belum ada data.</div>@else
        @php($tk = $typeCfg->except(['epic', 'subtask']))
        <div class="chart-box" style="height:200px"><canvas data-chart="{{ $chart(['type' => 'doughnut', 'labels' => $tk->map(fn ($m) => $m[0])->values(), 'datasets' => [['data' => $tk->keys()->map(fn ($k) => $types[$k] ?? 0)->values(), 'backgroundColor' => $tk->map(fn ($m) => $m[2])->values()]]]) }}"></canvas></div>@endif</div></div></div>
    <div class="col-md-6 col-xl-3"><div class="erp-card h-100"><div class="erp-card-body"><div class="fw-bold mb-2">Jatuh tempo 14 hari ke depan</div>
        @if (array_sum($dueData) === 0)<div class="text-muted small text-center py-4">Tidak ada tugas yang jatuh tempo.</div>@else
        <div class="chart-box" style="height:200px"><canvas data-chart="{{ $chart(['type' => 'bar', 'integer' => true, 'legend' => false, 'labels' => $dueLabels, 'datasets' => [['label' => 'Tugas', 'data' => $dueData, 'backgroundColor' => '#ea580c', 'borderRadius' => 4]]]) }}"></canvas></div>@endif</div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="erp-card h-100"><div class="erp-card-body"><div class="fw-bold mb-2">Progres per proyek (%)</div>
        @if ($cards->isEmpty())<div class="text-muted small text-center py-4">Belum ada proyek.</div>@else
        <div class="chart-box" style="height:{{ max(160, $cards->count() * 34 + 40) }}px"><canvas data-chart="{{ $chart(['type' => 'bar', 'horizontal' => true, 'max' => 100, 'legend' => false, 'labels' => $cards->map(fn ($c) => $c['project']->key)->values(), 'datasets' => [['label' => 'Progres %', 'data' => $cards->map(fn ($c) => round($c['sum']['percent']))->values(), 'backgroundColor' => $cards->map(fn ($c) => $c['project']->color)->values(), 'borderRadius' => 4]]]) }}"></canvas></div>@endif</div></div></div>
    <div class="col-lg-6"><div class="erp-card h-100"><div class="erp-card-body"><div class="fw-bold mb-2">Beban kerja per anggota <span class="small text-muted fw-normal">(tugas terbuka{{ $unassigned ? ' · '.$unassigned.' belum ditugaskan' : '' }})</span></div>
        @if (count($loadData) === 0)<div class="text-muted small text-center py-4">Belum ada tugas yang ditugaskan.</div>@else
        <div class="chart-box" style="height:{{ max(160, count($loadData) * 34 + 40) }}px"><canvas data-chart="{{ $chart(['type' => 'bar', 'horizontal' => true, 'integer' => true, 'legend' => false, 'labels' => $loadLabels, 'datasets' => [['label' => 'Tugas terbuka', 'data' => $loadData, 'backgroundColor' => '#7c3aed', 'borderRadius' => 4]]]) }}"></canvas></div>@endif</div></div></div>
</div>

<div class="d-flex align-items-center mb-2"><div class="fw-bold">Proyek</div><a href="{{ route('projects.index') }}" class="ms-auto small">Lihat semua</a></div>
<div class="row g-3">
    @forelse ($cards as $c)
        @php($p = $c['project']) @php($s = $c['sum'])
        <div class="col-md-6 col-xl-4"><a href="{{ route('projects.board', $p) }}" class="erp-card d-block text-reset proj-card" style="border-top:4px solid {{ $p->color }}"><div class="erp-card-body">
            <div class="d-flex align-items-center gap-2 mb-2"><span class="proj-chip sm" style="background:{{ $p->color }}">{{ $p->key }}</span><div class="fw-semibold text-truncate">{{ $p->name }}</div>@if ($c['late'])<span class="badge badge-soft-danger ms-auto">{{ $c['late'] }} terlambat</span>@endif</div>
            <div class="d-flex justify-content-between small mb-1"><span class="text-muted">{{ $s['done_count'] }}/{{ $s['count'] }} tugas</span><b>{{ num($s['percent'], 0) }}%</b></div>
            <div class="progress progress-modern" style="height:6px"><div class="progress-bar" style="width:{{ $s['percent'] }}%;background:{{ $p->color }}"></div></div></div></a></div>
    @empty
        <div class="col-12"><div class="erp-card"><div class="erp-card-body text-center py-5 text-muted"><i class="bi bi-kanban fs-1 d-block mb-2"></i>Belum ada proyek yang bisa Anda lihat.</div></div></div>
    @endforelse
</div>

<div class="erp-card mt-3"><div class="erp-card-body"><div class="fw-bold mb-2"><i class="bi bi-activity me-1"></i>Aktivitas terbaru</div>
    @forelse ($activity as $a)
        <div class="d-flex align-items-start gap-2 py-1 small border-bottom">
            <span class="proj-chip sm" style="background:{{ $a->project?->color }}">{{ $a->project?->key }}</span>
            <div class="flex-grow-1"><b>{{ $a->user?->name ?? 'Sistem' }}</b> {{ \App\Services\ActivityService::label($a->action) }}
                @if ($a->task)<a href="{{ route('tasks.show', $a->task->id) }}" data-task-link="{{ route('tasks.show', $a->task->id) }}">{{ $a->project?->key }}-{{ $a->task->number }} {{ \Illuminate\Support\Str::limit($a->task->title, 50) }}</a>@endif
                @if ($a->detail)<span class="text-muted">· {{ \Illuminate\Support\Str::limit($a->detail, 70) }}</span>@endif</div>
            <span class="text-muted text-nowrap">{{ rel($a->created_at) }}</span></div>
    @empty<div class="text-muted small text-center py-3">Belum ada aktivitas.</div>@endforelse
</div></div>
@endsection
