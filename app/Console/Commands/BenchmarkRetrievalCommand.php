<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\ContextBases\CreateContextBaseAction;
use App\Actions\ContextNodes\CreateContextNodeAction;
use App\Actions\Rag\EmbedTextsAction;
use App\Actions\Rag\IndexContextNodeAction;
use App\Actions\Rag\SearchContextAction;
use App\Enums\ContextNodeType;
use App\Models\ContextBase;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

#[Signature('rag:benchmark
    {--dataset=benchmarks/handbook-en.json : Dataset file (documents and questions with the expected document)}
    {--modes=keyword,semantic,hybrid : Rankings to compare}
    {--json : Print the result as JSON}')]
#[Description('Measure retrieval quality (hit rate and MRR) of keyword, semantic and hybrid search on a dataset')]
class BenchmarkRetrievalCommand extends Command
{
    private const DEPTH = 10;

    public function handle(
        CreateContextBaseAction $createBase,
        CreateContextNodeAction $createNode,
        IndexContextNodeAction $indexNode,
        SearchContextAction $search,
        EmbedTextsAction $embed,
    ): int {
        $path = (string) $this->option('dataset');
        $path = is_file($path) ? $path : base_path($path);

        if (! is_file($path)) {
            $this->error("Dataset not found: {$path}");

            return self::FAILURE;
        }

        /** @var array{name?: string, documents: list<array{id: string, title: string, text: string}>, queries: list<array{query: string, expected: string, category?: string}>} $dataset */
        $dataset = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        $modes = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('modes')))));

        if (! $embed->enabled()) {
            $modes = array_values(array_diff($modes, ['semantic', 'hybrid']));
            $this->option('json') || $this->warn('Embeddings are not configured: only keyword search is measured. Set RAG_EMBEDDINGS_URL (and a key if needed) to compare all modes.');
        }

        // Everything is created for a throwaway user and removed at the end.
        $user = User::query()->forceCreate([
            'name' => 'Benchmark',
            'email' => 'benchmark-'.Str::lower(Str::random(10)).'@example.invalid',
            'password' => Hash::make(Str::random(40)),
            'email_verified_at' => now(),
        ]);

        try {
            $base = $createBase->handle($user, ['name' => 'Benchmark', 'description' => null, 'color' => 'lilac']);
            $nodeToDoc = [];

            $this->option('json') || $this->line('Indexing '.count($dataset['documents']).' documents...');

            foreach ($dataset['documents'] as $doc) {
                $node = $createNode->handle($base, ContextNodeType::Page, $doc['title'], null);
                $node->update(['content' => $this->blocks($doc['text'])]);
                $indexNode->handle($node->refresh(), true);
                $nodeToDoc[$node->id] = $doc['id'];

                if ($node->refresh()->index_status !== 'indexed') {
                    $this->warn("Document {$doc['id']} was not indexed: ".($node->index_error ?? $node->index_status));
                }
            }

            $this->option('json') || $this->line('Running '.count($dataset['queries']).' questions...');

            $report = [];

            foreach ($modes as $mode) {
                $report[$mode] = $this->measure($search, $user, $base, $dataset['queries'], $nodeToDoc, $mode);
            }
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            if (isset($user)) {
                $user->ownedTeams()->each(fn ($team) => $team->delete());
                $user->delete();
            }
        }

        $payload = [
            'dataset' => $dataset['name'] ?? basename($path),
            'documents' => count($dataset['documents']),
            'questions' => count($dataset['queries']),
            'embedding_model' => $embed->enabled() ? (string) config('rag.embeddings.model') : null,
            'min_similarity' => (float) config('rag.search.min_similarity'),
            'results' => $report,
        ];

        if ($this->option('json')) {
            $this->line((string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->printTable($payload);

        return self::SUCCESS;
    }

    /**
     * @param  list<array{query: string, expected: string, category?: string}>  $queries
     * @param  array<int, string>  $nodeToDoc
     * @return array<string, array<string, float|int>>
     */
    private function measure(SearchContextAction $search, User $user, ContextBase $base, array $queries, array $nodeToDoc, string $mode): array
    {
        $groups = ['all' => []];

        foreach ($queries as $item) {
            $started = hrtime(true);
            $found = $search->handle($user, $item['query'], $base, 25, $mode);
            $millis = (hrtime(true) - $started) / 1e6;

            $docs = [];

            foreach ($found['results'] as $result) {
                $docId = $nodeToDoc[$result['document']['id']] ?? null;

                if ($docId !== null && ! in_array($docId, $docs, true)) {
                    $docs[] = $docId;
                }
            }

            $rank = array_search($item['expected'], array_slice($docs, 0, self::DEPTH), true);
            $row = ['rank' => $rank === false ? null : $rank + 1, 'ms' => $millis];

            $groups['all'][] = $row;
            $groups[$item['category'] ?? 'all'][] = $row;
        }

        $summary = [];

        foreach ($groups as $name => $rows) {
            $count = count($rows);
            $at = fn (int $k): float => round(count(array_filter($rows, fn (array $r): bool => $r['rank'] !== null && $r['rank'] <= $k)) / $count, 3);

            $summary[$name] = [
                'questions' => $count,
                'hit@1' => $at(1),
                'hit@3' => $at(3),
                'hit@5' => $at(5),
                'mrr' => round(array_sum(array_map(fn (array $r): float => $r['rank'] === null ? 0.0 : 1 / $r['rank'], $rows)) / $count, 3),
                'avg_ms' => round(array_sum(array_column($rows, 'ms')) / $count, 1),
            ];
        }

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function printTable(array $payload): void
    {
        $this->newLine();
        $this->line("Dataset: {$payload['dataset']} ({$payload['documents']} documents, {$payload['questions']} questions)");
        $this->line('Embedding model: '.($payload['embedding_model'] ?? 'none').' | min similarity: '.$payload['min_similarity']);

        $rows = [];

        foreach ($payload['results'] as $mode => $groups) {
            foreach ($groups as $group => $m) {
                $rows[] = [$mode, $group, $m['questions'], $m['hit@1'], $m['hit@3'], $m['hit@5'], $m['mrr'], $m['avg_ms']];
            }
        }

        $this->table(['Mode', 'Group', 'N', 'Hit@1', 'Hit@3', 'Hit@5', 'MRR', 'Avg ms'], $rows);
    }

    /**
     * @return list<array{id: string, type: string, text: string, checked: bool}>
     */
    private function blocks(string $text): array
    {
        $paragraphs = preg_split('/\R{2,}/', trim($text)) ?: [];

        return array_map(fn (string $paragraph): array => [
            'id' => bin2hex(random_bytes(6)),
            'type' => 'paragraph',
            'text' => trim($paragraph),
            'checked' => false,
        ], $paragraphs);
    }
}
