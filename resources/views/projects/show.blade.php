@extends('layouts.app')
@section('title', $project->name.' — Ikhtisar')
@section('back-url', route('projects.index'))
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('projects.index') }}">Proyek</a></li><li class="breadcrumb-item active">{{ $project->key }} · Ikhtisar</li>@endsection

@section('content')
@include('partials.project-head', ['project' => $project, 'summary' => $sum])
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('projects.board', $project) }}" class="btn btn-primary btn-primary-rounded btn-sm"><i class="bi bi-kanban me-1"></i>Buka papan</a>
    <div class="ms-auto d-flex gap-2">
        @include('partials.download', ['xlsx' => route('reports.download', ['proyek', 'xlsx', 'project' => $project->id]), 'pdf' => route('reports.download', ['proyek', 'pdf', 'project' => $project->id])])
    </div>
</div>

<div class="row g-3 mb-3">
    @foreach ([
        ['Progres', num($sum['percent'], 0).'%', 'bi-graph-up-arrow', 'primary', null],
        ['Tugas selesai', $sum['done_count'].'/'.$sum['count'], 'bi-check2-circle', 'success', null],
        ['Terlambat', $late->count(), 'bi-alarm', $late->count() ? 'danger' : 'secondary', route('projects.list', [$project, 'overdue' => 1])],
        ['Blocked', $blocked->count(), 'bi-slash-circle', $blocked->count() ? 'danger' : 'secondary', route('projects.list', [$project, 'blocked' => 1])],
        ['Cycle time rata-rata', $cycle === null ? '-' : num($cycle).' hari', 'bi-stopwatch', 'info', null],
        ['Lead time rata-rata', $lead === null ? '-' : num($lead).' hari', 'bi-hourglass-split', 'warning', null],
    ] as [$label, $value, $icon, $tone, $href])
        @php($tag = $href ? 'a' : 'div')
        <div class="col-6 col-md-4 col-xl-2"><{{ $tag }} @if ($href) href="{{ $href }}" @endif class="erp-card d-block text-reset h-100"><div class="erp-card-body py-3">
            <div class="d-flex align-items-center gap-2 mb-1"><span class="kpi-icon bg-{{ $tone }}-subtle text-{{ $tone }}" style="width:34px;height:34px;font-size:1rem"><i class="bi {{ $icon }}"></i></span><span class="kpi-label">{{ $label }}</span></div>
            <div class="kpi-value" style="font-size:1.45rem">{{ $value }}</div></div></{{ $tag }}></div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="erp-card h-100"><div class="erp-card-body">
        <div class="fw-bold mb-2">Status per kolom</div>
        <div class="chart-box" style="height:250px"><canvas data-chart="{{ json_encode(['type' => 'bar', 'labels' => $byColumn->pluck('name'), 'datasets' => [['label' => 'Tugas', 'data' => $byColumn->pluck('count'), 'backgroundColor' => $byColumn->pluck('color')]], 'legend' => false, 'integer' => true]) }}"></canvas></div>
    </div></div></div>
    <div class="col-lg-6"><div class="erp-card h-100"><div class="erp-card-body">
        <div class="fw-bold mb-2">Beban kerja (belum selesai)</div>
        @if ($workload->isEmpty())<div class="text-muted small py-4 text-center">Tidak ada tugas berjalan.</div>
        @else<div class="chart-box" style="height:250px"><canvas data-chart="{{ json_encode(['type' => 'bar', 'horizontal' => true, 'labels' => $workload->pluck('name'), 'datasets' => [['label' => 'Tugas', 'data' => $workload->pluck('count'), 'backgroundColor' => '#2563eb']], 'legend' => false, 'integer' => true]) }}"></canvas></div>@endif
    </div></div></div>
</div>

