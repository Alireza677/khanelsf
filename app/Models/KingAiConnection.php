<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class KingAiConnection extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['scopes' => 'array', 'allowed_tools' => 'array', 'record_grants' => 'array',
            'pending_until' => 'immutable_datetime', 'expires_at' => 'immutable_datetime',
            'authorized_at' => 'immutable_datetime', 'connected_at' => 'immutable_datetime',
            'last_activity_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
