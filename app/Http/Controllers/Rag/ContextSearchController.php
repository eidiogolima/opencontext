<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rag;

use App\Jobs\IndexContextNodeJob;
use App\Actions\Rag\RunLoggedSearchAction;
use App\Enums\ContextNodeType;
use App\Http\Controllers\Controller;
use App\Http\Requests\ContextBases\ShowContextBaseRequest;
use App\Http\Requests\ContextNodes\ContextNodeRequest;
use App\Models\ContextBase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ContextSearchController extends Controller
{
    public function search(ShowContextBaseRequest $request, ContextBase $contextBase, RunLoggedSearchAction $search): JsonResponse
    {
        $query = $request->string('q')->toString();

        return response()->json($search->handle($request->user(), mb_substr($query, 0, 500), $contextBase, 10, 'web', $request));
    }

    public function reindex(ContextNodeRequest $request, ContextBase $contextBase): RedirectResponse
    {
        $nodes = $contextBase->contextNodes()->where('type', '!=', ContextNodeType::Folder->value)->get();

        $contextBase->contextNodes()
            ->where('type', '!=', ContextNodeType::Folder->value)
            ->update(['index_status' => 'pending', 'index_error' => null]);

        foreach ($nodes as $node) {
            IndexContextNodeJob::enqueue($node, force: true);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.rag.reindex_started')]);

        return back();
    }
}
