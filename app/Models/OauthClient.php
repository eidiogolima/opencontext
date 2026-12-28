<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A public OAuth client registered dynamically (RFC 7591).
 *
 * @property int $id
 * @property string $client_id
 * @property string $name
 * @property array<int, string> $redirect_uris
 */
#[Fillable(['client_id', 'name', 'redirect_uris'])]
class OauthClient extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['redirect_uris' => 'array'];
    }
}
