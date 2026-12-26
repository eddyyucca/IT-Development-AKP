@extends('layouts.app')
@section('title', $project->name.' — Timeline')
@section('back-url', route('projects.show', $project))
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('projects.index') }}">Proyek</a></li><li class="breadcrumb-item active">{{ $project->key }} · Timeline</li>@endsection

@section('content')
@include('partials.project-head', ['project' => $project])
<div class="erp-card"><div class="erp-card-body">
    @if ($rows->isEmpty())
        <div class="text-center text-muted py-5"><i class="bi bi-bar-chart-steps fs-1 d-block mb-2"></i>Belum ada tugas bertanggal. Isi <b>tanggal mulai</b> atau <b>due date</b> pada tugas/epic agar muncul di timeline.</div>
    @else
        <div class="tl">
            <div class="tl-head"><div class="tl-name"></div><div class="tl-track">
                @foreach ($weeks as $w)<span class="tl-week" style="left:{{ $w['left'] }}%">{{ $w['label'] }}</span>@endforeach
            </div></div>
            @foreach ($rows as $r)
                @php($t = $r['task']) @php($type = $t->typeMeta())
                <div class="tl-row" data-url="{{ route('tasks.show', $t->id) }}">
                    <div class="tl-name text-truncate" title="{{ $t->title }}"><i class="bi {{ $type[1] }} me-1" style="color:{{ $type[2] }}"></i><span class="text-muted me-1">{{ $project->key }}-{{ $t->number }}</span>{{ $t->title }}</div>
                    <div class="tl-track">
                        @foreach ($weeks as $w)<span class="tl-grid" style="left:{{ $w['left'] }}%"></span>@endforeach
                        @if ($inRange)<span class="tl-today" style="left:{{ $todayLeft }}%" title="Hari ini"></span>@endif
                        <div class="tl-bar {{ $t->type === 'epic' ? 'epic' : '' }} {{ $r['overdue'] ? 'late' : '' }}" style="left:{{ $r['left'] }}%;width:{{ $r['width'] }}%;--c:{{ $r['color'] }}" title="{{ $t->title }} — {{ num($r['progress'], 0) }}% · {{ tgl($r['start']) }} → {{ tgl($r['end']) }}">
                            <span class="tl-fill" style="width:{{ $r['progress'] }}%"></span>@if ($r['width'] >= 6)<span class="tl-label">{{ num($r['progress'], 0) }}%</span>@endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div></div>
@endsection
