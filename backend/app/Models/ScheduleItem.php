<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCenter;
use Illuminate\Database\Eloquent\Model;

class ScheduleItem extends Model
{
    use BelongsToCenter;

    protected $fillable = ['center_id', 'day', 'time', 'subject', 'teacher', 'level', 'room', 'group_name'];
}
