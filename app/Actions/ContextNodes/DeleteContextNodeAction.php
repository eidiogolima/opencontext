<?php

declare(strict_types=1);

namespace App\Actions\ContextNodes;

use App\Models\ContextNode;
use Illuminate\Support\Facades\Storage;

class DeleteContextNodeAction
{
    public function handle(ContextNode $node): void
    {
        $paths = [];
        $level = [$node->id];
        $paths[] = $node->path;

        while ($level !== []) {
            $children = ContextNode::query()->whereIn('parent_id', $level)->get(['id', 'path']);
            foreach ($children as $child) {
                $paths[] = $child->path;
            }
            $level = $children->pluck('id')->all();
        }

        $node->delete();

        Storage::disk('local')->delete(array_values(array_filter($paths)));
    }
}
