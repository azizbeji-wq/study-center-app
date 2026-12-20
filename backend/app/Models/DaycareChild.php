<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCenter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DaycareChild extends Model
{
    use HasFactory, SoftDeletes, BelongsToCenter;

    protected $guarded = ['id'];

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
