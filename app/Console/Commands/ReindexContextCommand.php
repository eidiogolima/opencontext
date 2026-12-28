<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Rag\IndexContextNodeAction;
use App\Enums\ContextNodeType;
use App\Models\ContextNode;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('rag:reindex
    {--base= : Only this context base id}
    {--pending : Only documents that are not indexed yet}
    {--force : Rebuild even when the content did not change}')]
#[Description('Extract, split and embed pages and files so they can be searched')]
class ReindexContextCommand extends Command
{
    public function handle(IndexContextNodeAction $indexNode): int
    {
        $query = ContextNode::query()->where('type', '!=', ContextNodeType::Folder->value);

        if ($this->option('base')) {
            $query->where('context_base_id', (int) $this->option('base'));
        }

        if ($this->option('pending')) {
            $query->where(fn ($where) => $where->whereNull('index_status')->orWhereIn('index_status', ['pending', 'failed']));
        }

        $count = 0;

        $query->orderBy('id')->each(function (ContextNode $node) use ($indexNode, &$count): void {
            $indexNode->handle($node, (bool) $this->option('force'));
            $this->line("#{$node->id} {$node->name}: {$node->index_status}");
            $count++;
        });

        $this->info("Processed {$count} document(s).");

        return self::SUCCESS;
    }
}
