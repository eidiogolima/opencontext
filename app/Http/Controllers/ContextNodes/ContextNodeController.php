<?php

declare(strict_types=1);

namespace App\Http\Controllers\ContextNodes;

use App\Actions\ContextNodes\CreateContextNodeAction;
use App\Actions\ContextNodes\DeleteContextNodeAction;
use App\Actions\ContextNodes\MoveContextNodeAction;
use App\Actions\ContextNodes\SanitizeBlocksAction;
use App\Actions\ContextNodes\UploadContextFilesAction;
use App\Jobs\IndexContextNodeJob;
use App\Enums\ContextNodeType;
use App\Http\Controllers\Controller;
use App\Http\Requests\ContextNodes\ContextNodeRequest;
use App\Http\Requests\ContextNodes\MoveContextNodeRequest;
use App\Http\Requests\ContextNodes\StoreContextNodeRequest;
use App\Http\Requests\ContextNodes\UpdateContextNodeContentRequest;
use App\Http\Requests\ContextNodes\UpdateContextNodeRequest;
use App\Http\Requests\ContextNodes\UploadContextFilesRequest;
use App\Http\Resources\ContextBaseResource;
use App\Models\ContextBase;
use App\Models\ContextNode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContextNodeController extends Controller
{
    public function store(StoreContextNodeRequest $request, ContextBase $contextBase, CreateContextNodeAction $createNode): RedirectResponse
    {
        $type = ContextNodeType::from($request->string('type')->toString());

        $node = $createNode->handle($contextBase, $type, $request->string('name')->toString(), $request->parentId());

        if ($type === ContextNodeType::Page) {
            return to_route('context-bases.nodes.show', [$contextBase, $node]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.context_node.folder_created')]);

        return back();
    }

    public function upload(UploadContextFilesRequest $request, ContextBase $contextBase, UploadContextFilesAction $uploadFiles): RedirectResponse
    {
        /** @var array<int, \Illuminate\Http\UploadedFile> $files */
        $files = $request->file('files', []);

        $count = $uploadFiles->handle($contextBase, $files, $request->parentId());

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('messages.context_node.uploaded', $count, ['count' => $count])]);

        return back();
    }

    public function show(ContextNodeRequest $request, ContextBase $contextBase, ContextNode $contextNode): Response|RedirectResponse
    {
        if ($contextNode->type !== ContextNodeType::Page) {
            return to_route('context-bases.show', $contextBase);
        }

        return Inertia::render('context-bases/Page', [
            'contextBase' => ContextBaseResource::make($contextBase)->resolve($request),
            'page' => [
                'id' => $contextNode->id,
                'name' => $contextNode->name,
                'parent_id' => $contextNode->parent_id,
                'content' => $contextNode->content ?? [],
                'updated_at' => $contextNode->updated_at?->toIso8601String(),
            ],
        ]);
    }

    public function update(UpdateContextNodeRequest $request, ContextBase $contextBase, ContextNode $contextNode): RedirectResponse
    {
        $contextNode->update(['name' => $request->string('name')->toString()]);

        if ($contextNode->type === ContextNodeType::Page) {
            IndexContextNodeJob::enqueue($contextNode);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.context_node.renamed')]);

        return back();
    }

    public function move(MoveContextNodeRequest $request, ContextBase $contextBase, ContextNode $contextNode, MoveContextNodeAction $moveNode): RedirectResponse
    {
        if (! $moveNode->handle($contextNode, $request->parentId())) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('messages.context_node.move_invalid')]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.context_node.moved')]);

        return back();
    }

    public function content(UpdateContextNodeContentRequest $request, ContextBase $contextBase, ContextNode $contextNode, SanitizeBlocksAction $sanitize): RedirectResponse
    {
        abort_unless($contextNode->type === ContextNodeType::Page, 404);

        /** @var array<int, array<string, mixed>> $content */
        $content = $request->validated('content');

        $contextNode->update(array_filter([
            'name' => $request->validated('name'),
            'content' => $sanitize->handle($content),
        ], fn ($value) => $value !== null));

        IndexContextNodeJob::enqueue($contextNode);

        return back();
    }

    public function file(ContextNodeRequest $request, ContextBase $contextBase, ContextNode $contextNode): StreamedResponse
    {
        abort_unless($contextNode->type === ContextNodeType::File && $contextNode->path !== null, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($contextNode->path), 404);

        $extension = strtolower(pathinfo($contextNode->path, PATHINFO_EXTENSION));
        $inline = [
            'pdf' => 'application/pdf',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
        ];

        $headers = ['X-Content-Type-Options' => 'nosniff'];

        if (isset($inline[$extension]) && ! $request->boolean('download')) {
            return $disk->response($contextNode->path, $contextNode->name, $headers + ['Content-Type' => $inline[$extension]], 'inline');
        }

        return $disk->download($contextNode->path, $contextNode->name, $headers);
    }

    public function destroy(ContextNodeRequest $request, ContextBase $contextBase, ContextNode $contextNode, DeleteContextNodeAction $deleteNode): RedirectResponse
    {
        $parentId = $contextNode->parent_id;

        $deleteNode->handle($contextNode);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.context_node.deleted')]);

        return to_route('context-bases.show', array_filter(['context_base' => $contextBase->id, 'folder' => $parentId]));
    }
}
