<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Rag\RunLoggedSearchAction;
use App\Enums\ContextNodeType;
use App\Http\Controllers\Api\Concerns\McpTeamTools;
use App\Http\Controllers\Api\Concerns\McpWriteTools;
use App\Http\Controllers\Controller;
use App\Models\ContextBase;
use App\Models\ContextNode;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Throwable;

/**
 * Minimal Model Context Protocol server (Streamable HTTP, stateless, JSON
 * responses) so agents such as Claude, Cursor or OpenBot can use a user's
 * context bases as tools. Authenticated with the same Bearer API tokens.
 */
class McpController extends Controller
{
    use McpTeamTools;
    use McpWriteTools;

    private const PROTOCOL_VERSION = '2025-03-26';

    private const SUPPORTED_VERSIONS = ['2025-06-18', '2025-03-26', '2024-11-05'];

    public function __construct(private readonly RunLoggedSearchAction $search) {}

    public function handle(Request $request): JsonResponse|Response
    {
        $payload = $request->json()->all();

        if ($payload === []) {
            return $this->error(null, -32700, 'Parse error');
        }

        if (array_is_list($payload)) {
            $responses = [];

            foreach ($payload as $message) {
                $response = is_array($message) ? $this->dispatch($request->user(), $message) : $this->errorBody(null, -32600, 'Invalid Request');

                if ($response !== null) {
                    $responses[] = $response;
                }
            }

            return $responses === [] ? response()->noContent(202) : response()->json($responses);
        }

        $response = $this->dispatch($request->user(), $payload);

        return $response === null ? response()->noContent(202) : response()->json($response);
    }

    public function notAllowed(): Response
    {
        return response('', 405, ['Allow' => 'POST']);
    }

