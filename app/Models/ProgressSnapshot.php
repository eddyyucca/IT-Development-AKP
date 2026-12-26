<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgressSnapshot extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['snap_date' => 'date:Y-m-d', 'per_column' => 'array', 'total_points' => 'float', 'done_points' => 'float', 'sprint_remaining' => 'float'];
}
