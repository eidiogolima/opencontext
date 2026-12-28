<?php

declare(strict_types=1);

namespace App\Http\Controllers\OAuth;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\OauthClient;
use App\Models\OauthCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * OAuth 2.1 authorization server for MCP clients: authorization code with
 * mandatory PKCE (S256), public clients, dynamic registration and refresh
 * token rotation. Access tokens are regular API tokens with an expiry, so
 * they also appear (and can be revoked) in Settings > API tokens.
 */
class OAuthController extends Controller
{
    private const ACCESS_TTL = 3600;

    private const REFRESH_TTL_DAYS = 60;

    private const CODE_TTL_MINUTES = 10;

    private const SCOPE = 'context:read context:write';

    public function protectedResource(): JsonResponse
    {
        return response()->json([
            'resource' => $this->base().'/api/mcp',
            'authorization_servers' => [$this->base()],
            'bearer_methods_supported' => ['header'],
            'scopes_supported' => explode(' ', self::SCOPE),
            'resource_name' => 'OpenContext',
        ]);
    }

    public function authorizationServer(): JsonResponse
    {
        return response()->json([
            'issuer' => $this->base(),
            'authorization_endpoint' => $this->base().'/oauth/authorize',
            'token_endpoint' => $this->base().'/oauth/token',
            'registration_endpoint' => $this->base().'/oauth/register',
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['none'],
            'scopes_supported' => explode(' ', self::SCOPE),
        ]);
    }

    /**
     * Dynamic client registration (RFC 7591), public clients only.
     */
    public function register(Request $request): JsonResponse
    {
        $uris = $request->input('redirect_uris');

        if (! is_array($uris) || $uris === [] || count($uris) > 10) {
            return $this->oauthError('invalid_redirect_uri', 'redirect_uris must be a list of 1 to 10 URIs.');
        }

        foreach ($uris as $uri) {
            if (! is_string($uri) || ! $this->validRedirectUri($uri)) {
                return $this->oauthError('invalid_redirect_uri', 'Unsupported redirect URI.');
            }
        }

        $name = Str::limit(trim((string) $request->input('client_name', 'MCP client')), 100, '');

        $client = OauthClient::query()->create([
            'client_id' => 'occ_'.Str::random(32),
            'name' => $name !== '' ? $name : 'MCP client',
            'redirect_uris' => array_values(array_unique($uris)),
        ]);

        return response()->json([
            'client_id' => $client->client_id,
            'client_name' => $client->name,
            'redirect_uris' => $client->redirect_uris,
            'grant_types' => ['authorization_code', 'refresh_token'],
            'response_types' => ['code'],
            'token_endpoint_auth_method' => 'none',
            'client_id_issued_at' => $client->created_at?->timestamp,
        ], 201);
    }

    public function authorizeShow(Request $request): Response|RedirectResponse
    {
        $params = $this->authorizationRequest($request);

        if (is_string($params)) {
            return $this->consentPage('oauth.error', ['message' => $params]);
        }

        return $this->consentPage('oauth.authorize', [
            'client' => $params['client'],
            'params' => $params['fields'],
            'host' => parse_url($params['redirect_uri'], PHP_URL_HOST) ?: (parse_url($params['redirect_uri'], PHP_URL_SCHEME) ?: ''),
            'email' => $request->user()->email,
        ]);
    }

    public function authorizeDecision(Request $request): Response|RedirectResponse
    {
        $params = $this->authorizationRequest($request);

        if (is_string($params)) {
            return $this->consentPage('oauth.error', ['message' => $params]);
        }

        $state = (string) $request->input('state', '');

        if ($request->input('decision') !== 'approve') {
            return redirect()->away($this->redirectTo($params['redirect_uri'], ['error' => 'access_denied', 'state' => $state]));
        }

        $code = Str::random(48);

        OauthCode::query()->create([
            'code_hash' => hash('sha256', $code),
            'client_id' => $params['client']->client_id,
            'user_id' => $request->user()->id,
            'redirect_uri' => $params['redirect_uri'],
            'code_challenge' => $params['code_challenge'],
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
        ]);

        return redirect()->away($this->redirectTo($params['redirect_uri'], ['code' => $code, 'state' => $state, 'iss' => $this->base()]));
    }

    public function token(Request $request): JsonResponse
    {
        return match ((string) $request->input('grant_type')) {
            'authorization_code' => $this->exchangeCode($request),
            'refresh_token' => $this->refresh($request),
            default => $this->oauthError('unsupported_grant_type', 'Use authorization_code or refresh_token.'),
        };
    }

