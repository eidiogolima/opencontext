<?php

declare(strict_types=1);

namespace App\Actions\Rag;

use App\Enums\ContextNodeType;
use App\Models\ContextBase;
use App\Models\ContextChunk;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Hybrid retrieval over the passages of a user's context bases: keyword
 * matching, plus semantic similarity when embeddings are configured, merged
 * with reciprocal rank fusion.
 */
class SearchContextAction
{
    private const RRF_K = 60;

    public function __construct(private readonly EmbedTextsAction $embed) {}

    /**
     * @return array{mode: string, results: array<int, array<string, mixed>>}
     */
    public function handle(User $user, string $query, ?ContextBase $base = null, ?int $limit = null, string $mode = 'hybrid'): array
    {
        $query = trim($query);
        $limit = max(1, min($limit ?? (int) config('rag.search.default_limit'), (int) config('rag.search.max_limit')));

        if ($query === '') {
            return ['mode' => 'keyword', 'results' => []];
        }

        $baseIds = $base !== null
            ? [$base->id]
            : ContextBase::query()->accessibleTo($user)->pluck('id')->all();

        if ($baseIds === []) {
            return ['mode' => 'keyword', 'results' => []];
        }

        // $mode is 'hybrid' (default), or 'keyword' / 'semantic' to isolate one
        // ranking, which the rag:benchmark command uses.
        $keyword = $mode === 'semantic' ? [] : $this->keywordRanking($baseIds, $query);
        $semantic = $mode === 'keyword' ? null : $this->semanticRanking($baseIds, $query);

        $scores = [];

        foreach ([$keyword, $semantic ?? []] as $ranking) {
            foreach (array_values($ranking) as $rank => $chunkId) {
                $scores[$chunkId] = ($scores[$chunkId] ?? 0.0) + 1.0 / (self::RRF_K + $rank + 1);
            }
        }

        arsort($scores);
        $topIds = array_slice(array_keys($scores), 0, $limit);

        return [
            'mode' => $semantic === null ? 'keyword' : ($mode === 'semantic' ? 'semantic' : 'hybrid'),
            'results' => $this->hydrate($topIds, $scores),
        ];
    }

    /**
     * @param  array<int, int>  $baseIds
     * @return array<int, int> Chunk ids, best first
     */
    private function keywordRanking(array $baseIds, string $query): array
    {
        $candidates = (int) config('rag.search.candidates');
        $terms = $this->terms($query);

        if ($terms === []) {
            return [];
        }

        if (DB::getDriverName() === 'pgsql') {
            $tsQuery = implode(' | ', $terms);

            $ids = ContextChunk::query()
                ->whereIn('context_base_id', $baseIds)
                ->whereRaw("to_tsvector('simple', content) @@ to_tsquery('simple', ?)", [$tsQuery])
                ->orderByRaw("ts_rank(to_tsvector('simple', content), to_tsquery('simple', ?)) DESC", [$tsQuery])
                ->limit($candidates)
                ->pluck('id')
                ->all();

            if ($ids !== []) {
                return $ids;
            }
        }

        if (DB::getDriverName() === 'mysql') {
            $ids = ContextChunk::query()
                ->whereIn('context_base_id', $baseIds)
                ->whereRaw('MATCH(content) AGAINST (? IN NATURAL LANGUAGE MODE)', [implode(' ', $terms)])
                ->orderByRaw('MATCH(content) AGAINST (?) DESC', [implode(' ', $terms)])
                ->limit($candidates)
                ->pluck('id')
                ->all();

            if ($ids !== []) {
                return $ids;
            }
        }

        return $this->likeRanking($baseIds, $terms, $candidates);
    }

    /**
     * Portable fallback: ranks by how many distinct query terms a passage has.
     *
     * @param  array<int, int>  $baseIds
     * @param  array<int, string>  $terms
     * @return array<int, int>
     */
    private function likeRanking(array $baseIds, array $terms, int $candidates): array
    {
        $terms = array_slice($terms, 0, 8);

        $query = ContextChunk::query()->whereIn('context_base_id', $baseIds)->where(function ($where) use ($terms): void {
            foreach ($terms as $term) {
                $where->orWhere('content', 'like', '%'.$this->escapeLike($term).'%');
            }
        });

        $scored = [];

        foreach ($query->limit($candidates * 8)->get(['id', 'content']) as $chunk) {
            $haystack = mb_strtolower($chunk->content);
            $score = 0;

            foreach ($terms as $term) {
                $score += substr_count($haystack, $term) > 0 ? 1 + min(substr_count($haystack, $term), 5) / 10 : 0;
            }

            $scored[$chunk->id] = $score;
        }

        arsort($scored);

        return array_slice(array_keys($scored), 0, $candidates);
    }

