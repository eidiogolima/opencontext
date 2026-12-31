<?php

declare(strict_types=1);

namespace App\Http\Controllers\ContextBases;

use App\Actions\ContextBases\CreateContextBaseAction;
use App\Actions\ContextBases\ListUserContextBasesAction;
use App\Actions\ContextBases\UpdateContextBaseAction;
use App\Actions\Rag\EmbedTextsAction;
use App\Enums\ContextBaseColor;
use App\Http\Controllers\Controller;
use App\Http\Requests\ContextBases\DestroyContextBaseRequest;
use App\Http\Requests\ContextBases\IndexContextBaseRequest;
use App\Http\Requests\ContextBases\ShowContextBaseRequest;
use App\Http\Requests\ContextBases\StoreContextBaseRequest;
use App\Http\Requests\ContextBases\UpdateContextBaseRequest;
use App\Http\Resources\ContextBaseResource;
use App\Http\Resources\ContextNodeResource;
use App\Models\ContextBase;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ContextBaseController extends Controller
{
    public function index(IndexContextBaseRequest $request, ListUserContextBasesAction $listContextBases): Response
    {
        return Inertia::render('context-bases/Index', [
            'contextBases' => ContextBaseResource::collection($listContextBases->handle($request->user())),
            'colors' => ContextBaseColor::values(),
        ]);
    }

    public function store(StoreContextBaseRequest $request, CreateContextBaseAction $createContextBase): RedirectResponse
    {
        /** @var array{name: string, description?: string|null, color: string} $data */
        $data = $request->validated();

        $contextBase = $createContextBase->handle($request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.context_base.created')]);

        return to_route('context-bases.show', $contextBase);
    }

    public function show(ShowContextBaseRequest $request, ContextBase $contextBase, EmbedTextsAction $embed): Response
    {
        $folderId = $request->integer('folder') ?: null;
        $breadcrumbs = [];

        if ($folderId !== null) {
            $folder = $contextBase->contextNodes()->where('type', 'folder')->findOrFail($folderId);

            for ($node = $folder, $guard = 0; $node !== null && $guard < 50; $guard++) {
                array_unshift($breadcrumbs, ['id' => $node->id, 'name' => $node->name]);
                $node = $node->parent_id !== null ? $contextBase->contextNodes()->find($node->parent_id) : null;
            }
        }

        $nodes = $contextBase->contextNodes()
            ->where('parent_id', $folderId)
            ->orderByRaw("case type when 'folder' then 0 else 1 end")
            ->orderBy('name')
            ->get();

        $documents = $contextBase->contextNodes()->where('type', '!=', 'folder');

        $rag = [
            'documents' => (clone $documents)->count(),
            'indexed' => (clone $documents)->where('index_status', 'indexed')->count(),
            'chunks' => $contextBase->chunks()->count(),
            'semantic' => $embed->enabled(),
        ];

        return Inertia::render('context-bases/Show', [
            'rag' => $rag,
            'folders' => $contextBase->contextNodes()->where('type', 'folder')->orderBy('name')->get(['id', 'parent_id', 'name'])->toArray(),
            'contextBase' => ContextBaseResource::make($contextBase)->resolve($request),
            'nodes' => ContextNodeResource::collection($nodes)->resolve($request),
            'folderId' => $folderId,
            'breadcrumbs' => $breadcrumbs,
            'colors' => ContextBaseColor::values(),
        ]);
    }

    public function update(UpdateContextBaseRequest $request, ContextBase $contextBase, UpdateContextBaseAction $updateContextBase): RedirectResponse
    {
        /** @var array{name: string, description?: string|null, color: string} $data */
        $data = $request->validated();

        $updateContextBase->handle($contextBase, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.context_base.updated')]);

        return back();
    }

    public function destroy(DestroyContextBaseRequest $request, ContextBase $contextBase): RedirectResponse
    {
        $contextBase->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.context_base.deleted')]);

        return to_route('context-bases.index');
    }
}
