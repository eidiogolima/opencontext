<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\ContextNode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ContextNode
 */
class ContextNodeResource extends JsonResource
{
    /**
     * @return array<string, int|string|null>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'type' => $this->type->value,
            'name' => $this->name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            'index_status' => $this->index_status,
            'index_error' => $this->index_error,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
