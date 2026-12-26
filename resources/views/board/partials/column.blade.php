@php($over = $c->wip_limit && $cards->count() > $c->wip_limit)
<div class="tcol" data-column="{{ $c->id }}" data-category="{{ $c->category }}">
    <div class="tcol-head" style="border-top-color:{{ $c->color }}">
        <span class="fw-semibold text-truncate">{{ $c->name }}</span>
        <span class="count-pill {{ $over ? 'over' : '' }}" data-count data-wip="{{ $c->wip_limit }}" title="{{ $c->wip_limit ? 'Batas WIP '.$c->wip_limit : '' }}">{{ $cards->count() }}@if ($c->wip_limit)/{{ $c->wip_limit }}@endif</span>
        @if ($c->require_assignee || $c->require_checklist || $c->lead_only)<i class="bi bi-shield-check text-muted ms-auto" title="Aturan: @if ($c->require_assignee)wajib assignee; @endif @if ($c->require_checklist)checklist harus selesai; @endif @if ($c->lead_only)hanya Lead @endif"></i>@endif
    </div>
    <div class="tcol-list" data-list>
        @foreach ($cards as $t)
            @include('board.partials.card', ['t' => $t, 'map' => $map, 'project' => $project, 'canEdit' => $canEdit])
        @endforeach
    </div>
    @if ($canEdit)
        <div class="tcol-add"><input type="text" class="form-control form-control-sm" placeholder="+ Tambah tugas… (Enter)" maxlength="300" data-quick data-column="{{ $c->id }}" aria-label="Tambah tugas cepat ke {{ $c->name }}"></div>
    @endif
</div>
