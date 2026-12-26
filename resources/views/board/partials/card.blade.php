@php
    $type = $t->typeMeta();
    $pri = $t->priorityMeta();
    $col = $t->column;
    $done = $col->category === 'done';
    $prog = $map->progress($t);
    $code = $project->key.'-'.$t->number;
    $overdue = $t->due_date && ! $done && $t->due_date->isBefore(today());
    $stale = ! $done && $col->category === 'doing' && $t->daysInColumn() >= config('devflow.stale_days');
@endphp
<div class="tcard {{ $t->blocked ? 'is-blocked' : '' }} {{ $done ? 'is-done' : '' }}" data-id="{{ $t->id }}" data-url="{{ route('tasks.show', $t->id) }}" data-assignee="{{ $t->assignee_id }}" data-epic="{{ $t->epic_id }}" data-title="{{ $t->title }}">
    <div class="d-flex align-items-start gap-2">
        <i class="bi {{ $type[1] }}" style="color:{{ $type[2] }}" title="{{ $type[0] }}"></i>
        <div class="tcard-title">{{ $t->title }}</div>
        @if ($t->blocked)<i class="bi bi-slash-circle-fill text-danger" title="Blocked: {{ $t->blocked_reason }}"></i>@endif
    </div>
    @if ($t->labels->isNotEmpty() || $t->epic)
        <div class="d-flex flex-wrap gap-1 mt-1">
            @if ($t->epic)<span class="tag" style="background:#ede9fe;color:#6d28d9" title="Epic">⚡ {{ \Illuminate\Support\Str::limit($t->epic->title, 18) }}</span>@endif
            @foreach ($t->labels as $l)<span class="tag" style="background:{{ $l->color }}22;color:{{ $l->color }}">{{ $l->name }}</span>@endforeach
        </div>
    @endif
    @if ($prog > 0 && ! $done)
        <div class="progress progress-modern mt-2" style="height:4px" title="Progres {{ num($prog) }}%"><div class="progress-bar" style="width:{{ $prog }}%;background:{{ $col->color }}"></div></div>
    @endif
    <div class="d-flex align-items-center flex-wrap gap-2 mt-2 tcard-meta">
        <span class="text-muted fw-medium">{{ $code }}</span>
        <span title="Prioritas {{ $pri[0] }}" style="color:{{ $pri[1] }}"><i class="bi bi-flag-fill"></i></span>
        @if ($t->due_date)<span class="{{ $overdue ? 'text-danger fw-semibold' : 'text-muted' }}" title="Due date"><i class="bi bi-calendar-event"></i> {{ $t->due_date->translatedFormat('d M') }}</span>@endif
        @if ($t->story_points !== null)<span class="pts" title="Story point">{{ num($t->story_points) }}</span>@endif
        @if (($t->check_total ?? 0) > 0)<span class="text-muted" title="Checklist"><i class="bi bi-check2-square"></i> {{ $t->check_done }}/{{ $t->check_total }}</span>@endif
        @if (($t->children_count ?? 0) > 0)<span class="text-muted" title="Subtask selesai"><i class="bi bi-diagram-2"></i> {{ $t->children_done }}/{{ $t->children_count }}</span>@endif
        @if (($t->comments_count ?? 0) > 0)<span class="text-muted"><i class="bi bi-chat"></i> {{ $t->comments_count }}</span>@endif
        @if (($t->attachments_count ?? 0) > 0)<span class="text-muted"><i class="bi bi-paperclip"></i> {{ $t->attachments_count }}</span>@endif
        @if ($stale)<span class="text-warning" title="Sudah {{ $t->daysInColumn() }} hari di kolom ini"><i class="bi bi-hourglass-split"></i> {{ $t->daysInColumn() }}h</span>@endif
        <span class="ms-auto">
            @if ($t->assignee)<span class="avatar" style="background:{{ $t->assignee->color() }}" title="{{ $t->assignee->name }}">{{ $t->assignee->initials() }}</span>@else<span class="avatar avatar-empty" title="Belum ditugaskan"><i class="bi bi-person"></i></span>@endif
        </span>
    </div>
</div>
