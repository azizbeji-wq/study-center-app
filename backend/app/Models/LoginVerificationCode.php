<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginVerificationCode extends Model
{
    protected $fillable = [
        'user_id',
        'channel',
        'phone',
        'challenge_token',
        'code_hash',
        'code_lookup',
        'attempts',
        'expires_at',
        'verified_at',
        'consumed_at',
        'ip_address',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
        'consumed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
