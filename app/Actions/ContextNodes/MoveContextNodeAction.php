<?php

declare(strict_types=1);

namespace App\Actions\ContextNodes;

use App\Models\ContextNode;

class MoveContextNodeAction
{
    /**
     * Moves a node into a folder (or the top level when $parentId is null).
     * The destination must already be a folder of the same base.
     *
     * @return bool False when it would put a folder inside itself.
     */
    public function handle(ContextNode $node, ?int $parentId): bool
    {
        if ($parentId !== null && $this->isInside($node, $parentId)) {
            return false;
        }

        if ($node->parent_id !== $parentId) {
            $node->update(['parent_id' => $parentId]);
        }

        return true;
    }

    /**
     * Whether $folderId is the node itself or one of its descendants.
     */
    private function isInside(ContextNode $node, int $folderId): bool
    {
        $currentId = $folderId;

        for ($guard = 0; $currentId !== null && $guard < 100; $guard++) {
            if ($currentId === $node->id) {
                return true;
            }

            $currentId = ContextNode::query()->whereKey($currentId)->value('parent_id');
        }

        return false;
    }
}
