<?php

declare(strict_types=1);

namespace App\Actions\Rag;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Calls an OpenAI-compatible embeddings endpoint. Vectors are stored as
 * base64 of packed float32 values to keep the database small.
 */
class EmbedTextsAction
{
    public function enabled(): bool
    {
        return (bool) config('rag.embeddings.enabled');
    }

    /**
     * @param  array<int, string>  $texts
     * @return array<int, array<int, float>>
     */
    public function handle(array $texts): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException('Embeddings are not configured.');
        }

        $vectors = [];

        foreach (array_chunk(array_values($texts), (int) config('rag.embeddings.batch_size')) as $batch) {
            $apiKey = (string) config('rag.embeddings.api_key');

            $response = ($apiKey !== '' ? Http::withToken($apiKey) : Http::withHeaders([]))
                ->acceptJson()
                ->timeout((int) config('rag.embeddings.timeout'))
                ->retry(2, 500, throw: false)
                ->post(config('rag.embeddings.base_url').'/embeddings', [
                    'model' => config('rag.embeddings.model'),
                    'input' => array_map(fn (string $text): string => mb_substr($text, 0, 6000), $batch),
                ]);

            if (! $response->successful()) {
                throw new RuntimeException('The embeddings service answered with status '.$response->status().'.');
            }

            /** @var array<int, array{index?: int, embedding: array<int, float>}> $data */
            $data = $response->json('data') ?? [];

            if (count($data) !== count($batch)) {
                throw new RuntimeException('The embeddings service returned an unexpected number of vectors.');
            }

            usort($data, fn (array $a, array $b): int => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));

            foreach ($data as $item) {
                $vectors[] = array_map('floatval', $item['embedding']);
            }
        }

        return $vectors;
    }

    /**
     * pgvector text format, e.g. [0.1,0.2].
     *
     * @param  array<int, float>  $vector
     */
    public static function toVectorLiteral(array $vector): string
    {
        return '['.implode(',', array_map(fn (float $value): string => rtrim(rtrim(sprintf('%.8F', $value), '0'), '.') ?: '0', $vector)).']';
    }

    /**
     * @param  array<int, float>  $vector
     */
    public static function pack(array $vector): string
    {
        return base64_encode(pack('g*', ...$vector));
    }

    /**
     * @return array<int, float>
     */
    public static function unpack(string $encoded): array
    {
        $values = unpack('g*', (string) base64_decode($encoded, true));

        return $values === false ? [] : array_values($values);
    }
}
