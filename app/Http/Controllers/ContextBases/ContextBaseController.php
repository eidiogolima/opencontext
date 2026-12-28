<?php

declare(strict_types=1);

namespace App\Http\Controllers\ContextBases;

use App\Actions\ContextBases\CreateContextBaseAction;
use App\Actions\ContextBases\ListUserContextBasesAction;
use App\Actions\ContextBases\UpdateContextBaseAction;
use App\Enums\ContextBaseColor;
use App\Http\Controllers\Controller;
use App\Http\Requests\ContextBases\DestroyContextBaseRequest;
use App\Http\Requests\ContextBases\IndexContextBaseRequest;
use App\Http\Requests\ContextBases\ShowContextBaseRequest;
use App\Http\Requests\ContextBases\StoreContextBaseRequest;
use App\Http\Requests\ContextBases\UpdateContextBaseRequest;
use App\Http\Resources\ContextBaseResource;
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

    public function show(ShowContextBaseRequest $request, ContextBase $contextBase): Response
    {
        return Inertia::render('context-bases/Show', [
            'contextBase' => ContextBaseResource::make($contextBase)->resolve($request),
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
