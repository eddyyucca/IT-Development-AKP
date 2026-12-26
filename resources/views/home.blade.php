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
        <div class="erp-card mb-3"><div class="erp-card-body"><div class="fw-bold mb-2">Tugas selesai per minggu</div>
            <div class="chart-box" style="height:190px"><canvas data-chart="{{ json_encode(['type' => 'bar', 'labels' => $weekLabels, 'datasets' => [['label' => 'Selesai', 'data' => $throughput, 'backgroundColor' => '#16a34a']], 'legend' => false, 'integer' => true]) }}"></canvas></div></div></div>
        <div class="erp-card"><div class="erp-card-body"><div class="fw-bold mb-2">Tugas terbuka menurut prioritas</div>
            @if (array_sum($priority->all()) === 0)<div class="text-muted small text-center py-4">Belum ada data.</div>
            @else<div class="chart-box" style="height:190px"><canvas data-chart="{{ json_encode(['type' => 'doughnut', 'labels' => collect(config('devflow.priorities'))->map(fn ($m, $k) => $m[0])->values(), 'datasets' => [['data' => collect(config('devflow.priorities'))->map(fn ($m, $k) => (int) ($priority[$k] ?? 0))->values(), 'backgroundColor' => collect(config('devflow.priorities'))->map(fn ($m) => $m[1])->values()]]]) }}"></canvas></div>@endif</div></div>
    </div>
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
@endsection
