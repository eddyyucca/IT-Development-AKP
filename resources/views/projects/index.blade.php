@extends('layouts.app')
@section('title', 'Proyek')
@section('back-url', route('dashboard.index'))
@section('breadcrumb')<li class="breadcrumb-item active">Proyek</li>@endsection

@section('content')
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
    <ul class="nav nav-pills gap-1">
        @foreach (['active' => 'Aktif', 'on_hold' => 'Ditahan', 'completed' => 'Selesai', 'archived' => 'Arsip', 'all' => 'Semua'] as $k => $l)
            <li class="nav-item"><a class="nav-link py-1 px-3 {{ $status === $k ? 'active' : '' }}" href="{{ route('projects.index', array_filter(['status' => $k, 'q' => $q])) }}">{{ $l }}</a></li>
        @endforeach
    </ul>
    <form method="GET" class="ms-auto d-flex gap-2"><input type="hidden" name="status" value="{{ $status }}"><input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Cari proyek…" data-focus-slash>
        <button class="btn btn-light btn-sm"><i class="bi bi-search"></i></button></form>
    @if (\App\Support\Access::canCreateProject(me()))<a href="{{ route('projects.create') }}" class="btn btn-primary btn-primary-rounded btn-sm"><i class="bi bi-plus-lg me-1"></i>Proyek baru</a>@endif
</div>

<div class="row g-3">
    @forelse ($projects as $row)
        @php($p = $row['project']) @php($s = $row['sum'])
        <div class="col-md-6 col-xl-4">
            <a href="{{ route('projects.board', $p) }}" class="erp-card d-block text-reset h-100 proj-card" style="border-top:4px solid {{ $p->color }}">
                <div class="erp-card-body">
                    <div class="d-flex align-items-center gap-2 mb-2"><span class="proj-chip sm" style="background:{{ $p->color }}">{{ $p->key }}</span><div class="fw-bold text-truncate">{{ $p->name }}</div></div>
                    <div class="small text-muted mb-3" style="min-height:2.4em">{{ \Illuminate\Support\Str::limit($p->description ?: 'Belum ada deskripsi.', 90) }}</div>
                    <div class="d-flex justify-content-between small mb-1"><span>{{ $s['done_count'] }}/{{ $s['count'] }} tugas selesai</span><b>{{ num($s['percent'], 0) }}%</b></div>
                    <div class="progress progress-modern" style="height:7px"><div class="progress-bar" style="width:{{ $s['percent'] }}%;background:{{ $p->color }}"></div></div>
                    <div class="d-flex justify-content-between small text-muted mt-3"><span><i class="bi bi-person me-1"></i>{{ $p->owner?->name ?? '-' }}</span><span>{{ $p->methodLabel() }}@if ($p->due_date) · {{ tgl($p->due_date) }}@endif</span></div>
                </div>
            </a>
        </div>
    @empty
        <div class="col-12"><div class="erp-card"><div class="erp-card-body text-center py-5 text-muted">
            <i class="bi bi-kanban fs-1 d-block mb-2"></i>
            @if ($q || $status !== 'active')Tidak ada proyek yang cocok.@else Belum ada proyek.@endif
            @if (\App\Support\Access::canCreateProject(me()))<div class="mt-3"><a href="{{ route('projects.create') }}" class="btn btn-primary btn-primary-rounded">Buat proyek pertama</a></div>@else<div class="small mt-1">Minta Manajer menambahkan Anda ke sebuah proyek.</div>@endif
        </div></div></div>
    @endforelse
</div>
@endsection
