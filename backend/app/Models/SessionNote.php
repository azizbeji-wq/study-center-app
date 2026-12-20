<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCenter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionNote extends Model
{
    use HasFactory, BelongsToCenter;

    protected $fillable = [
        'center_id',
        'teacher_id',
        'group_id',
        'session_date',
        'summary',
        'homework',
    ];

    protected $casts = [
        'session_date' => 'date:Y-m-d',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }
}
