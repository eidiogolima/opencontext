<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApiTokenController extends Controller
{
    public function index(Request $request): Response
    {
        $tokens = ApiToken::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->map(fn (ApiToken $token): array => [
                'id' => $token->id,
                'name' => $token->name,
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'created_at' => $token->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('settings/ApiTokens', [
            'tokens' => $tokens,
            'apiUrl' => url('/api/v1'),
        ]);
    }

    /**
     * Returns the plain token as JSON: it is shown once and never stored.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);

        abort_if(ApiToken::query()->where('user_id', $request->user()->id)->count() >= 25, 422, 'Too many API tokens.');

        [$token, $plain] = ApiToken::issue($request->user(), $data['name']);

        return response()->json(['id' => $token->id, 'name' => $token->name, 'token' => $plain], 201);
    }

    public function destroy(Request $request, ApiToken $apiToken): RedirectResponse
    {
        abort_unless($apiToken->user_id === $request->user()->id, 403);

        $apiToken->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.rag.token_revoked')]);

        return back();
    }
}