<div class="row g-3 mb-3">
    @if ($burndown)
    <div class="col-lg-6"><div class="erp-card h-100"><div class="erp-card-body">
        <div class="d-flex justify-content-between mb-2"><b>Burndown · {{ $active->name }}</b><a href="{{ route('sprints.show', $active) }}" class="small">Laporan sprint</a></div>
        <div class="chart-box" style="height:260px"><canvas data-chart="{{ json_encode(['type' => 'line', 'labels' => $burndown['labels'], 'datasets' => [['label' => 'Ideal', 'data' => $burndown['ideal'], 'borderColor' => '#94a3b8', 'borderDash' => [6, 4], 'pointRadius' => 0], ['label' => 'Aktual ('.$burndown['unit'].')', 'data' => $burndown['actual'], 'borderColor' => '#2563eb', 'backgroundColor' => '#2563eb22', 'fill' => true, 'tension' => .2]]]) }}"></canvas></div>
    </div></div></div>
    @endif
    <div class="col-lg-{{ $burndown ? 6 : 12 }}"><div class="erp-card h-100"><div class="erp-card-body">
        <div class="fw-bold mb-2">Tren tugas selesai (30 hari)</div>
        @if (count($trend['labels']) < 2)<div class="text-muted small py-4 text-center">Grafik terisi otomatis seiring berjalannya hari (snapshot harian).</div>
        @else<div class="chart-box" style="height:260px"><canvas data-chart="{{ json_encode(['type' => 'line', 'labels' => $trend['labels'], 'datasets' => [['label' => 'Total tugas', 'data' => $trend['total'], 'borderColor' => '#94a3b8', 'tension' => .2], ['label' => 'Selesai', 'data' => $trend['done'], 'borderColor' => '#16a34a', 'backgroundColor' => '#16a34a22', 'fill' => true, 'tension' => .2]], 'integer' => true]) }}"></canvas></div>@endif
    </div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7"><div class="erp-card h-100"><div class="erp-card-body">
        <div class="fw-bold mb-1">Cumulative flow</div><div class="small text-muted mb-2">Lebar pita = jumlah tugas di tiap kolom dari waktu ke waktu. Pita yang melebar menandakan antrean menumpuk.</div>
        @if (count($cfd['labels']) < 2)<div class="text-muted small py-4 text-center">Butuh minimal dua hari data.</div>
        @else<div class="chart-box" style="height:260px"><canvas data-chart="{{ json_encode(['type' => 'line', 'stacked' => true, 'labels' => $cfd['labels'], 'datasets' => collect($cfd['series'])->reverse()->values()->map(fn ($s) => ['label' => $s['name'], 'data' => $s['data'], 'borderColor' => $s['color'], 'backgroundColor' => $s['color'].'66', 'fill' => true, 'pointRadius' => 0, 'tension' => .15])->all(), 'integer' => true]) }}"></canvas></div>@endif
    </div></div></div>
    <div class="col-lg-5"><div class="erp-card h-100"><div class="erp-card-body">
        <div class="fw-bold mb-1">Rata-rata waktu di tiap kolom</div><div class="small text-muted mb-2">60 hari terakhir (hari). Kolom tertinggi = bottleneck.</div>
        @if ($dwell->isEmpty())<div class="text-muted small py-4 text-center">Belum ada perpindahan tugas.</div>
        @else<div class="chart-box" style="height:260px"><canvas data-chart="{{ json_encode(['type' => 'bar', 'horizontal' => true, 'labels' => $dwell->pluck('name'), 'datasets' => [['label' => 'Hari', 'data' => $dwell->pluck('days'), 'backgroundColor' => '#ea580c']], 'legend' => false]) }}"></canvas></div>@endif
    </div></div></div>
</div>

@if ($velocity && count($velocity['labels']))
<div class="erp-card mb-3"><div class="erp-card-body">
    <div class="d-flex justify-content-between mb-2"><b>Velocity sprint</b><span class="small text-muted">rata-rata selesai {{ num($velocity['average']) }} per sprint</span></div>
    <div class="chart-box" style="height:230px"><canvas data-chart="{{ json_encode(['type' => 'bar', 'labels' => $velocity['labels'], 'datasets' => [['label' => 'Komitmen', 'data' => $velocity['committed'], 'backgroundColor' => '#94a3b8'], ['label' => 'Selesai', 'data' => $velocity['completed'], 'backgroundColor' => '#16a34a']]]) }}"></canvas></div>
</div></div>
@endif

