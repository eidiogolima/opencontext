<?php

declare(strict_types=1);

namespace App\Actions\ContextNodes;

use App\Enums\ContextNodeType;
use App\Models\ContextBase;
use App\Models\ContextNode;

class CreateContextNodeAction
{
    public function handle(ContextBase $contextBase, ContextNodeType $type, string $name, ?int $parentId): ContextNode
    {
        return $contextBase->contextNodes()->create([
            'parent_id' => $parentId,
            'type' => $type,
            'name' => $name,
            'content' => $type === ContextNodeType::Page
                ? [['id' => bin2hex(random_bytes(6)), 'type' => 'paragraph', 'text' => '', 'checked' => false]]
                : null,
        ]);
    }
}
