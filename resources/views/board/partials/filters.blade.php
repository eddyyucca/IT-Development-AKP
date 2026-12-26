{{-- Bilah filter bersama papan/daftar. $filter, $users, $labels, $epics, $sprints (opsional), $saved, $project, $routeName --}}
<form method="GET" action="{{ route($routeName, $project) }}" class="filter-bar mb-3" id="filterForm">
    @foreach (['lane', 'sort', 'dir'] as $keep)@if (request()->filled($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif @endforeach
    <div class="input-group input-group-sm" style="max-width:220px"><span class="input-group-text bg-white"><i class="bi bi-search"></i></span><input type="search" name="q" value="{{ $filter->v['q'] }}" class="form-control" placeholder="Cari judul / {{ $project->key }}-12" data-focus-slash></div>
    <select name="assignee" class="form-select form-select-sm" style="max-width:150px" data-autosubmit>
        <option value="">Semua assignee</option><option value="none" @selected($filter->v['assignee'] === 'none')>Belum ditugaskan</option>
        @foreach ($users as $u)<option value="{{ $u->id }}" @selected($filter->v['assignee'] === (string) $u->id)>{{ $u->name }}</option>@endforeach
    </select>
    <select name="priority" class="form-select form-select-sm" style="max-width:130px" data-autosubmit>
        <option value="">Prioritas</option>@foreach (config('devflow.priorities') as $k => $m)<option value="{{ $k }}" @selected($filter->v['priority'] === $k)>{{ $m[0] }}</option>@endforeach
    </select>
    <select name="type" class="form-select form-select-sm" style="max-width:120px" data-autosubmit>
        <option value="">Tipe</option>@foreach (config('devflow.types') as $k => $m)<option value="{{ $k }}" @selected($filter->v['type'] === $k)>{{ $m[0] }}</option>@endforeach
    </select>
    @if ($labels->isNotEmpty())
        <select name="label" class="form-select form-select-sm" style="max-width:120px" data-autosubmit><option value="">Label</option>@foreach ($labels as $l)<option value="{{ $l->id }}" @selected($filter->v['label'] === (string) $l->id)>{{ $l->name }}</option>@endforeach</select>
    @endif
    @if ($epics->isNotEmpty())
        <select name="epic" class="form-select form-select-sm" style="max-width:140px" data-autosubmit><option value="">Epic</option>@foreach ($epics as $e)<option value="{{ $e->id }}" @selected($filter->v['epic'] === (string) $e->id)>{{ \Illuminate\Support\Str::limit($e->title, 24) }}</option>@endforeach</select>
    @endif
    @if ($project->usesSprints())
        <select name="sprint" class="form-select form-select-sm" style="max-width:140px" data-autosubmit>
            <option value="all" @selected($filter->v['sprint'] === 'all')>Semua sprint</option>
            @if (($activeSprint ?? null))<option value="active" @selected($filter->v['sprint'] === 'active')>Sprint aktif</option>@endif
            <option value="backlog" @selected($filter->v['sprint'] === 'backlog')>Backlog</option>
            @foreach ($sprints ?? [] as $s)<option value="{{ $s->id }}" @selected($filter->v['sprint'] === (string) $s->id)>{{ $s->name }}</option>@endforeach
        </select>
    @endif
    <div class="btn-group btn-group-sm" role="group" aria-label="Filter cepat">
        @foreach (['mine' => ['Tugas saya', 'bi-person'], 'overdue' => ['Terlambat', 'bi-alarm'], 'blocked' => ['Blocked', 'bi-slash-circle']] as $k => [$label, $icon])
            <input type="checkbox" class="btn-check" name="{{ $k }}" value="1" id="f_{{ $k }}" @checked($filter->v[$k] === '1') data-autosubmit><label class="btn btn-outline-primary" for="f_{{ $k }}"><i class="bi {{ $icon }} me-1"></i>{{ $label }}</label>
        @endforeach
    </div>
    @if ($filter->active())
        <a href="{{ route($routeName, array_filter([$project->id, 'lane' => request('lane')])) }}" class="btn btn-light btn-sm"><i class="bi bi-x-circle me-1"></i>Atur ulang</a>
    @endif
    <div class="dropdown ms-auto">
        <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown"><i class="bi bi-bookmark-star me-1"></i>Filter tersimpan</button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width:240px">
            @forelse ($saved as $f)
                <li class="d-flex align-items-center"><a class="dropdown-item flex-grow-1" href="{{ route($routeName, $project) }}?{{ $f->query }}">{{ $f->name }}</a>
                    <button type="button" class="btn btn-sm text-danger" data-del-filter="{{ route('filters.destroy', $f) }}" title="Hapus"><i class="bi bi-x"></i></button></li>
            @empty<li class="dropdown-item-text small text-muted">Belum ada filter tersimpan.</li>@endforelse
            @if ($filter->active())<li><hr class="dropdown-divider"></li><li><a class="dropdown-item" href="#" data-save-filter="{{ route('filters.store', $project) }}" data-query="{{ http_build_query($filter->query() + array_filter(['lane' => request('lane')])) }}"><i class="bi bi-plus-circle me-2"></i>Simpan filter ini…</a></li>@endif
        </ul>
    </div>
</form>
