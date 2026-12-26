<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'project_id', 'number'];

    protected $casts = [
        'start_date' => 'date:Y-m-d', 'due_date' => 'date:Y-m-d', 'blocked' => 'bool',
        'column_entered_at' => 'datetime', 'delegated_at' => 'datetime', 'started_at' => 'datetime', 'completed_at' => 'datetime',
        'story_points' => 'float', 'estimate_hours' => 'float',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function column(): BelongsTo
    {
        return $this->belongsTo(WorkflowColumn::class, 'column_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Task::class, 'parent_id')->orderBy('number');
    }

    public function epic(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'epic_id');
    }

    public function epicTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'epic_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function delegator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegated_by_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function sprint(): BelongsTo
    {
        return $this->belongsTo(Sprint::class);
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class);
    }

    public function checklist(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('position')->orderBy('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->orderBy('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class)->orderBy('id');
    }

    public function timeLogs(): HasMany
    {
        return $this->hasMany(TimeLog::class)->orderByDesc('work_date')->orderByDesc('id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(TaskStatusHistory::class)->orderBy('moved_at')->orderBy('id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->orderByDesc('id');
    }

    public function fieldValues(): HasMany
    {
        return $this->hasMany(CustomFieldValue::class);
    }

    /** Kode tugas, mis. WEB-12. */
    public function key(): string
    {
        return ($this->relationLoaded('project') ? $this->project->key : Project::whereKey($this->project_id)->value('key')).'-'.$this->number;
    }

    public function isDone(): bool
    {
        return $this->column?->category === 'done';
    }

    public function isOverdue(): bool
    {
        return $this->due_date && ! $this->isDone() && $this->due_date->isBefore(today());
    }

    public function typeMeta(): array
    {
        return config('devflow.types.'.$this->type) ?? config('devflow.types.task');
    }

    public function priorityMeta(): array
    {
        return config('devflow.priorities.'.$this->priority) ?? config('devflow.priorities.medium');
    }

    /** Berapa hari tugas berada di kolomnya sekarang. */
    public function daysInColumn(): int
    {
        return (int) ($this->column_entered_at ?? $this->created_at)->diffInDays(now());
    }
}