    /**
     * @param  array<string, mixed>  $message
     * @return array<string, mixed>|null Null for notifications and responses
     */
    private function dispatch(User $user, array $message): ?array
    {
        $method = $message['method'] ?? null;
        $id = $message['id'] ?? null;
        $isRequest = array_key_exists('id', $message) && is_string($method);

        if (! is_string($method)) {
            return null; // a response from the client: nothing to do
        }

        if (! $isRequest) {
            return null; // notification, e.g. notifications/initialized
        }

        $params = is_array($message['params'] ?? null) ? $message['params'] : [];

        try {
            return match ($method) {
                'initialize' => $this->result($id, $this->initialize($params)),
                'ping' => $this->result($id, (object) []),
                'tools/list' => $this->result($id, ['tools' => array_merge($this->tools(), $this->writeTools(), $this->teamTools())]),
                'tools/call' => $this->result($id, $this->callTool($user, $params)),
                'resources/list' => $this->result($id, ['resources' => []]),
                'prompts/list' => $this->result($id, ['prompts' => []]),
                default => $this->errorBody($id, -32601, "Method not found: {$method}"),
            };
        } catch (Throwable $exception) {
            report($exception);

            return $this->errorBody($id, -32603, 'Internal error');
        }
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function initialize(array $params): array
    {
        $requested = (string) ($params['protocolVersion'] ?? '');

        return [
            'protocolVersion' => in_array($requested, self::SUPPORTED_VERSIONS, true) ? $requested : self::PROTOCOL_VERSION,
            'capabilities' => ['tools' => ['listChanged' => false]],
            'serverInfo' => ['name' => 'OpenContext', 'version' => '1.0.0'],
            'instructions' => 'Search the user\'s context bases with search_context, then read full documents with read_document when a passage is not enough. Cite the document name. You can also manage everything the user can in the app: create, rename and delete bases, folders, pages and files, and edit page content in Markdown. Read a page before replacing it, and only delete when the user asked for it.',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function tools(): array
    {
        $readOnly = ['readOnlyHint' => true, 'openWorldHint' => false];

        return [
            [
                'name' => 'search_context',
                'description' => 'Search the user\'s context bases (notes, pages and files) and return the most relevant passages with their document and base.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'What to look for, as a question or keywords.'],
                        'base_id' => ['type' => 'integer', 'description' => 'Optional: limit the search to one context base.'],
                        'limit' => ['type' => 'integer', 'description' => 'Optional: number of passages, 1 to '.(int) config('rag.search.max_limit').'.'],
                    ],
                    'required' => ['query'],
                ],
                'annotations' => $readOnly,
            ],
            [
                'name' => 'list_bases',
                'description' => 'List the user\'s context bases.',
                'inputSchema' => ['type' => 'object', 'properties' => (object) []],
                'annotations' => $readOnly,
            ],
            [
                'name' => 'list_documents',
                'description' => 'List the documents (pages and files) of a context base.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => ['base_id' => ['type' => 'integer']],
                    'required' => ['base_id'],
                ],
                'annotations' => $readOnly,
            ],
            [
                'name' => 'read_document',
                'description' => 'Read the text of one document, in order. Pages are read from their current content.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => ['document_id' => ['type' => 'integer']],
                    'required' => ['document_id'],
                ],
                'annotations' => $readOnly,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function callTool(User $user, array $params): array
    {
        $name = (string) ($params['name'] ?? '');
        $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

        return match ($name) {
            'search_context' => $this->searchTool($user, $args),
            'list_bases' => $this->listBasesTool($user),
            'list_documents' => $this->listDocumentsTool($user, $args),
            'read_document' => $this->readDocumentTool($user, $args),
            default => $this->callWriteTool($user, $name, $args) ?? $this->callTeamTool($user, $name, $args) ?? $this->toolError("Unknown tool: {$name}"),
        };
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function searchTool(User $user, array $args): array
    {
        $query = trim((string) ($args['query'] ?? ''));

        if ($query === '') {
            return $this->toolError('The query argument is required.');
        }

        $base = null;

        if (isset($args['base_id'])) {
            $base = ContextBase::query()->where('user_id', $user->id)->find((int) $args['base_id']);

            if ($base === null) {
                return $this->toolError('Context base not found.');
            }
        }

        $found = $this->search->handle($user, Str::limit($query, 500, ''), $base, isset($args['limit']) ? (int) $args['limit'] : null, 'mcp', request());

        if ($found['results'] === []) {
            return $this->toolText('No passages found.');
        }

        $blocks = [];

        foreach ($found['results'] as $index => $result) {
            $title = $result['document']['name'].' ('.$result['base']['name'].')';
            $heading = $result['heading'] ? " > {$result['heading']}" : '';
            $blocks[] = '['.($index + 1)."] {$title}{$heading}\n{$result['content']}";
        }

        return $this->toolText(implode("\n\n---\n\n", $blocks), ['mode' => $found['mode'], 'results' => $found['results']]);
    }

    /**
     * @return array<string, mixed>
     */
    private function listBasesTool(User $user): array
    {
        $bases = ContextBase::query()->where('user_id', $user->id)->orderBy('name')->get(['id', 'name', 'description']);

        if ($bases->isEmpty()) {
            return $this->toolText('The user has no context bases yet.');
        }

        return $this->toolText($bases->map(fn (ContextBase $base): string => "{$base->id}: {$base->name}".($base->description ? " - {$base->description}" : ''))->implode("\n"));
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function listDocumentsTool(User $user, array $args): array
    {
        $base = ContextBase::query()->where('user_id', $user->id)->find((int) ($args['base_id'] ?? 0));

        if ($base === null) {
            return $this->toolError('Context base not found.');
        }

        $documents = $base->contextNodes()
            ->where('type', '!=', ContextNodeType::Folder->value)
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'index_status']);

        if ($documents->isEmpty()) {
            return $this->toolText('This base has no documents.');
        }

        return $this->toolText($documents->map(fn (ContextNode $node): string => "{$node->id}: {$node->name} ({$node->type->value}, ".($node->index_status ?? 'pending').')')->implode("\n"));
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function readDocumentTool(User $user, array $args): array
    {
        $node = ContextNode::query()
            ->whereIn('context_base_id', ContextBase::query()->where('user_id', $user->id)->select('id'))
            ->where('type', '!=', ContextNodeType::Folder->value)
            ->find((int) ($args['document_id'] ?? 0));

        if ($node === null) {
            return $this->toolError('Document not found.');
        }

        $text = $node->type === ContextNodeType::Page ? $this->pageAsMarkdown($node) : $node->chunks()->orderBy('position')->pluck('content')->implode("\n\n");

        if ($text === '') {
            return $this->toolError('This document has no indexed text yet.');
        }

        return $this->toolText(Str::limit($text, 60000, "\n\n[truncated]"));
    }

    /**
     * @param  array<string, mixed>|null  $structured
     * @return array<string, mixed>
     */
    private function toolText(string $text, ?array $structured = null): array
    {
        return ['content' => [['type' => 'text', 'text' => $text]], 'isError' => false];
    }

    /**
     * @return array<string, mixed>
     */
    private function toolError(string $message): array
    {
        return ['content' => [['type' => 'text', 'text' => $message]], 'isError' => true];
    }

    /**
     * @return array<string, mixed>
     */
    private function result(mixed $id, mixed $result): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
    }

    /**
     * @return array<string, mixed>
     */
    private function errorBody(mixed $id, int $code, string $message): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
    }

    private function error(mixed $id, int $code, string $message): JsonResponse
    {
        return response()->json($this->errorBody($id, $code, $message));
    }
}
