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
 * Returns null when the format cannot be read (Office files).
 */
class ExtractNodeTextAction
{
    private const TEXT_EXTENSIONS = ['txt', 'md', 'csv', 'json'];

    private const IMAGE_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif'];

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

        return $extension === 'pdf'
            || in_array($extension, self::TEXT_EXTENSIONS, true)
            || (in_array($extension, self::IMAGE_EXTENSIONS, true) && (bool) config('rag.ocr.enabled'));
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

        if (in_array($extension, self::IMAGE_EXTENSIONS, true) && config('rag.ocr.enabled')) {
            return $this->normalizeText($this->ocrImage($fullPath));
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
        $text = trim((string) preg_replace("/\f+/", "\n\n", $text));

        // Almost no text: it is probably a scan, so read the pages as images.
        if (config('rag.ocr.enabled') && mb_strlen((string) preg_replace('/\s+/u', '', $text)) < (int) config('rag.ocr.min_chars')) {
            try {
                $scanned = $this->ocrPdf($fullPath);
            } catch (RuntimeException $exception) {
                // Keep the little text there is; fail only when there is nothing at all.
                if ($text === '') {
                    throw $exception;
                }

                $scanned = '';
            }

            if ($scanned !== '') {
                return $scanned;
            }
        }

        return $text;
    }

    /**
     * Renders every page of a PDF to an image and reads it with Tesseract.
     */
    private function ocrPdf(string $fullPath): string
    {
        $directory = sys_get_temp_dir().'/oc-ocr-'.bin2hex(random_bytes(6));
        mkdir($directory, 0700, true);

        try {
            $render = new Process([
                (string) config('rag.ocr.pdftoppm_binary'),
                '-r', (string) (int) config('rag.ocr.dpi'),
                '-l', (string) (int) config('rag.ocr.max_pages'),
                '-png', $fullPath, $directory.'/page',
            ]);
            $render->setTimeout((float) config('rag.ocr.page_timeout') * 5);
            $this->run($render, 'PDF pages could not be rendered for OCR.');

            $pages = glob($directory.'/page-*.png') ?: [];
            natsort($pages);
            $text = '';

            foreach ($pages as $page) {
                $text .= $this->ocrImage($page)."\n\n";

                if (strlen($text) >= (int) config('rag.max_text_bytes')) {
                    break;
                }
            }

            return $this->normalizeText(mb_strcut($text, 0, (int) config('rag.max_text_bytes')));
        } finally {
            array_map('unlink', glob($directory.'/*') ?: []);
            @rmdir($directory);
        }
    }

    private function ocrImage(string $imagePath): string
    {
        $languages = (string) config('rag.ocr.languages');

        try {
            return $this->tesseract($imagePath, $languages);
        } catch (RuntimeException $exception) {
            // A missing language pack should not make the whole document fail.
            if ($languages === 'eng') {
                throw $exception;
            }

            return $this->tesseract($imagePath, 'eng');
        }
    }

    private function tesseract(string $imagePath, string $languages): string
    {
        $process = new Process(
            [(string) config('rag.ocr.tesseract_binary'), $imagePath, 'stdout', '-l', $languages, '--psm', '3'],
            null,
            ['OMP_THREAD_LIMIT' => '1'],
        );
        $process->setTimeout((float) config('rag.ocr.page_timeout'));

        return $this->run($process, 'The text could not be read with OCR.');
    }

    private function run(Process $process, string $failure): string
    {
        try {
            $process->run();
        } catch (\Throwable $exception) {
            throw new RuntimeException('OCR is not available on this server.', previous: $exception);
        }

        if (! $process->isSuccessful()) {
            throw new RuntimeException($process->getExitCode() === 127 ? 'OCR is not available on this server.' : $failure);
        }

        return $process->getOutput();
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
