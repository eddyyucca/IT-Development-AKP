<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskStatusHistory extends Model
{
    public $timestamps = false;

    protected $table = 'task_status_history';

    protected $guarded = ['id'];

    protected $casts = ['moved_at' => 'datetime'];

    public function from(): BelongsTo
    {
        return $this->belongsTo(WorkflowColumn::class, 'from_column_id');
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(WorkflowColumn::class, 'to_column_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
