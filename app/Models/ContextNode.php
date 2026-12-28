<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContextNodeType;
use Database\Factories\ContextNodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $context_base_id
 * @property int|null $parent_id
 * @property ContextNodeType $type
 * @property string $name
 * @property array<int, array<string, mixed>>|null $content
 * @property string|null $path
 * @property string|null $mime_type
 * @property int|null $size
 * @property string|null $index_status
 * @property string|null $index_error
 * @property string|null $index_hash
 * @property Carbon|null $indexed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['context_base_id', 'parent_id', 'type', 'name', 'content', 'path', 'mime_type', 'size', 'index_status', 'index_error', 'index_hash', 'indexed_at'])]
class ContextNode extends Model
{
    /** @use HasFactory<ContextNodeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ContextNodeType::class,
            'content' => 'array',
            'size' => 'integer',
            'indexed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ContextBase, $this>
     */
    public function contextBase(): BelongsTo
    {
        return $this->belongsTo(ContextBase::class);
    }

    /**
     * @return BelongsTo<ContextNode, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<ContextNode, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return HasMany<ContextChunk, $this>
     */
    public function chunks(): HasMany
    {
        return $this->hasMany(ContextChunk::class);
    }
}
