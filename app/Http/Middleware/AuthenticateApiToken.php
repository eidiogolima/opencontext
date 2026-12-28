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

        if ($token === null || $token->user === null) {
            return response()->json(['message' => 'Invalid or missing API token.'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        if ($token->last_used_at === null || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        Auth::setUser($token->user);
        $request->setUserResolver(fn () => $token->user);

        return $next($request);
    }
}
