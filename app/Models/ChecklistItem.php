<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistItem extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['done' => 'bool'];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
