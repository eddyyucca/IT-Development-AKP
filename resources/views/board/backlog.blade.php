@extends('layouts.app')
@section('title', $project->name.' — Backlog & Sprint')
@section('back-url', route('projects.show', $project))
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('projects.index') }}">Proyek</a></li><li class="breadcrumb-item active">{{ $project->key }} · Backlog</li>@endsection

@section('content')
@include('partials.project-head', ['project' => $project])
@if (! $project->usesSprints())
    <div class="alert alert-info">Proyek ini memakai metode <b>Kanban</b> (tanpa sprint). @if ($canManage)<a href="{{ route('projects.settings', $project) }}">Ubah metode ke Scrum atau Hybrid</a> di Pengaturan untuk memakai sprint.@endif</div>
@endif
<div class="d-flex flex-wrap gap-2 mb-3">
    @if ($canEdit)<button class="btn btn-primary btn-primary-rounded btn-sm" data-new-task><i class="bi bi-plus-lg me-1"></i>Tugas baru</button>@endif
    @if ($canManage && $project->usesSprints())<button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#sprintModal"><i class="bi bi-plus-circle me-1"></i>Sprint baru</button>@endif
</div>

<div class="row g-3">
    <div class="col-lg-9">
        <div id="backlogLists" data-assign-url="{{ route('sprints.assign', $project) }}" data-can-edit="{{ $canEdit ? 1 : 0 }}">
        @foreach ($sprints as $row)
            @php($s = $row['sprint']) @php($sum = $row['sum'])
            <div class="erp-card mb-3"><div class="erp-card-body">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="fw-bold">{{ $s->name }}</span><span class="badge badge-soft-{{ $s->statusColor() }}">{{ $s->statusLabel() }}</span>
                    <span class="small text-muted">{{ $s->start_date ? tgl($s->start_date) : '?' }} – {{ $s->end_date ? tgl($s->end_date) : '?' }}</span>
                    <span class="small text-muted ms-2">{{ $sum['count'] }} tugas · {{ num($sum['total']) }} {{ config('devflow.units.'.$sum['basis']) }} · <b>{{ num($sum['percent']) }}%</b></span>
                    <div class="ms-auto d-flex gap-2">
                        <a href="{{ route('sprints.show', $s) }}" class="btn btn-light btn-sm">Laporan</a>
                        @if ($canManage && $s->status === 'planned')
                            <button class="btn btn-primary btn-sm btn-primary-rounded" data-bs-toggle="modal" data-bs-target="#startSprint{{ $s->id }}">Mulai sprint</button>
                            <form method="POST" action="{{ route('sprints.destroy', $s) }}" data-ajax data-confirm="Hapus sprint {{ $s->name }}? Tugasnya kembali ke backlog.">@csrf @method('DELETE')<button class="btn btn-light btn-sm text-danger"><i class="bi bi-trash"></i></button></form>
                        @elseif ($canManage && $s->status === 'active')
                            <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#closeSprint{{ $s->id }}">Tutup sprint</button>
                        @endif
                    </div>
                </div>
                @if ($s->goal)<div class="small text-muted mb-2"><i class="bi bi-bullseye me-1"></i>{{ $s->goal }}</div>@endif
                <div class="progress progress-modern mb-2" style="height:6px"><div class="progress-bar" style="width:{{ $sum['percent'] }}%"></div></div>
                <div class="blist" data-sprint="{{ $s->id }}">
                    @foreach ($row['tasks'] as $t)@include('board.partials.row', ['t' => $t])@endforeach
                    <div class="blist-empty">Tarik tugas dari backlog ke sini</div>
                </div>
            </div></div>

            @if ($canManage && $s->status === 'planned')
            <div class="modal fade" id="startSprint{{ $s->id }}" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="POST" action="{{ route('sprints.start', $s) }}" data-ajax data-after="goto" style="border-radius:16px">@csrf
                <div class="modal-header"><h5 class="modal-title">Mulai {{ $s->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><div class="row g-3"><div class="col-6"><label class="form-label">Mulai</label><input type="date" name="start_date" class="form-control" value="{{ ($s->start_date ?? today())->format('Y-m-d') }}"></div>
                    <div class="col-6"><label class="form-label req">Selesai</label><input type="date" name="end_date" class="form-control" required value="{{ ($s->end_date ?? today()->addDays(13))->format('Y-m-d') }}"></div></div>
                    <div class="small text-muted mt-3">Komitmen sprint dikunci saat dimulai: <b>{{ num($sum['total']) }} {{ config('devflow.units.'.$sum['basis']) }}</b> dari {{ $sum['count'] }} tugas.</div></div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary btn-primary-rounded">Mulai</button></div></form></div></div>
            @elseif ($canManage && $s->status === 'active')
            <div class="modal fade" id="closeSprint{{ $s->id }}" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="POST" action="{{ route('sprints.close', $s) }}" data-ajax data-after="goto" style="border-radius:16px">@csrf
                <div class="modal-header"><h5 class="modal-title">Tutup {{ $s->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body"><p>Selesai <b>{{ num($sum['done']) }}</b> dari {{ num($sum['total']) }} {{ config('devflow.units.'.$sum['basis']) }}. Tugas yang belum selesai:</p>
                    <div class="form-check"><input class="form-check-input" type="radio" name="leftover" value="next" id="lo1{{ $s->id }}" checked><label class="form-check-label" for="lo1{{ $s->id }}">Pindahkan ke sprint berikutnya</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="leftover" value="backlog" id="lo2{{ $s->id }}"><label class="form-check-label" for="lo2{{ $s->id }}">Kembalikan ke backlog</label></div></div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-success">Tutup sprint</button></div></form></div></div>
            @endif
        @endforeach

            <div class="erp-card"><div class="erp-card-body">
                <div class="d-flex align-items-center gap-2 mb-2"><span class="fw-bold">Backlog</span><span class="small text-muted">{{ $backlog->count() }} tugas belum dijadwalkan</span></div>
                @if ($canEdit)<input type="text" class="form-control form-control-sm mb-2" data-quick-list="{{ route('tasks.quick', $project) }}" placeholder="+ Tambah ke backlog… (Enter)" maxlength="300">@endif
                <div class="blist" data-sprint="">
                    @foreach ($backlog as $t)@include('board.partials.row', ['t' => $t])@endforeach
                    <div class="blist-empty">Backlog kosong</div>
                </div>
            </div></div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="erp-card mb-3"><div class="erp-card-body">
            <div class="fw-bold mb-2"><i class="bi bi-lightning-charge-fill text-purple me-1" style="color:#7c3aed"></i>Epic</div>
            @forelse ($epicSums as $e)
                <a href="{{ route('tasks.show', $e['epic']->id) }}" class="d-block text-reset mb-2" data-task-link="{{ route('tasks.show', $e['epic']->id) }}"><div class="d-flex justify-content-between small"><span class="text-truncate me-2">{{ $e['epic']->title }}</span><b>{{ num($e['sum']['percent'], 0) }}%</b></div>
                    <div class="progress progress-modern" style="height:5px"><div class="progress-bar" style="width:{{ $e['sum']['percent'] }}%;background:#7c3aed"></div></div></a>
            @empty<div class="small text-muted">Belum ada epic. Buat tugas bertipe Epic untuk mengelompokkan pekerjaan besar.</div>@endforelse
        </div></div>
        <div class="erp-card"><div class="erp-card-body">
            <div class="fw-bold mb-2">Sprint selesai</div>
            @forelse ($closed as $s)<a href="{{ route('sprints.show', $s) }}" class="d-flex justify-content-between small py-1 text-reset"><span>{{ $s->name }}</span><span class="text-muted">{{ num($s->completed_points) }}/{{ num($s->committed_points) }}</span></a>@empty<div class="small text-muted">Belum ada.</div>@endforelse
        </div></div>
    </div>
</div>

@if ($canEdit)@include('board.partials.new-task-modal', ['sprints' => $sprints->pluck('sprint')])@endif
@if ($canManage && $project->usesSprints())
<div class="modal fade" id="sprintModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="POST" action="{{ route('sprints.store', $project) }}" data-ajax style="border-radius:16px">@csrf
    <div class="modal-header"><h5 class="modal-title">Sprint baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="row g-3">
        <div class="col-12"><label class="form-label req">Nama</label><input name="name" class="form-control" required maxlength="80" value="Sprint {{ $sprints->count() + $closed->count() + 1 }}"></div>
        <div class="col-12"><label class="form-label">Tujuan sprint</label><textarea name="goal" class="form-control" rows="2" maxlength="1000"></textarea></div>
        <div class="col-6"><label class="form-label">Mulai</label><input type="date" name="start_date" class="form-control"></div>
        <div class="col-6"><label class="form-label">Selesai</label><input type="date" name="end_date" class="form-control"></div></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary btn-primary-rounded">Buat sprint</button></div></form></div></div>
@endif
@endsection
