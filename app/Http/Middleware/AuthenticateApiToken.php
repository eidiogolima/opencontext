<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates API calls with `Authorization: Bearer oc_...` tokens.
 */
class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();

        $token = $plain !== null && $plain !== ''
            ? ApiToken::query()->with('user')->where('token_hash', ApiToken::hash($plain))->first()
            : null;

        $expired = $token !== null && $token->expires_at !== null && $token->expires_at->isPast();

        if ($token === null || $token->user === null || $expired) {
            // MCP clients read resource_metadata to discover the OAuth server (RFC 9728).
            $challenge = 'Bearer resource_metadata="'.rtrim((string) config('app.url'), '/').'/.well-known/oauth-protected-resource"'
                .($plain !== null && $plain !== '' ? ', error="invalid_token"' : '');

            return response()->json(['message' => 'Invalid or missing API token.'], 401, ['WWW-Authenticate' => $challenge]);
        }

        if ($token->last_used_at === null || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        $request->attributes->set('api_token', $token);
        Auth::setUser($token->user);
        $request->setUserResolver(fn () => $token->user);

        return $next($request);
    }
}
