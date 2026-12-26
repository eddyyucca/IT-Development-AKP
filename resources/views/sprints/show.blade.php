@extends('layouts.app')
@section('title', $sprint->name.' — '.$project->name)
@section('back-url', route('projects.backlog', $project))
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('projects.backlog', $project) }}">{{ $project->key }}</a></li><li class="breadcrumb-item active">{{ $sprint->name }}</li>@endsection

@section('content')
@include('partials.project-head', ['project' => $project])
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <h4 class="mb-0">{{ $sprint->name }}</h4><span class="badge badge-soft-{{ $sprint->statusColor() }}">{{ $sprint->statusLabel() }}</span>
    <span class="text-muted small">{{ tgl($sprint->start_date) }} – {{ tgl($sprint->end_date) }}</span>
    <div class="ms-auto">@include('partials.download', ['xlsx' => route('reports.download', ['sprint', 'xlsx', 'sprint' => $sprint->id]), 'pdf' => route('reports.download', ['sprint', 'pdf', 'sprint' => $sprint->id])])</div>
</div>
@if ($sprint->goal)<div class="alert alert-light border"><i class="bi bi-bullseye me-1"></i><b>Tujuan:</b> {{ $sprint->goal }}</div>@endif
@php($unit = config('devflow.units.'.$sum['basis']))
<div class="row g-3 mb-3">
    @foreach ([['Komitmen', num($sprint->committed_points ?? $sum['total']).' '.$unit], ['Selesai', num($sprint->status === 'closed' ? $sprint->completed_points : $sum['done']).' '.$unit], ['Progres', num($sum['percent'], 0).'%'], ['Tugas selesai', $sum['done_count'].'/'.$sum['count']]] as [$l, $v])
        <div class="col-6 col-md-3"><div class="erp-card"><div class="erp-card-body py-3"><div class="kpi-label">{{ $l }}</div><div class="kpi-value" style="font-size:1.5rem">{{ $v }}</div></div></div></div>
    @endforeach
</div>
<div class="row g-3 mb-3">
    <div class="col-lg-7"><div class="erp-card h-100"><div class="erp-card-body"><div class="fw-bold mb-2">Burndown</div>
        <div class="chart-box" style="height:280px"><canvas data-chart="{{ json_encode(['type' => 'line', 'labels' => $burndown['labels'], 'datasets' => [['label' => 'Ideal', 'data' => $burndown['ideal'], 'borderColor' => '#94a3b8', 'borderDash' => [6, 4], 'pointRadius' => 0], ['label' => 'Aktual ('.$burndown['unit'].')', 'data' => $burndown['actual'], 'borderColor' => '#2563eb', 'backgroundColor' => '#2563eb22', 'fill' => true, 'tension' => .2]]]) }}"></canvas></div></div></div></div>
    <div class="col-lg-5"><div class="erp-card h-100"><div class="erp-card-body"><div class="fw-bold mb-2">Velocity antar sprint</div>
        @if (count($velocity['labels']))<div class="chart-box" style="height:280px"><canvas data-chart="{{ json_encode(['type' => 'bar', 'labels' => $velocity['labels'], 'datasets' => [['label' => 'Komitmen', 'data' => $velocity['committed'], 'backgroundColor' => '#94a3b8'], ['label' => 'Selesai', 'data' => $velocity['completed'], 'backgroundColor' => '#16a34a']]]) }}"></canvas></div>
        @else<div class="text-muted small py-5 text-center">Velocity muncul setelah ada sprint yang ditutup.</div>@endif</div></div></div>
</div>

<div class="erp-card mb-3"><div class="erp-card-body">
    <div class="fw-bold mb-2">Tugas dalam sprint</div>
    <div class="table-responsive"><table class="table table-modern align-middle mb-0"><thead><tr><th>Kode</th><th>Judul</th><th>Assignee</th><th>Status</th><th class="text-end">Poin</th><th style="width:120px">Progres</th></tr></thead><tbody>
    @forelse ($items as $t)<tr class="row-task" data-url="{{ route('tasks.show', $t->id) }}" style="cursor:pointer"><td class="text-muted">{{ $project->key }}-{{ $t->number }}</td><td>{{ $t->title }}</td><td>{{ $users[$t->assignee_id]->name ?? '—' }}</td>
        <td><span class="badge" style="background:{{ $map->columns[$t->column_id]->color }}22;color:{{ $map->columns[$t->column_id]->color }}">{{ $map->columns[$t->column_id]->name }}</span></td><td class="text-end">{{ $t->story_points !== null ? num($t->story_points) : '-' }}</td>
        <td><div class="progress progress-modern" style="height:6px"><div class="progress-bar" style="width:{{ $map->progress($t) }}%"></div></div></td></tr>
    @empty<tr><td colspan="6" class="text-center text-muted py-4">Tidak ada tugas.</td></tr>@endforelse</tbody></table></div>
</div></div>

<div class="erp-card"><div class="erp-card-body">
    <div class="fw-bold mb-3">Retrospektif</div>
    <div class="row g-3">
        @foreach (['good' => ['Yang berjalan baik', 'bi-emoji-smile', 'success'], 'improve' => ['Perlu diperbaiki', 'bi-emoji-frown', 'warning'], 'action' => ['Aksi lanjutan', 'bi-flag', 'primary']] as $k => [$title, $icon, $tone])
            <div class="col-md-4"><div class="retro-col border-{{ $tone }}"><div class="fw-semibold mb-2 text-{{ $tone }}"><i class="bi {{ $icon }} me-1"></i>{{ $title }}</div>
                @foreach ($retros->get($k, collect()) as $r)
                    <div class="retro-item"><div>{{ $r->body }}</div><div class="small text-muted">{{ $r->user?->name }}
                        @if ($canEdit && ($r->user_id === me()->id || $canManage))<form class="d-inline" method="POST" action="{{ route('retros.destroy', $r) }}" data-ajax data-after="reload">@csrf @method('DELETE')<button class="btn btn-sm p-0 text-muted ms-1" aria-label="Hapus"><i class="bi bi-x"></i></button></form>@endif</div></div>
                @endforeach
                @if ($canEdit)<form method="POST" action="{{ route('retros.store', $sprint) }}" data-ajax data-after="reload" class="mt-2">@csrf<input type="hidden" name="kind" value="{{ $k }}"><input name="body" class="form-control form-control-sm" placeholder="+ Tambah catatan (Enter)" maxlength="500" required></form>@endif
            </div></div>
        @endforeach
    </div>
</div></div>
@endsection
