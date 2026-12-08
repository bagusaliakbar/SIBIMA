<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Passkey extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'credential_id',
        'public_key_pem',
        'algorithm',
        'sign_count',
        'transports',
        'last_used_at',
    ];

    protected $hidden = [
        'public_key_pem',
    ];

    protected $casts = [
        'algorithm' => 'integer',
        'sign_count' => 'integer',
        'transports' => 'array',
        'last_used_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