    /**
     * @param  array<int, int>  $baseIds
     * @return array<int, int>|null Chunk ids, best first; null when embeddings are off or failed
     */
    private function semanticRanking(array $baseIds, string $query): ?array
    {
        if (! $this->embed->enabled()) {
            return null;
        }

        try {
            $queryVector = $this->embed->handle([$query])[0] ?? null;
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }

        if ($queryVector === null) {
            return null;
        }

        if (DB::getDriverName() === 'pgsql') {
            $literal = EmbedTextsAction::toVectorLiteral($queryVector);

            return ContextChunk::query()
                ->whereIn('context_base_id', $baseIds)
                ->whereNotNull('embedding_vec')
                ->whereRaw('vector_dims(embedding_vec) = ?', [count($queryVector)])
                ->whereRaw('(embedding_vec <=> ?::vector) <= ?', [$literal, 1 - (float) config('rag.search.min_similarity')])
                ->orderByRaw('embedding_vec <=> ?::vector', [$literal])
                ->limit((int) config('rag.search.candidates'))
                ->pluck('id')
                ->all();
        }

        $queryNorm = $this->norm($queryVector);
        $scored = [];

        $rows = ContextChunk::query()
            ->whereIn('context_base_id', $baseIds)
            ->whereNotNull('embedding')
            ->limit((int) config('rag.search.max_semantic_chunks'))
            ->cursor();

        foreach ($rows as $row) {
            $vector = EmbedTextsAction::unpack((string) $row->embedding);

            if (count($vector) !== count($queryVector)) {
                continue;
            }

            $dot = 0.0;
            foreach ($vector as $i => $value) {
                $dot += $value * $queryVector[$i];
            }

            $norm = $this->norm($vector) * $queryNorm;
            $similarity = $norm > 0 ? $dot / $norm : 0.0;

            if ($similarity >= (float) config('rag.search.min_similarity')) {
                $scored[$row->id] = $similarity;
            }
        }

        arsort($scored);

        return array_slice(array_keys($scored), 0, (int) config('rag.search.candidates'));
    }

    /**
     * @param  array<int, float>  $vector
     */
    private function norm(array $vector): float
    {
        $sum = 0.0;
        foreach ($vector as $value) {
            $sum += $value * $value;
        }

        return sqrt($sum);
    }

    /**
     * @return array<int, string>
     */
    private function terms(string $query): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter($words, fn (string $word): bool => mb_strlen($word) >= 2)));
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    /**
     * @param  array<int, int|string>  $ids
     * @param  array<int|string, float>  $scores
     * @return array<int, array<string, mixed>>
     */
    private function hydrate(array $ids, array $scores): array
    {
        if ($ids === []) {
            return [];
        }

        /** @var Collection<int, ContextChunk> $chunks */
        $chunks = ContextChunk::query()
            ->with(['contextNode:id,name,type,context_base_id,parent_id', 'contextBase:id,name'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $results = [];

        foreach ($ids as $id) {
            $chunk = $chunks->get($id);

            if ($chunk === null || $chunk->contextNode === null || $chunk->contextBase === null) {
                continue;
            }

            $results[] = [
                'score' => round((float) ($scores[$id] ?? 0.0), 5),
                'content' => $chunk->content,
                'heading' => $chunk->heading,
                'position' => $chunk->position,
                'document' => [
                    'id' => $chunk->contextNode->id,
                    'name' => $chunk->contextNode->name,
                    'type' => $chunk->contextNode->type->value,
                ],
                'base' => [
                    'id' => $chunk->contextBase->id,
                    'name' => $chunk->contextBase->name,
                ],
                'url' => $chunk->contextNode->type === ContextNodeType::Page
                    ? route('context-bases.nodes.show', [$chunk->contextBase->id, $chunk->contextNode->id])
                    : route('context-bases.nodes.file', [$chunk->contextBase->id, $chunk->contextNode->id]),
                'excerpt' => Str::limit($chunk->content, 240),
            ];
        }

        return $results;
    }
}
