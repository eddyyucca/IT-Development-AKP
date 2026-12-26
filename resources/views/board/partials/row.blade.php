@php($type = $t->typeMeta()) @php($pri = $t->priorityMeta())
<div class="brow" data-id="{{ $t->id }}" data-url="{{ route('tasks.show', $t->id) }}">
    <i class="bi bi-grip-vertical text-muted grip"></i>
    <i class="bi {{ $type[1] }}" style="color:{{ $type[2] }}"></i>
    <span class="text-muted fw-medium text-nowrap">{{ $project->key }}-{{ $t->number }}</span>
    <span class="flex-grow-1 text-truncate">{{ $t->title }}</span>
    @if ($t->blocked)<i class="bi bi-slash-circle-fill text-danger"></i>@endif
    <span class="badge" style="background:{{ $t->column->color }}22;color:{{ $t->column->color }}">{{ $t->column->name }}</span>
    <span style="color:{{ $pri[1] }}"><i class="bi bi-flag-fill"></i></span>
    @if ($t->story_points !== null)<span class="pts">{{ num($t->story_points) }}</span>@endif
    @if ($t->assignee)<span class="avatar" style="background:{{ $t->assignee->color() }}" title="{{ $t->assignee->name }}">{{ $t->assignee->initials() }}</span>@else<span class="avatar avatar-empty"><i class="bi bi-person"></i></span>@endif
</div>
