<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AutomationRule extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['active' => 'bool'];
}
