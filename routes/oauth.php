<?php

declare(strict_types=1);

use App\Http\Controllers\OAuth\OAuthController;
use Illuminate\Support\Facades\Route;

// OAuth 2.1 for MCP clients: discovery (RFC 9728, RFC 8414), dynamic client
// registration (RFC 7591) and token endpoint. Stateless, no CSRF.
Route::get('.well-known/oauth-protected-resource/{path?}', [OAuthController::class, 'protectedResource'])->where('path', '.*');
Route::get('.well-known/oauth-authorization-server/{path?}', [OAuthController::class, 'authorizationServer'])->where('path', '.*');
Route::post('oauth/register', [OAuthController::class, 'register'])->middleware('throttle:20,1');
Route::post('oauth/token', [OAuthController::class, 'token'])->middleware('throttle:60,1');
