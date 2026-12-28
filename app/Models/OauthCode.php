<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A single-use authorization code, stored hashed.
 *
 * @property int $id
 * @property string $code_hash
 * @property string $client_id
 * @property int $user_id
 * @property string $redirect_uri
 * @property string $code_challenge
 * @property Carbon $expires_at
 */
#[Fillable(['code_hash', 'client_id', 'user_id', 'redirect_uri', 'code_challenge', 'expires_at'])]
class OauthCode extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