<div class="row g-3">
    <div class="col-lg-4"><div class="erp-card h-100"><div class="erp-card-body">
        <div class="fw-bold mb-2 text-danger"><i class="bi bi-alarm me-1"></i>Terlambat ({{ $late->count() }})</div>
        @forelse ($late->take(6) as $t)<a href="{{ route('tasks.show', $t->id) }}" data-task-link="{{ route('tasks.show', $t->id) }}" class="d-block text-reset small py-1 border-bottom"><b>{{ $project->key }}-{{ $t->number }}</b> {{ \Illuminate\Support\Str::limit($t->title, 40) }}<div class="text-danger">{{ (int) $t->due_date->diffInDays(today()) }} hari · {{ $users[$t->assignee_id]->name ?? 'belum ditugaskan' }}</div></a>@empty<div class="small text-muted">Tidak ada. 👍</div>@endforelse
        <div class="fw-bold mt-3 mb-2 text-warning"><i class="bi bi-hourglass-split me-1"></i>Mandek ≥ {{ config('devflow.stale_days') }} hari ({{ $stale->count() }})</div>
        @forelse ($stale->take(5) as $t)<a href="{{ route('tasks.show', $t->id) }}" data-task-link="{{ route('tasks.show', $t->id) }}" class="d-block text-reset small py-1 border-bottom"><b>{{ $project->key }}-{{ $t->number }}</b> {{ \Illuminate\Support\Str::limit($t->title, 40) }}<div class="text-muted">{{ $t->daysInColumn() }} hari di {{ $map->columns[$t->column_id]->name }}</div></a>@empty<div class="small text-muted">Tidak ada.</div>@endforelse
    </div></div></div>
    <div class="col-lg-4"><div class="erp-card h-100"><div class="erp-card-body">
        <div class="fw-bold mb-2"><i class="bi bi-lightning-charge-fill me-1" style="color:#7c3aed"></i>Epic</div>
        @forelse ($epics as $e)<a href="{{ route('tasks.show', $e['epic']->id) }}" data-task-link="{{ route('tasks.show', $e['epic']->id) }}" class="d-block text-reset mb-2"><div class="d-flex justify-content-between small"><span class="text-truncate me-2">{{ $e['epic']->title }}</span><b>{{ num($e['sum']['percent'], 0) }}%</b></div><div class="progress progress-modern" style="height:5px"><div class="progress-bar" style="width:{{ $e['sum']['percent'] }}%;background:#7c3aed"></div></div></a>@empty<div class="small text-muted">Belum ada epic.</div>@endforelse
        <div class="fw-bold mt-3 mb-2"><i class="bi bi-chat-square-text me-1"></i>Standup hari ini ({{ $standups->count() }})</div>
        @forelse ($standups as $u)<div class="small py-1 border-bottom"><b>{{ $u->user->name }}</b>@if ($u->blockers) <span class="text-danger">· hambatan: {{ \Illuminate\Support\Str::limit($u->blockers, 60) }}</span>@endif</div>@empty<div class="small text-muted">Belum ada yang mengisi. <a href="{{ route('projects.standup', $project) }}">Isi sekarang</a></div>@endforelse
    </div></div></div>
    <div class="col-lg-4"><div class="erp-card h-100"><div class="erp-card-body">
        <div class="fw-bold mb-2"><i class="bi bi-clock-history me-1"></i>Aktivitas terbaru</div>
        @forelse ($activities as $a)<div class="small py-1 border-bottom"><b>{{ $a->user?->name ?? 'Sistem' }}</b> {{ \App\Services\ActivityService::label($a->action) }}@if ($a->task) <a href="{{ route('tasks.show', $a->task->id) }}" data-task-link="{{ route('tasks.show', $a->task->id) }}">{{ $project->key }}-{{ $a->task->number }}</a>@endif @if ($a->detail)<span class="text-muted">— {{ \Illuminate\Support\Str::limit($a->detail, 70) }}</span>@endif <span class="text-muted">· {{ rel($a->created_at) }}</span></div>@empty<div class="small text-muted">Belum ada aktivitas.</div>@endforelse
    </div></div></div>
</div>
@endsection