    private function exchangeCode(Request $request): JsonResponse
    {
        $code = OauthCode::query()->where('code_hash', hash('sha256', (string) $request->input('code')))->first();

        if ($code === null) {
            return $this->oauthError('invalid_grant', 'Invalid authorization code.');
        }

        // Single use: burn the code before any other check.
        $code->delete();

        $verifier = (string) $request->input('code_verifier');
        $expected = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        $valid = $code->expires_at->isFuture()
            && hash_equals($code->client_id, (string) $request->input('client_id'))
            && hash_equals($code->redirect_uri, (string) $request->input('redirect_uri'))
            && preg_match('/^[A-Za-z0-9\-._~]{43,128}$/', $verifier) === 1
            && hash_equals($code->code_challenge, $expected);

        if (! $valid) {
            return $this->oauthError('invalid_grant', 'The authorization code is invalid, expired or the PKCE check failed.');
        }

        $client = OauthClient::query()->where('client_id', $code->client_id)->first();
        $user = \App\Models\User::query()->find($code->user_id);

        if ($client === null || $user === null) {
            return $this->oauthError('invalid_grant', 'Invalid authorization code.');
        }

        $token = ApiToken::query()->create([
            'user_id' => $user->id,
            'name' => 'OAuth: '.$client->name,
            'token_hash' => ApiToken::hash(Str::random(64)),
            'oauth_client_id' => $client->client_id,
        ]);

        return $this->issue($token);
    }

    private function refresh(Request $request): JsonResponse
    {
        $token = ApiToken::query()
            ->where('refresh_hash', ApiToken::hash((string) $request->input('refresh_token')))
            ->first();

        if (
            $token === null
            || $token->refresh_expires_at === null
            || $token->refresh_expires_at->isPast()
            || ! hash_equals((string) $token->oauth_client_id, (string) $request->input('client_id'))
        ) {
            return $this->oauthError('invalid_grant', 'Invalid refresh token.');
        }

        return $this->issue($token);
    }

    /**
     * Rotates both secrets on the token row and returns them once.
     */
    private function issue(ApiToken $token): JsonResponse
    {
        $access = ApiToken::PREFIX.Str::random(40);
        $refresh = 'ocr_'.Str::random(48);

        $token->forceFill([
            'token_hash' => ApiToken::hash($access),
            'expires_at' => now()->addSeconds(self::ACCESS_TTL),
            'refresh_hash' => ApiToken::hash($refresh),
            'refresh_expires_at' => now()->addDays(self::REFRESH_TTL_DAYS),
        ])->save();

        return response()->json([
            'access_token' => $access,
            'token_type' => 'Bearer',
            'expires_in' => self::ACCESS_TTL,
            'refresh_token' => $refresh,
            'scope' => self::SCOPE,
        ], 200, ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache']);
    }

    /**
     * @return array{client: OauthClient, redirect_uri: string, code_challenge: string, fields: array<string, string>}|string
     */
    private function authorizationRequest(Request $request): array|string
    {
        $client = OauthClient::query()->where('client_id', (string) $request->input('client_id'))->first();
        $redirect = (string) $request->input('redirect_uri');

        if ($client === null || ! in_array($redirect, $client->redirect_uris, true)) {
            return __('Invalid authorization request.');
        }

        $challenge = (string) $request->input('code_challenge');

        if (
            $request->input('response_type') !== 'code'
            || $request->input('code_challenge_method') !== 'S256'
            || preg_match('/^[A-Za-z0-9\-._~]{43,128}$/', $challenge) !== 1
        ) {
            return __('Invalid authorization request.');
        }

        return [
            'client' => $client,
            'redirect_uri' => $redirect,
            'code_challenge' => $challenge,
            'fields' => [
                'response_type' => 'code',
                'client_id' => $client->client_id,
                'redirect_uri' => $redirect,
                'code_challenge' => $challenge,
                'code_challenge_method' => 'S256',
                'state' => Str::limit((string) $request->input('state', ''), 500, ''),
                'scope' => Str::limit((string) $request->input('scope', self::SCOPE), 200, ''),
            ],
        ];
    }

    /**
     * Renders a consent page without the form-action CSP, because browsers
     * also apply form-action to the redirect that follows the form post and
     * the client's redirect URI is on another origin.
     *
     * @param  array<string, mixed>  $data
     */
    private function consentPage(string $view, array $data): Response
    {
        return response()->view($view, $data)->withHeaders([
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; frame-ancestors 'none'",
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * @param  array<string, string>  $query
     */
    private function redirectTo(string $uri, array $query): string
    {
        $query = array_filter($query, fn (string $value): bool => $value !== '');

        return $uri.(str_contains($uri, '?') ? '&' : '?').http_build_query($query);
    }

    private function validRedirectUri(string $uri): bool
    {
        if (strlen($uri) > 500 || str_contains($uri, '#') || preg_match('/[\s\x00-\x1f]/', $uri)) {
            return false;
        }

        $parts = parse_url($uri);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        if ($scheme === '' || in_array($scheme, ['javascript', 'data', 'file', 'vbscript', 'about', 'blob'], true)) {
            return false;
        }

        if ($scheme === 'http') {
            return in_array($parts['host'] ?? '', ['localhost', '127.0.0.1', '[::1]'], true);
        }

        if ($scheme === 'https') {
            return ($parts['host'] ?? '') !== '';
        }

        // Native apps (Cursor, VS Code...) use custom schemes such as cursor://...
        return preg_match('/^[a-z][a-z0-9+.\-]*$/', $scheme) === 1;
    }

    private function oauthError(string $error, string $description): JsonResponse
    {
        return response()->json(['error' => $error, 'error_description' => $description], 400, ['Cache-Control' => 'no-store']);
    }

    private function base(): string
    {
        return rtrim((string) config('app.url'), '/');
    }
}
