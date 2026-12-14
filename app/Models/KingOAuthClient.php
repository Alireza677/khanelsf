<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class KingOAuthClient extends Model
{
    protected $table = 'king_oauth_clients';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['redirect_uris' => 'array'];
    }
}
