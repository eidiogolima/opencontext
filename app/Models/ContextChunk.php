<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $context_base_id
 * @property int $context_node_id
 * @property int $position
 * @property string|null $heading
 * @property string $content
 * @property string|null $embedding Base64 of packed float32 values
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['context_base_id', 'context_node_id', 'position', 'heading', 'content', 'embedding'])]
class ContextChunk extends Model
{
    /**
     * @return BelongsTo<ContextNode, $this>
     */
    public function contextNode(): BelongsTo
    {
        return $this->belongsTo(ContextNode::class);
    }

    /**
     * @return BelongsTo<ContextBase, $this>
     */
    public function contextBase(): BelongsTo
    {
        return $this->belongsTo(ContextBase::class);
    }
}
