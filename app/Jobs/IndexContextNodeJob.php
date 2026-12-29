<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Rag\IndexContextNodeAction;
use App\Models\ContextNode;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Indexes one page or file on the queue worker, so uploads and edits return at
 * once and slow work (large PDFs, OCR) never blocks a web request. Only one
 * waiting job per document is kept: it always reads the latest content.
 */
class IndexContextNodeJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 900;

    public int $uniqueFor = 600;

    public function __construct(public int $nodeId, public bool $force = false) {}

    public function uniqueId(): string
    {
        return $this->nodeId.':'.(int) $this->force;
    }

    public static function enqueue(ContextNode $node, bool $force = false): void
    {
        dispatch(new self($node->id, $force));
    }

    public function handle(IndexContextNodeAction $index): void
    {
        $node = ContextNode::query()->find($this->nodeId);

        if ($node !== null) {
            $index->handle($node, $this->force);
        }
    }

    public function failed(Throwable $exception): void
    {
        ContextNode::query()->whereKey($this->nodeId)->update([
            'index_status' => 'failed',
            'index_error' => mb_substr($exception->getMessage(), 0, 250),
        ]);
    }
}
