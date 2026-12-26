@extends('layouts.app')
@section('title', $project->name.' — Kalender')
@section('back-url', route('projects.show', $project))
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('projects.index') }}">Proyek</a></li><li class="breadcrumb-item active">{{ $project->key }} · Kalender</li>@endsection

@section('content')
@include('partials.project-head', ['project' => $project])
<div class="erp-card"><div class="erp-card-body">
    <div class="d-flex align-items-center gap-2 mb-3">
        <a class="btn btn-light btn-sm" href="{{ route('projects.calendar', [$project, 'bulan' => $month->copy()->subMonth()->format('Y-m')]) }}"><i class="bi bi-chevron-left"></i></a>
        <div class="fw-bold fs-5" style="min-width:170px;text-align:center">{{ $month->translatedFormat('F Y') }}</div>
        <a class="btn btn-light btn-sm" href="{{ route('projects.calendar', [$project, 'bulan' => $month->copy()->addMonth()->format('Y-m')]) }}"><i class="bi bi-chevron-right"></i></a>
        <a class="btn btn-light btn-sm ms-2" href="{{ route('projects.calendar', $project) }}">Bulan ini</a>
    </div>
    <div class="cal">
        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $d)<div class="cal-dow">{{ $d }}</div>@endforeach
        @for ($d = $start->copy(); $d->lte($end); $d->addDay())
            @php($items = $tasks->get($d->toDateString(), collect()))
            <div class="cal-day {{ $d->month !== $month->month ? 'other' : '' }} {{ $d->isToday() ? 'today' : '' }}">
                <div class="cal-num">{{ $d->day }}</div>
                @foreach ($items->take(4) as $t)
                    <a href="{{ route('tasks.show', $t->id) }}" data-task-link="{{ route('tasks.show', $t->id) }}" class="cal-item {{ $t->column->category === 'done' ? 'done' : ($d->isBefore(today()) ? 'late' : '') }}" title="{{ $t->title }}">{{ $t->title }}</a>
                @endforeach
                @if ($items->count() > 4)<div class="small text-muted">+{{ $items->count() - 4 }} lagi</div>@endif
            </div>
        @endfor
    </div>
</div></div>
@endsection
