<?php

declare(strict_types=1);

namespace App\Actions\Rag;

/**
 * Splits text into overlapping passages, remembering the closest heading.
 */
class ChunkTextAction
{
    /**
     * @return array<int, array{content: string, heading: string|null}>
     */
    public function handle(string $text, ?int $size = null, ?int $overlap = null): array
    {
        $size ??= (int) config('rag.chunk_size');
        $overlap ??= (int) config('rag.chunk_overlap');
        $size = max(200, $size);
        $overlap = max(0, min($overlap, intdiv($size, 3)));
        $limit = (int) config('rag.max_chunks_per_document');

        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));

        if ($text === '') {
            return [];
        }

        $chunks = [];
        $buffer = '';
        $newChars = 0;
        $heading = null;
        $bufferHeading = null;

        $flush = function () use (&$chunks, &$buffer, &$newChars, &$bufferHeading, $overlap): void {
            $content = trim($buffer);

            if ($content === '' || $newChars === 0) {
                return;
            }

            $chunks[] = ['content' => $content, 'heading' => $bufferHeading];
            $buffer = $this->tail($content, $overlap);
            $newChars = 0;
        };

        foreach (preg_split('/\n{2,}/', $text) ?: [] as $paragraph) {
            $paragraph = trim($paragraph);

            if ($paragraph === '') {
                continue;
            }

            if (preg_match('/^#{1,6}\s+(.+)$/m', $paragraph, $match) === 1 && str_starts_with($paragraph, '#')) {
                $heading = trim($match[1]);
            }

            foreach ($this->splitLong($paragraph, $size) as $piece) {
                if ($buffer !== '' && mb_strlen($buffer) + 2 + mb_strlen($piece) > $size && $newChars > 0) {
                    $flush();
                    $bufferHeading = $heading;
                }

                if ($buffer === '' || $newChars === 0) {
                    $bufferHeading = $heading;
                }

                $buffer .= ($buffer === '' ? '' : "\n\n").$piece;
                $newChars += mb_strlen($piece);
            }

            if (count($chunks) >= $limit) {
                return array_slice($chunks, 0, $limit);
            }
        }

        $flush();

        return array_slice($chunks, 0, $limit);
    }

    /**
     * @return array<int, string>
     */
    private function splitLong(string $paragraph, int $size): array
    {
        if (mb_strlen($paragraph) <= $size) {
            return [$paragraph];
        }

        $pieces = [];
        $offset = 0;
        $length = mb_strlen($paragraph);

        while ($offset < $length) {
            $slice = mb_substr($paragraph, $offset, $size);

            if ($offset + $size < $length) {
                $cut = max(
                    (int) mb_strrpos($slice, "\n"),
                    (int) mb_strrpos($slice, '. '),
                    (int) mb_strrpos($slice, ' '),
                );

                if ($cut > intdiv($size, 2)) {
                    $slice = mb_substr($slice, 0, $cut + 1);
                }
            }

            $piece = trim($slice);

            if ($piece !== '') {
                $pieces[] = $piece;
            }

            $offset += max(1, mb_strlen($slice));
        }

        return $pieces;
    }

    private function tail(string $content, int $overlap): string
    {
        if ($overlap === 0 || mb_strlen($content) <= $overlap) {
            return '';
        }

        $tail = mb_substr($content, -$overlap);
        $space = mb_strpos($tail, ' ');

        return trim($space === false ? $tail : mb_substr($tail, $space + 1));
    }
}
