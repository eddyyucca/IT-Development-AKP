@extends('layouts.app')
@section('title', $project->name.' — Papan')
@section('back-url', route('projects.index'))
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('projects.index') }}">Proyek</a></li><li class="breadcrumb-item active">{{ $project->key }} · Papan</li>@endsection

@section('content')
@include('partials.project-head', ['project' => $project, 'summary' => $summary])

<div class="d-flex flex-wrap gap-2 align-items-center mb-2">
    @if ($activeSprint)
        <a href="{{ route('sprints.show', $activeSprint) }}" class="badge badge-soft-primary text-decoration-none py-2 px-3"><i class="bi bi-lightning-charge me-1"></i>{{ $activeSprint->name }} · selesai {{ $activeSprint->end_date ? tgl($activeSprint->end_date) : '-' }}</a>
    @endif
    @if ($sprintDefault)<span class="small text-muted">Menampilkan sprint berjalan. <a href="{{ route('projects.board', [$project, 'sprint' => 'all'] + request()->except('sprint')) }}">Tampilkan semua tugas</a></span>@endif
    <div class="ms-auto d-flex gap-2 flex-wrap">
        <div class="btn-group btn-group-sm">
            <a class="btn {{ $lane === '' ? 'btn-primary' : 'btn-light' }}" href="{{ route('projects.board', [$project] + request()->except('lane')) }}">Kolom</a>
            <a class="btn {{ $lane === 'assignee' ? 'btn-primary' : 'btn-light' }}" href="{{ route('projects.board', [$project, 'lane' => 'assignee'] + request()->except('lane')) }}">Per orang</a>
            <a class="btn {{ $lane === 'epic' ? 'btn-primary' : 'btn-light' }}" href="{{ route('projects.board', [$project, 'lane' => 'epic'] + request()->except('lane')) }}">Per epic</a>
        </div>
        @if ($canEdit)<button class="btn btn-primary btn-primary-rounded btn-sm" data-new-task><i class="bi bi-plus-lg me-1"></i>Tugas baru <kbd class="ms-1">N</kbd></button>@endif
    </div>
</div>

@include('board.partials.filters', ['routeName' => 'projects.board'])

@php($boardTasks = $byColumn)
<div class="board {{ $lane ? 'board-lanes' : '' }}" id="board" data-project="{{ $project->id }}" data-can-edit="{{ $canEdit ? 1 : 0 }}" data-lane="{{ $lane }}"
     data-quick-url="{{ route('tasks.quick', $project) }}" data-sprint="{{ ($activeSprint && $filter->v['sprint'] === 'active') ? $activeSprint->id : (ctype_digit($filter->v['sprint']) ? $filter->v['sprint'] : '') }}">
@if ($lane)
    @forelse ($lanes as $ln)
        <div class="lane" data-lane-id="{{ $ln['id'] }}">
            <div class="lane-title"><i class="bi {{ $lane === 'assignee' ? 'bi-person-circle' : 'bi-lightning-charge-fill' }} me-1"></i>{{ $ln['name'] }} <span class="text-muted fw-normal">· {{ $ln['tasks']->flatten()->count() }}</span></div>
            <div class="board-cols">
                @foreach ($columns as $c)
                    @include('board.partials.column', ['c' => $c, 'cards' => $ln['tasks']->get($c->id, collect()), 'inLane' => true])
                @endforeach
            </div>
        </div>
    @empty
        <div class="text-center text-muted py-5">Tidak ada tugas yang cocok dengan filter.</div>
    @endforelse
@else
    <div class="board-cols">
        @foreach ($columns as $c)
            @include('board.partials.column', ['c' => $c, 'cards' => $byColumn->get($c->id, collect()), 'inLane' => false])
        @endforeach
    </div>
@endif
</div>

@if ($hidden > 0)<div class="small text-muted mt-2"><i class="bi bi-archive me-1"></i>{{ $hidden }} tugas selesai lebih dari 30 hari lalu disembunyikan. <a href="{{ route('projects.board', [$project, 'semua' => 1] + request()->query()) }}">Tampilkan semua</a></div>@endif

@if ($canEdit)@include('board.partials.new-task-modal')@endif
@endsection
