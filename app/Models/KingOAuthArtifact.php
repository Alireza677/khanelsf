<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class KingOAuthArtifact extends Model
{
    protected $table = 'king_oauth_artifacts';

    protected $guarded = ['id'];

    protected $hidden = ['secret_hash', 'challenge'];

    protected function casts(): array
    {
        return ['scopes' => 'array', 'expires_at' => 'immutable_datetime', 'used_at' => 'immutable_datetime'];
    }
}
