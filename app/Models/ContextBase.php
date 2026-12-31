<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ContextBaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $team_id
 * @property string $name
 * @property string|null $description
 * @property string $color
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'team_id', 'name', 'description', 'color'])]
class ContextBase extends Model
{
    /** @use HasFactory<ContextBaseFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Bases of the team the user is currently working in.
     *
     * @param  Builder<ContextBase>  $query
     */
    #[Scope]
    protected function accessibleTo(Builder $query, User $user): void
    {
        $query->where('context_bases.team_id', $user->activeTeamId());
    }

    /**
     * @return HasMany<ContextNode, $this>
     */
    public function contextNodes(): HasMany
    {
        return $this->hasMany(ContextNode::class);
    }

    /**
     * @return HasMany<ContextChunk, $this>
     */
    public function chunks(): HasMany
    {
        return $this->hasMany(ContextChunk::class);
    }
}
