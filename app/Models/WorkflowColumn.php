<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkflowColumn extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['require_assignee' => 'bool', 'require_checklist' => 'bool', 'lead_only' => 'bool'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'column_id')->orderBy('position');
    }

    public function isDone(): bool
    {
        return $this->category === 'done';
    }
}
