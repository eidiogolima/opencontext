<?php

declare(strict_types=1);

namespace App\Actions\Rag;

use App\Enums\ContextNodeType;
use App\Models\ContextNode;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Turns a page or an uploaded file into plain text (markdown-like).
 *
 * Returns null when the format cannot be read (images, Office files).
 */
class ExtractNodeTextAction
{
    private const TEXT_EXTENSIONS = ['txt', 'md', 'csv', 'json'];

    public function handle(ContextNode $node): ?string
    {
        return match ($node->type) {
            ContextNodeType::Page => $this->fromPage($node),
            ContextNodeType::File => $this->fromFile($node),
            default => null,
        };
    }

    public function supports(ContextNode $node): bool
    {
        if ($node->type === ContextNodeType::Page) {
            return true;
        }

        if ($node->type !== ContextNodeType::File || $node->path === null) {
            return false;
        }

        $extension = strtolower(pathinfo($node->path, PATHINFO_EXTENSION));

        return $extension === 'pdf' || in_array($extension, self::TEXT_EXTENSIONS, true);
    }

    private function fromPage(ContextNode $node): string
    {
        $body = $this->fromBlocks($node->content ?? []);

        return trim("# {$node->name}\n\n{$body}");
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     */
    public function fromBlocks(array $blocks): string
    {
        $lines = [];
        $number = 0;

        foreach ($blocks as $block) {
            $type = (string) ($block['type'] ?? 'paragraph');
            $text = $this->plain((string) ($block['text'] ?? ''), $type === 'code');
            $number = $type === 'number' ? $number + 1 : 0;

            if ($type === 'divider') {
                $lines[] = '---';

                continue;
            }

            if (trim($text) === '') {
                continue;
            }

            $lines[] = match ($type) {
                'h1' => "# {$text}",
                'h2' => "## {$text}",
                'h3' => "### {$text}",
                'bullet' => "- {$text}",
                'number' => "{$number}. {$text}",
                'todo' => (($block['checked'] ?? false) ? '- [x] ' : '- [ ] ').$text,
                'quote', 'callout' => '> '.str_replace("\n", "\n> ", $text),
                'code' => "```\n{$text}\n```",
                default => $text,
            };
        }

        return $this->tidyBlocks($lines);
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function tidyBlocks(array $lines): string
    {
        // Keep list items together and separate other blocks with a blank line.
        $out = '';
        $previousIsList = false;

        foreach ($lines as $line) {
            $isList = (bool) preg_match('/^(- |\d+\. )/', $line);

            if ($out !== '') {
                $out .= ($isList && $previousIsList) ? "\n" : "\n\n";
            }

            $out .= $line;
            $previousIsList = $isList;
        }

        return $out;
    }

    private function plain(string $html, bool $isCode): string
    {
        if ($isCode) {
            return html_entity_decode($html, ENT_QUOTES | ENT_HTML5);
        }

        $text = (string) preg_replace('/<br\s*\/?>/i', "\n", $html);

        return trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5));
    }

    private function fromFile(ContextNode $node): ?string
    {
        if ($node->path === null) {
            return null;
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($node->path)) {
            throw new RuntimeException('The file is missing from storage.');
        }

        $extension = strtolower(pathinfo($node->path, PATHINFO_EXTENSION));
        $fullPath = $disk->path($node->path);

        if ($extension === 'pdf') {
            return $this->fromPdf($fullPath);
        }

        if (! in_array($extension, self::TEXT_EXTENSIONS, true)) {
            return null;
        }

        $raw = (string) file_get_contents($fullPath, false, null, 0, (int) config('rag.max_text_bytes'));

        return $this->normalizeText($raw);
    }

    private function fromPdf(string $fullPath): string
    {
        $process = new Process([(string) config('rag.pdftotext_binary'), '-enc', 'UTF-8', $fullPath, '-']);
        $process->setTimeout((float) config('rag.extract_timeout'));

        try {
            $process->run();
        } catch (\Throwable $exception) {
            throw new RuntimeException('PDF text extraction is not available on this server.', previous: $exception);
        }

        if (! $process->isSuccessful()) {
            $message = $process->getExitCode() === 127
                ? 'PDF text extraction is not available on this server.'
                : 'The PDF could not be read.';

            throw new RuntimeException($message);
        }

        $text = $this->normalizeText(mb_strcut($process->getOutput(), 0, (int) config('rag.max_text_bytes')));

        // Page breaks become paragraph breaks.
        return trim((string) preg_replace("/\f+/", "\n\n", $text));
    }

    private function normalizeText(string $raw): string
    {
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }

        // Drop a byte order mark and control characters, keeping new lines, tabs and page breaks.
        $raw = (string) preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        $raw = (string) preg_replace('/[^\P{C}\n\t\f]+/u', '', $raw);

        return trim(str_replace(["\r\n", "\r"], "\n", $raw));
    }
}
