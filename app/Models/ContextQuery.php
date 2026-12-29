<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One search made by a person or an agent, kept to power the dashboard.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $context_base_id
 * @property int|null $api_token_id
 * @property string $channel web, api or mcp
 * @property string $agent
 * @property string $query
 * @property string $mode
 * @property int $results_count
 * @property string|null $top_source
 * @property int $duration_ms
 * @property Carbon|null $created_at
 */
#[Fillable(['user_id', 'context_base_id', 'api_token_id', 'channel', 'agent', 'query', 'mode', 'results_count', 'top_source', 'duration_ms'])]
class ContextQuery extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
