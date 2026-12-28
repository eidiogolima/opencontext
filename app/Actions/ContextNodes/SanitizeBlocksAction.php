<?php

declare(strict_types=1);

namespace App\Actions\ContextNodes;

class SanitizeBlocksAction
{
    public const TYPES = ['paragraph', 'h1', 'h2', 'h3', 'bullet', 'number', 'todo', 'quote', 'code', 'callout', 'divider'];

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<int, array<string, mixed>>
     */
    public function handle(array $blocks): array
    {
        $clean = [];

        foreach ($blocks as $block) {
            $type = (string) ($block['type'] ?? 'paragraph');
            $type = in_array($type, self::TYPES, true) ? $type : 'paragraph';
            $text = (string) preg_replace('/<(\/?)strike\b[^>]*>/i', '<$1s>', (string) ($block['text'] ?? ''));

            $text = $type === 'code'
                ? strip_tags($text)
                : strip_tags($text, '<b><i><u><s><code><br>');
            $text = (string) preg_replace('/<(b|i|u|s|code|br)\b[^>]*?>/i', '<$1>', $text);

            $clean[] = [
                'id' => substr((string) ($block['id'] ?? bin2hex(random_bytes(6))), 0, 64),
                'type' => $type,
                'text' => $type === 'divider' ? '' : $text,
                'checked' => (bool) ($block['checked'] ?? false),
            ];
        }

        return $clean;
    }
}
