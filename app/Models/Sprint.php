<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sprint extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['start_date' => 'date:Y-m-d', 'end_date' => 'date:Y-m-d', 'started_at' => 'datetime', 'closed_at' => 'datetime'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function retros(): HasMany
    {
        return $this->hasMany(Retrospective::class);
    }

    public function statusLabel(): string
    {
        return ['planned' => 'Direncanakan', 'active' => 'Berjalan', 'closed' => 'Selesai'][$this->status] ?? $this->status;
    }

    public function statusColor(): string
    {
        return ['planned' => 'secondary', 'active' => 'primary', 'closed' => 'success'][$this->status] ?? 'secondary';
    }
}
