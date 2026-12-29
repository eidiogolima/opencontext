<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Concerns;

use App\Actions\ContextBases\CreateContextBaseAction;
use App\Actions\ContextBases\UpdateContextBaseAction;
use App\Actions\ContextNodes\CreateContextNodeAction;
use App\Actions\ContextNodes\DeleteContextNodeAction;
use App\Actions\ContextNodes\SanitizeBlocksAction;
use App\Actions\Rag\ExtractNodeTextAction;
use App\Actions\ContextNodes\MoveContextNodeAction;
use App\Jobs\IndexContextNodeJob;
use App\Enums\ContextBaseColor;
use App\Enums\ContextNodeType;
use App\Models\ContextBase;
use App\Models\ContextNode;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Write and management tools of the MCP server. They reuse the same actions
 * as the web app and are always scoped to the authenticated user's bases.
 */
trait McpWriteTools
{
    private const FILE_EXTENSIONS = ['pdf', 'txt', 'md', 'csv', 'json', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'png', 'jpg', 'jpeg', 'webp', 'gif'];

    private const MAX_FILE_BYTES = 10 * 1024 * 1024;

    /**
     * @return array<int, array<string, mixed>>
     */
    private function writeTools(): array
    {
        $write = ['readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => false, 'openWorldHint' => false];
        $update = ['readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false];
        $delete = ['readOnlyHint' => false, 'destructiveHint' => true, 'idempotentHint' => true, 'openWorldHint' => false];
        $int = fn (string $description): array => ['type' => 'integer', 'description' => $description];
        $str = fn (string $description): array => ['type' => 'string', 'description' => $description];
        $colors = ['type' => 'string', 'enum' => ContextBaseColor::values(), 'description' => 'Base color.'];
        $markdown = 'Page content in Markdown: # h1, ## h2, ### h3, - bullet, 1. number, - [ ] / - [x] to-do, > quote, ``` code, --- divider, **bold**, *italic*, `code`.';

        return [
            ['name' => 'list_tree', 'description' => 'List every folder, page and file of a base with its parent, to see the folder structure.', 'inputSchema' => ['type' => 'object', 'properties' => ['base_id' => $int('Base id.')], 'required' => ['base_id']], 'annotations' => ['readOnlyHint' => true, 'openWorldHint' => false]],
            ['name' => 'create_base', 'description' => 'Create a context base.', 'inputSchema' => ['type' => 'object', 'properties' => ['name' => $str('Base name, up to 255 characters.'), 'description' => $str('Optional description.'), 'color' => $colors], 'required' => ['name']], 'annotations' => $write],
            ['name' => 'update_base', 'description' => 'Change the name, description or color of a base.', 'inputSchema' => ['type' => 'object', 'properties' => ['base_id' => $int('Base id.'), 'name' => $str('New name.'), 'description' => $str('New description (empty text clears it).'), 'color' => $colors], 'required' => ['base_id']], 'annotations' => $update],
            ['name' => 'delete_base', 'description' => 'Permanently delete a base with all its folders, pages and files. Cannot be undone.', 'inputSchema' => ['type' => 'object', 'properties' => ['base_id' => $int('Base id.')], 'required' => ['base_id']], 'annotations' => $delete],
            ['name' => 'create_folder', 'description' => 'Create a folder in a base (optionally inside another folder).', 'inputSchema' => ['type' => 'object', 'properties' => ['base_id' => $int('Base id.'), 'name' => $str('Folder name.'), 'parent_id' => $int('Optional parent folder id.')], 'required' => ['base_id', 'name']], 'annotations' => $write],
            ['name' => 'create_page', 'description' => 'Create a page (a Notion-like document) with optional content.', 'inputSchema' => ['type' => 'object', 'properties' => ['base_id' => $int('Base id.'), 'name' => $str('Page title.'), 'parent_id' => $int('Optional parent folder id.'), 'markdown' => $str($markdown)], 'required' => ['base_id', 'name']], 'annotations' => $write],
            ['name' => 'update_page', 'description' => 'Replace the whole content of a page (and optionally rename it). Read the page first to keep what should stay.', 'inputSchema' => ['type' => 'object', 'properties' => ['document_id' => $int('Page id.'), 'name' => $str('Optional new title.'), 'markdown' => $str($markdown)], 'required' => ['document_id', 'markdown']], 'annotations' => $update],
            ['name' => 'append_to_page', 'description' => 'Add content at the end of a page without changing the rest.', 'inputSchema' => ['type' => 'object', 'properties' => ['document_id' => $int('Page id.'), 'markdown' => $str($markdown)], 'required' => ['document_id', 'markdown']], 'annotations' => $write],
            ['name' => 'rename_node', 'description' => 'Rename a folder, page or file.', 'inputSchema' => ['type' => 'object', 'properties' => ['node_id' => $int('Folder, page or file id.'), 'name' => $str('New name.')], 'required' => ['node_id', 'name']], 'annotations' => $update],
            ['name' => 'move_node', 'description' => 'Move a folder, page or file into another folder of the same base, or to the top level when parent_id is omitted.', 'inputSchema' => ['type' => 'object', 'properties' => ['node_id' => $int('Folder, page or file id.'), 'parent_id' => $int('Destination folder id. Omit for the top level.')], 'required' => ['node_id']], 'annotations' => $update],
            ['name' => 'delete_node', 'description' => 'Permanently delete a folder (with everything inside), a page or a file. Cannot be undone.', 'inputSchema' => ['type' => 'object', 'properties' => ['node_id' => $int('Folder, page or file id.')], 'required' => ['node_id']], 'annotations' => $delete],
            ['name' => 'upload_file', 'description' => 'Upload a file (pdf, txt, md, csv, json, Office or image, up to 10 MB). Give text in content or binary in content_base64.', 'inputSchema' => ['type' => 'object', 'properties' => ['base_id' => $int('Base id.'), 'name' => $str('File name with extension, e.g. notes.md.'), 'parent_id' => $int('Optional parent folder id.'), 'content' => $str('File text (for text formats).'), 'content_base64' => $str('File bytes in base64 (for any format).')], 'required' => ['base_id', 'name']], 'annotations' => $write],
            ['name' => 'reindex', 'description' => 'Index again one document or every document of a base (use after changing the embeddings settings).', 'inputSchema' => ['type' => 'object', 'properties' => ['base_id' => $int('Base id (all its documents).'), 'document_id' => $int('One document id.')]], 'annotations' => $update],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>|null Null when the tool is not a write tool
     */
    private function callWriteTool(User $user, string $name, array $args): ?array
    {
        return match ($name) {
            'list_tree' => $this->listTreeTool($user, $args),
            'create_base' => $this->createBaseTool($user, $args),
            'update_base' => $this->updateBaseTool($user, $args),
            'delete_base' => $this->deleteBaseTool($user, $args),
            'create_folder' => $this->createNodeTool($user, $args, ContextNodeType::Folder),
            'create_page' => $this->createNodeTool($user, $args, ContextNodeType::Page),
            'update_page' => $this->updatePageTool($user, $args, false),
            'append_to_page' => $this->updatePageTool($user, $args, true),
            'rename_node' => $this->renameNodeTool($user, $args),
            'move_node' => $this->moveNodeTool($user, $args),
            'delete_node' => $this->deleteNodeTool($user, $args),
            'upload_file' => $this->uploadFileTool($user, $args),
            'reindex' => $this->reindexTool($user, $args),
            default => null,
        };
    }

    private function ownedBase(User $user, mixed $id): ?ContextBase
    {
        return ContextBase::query()->where('user_id', $user->id)->find((int) $id);
    }

    private function ownedNode(User $user, mixed $id): ?ContextNode
    {
        return ContextNode::query()
            ->whereIn('context_base_id', ContextBase::query()->where('user_id', $user->id)->select('id'))
            ->find((int) $id);
    }

    private function cleanName(mixed $value): ?string
    {
        $name = trim((string) $value);

        return $name === '' ? null : Str::limit($name, 255, '');
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function listTreeTool(User $user, array $args): array
    {
        $base = $this->ownedBase($user, $args['base_id'] ?? 0);

        if ($base === null) {
            return $this->toolError('Context base not found.');
        }

        $nodes = $base->contextNodes()->orderBy('type')->orderBy('name')->get(['id', 'parent_id', 'name', 'type']);

        if ($nodes->isEmpty()) {
            return $this->toolText('This base is empty.');
        }

        return $this->toolText($nodes->map(fn (ContextNode $node): string => "{$node->id}: [{$node->type->value}] {$node->name}".($node->parent_id ? " (in folder {$node->parent_id})" : ''))->implode("\n"));
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function createBaseTool(User $user, array $args): array
    {
        $name = $this->cleanName($args['name'] ?? '');

        if ($name === null) {
            return $this->toolError('The name argument is required.');
        }

        $color = (string) ($args['color'] ?? ContextBaseColor::Lilac->value);

        if (! in_array($color, ContextBaseColor::values(), true)) {
            return $this->toolError('Invalid color. Use one of: '.implode(', ', ContextBaseColor::values()).'.');
        }

        $base = app(CreateContextBaseAction::class)->handle($user, [
            'name' => $name,
            'description' => isset($args['description']) ? Str::limit(trim((string) $args['description']), 2000, '') : null,
            'color' => $color,
        ]);

        return $this->toolText("Base created. id: {$base->id}, name: {$base->name}");
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function updateBaseTool(User $user, array $args): array
    {
        $base = $this->ownedBase($user, $args['base_id'] ?? 0);

        if ($base === null) {
            return $this->toolError('Context base not found.');
        }

        $data = [
            'name' => $base->name,
            'description' => $base->description,
            'color' => $base->color instanceof ContextBaseColor ? $base->color->value : (string) $base->color,
        ];

        if (array_key_exists('name', $args)) {
            $name = $this->cleanName($args['name']);

            if ($name === null) {
                return $this->toolError('The name cannot be empty.');
            }

            $data['name'] = $name;
        }

        if (array_key_exists('description', $args)) {
            $description = trim((string) $args['description']);
            $data['description'] = $description === '' ? null : Str::limit($description, 2000, '');
        }

        if (array_key_exists('color', $args)) {
            if (! in_array((string) $args['color'], ContextBaseColor::values(), true)) {
                return $this->toolError('Invalid color. Use one of: '.implode(', ', ContextBaseColor::values()).'.');
            }

            $data['color'] = (string) $args['color'];
        }

        app(UpdateContextBaseAction::class)->handle($base, $data);

        return $this->toolText("Base {$base->id} updated.");
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function deleteBaseTool(User $user, array $args): array
    {
        $base = $this->ownedBase($user, $args['base_id'] ?? 0);

        if ($base === null) {
            return $this->toolError('Context base not found.');
        }

        $id = $base->id;
        $base->delete();
        Storage::disk('local')->deleteDirectory("context-bases/{$id}");

        return $this->toolText("Base {$id} deleted.");
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function createNodeTool(User $user, array $args, ContextNodeType $type): array
    {
        $base = $this->ownedBase($user, $args['base_id'] ?? 0);

        if ($base === null) {
            return $this->toolError('Context base not found.');
        }

        $name = $this->cleanName($args['name'] ?? '');

        if ($name === null) {
            return $this->toolError('The name argument is required.');
        }

        $parentId = $this->parentId($base, $args);

        if ($parentId === false) {
            return $this->toolError('parent_id must be a folder of the same base.');
        }

        $node = app(CreateContextNodeAction::class)->handle($base, $type, $name, $parentId);

        if ($type === ContextNodeType::Page && trim((string) ($args['markdown'] ?? '')) !== '') {
            $node->update(['content' => $this->markdownToBlocks((string) $args['markdown'])]);
        }

        if ($type === ContextNodeType::Page) {
            IndexContextNodeJob::enqueue($node);
        }

        return $this->toolText(ucfirst($type->value)." created. id: {$node->id}, name: {$node->name}");
    }

    /**
     * @param  array<string, mixed>  $args
     */
    private function parentId(ContextBase $base, array $args): int|false|null
    {
        if (! isset($args['parent_id']) || $args['parent_id'] === '' || $args['parent_id'] === 0) {
            return null;
        }

        $parent = $base->contextNodes()->where('type', ContextNodeType::Folder->value)->find((int) $args['parent_id']);

        return $parent === null ? false : $parent->id;
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function updatePageTool(User $user, array $args, bool $append): array
    {
        $node = $this->ownedNode($user, $args['document_id'] ?? 0);

        if ($node === null || $node->type !== ContextNodeType::Page) {
            return $this->toolError('Page not found.');
        }

        if (! isset($args['markdown']) || ! is_string($args['markdown'])) {
            return $this->toolError('The markdown argument is required.');
        }

        $blocks = $this->markdownToBlocks($args['markdown']);

        if ($append) {
            $existing = collect($node->content ?? [])->reject(fn ($block): bool => count($node->content ?? []) === 1 && ($block['type'] ?? '') === 'paragraph' && ($block['text'] ?? '') === '')->values()->all();
            $blocks = array_merge($existing, $blocks);
        }

        if (count($blocks) > 2000) {
            return $this->toolError('A page can have at most 2000 blocks.');
        }

        $data = ['content' => $blocks];

        if (array_key_exists('name', $args)) {
            $name = $this->cleanName($args['name']);

            if ($name === null) {
                return $this->toolError('The name cannot be empty.');
            }

            $data['name'] = $name;
        }

        $node->update($data);
        IndexContextNodeJob::enqueue($node);

        return $this->toolText("Page {$node->id} updated (".count($blocks).' blocks).');
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function renameNodeTool(User $user, array $args): array
    {
        $node = $this->ownedNode($user, $args['node_id'] ?? 0);

        if ($node === null) {
            return $this->toolError('Item not found.');
        }

        $name = $this->cleanName($args['name'] ?? '');

        if ($name === null) {
            return $this->toolError('The name argument is required.');
        }

        $node->update(['name' => $name]);

        if ($node->type === ContextNodeType::Page) {
            IndexContextNodeJob::enqueue($node);
        }

        return $this->toolText("Item {$node->id} renamed to {$name}.");
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function moveNodeTool(User $user, array $args): array
    {
        $node = $this->ownedNode($user, $args['node_id'] ?? 0);

        if ($node === null) {
            return $this->toolError('Item not found.');
        }

        $parentId = $this->parentId($node->contextBase, $args);

        if ($parentId === false) {
            return $this->toolError('parent_id must be a folder of the same base.');
        }

        if (! app(MoveContextNodeAction::class)->handle($node, $parentId)) {
            return $this->toolError('A folder cannot be moved into itself or into one of its subfolders.');
        }

        return $this->toolText("Item {$node->id} moved.");
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function deleteNodeTool(User $user, array $args): array
    {
        $node = $this->ownedNode($user, $args['node_id'] ?? 0);

        if ($node === null) {
            return $this->toolError('Item not found.');
        }

        $id = $node->id;
        app(DeleteContextNodeAction::class)->handle($node);

        return $this->toolText("Item {$id} deleted.");
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function uploadFileTool(User $user, array $args): array
    {
        $base = $this->ownedBase($user, $args['base_id'] ?? 0);

        if ($base === null) {
            return $this->toolError('Context base not found.');
        }

        $name = $this->cleanName(basename(str_replace('\\', '/', (string) ($args['name'] ?? ''))));
        $extension = $name === null ? '' : strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if ($name === null || ! in_array($extension, self::FILE_EXTENSIONS, true)) {
            return $this->toolError('Give a file name with one of these extensions: '.implode(', ', self::FILE_EXTENSIONS).'.');
        }

        $parentId = $this->parentId($base, $args);

        if ($parentId === false) {
            return $this->toolError('parent_id must be a folder of the same base.');
        }

        if (isset($args['content_base64']) && is_string($args['content_base64'])) {
            $bytes = base64_decode($args['content_base64'], true);

            if ($bytes === false) {
                return $this->toolError('content_base64 is not valid base64.');
            }
        } elseif (isset($args['content']) && is_string($args['content'])) {
            $bytes = $args['content'];
        } else {
            return $this->toolError('Give content (text) or content_base64.');
        }

        if ($bytes === '' || strlen($bytes) > self::MAX_FILE_BYTES) {
            return $this->toolError('The file must have between 1 byte and 10 MB.');
        }

        $path = "context-bases/{$base->id}/".Str::uuid()->toString().".{$extension}";
        Storage::disk('local')->put($path, $bytes);

        $node = $base->contextNodes()->create([
            'parent_id' => $parentId,
            'type' => ContextNodeType::File,
            'name' => $name,
            'path' => $path,
            'mime_type' => match ($extension) {
                'pdf' => 'application/pdf',
                'txt' => 'text/plain',
                'md' => 'text/markdown',
                'csv' => 'text/csv',
                'json' => 'application/json',
                'png' => 'image/png',
                'jpg', 'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
                'gif' => 'image/gif',
                default => 'application/octet-stream',
            },
            'size' => strlen($bytes),
            'index_status' => 'pending',
        ]);

        IndexContextNodeJob::enqueue($node);

        return $this->toolText("File uploaded. id: {$node->id}, name: {$node->name}");
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function reindexTool(User $user, array $args): array
    {
        if (isset($args['document_id'])) {
            $node = $this->ownedNode($user, $args['document_id']);

            if ($node === null || $node->type === ContextNodeType::Folder) {
                return $this->toolError('Document not found.');
            }

            IndexContextNodeJob::enqueue($node, true);

            return $this->toolText("Document {$node->id} will be indexed again.");
        }

        $base = $this->ownedBase($user, $args['base_id'] ?? 0);

        if ($base === null) {
            return $this->toolError('Give a document_id or a base_id of your own.');
        }

        $nodes = $base->contextNodes()->where('type', '!=', ContextNodeType::Folder->value)->get();
        foreach ($nodes as $node) {
            IndexContextNodeJob::enqueue($node, true);
        }

        return $this->toolText("{$nodes->count()} documents will be indexed again.");
    }

    /**
     * Plain text of a page, to read it back with its structure.
     */
    private function pageAsMarkdown(ContextNode $node): string
    {
        return app(ExtractNodeTextAction::class)->fromBlocks($node->content ?? []);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function markdownToBlocks(string $markdown): array
    {
        $blocks = [];
        $lines = preg_split('/\R/', $markdown) ?: [];
        $code = null;

        $add = function (string $type, string $text, bool $checked = false) use (&$blocks): void {
            $blocks[] = ['id' => bin2hex(random_bytes(6)), 'type' => $type, 'text' => $text, 'checked' => $checked];
        };

        $tableHeader = null;

        foreach ($lines as $index => $line) {
            if ($code === null && $this->isTableRow($line)) {
                $cells = $this->tableCells($line);

                if ($this->isTableSeparator($line)) {
                    continue;
                }

                if ($tableHeader === null && isset($lines[$index + 1]) && $this->isTableSeparator($lines[$index + 1])) {
                    $tableHeader = $cells;
                    $add('paragraph', implode(' · ', array_map(fn (string $cell): string => '<b>'.$this->inline($cell).'</b>', $cells)));

                    continue;
                }

                $parts = [];

                foreach ($cells as $i => $cell) {
                    $label = $i > 0 && isset($tableHeader[$i]) ? $this->inline($tableHeader[$i]).': ' : '';
                    $parts[] = $i === 0 ? '<b>'.$this->inline($cell).'</b>' : $label.$this->inline($cell);
                }

                $add('bullet', implode(' — ', $parts));

                continue;
            }

            $tableHeader = null;

            if (str_starts_with(ltrim($line), '```')) {
                if ($code === null) {
                    $code = [];
                } else {
                    $add('code', e(implode("\n", $code)));
                    $code = null;
                }

                continue;
            }

            if ($code !== null) {
                $code[] = $line;

                continue;
            }

            $trimmed = trim($line);

            if ($trimmed === '') {
                continue;
            }

            if (preg_match('/^(-{3,}|\*{3,}|_{3,})$/', $trimmed)) {
                $add('divider', '');
            } elseif (preg_match('/^(#{1,3})\s+(.*)$/', $trimmed, $m)) {
                $add('h'.strlen($m[1]), $this->inline($m[2]));
            } elseif (preg_match('/^[-*+]\s+\[( |x|X)\]\s+(.*)$/', $trimmed, $m)) {
                $add('todo', $this->inline($m[2]), strtolower($m[1]) === 'x');
            } elseif (preg_match('/^[-*+]\s+(.*)$/', $trimmed, $m)) {
                $add('bullet', $this->inline($m[1]));
            } elseif (preg_match('/^\d+[.)]\s+(.*)$/', $trimmed, $m)) {
                $add('number', $this->inline($m[1]));
            } elseif (preg_match('/^>\s?(.*)$/', $trimmed, $m)) {
                $add('quote', $this->inline($m[1]));
            } else {
                $add('paragraph', $this->inline($trimmed));
            }
        }

        if ($code !== null) {
            $add('code', e(implode("\n", $code)));
        }

        if ($blocks === []) {
            $add('paragraph', '');
        }

        return app(SanitizeBlocksAction::class)->handle($blocks);
    }

    private function isTableRow(string $line): bool
    {
        $trimmed = trim($line);

        return strlen($trimmed) > 2 && str_starts_with($trimmed, '|') && str_ends_with($trimmed, '|');
    }

    private function isTableSeparator(string $line): bool
    {
        return $this->isTableRow($line) && preg_match('/^\|[\s:|-]+\|$/', trim($line)) === 1 && str_contains($line, '-');
    }

    /**
     * @return list<string>
     */
    private function tableCells(string $line): array
    {
        return array_map('trim', explode('|', substr(trim($line), 1, -1)));
    }

    private function inline(string $text): string
    {
        $text = e($text);
        $text = (string) preg_replace('/`([^`]+)`/', '<code>$1</code>', $text);
        $text = (string) preg_replace('/\*\*([^*]+)\*\*/', '<b>$1</b>', $text);

        return (string) preg_replace('/(?<![*\w])\*([^*\s][^*]*)\*(?!\*)/', '<i>$1</i>', $text);
    }
}
