@extends('layouts.app')
@section('title', $project->name.' — Daftar')
@section('back-url', route('projects.index'))
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('projects.index') }}">Proyek</a></li><li class="breadcrumb-item active">{{ $project->key }} · Daftar</li>@endsection

@php
    $sortLink = fn (string $key, string $label) => '<a href="'.e(route('projects.list', [$project] + array_merge(request()->query(), ['sort' => $key, 'dir' => ($sort === $key && $dir === 'asc') ? 'desc' : 'asc']))).'" class="text-reset">'.e($label).($sort === $key ? ' <i class="bi bi-caret-'.($dir === 'asc' ? 'up' : 'down').'-fill small"></i>' : '').'</a>';
@endphp
@section('content')
@include('partials.project-head', ['project' => $project])
<div class="d-flex flex-wrap gap-2 mb-2">
    @if ($canEdit)
        <button class="btn btn-primary btn-primary-rounded btn-sm" data-new-task><i class="bi bi-plus-lg me-1"></i>Tugas baru <kbd class="ms-1">N</kbd></button>
        <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#importModal"><i class="bi bi-upload me-1"></i>Impor CSV</button>
    @endif
    <div class="ms-auto">@include('partials.download', ['xlsx' => route('reports.download', ['proyek', 'xlsx', 'project' => $project->id]), 'pdf' => route('reports.download', ['proyek', 'pdf', 'project' => $project->id])])</div>
</div>
@include('board.partials.filters', ['routeName' => 'projects.list', 'activeSprint' => $project->activeSprint()])

<div class="erp-card"><div class="erp-card-body p-0">
    @if ($canEdit)
        <div class="p-3 border-bottom"><input type="text" class="form-control form-control-sm" id="listQuick" data-quick-list="{{ route('tasks.quick', $project) }}" placeholder="+ Tambah cepat: Perbaiki login @budi !tinggi #bug besok 3sp  (Enter)" maxlength="300"></div>
    @endif
    <div class="table-responsive">
        <table class="table table-modern align-middle mb-0">
            <thead><tr><th>{!! $sortLink('number', 'Kode') !!}</th><th>{!! $sortLink('title', 'Judul') !!}</th><th>{!! $sortLink('status', 'Status') !!}</th><th>{!! $sortLink('assignee', 'Assignee') !!}</th><th>{!! $sortLink('priority', 'Prioritas') !!}</th><th>{!! $sortLink('due_date', 'Due date') !!}</th><th class="text-end">{!! $sortLink('points', 'Poin') !!}</th><th style="min-width:110px">Progres</th></tr></thead>
            <tbody>
            @forelse ($tasks as $t)
                @php($type = $t->typeMeta()) @php($pri = $t->priorityMeta()) @php($prog = $map->progress($t))
                <tr class="row-task" data-url="{{ route('tasks.show', $t->id) }}" style="cursor:pointer">
                    <td class="text-nowrap text-muted fw-medium"><i class="bi {{ $type[1] }} me-1" style="color:{{ $type[2] }}" title="{{ $type[0] }}"></i>{{ $project->key }}-{{ $t->number }}</td>
                    <td><span class="fw-medium">{{ $t->title }}</span>@if ($t->blocked)<span class="badge badge-soft-danger ms-1">blocked</span>@endif
                        @foreach ($t->labels as $l)<span class="tag ms-1" style="background:{{ $l->color }}22;color:{{ $l->color }}">{{ $l->name }}</span>@endforeach</td>
                    <td><span class="badge" style="background:{{ $t->column->color }}22;color:{{ $t->column->color }}">{{ $t->column->name }}</span></td>
                    <td>@if ($t->assignee)<span class="avatar me-1" style="background:{{ $t->assignee->color() }}">{{ $t->assignee->initials() }}</span>{{ $t->assignee->name }}@else<span class="text-muted">—</span>@endif</td>
                    <td><span style="color:{{ $pri[1] }}"><i class="bi bi-flag-fill me-1"></i>{{ $pri[0] }}</span></td>
                    <td class="text-nowrap {{ $t->isOverdue() ? 'text-danger fw-semibold' : '' }}">{{ tgl($t->due_date) }}</td>
                    <td class="text-end">{{ $t->story_points !== null ? num($t->story_points) : '-' }}</td>
                    <td><div class="progress progress-modern" style="height:6px"><div class="progress-bar" style="width:{{ $prog }}%"></div></div><div class="small text-muted">{{ num($prog, 0) }}%</div></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-5">Tidak ada tugas. @if ($canEdit)Tambahkan dengan kolom cepat di atas.@endif</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $tasks->links() }}</div>
</div></div>

@if ($canEdit)
    @include('board.partials.new-task-modal')
    <div class="modal fade" id="importModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" method="POST" action="{{ route('import.store', $project) }}" enctype="multipart/form-data" style="border-radius:16px">
        @csrf
        <div class="modal-header"><h5 class="modal-title">Impor tugas dari CSV</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <p class="small text-muted">Maksimal 1.000 baris. Kolom: judul (wajib), tipe, prioritas, assignee (email/nama anggota), kolom, poin, jam, mulai, due, label (pisah ;), deskripsi.</p>
            <input type="file" name="file" accept=".csv,text/csv,text/plain" class="form-control" required>
            <a href="{{ route('import.template') }}" class="small d-inline-block mt-2" data-no-loading><i class="bi bi-download me-1"></i>Unduh template CSV</a>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary btn-primary-rounded">Impor</button></div>
    </form></div></div>
    @if (session('import_errors'))
        <div class="alert alert-warning mt-3"><b>Baris dilewati:</b><ul class="mb-0">@foreach (session('import_errors') as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
@endif
@endsection
