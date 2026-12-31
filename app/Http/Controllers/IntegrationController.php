<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ApiToken;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IntegrationController extends Controller
{
    public function index(Request $request): Response
    {
        $connections = ApiToken::query()
            ->where('user_id', $request->user()->id)
            ->whereNotNull('oauth_client_id')
            ->latest()
            ->get()
            ->map(fn (ApiToken $token): array => [
                'id' => $token->id,
                'name' => preg_replace('/^OAuth:\s*/', '', $token->name) ?: $token->name,
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'created_at' => $token->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('integrations/Index', [
            'connections' => $connections,
            'mcpUrl' => url('/api/mcp'),
            'apiUrl' => url('/api/v1'),
            'discoveryUrl' => url('/.well-known/oauth-authorization-server'),
            'resourceUrl' => url('/.well-known/oauth-protected-resource'),
        ]);
    }
}
