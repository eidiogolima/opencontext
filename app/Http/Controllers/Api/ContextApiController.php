<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Rag\RunLoggedSearchAction;
use App\Enums\ContextNodeType;
use App\Http\Controllers\Controller;
use App\Models\ContextBase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContextApiController extends Controller
{
    public function bases(Request $request): JsonResponse
    {
        $bases = ContextBase::query()
            ->where('user_id', $request->user()->id)
            ->withCount(['chunks'])
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $bases->map(fn (ContextBase $base): array => [
                'id' => $base->id,
                'name' => $base->name,
                'description' => $base->description,
                'chunks' => $base->chunks_count,
            ])->all(),
        ]);
    }

    public function documents(Request $request, int $base): JsonResponse
    {
        $contextBase = ContextBase::query()->where('user_id', $request->user()->id)->findOrFail($base);

        $documents = $contextBase->contextNodes()
            ->where('type', '!=', ContextNodeType::Folder->value)
            ->withCount('chunks')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $documents->map(fn ($node): array => [
                'id' => $node->id,
                'name' => $node->name,
                'type' => $node->type->value,
                'status' => $node->index_status,
                'error' => $node->index_error,
                'chunks' => $node->chunks_count,
                'indexed_at' => $node->indexed_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    public function search(Request $request, RunLoggedSearchAction $search): JsonResponse
    {
        $data = $request->validate([
            'query' => ['required', 'string', 'max:500'],
            'base_id' => ['nullable', 'integer'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.(int) config('rag.search.max_limit')],
        ]);

        $base = null;

        if (isset($data['base_id'])) {
            $base = ContextBase::query()->where('user_id', $request->user()->id)->find($data['base_id']);

            abort_if($base === null, 404, 'Context base not found.');
        }

        return response()->json($search->handle($request->user(), $data['query'], $base, $data['limit'] ?? null, 'api', $request));
    }
}
