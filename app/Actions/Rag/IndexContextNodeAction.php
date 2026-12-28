<?php

declare(strict_types=1);

namespace App\Actions\Rag;

use App\Enums\ContextNodeType;
use App\Models\ContextNode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Extracts, splits and (when configured) embeds one page or file, replacing
 * its previous passages. Never throws: problems are saved on the node.
 */
class IndexContextNodeAction
{
    public function __construct(
        private readonly ExtractNodeTextAction $extract,
        private readonly ChunkTextAction $chunk,
        private readonly EmbedTextsAction $embed,
    ) {}

    public function handle(ContextNode $node, bool $force = false): void
    {
        if ($node->type === ContextNodeType::Folder) {
            return;
        }

        try {
            if (! $this->extract->supports($node)) {
                $this->clear($node);
                $this->mark($node, 'unsupported', null, null);

                return;
            }

            $text = (string) $this->extract->handle($node);
            $hash = sha1($text.'|'.($this->embed->enabled() ? 'e' : 'k'));

            if (! $force && $node->index_status === 'indexed' && $node->index_hash === $hash) {
                return;
            }

            $pieces = $this->chunk->handle($text);

            if ($pieces === [] || ($node->type === ContextNodeType::Page && trim((string) preg_replace('/^#\s.*$/m', '', $text)) === '')) {
                $this->clear($node);

                if ($node->type === ContextNodeType::Page) {
                    $this->mark($node, 'indexed', null, $hash);

                    return;
                }

                $this->mark($node, 'failed', 'No readable text was found (is it a scanned document?).', null);

                return;
            }

            [$vectors, $warning] = $this->embeddings($pieces);

            DB::transaction(function () use ($node, $pieces, $vectors): void {
                $node->chunks()->delete();
                $now = now();
                $usesVector = DB::getDriverName() === 'pgsql';

                $rows = [];
                foreach ($pieces as $position => $piece) {
                    $rows[] = [
                        'context_base_id' => $node->context_base_id,
                        'context_node_id' => $node->id,
                        'position' => $position,
                        'heading' => $piece['heading'] !== null ? Str::limit($piece['heading'], 250, '') : null,
                        'content' => $piece['content'],
                        'embedding' => isset($vectors[$position]) ? EmbedTextsAction::pack($vectors[$position]) : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ] + ($usesVector ? [
                        'embedding_vec' => isset($vectors[$position]) ? EmbedTextsAction::toVectorLiteral($vectors[$position]) : null,
                    ] : []);
                }

                foreach (array_chunk($rows, 100) as $batch) {
                    DB::table('context_chunks')->insert($batch);
                }
            });

            $this->mark($node, 'indexed', $warning, $hash);
        } catch (Throwable $exception) {
            report($exception);
            $this->mark($node, 'failed', Str::limit($exception->getMessage(), 240, ''), null);
        }
    }

    /**
     * @param  array<int, array{content: string, heading: string|null}>  $pieces
     * @return array{0: array<int, array<int, float>>, 1: string|null}
     */
    private function embeddings(array $pieces): array
    {
        if (! $this->embed->enabled()) {
            return [[], null];
        }

        try {
            return [$this->embed->handle(array_column($pieces, 'content')), null];
        } catch (Throwable $exception) {
            return [[], 'Indexed by keywords only: '.Str::limit($exception->getMessage(), 200, '')];
        }
    }

    private function clear(ContextNode $node): void
    {
        $node->chunks()->delete();
    }

    private function mark(ContextNode $node, string $status, ?string $error, ?string $hash): void
    {
        $node->forceFill([
            'index_status' => $status,
            'index_error' => $error,
            'index_hash' => $hash,
            'indexed_at' => $status === 'indexed' ? now() : null,
        ])->saveQuietly();
    }
}
