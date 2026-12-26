@extends('layouts.app')
@section('title', 'Laporan')
@section('back-url', route('dashboard.index'))
@section('breadcrumb')<li class="breadcrumb-item active">Laporan</li>@endsection

@section('content')
<div class="alert alert-light border small"><i class="bi bi-info-circle me-1"></i>Setiap laporan bisa diunduh sebagai <b>Excel</b> (angka asli, bisa dijumlah) atau <b>PDF</b> (siap cetak). Hanya proyek yang boleh Anda lihat yang ikut dihitung.</div>
<div class="row g-3">
@foreach ($reports as $key => [$title, $desc, $needsProject])
    <div class="col-lg-6"><form class="erp-card h-100 rep-form" method="GET" data-key="{{ $key }}"><div class="erp-card-body">
        <div class="fw-bold fs-6">{{ $title }}</div><div class="small text-muted mb-3">{{ $desc }}</div>
        <div class="row g-2 mb-3">
            @if ($key === 'sprint')
                <div class="col-12"><label class="form-label small mb-1">Sprint</label><select name="sprint" class="form-select form-select-sm" required>@forelse ($sprints as $s)<option value="{{ $s->id }}">{{ $projects->firstWhere('id', $s->project_id)?->key }} · {{ $s->name }} ({{ $s->statusLabel() }})</option>@empty<option value="">Belum ada sprint</option>@endforelse</select></div>
            @elseif ($key !== 'portofolio')
                <div class="col-12"><label class="form-label small mb-1">Proyek{{ $needsProject ? '' : ' (kosong = semua)' }}</label><select name="project" class="form-select form-select-sm" {{ $needsProject ? 'required' : '' }}>@unless ($needsProject)<option value="">Semua proyek</option>@endunless @foreach ($projects as $p)<option value="{{ $p->id }}">{{ $p->key }} · {{ $p->name }}</option>@endforeach</select></div>
            @endif
            @if (in_array($key, ['produktivitas', 'timesheet', 'bug']))
                <div class="col-6"><label class="form-label small mb-1">Dari</label><input type="date" name="from" class="form-control form-control-sm" value="{{ $from->format('Y-m-d') }}"></div>
                <div class="col-6"><label class="form-label small mb-1">Sampai</label><input type="date" name="to" class="form-control form-control-sm" value="{{ $to->format('Y-m-d') }}"></div>
            @endif
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-success btn-sm" data-dl="{{ route('reports.download', [$key, 'xlsx']) }}"><i class="bi bi-file-earmark-excel me-1"></i>Excel</button>
            <button type="button" class="btn btn-danger btn-sm" data-dl="{{ route('reports.download', [$key, 'pdf']) }}"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</button>
        </div>
    </div></form></div>
@endforeach
</div>
@endsection
