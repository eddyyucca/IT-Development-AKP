@extends('layouts.app')
@section('title', $project->name.' — Standup')
@section('back-url', route('projects.show', $project))
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('projects.index') }}">Proyek</a></li><li class="breadcrumb-item active">{{ $project->key }} · Standup</li>@endsection

@section('content')
@include('partials.project-head', ['project' => $project])
<div class="row g-3">
    <div class="col-lg-5">
        @if ($canEdit)
        <form class="erp-card" method="POST" action="{{ route('projects.standup.save', $project) }}" data-ajax data-after="reload"><div class="erp-card-body">
            @csrf
            <div class="fw-bold mb-1">Update harian saya</div>
            <div class="small text-muted mb-3">{{ tgl(today()) }} · {{ $mine ? 'sudah diisi, bisa diubah' : 'belum diisi' }}</div>
            @if ($doneYesterday->isNotEmpty())<div class="small mb-2 p-2 rounded bg-light"><b>Selesai sejak kemarin:</b> {{ $doneYesterday->join('; ') }}</div>@endif
            <label class="form-label">Kemarin / yang sudah dikerjakan</label><textarea name="yesterday" rows="3" class="form-control mb-2" maxlength="3000">{{ $mine->yesterday ?? '' }}</textarea>
            <label class="form-label">Hari ini / rencana</label><textarea name="today" rows="3" class="form-control mb-2" maxlength="3000">{{ $mine->today ?? ($prefill && ! $mine ? '' : '') }}</textarea>
            <label class="form-label">Hambatan <span class="text-muted small">(Lead akan diberi tahu)</span></label><textarea name="blockers" rows="2" class="form-control mb-3" maxlength="3000">{{ $mine->blockers ?? '' }}</textarea>
            <button class="btn btn-primary btn-primary-rounded"><i class="bi bi-check2 me-1"></i>Simpan update</button>
        </div></form>
        @endif
    </div>
    <div class="col-lg-7">
        <div class="erp-card mb-3"><div class="erp-card-body">
            <div class="fw-bold mb-3">Hari ini · {{ $today->count() }}/{{ $members->count() }} anggota sudah mengisi</div>
            @foreach ($members as $m)
                @php($u = $today->get($m->user_id))
                <div class="d-flex gap-3 py-2 border-bottom">
                    <span class="avatar avatar-lg" style="background:{{ $m->user->color() }}">{{ $m->user->initials() }}</span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold">{{ $m->user->name }} @unless ($u)<span class="badge badge-soft-warning ms-1">belum mengisi</span>@endunless</div>
                        @if ($u)
                            @if ($u->yesterday)<div class="small"><b class="text-muted">Kemarin:</b> {!! nl2br(e($u->yesterday)) !!}</div>@endif
                            @if ($u->today)<div class="small"><b class="text-muted">Hari ini:</b> {!! nl2br(e($u->today)) !!}</div>@endif
                            @if ($u->blockers)<div class="small text-danger"><b>Hambatan:</b> {!! nl2br(e($u->blockers)) !!}</div>@endif
                        @endif
                    </div>
                </div>
            @endforeach
        </div></div>
        @if ($history->isNotEmpty())
        <div class="erp-card"><div class="erp-card-body">
            <div class="fw-bold mb-2">7 hari terakhir</div>
            @foreach ($history as $date => $list)
                <div class="small fw-semibold text-muted mt-2">{{ tgl(\Illuminate\Support\Carbon::parse($date)) }}</div>
                @foreach ($list as $u)<div class="small py-1 border-bottom"><b>{{ $u->user->name }}</b> — {{ \Illuminate\Support\Str::limit(trim(($u->today ?: $u->yesterday ?: '')), 140) }}@if ($u->blockers) <span class="text-danger">· hambatan: {{ \Illuminate\Support\Str::limit($u->blockers, 80) }}</span>@endif</div>@endforeach
            @endforeach
        </div></div>
        @endif
    </div>
</div>
@endsection
