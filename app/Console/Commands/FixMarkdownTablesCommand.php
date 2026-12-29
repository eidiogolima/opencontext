<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ContextNodeType;
use App\Jobs\IndexContextNodeJob;
use App\Models\ContextNode;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('context:fix-tables')]
#[Description('Turn Markdown tables left as plain text in pages into readable list blocks (idempotent)')]
class FixMarkdownTablesCommand extends Command
{
    public function handle(): int
    {
        $fixed = 0;

        ContextNode::query()->where('type', ContextNodeType::Page->value)->orderBy('id')->each(function (ContextNode $node) use (&$fixed): void {
            $blocks = is_array($node->content) ? array_values($node->content) : [];
            $out = [];
            $header = null;
            $changed = false;

            foreach ($blocks as $i => $block) {
                $text = trim((string) ($block['text'] ?? ''));

                if (($block['type'] ?? '') !== 'paragraph' || ! $this->isRow($text)) {
                    $header = null;
                    $out[] = $block;

                    continue;
                }

                $changed = true;
                $cells = $this->cells($text);

                if ($this->isSeparator($text)) {
                    continue;
                }

                $next = trim((string) ($blocks[$i + 1]['text'] ?? ''));

                if ($header === null && $this->isSeparator($next)) {
                    $header = $cells;
                    $out[] = ['id' => $block['id'] ?? bin2hex(random_bytes(6)), 'type' => 'paragraph', 'text' => implode(' · ', array_map(fn (string $c): string => '<b>'.$c.'</b>', array_filter($cells, fn (string $c): bool => $c !== ''))), 'checked' => false];

                    continue;
                }

                $parts = [];

                foreach ($cells as $n => $cell) {
                    if ($cell === '') {
                        continue;
                    }

                    $label = $n > 0 && ! empty($header[$n]) ? $header[$n].': ' : '';
                    $parts[] = $n === 0 ? '<b>'.$cell.'</b>' : $label.$cell;
                }

                $out[] = ['id' => $block['id'] ?? bin2hex(random_bytes(6)), 'type' => 'bullet', 'text' => implode(' — ', $parts), 'checked' => false];
            }

            if ($changed) {
                $node->update(['content' => $out]);
                IndexContextNodeJob::enqueue($node);
                $fixed++;
                $this->line("Fixed #{$node->id} {$node->name}");
            }
        });

        $this->info("Done. {$fixed} page(s) fixed.");

        return self::SUCCESS;
    }

    private function isRow(string $text): bool
    {
        return strlen($text) > 2 && str_starts_with($text, '|') && str_ends_with($text, '|');
    }

    private function isSeparator(string $text): bool
    {
        return $this->isRow($text) && preg_match('/^\|[\s:|-]+\|$/', $text) === 1 && str_contains($text, '-');
    }

    /**
     * @return list<string>
     */
    private function cells(string $text): array
    {
        return array_map('trim', explode('|', substr($text, 1, -1)));
    }
}
