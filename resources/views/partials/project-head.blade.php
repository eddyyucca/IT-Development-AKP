{{-- Kepala proyek: nama, kode, metode, progres. Pakai: @include('partials.project-head', ['project' => $project, 'summary' => $summary ?? null]) --}}
<div class="d-flex flex-wrap align-items-center gap-3 mb-3">
    <div class="proj-chip" style="background:{{ $project->color }}">{{ $project->key }}</div>
    <div class="min-w-0 flex-grow-1">
        <div class="fw-bold fs-5 text-truncate">{{ $project->name }}</div>
        <div class="small text-muted">{{ $project->methodLabel() }} · {{ $project->statusLabel() }}@if ($project->due_date) · target {{ tgl($project->due_date) }}@endif</div>
    </div>
    @isset($summary)
        <div style="min-width:220px;max-width:340px;flex:1" title="{{ $summary['done_count'] }} dari {{ $summary['count'] }} tugas selesai">
            <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Progres proyek</span><b data-project-percent>{{ num($summary['percent']) }}%</b></div>
            <div class="progress progress-modern" style="height:8px"><div class="progress-bar" data-project-bar style="width:{{ $summary['percent'] }}%;background:{{ $project->color }}"></div></div>
            <div class="small text-muted mt-1"><span data-project-done>{{ $summary['done_count'] }}</span>/<span data-project-count>{{ $summary['count'] }}</span> tugas selesai</div>
        </div>
    @endisset
    {{ $slot ?? '' }}
</div>
