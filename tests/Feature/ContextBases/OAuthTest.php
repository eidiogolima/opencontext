<?php

declare(strict_types=1);

use App\Models\User;

function oauthRegister($test, string $redirect = 'https://client.example/callback'): string
{
    return $test->postJson('/oauth/register', ['client_name' => 'Test client', 'redirect_uris' => [$redirect]])
        ->assertCreated()
        ->json('client_id');
}

function pkce(): array
{
    $verifier = str_repeat('a1B2c3D4e5', 5);
    $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

    return [$verifier, $challenge];
}

test('discovery documents point to the OAuth endpoints', function () {
    $this->getJson('/.well-known/oauth-protected-resource')->assertOk()->assertJsonPath('resource', rtrim(config('app.url'), '/').'/api/mcp');
    $this->getJson('/.well-known/oauth-protected-resource/api/mcp')->assertOk();
    $this->getJson('/.well-known/oauth-authorization-server')->assertOk()->assertJsonPath('code_challenge_methods_supported.0', 'S256');
});

test('the MCP endpoint advertises the OAuth metadata on 401', function () {
    $this->postJson('/api/mcp', [])->assertUnauthorized()->assertHeader('WWW-Authenticate');

    expect($this->postJson('/api/mcp', [])->headers->get('WWW-Authenticate'))->toContain('resource_metadata=');
});

test('dangerous redirect URIs are rejected at registration', function (string $uri) {
    $this->postJson('/oauth/register', ['redirect_uris' => [$uri]])->assertStatus(400)->assertJsonPath('error', 'invalid_redirect_uri');
})->with(['javascript:alert(1)', 'http://evil.example/cb', 'data:text/html,x']);

test('the authorization code flow with PKCE issues tokens that work on the MCP endpoint', function () {
    $user = User::factory()->create();
    $clientId = oauthRegister($this);
    [$verifier, $challenge] = pkce();

    $query = http_build_query([
        'response_type' => 'code', 'client_id' => $clientId, 'redirect_uri' => 'https://client.example/callback',
        'code_challenge' => $challenge, 'code_challenge_method' => 'S256', 'state' => 'xyz',
    ]);

    $this->get('/oauth/authorize?'.$query)->assertRedirect(route('login'));

    $this->actingAs($user)->get('/oauth/authorize?'.$query)->assertOk()->assertSee('Test client');

    $response = $this->actingAs($user)->post('/oauth/authorize', [
        'response_type' => 'code', 'client_id' => $clientId, 'redirect_uri' => 'https://client.example/callback',
        'code_challenge' => $challenge, 'code_challenge_method' => 'S256', 'state' => 'xyz', 'decision' => 'approve',
    ]);

    $location = $response->headers->get('Location');
    expect($location)->toStartWith('https://client.example/callback?');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $out);
    expect($out['state'])->toBe('xyz');

    $this->postJson('/oauth/token', ['grant_type' => 'authorization_code', 'code' => $out['code'], 'client_id' => $clientId, 'redirect_uri' => 'https://client.example/callback', 'code_verifier' => 'wrong'.$verifier])
        ->assertStatus(400)->assertJsonPath('error', 'invalid_grant');

    // The code is single use, even after a failed attempt.
    $this->postJson('/oauth/token', ['grant_type' => 'authorization_code', 'code' => $out['code'], 'client_id' => $clientId, 'redirect_uri' => 'https://client.example/callback', 'code_verifier' => $verifier])
        ->assertStatus(400);
});

test('a valid code is exchanged once and the refresh token rotates', function () {
    $user = User::factory()->create();
    $clientId = oauthRegister($this);
    [$verifier, $challenge] = pkce();

    $location = $this->actingAs($user)->post('/oauth/authorize', [
        'response_type' => 'code', 'client_id' => $clientId, 'redirect_uri' => 'https://client.example/callback',
        'code_challenge' => $challenge, 'code_challenge_method' => 'S256', 'decision' => 'approve',
    ])->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $out);

    $tokens = $this->postJson('/oauth/token', ['grant_type' => 'authorization_code', 'code' => $out['code'], 'client_id' => $clientId, 'redirect_uri' => 'https://client.example/callback', 'code_verifier' => $verifier])
        ->assertOk()->assertJsonPath('token_type', 'Bearer')->json();

    $this->withToken($tokens['access_token'])->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertOk();

    $refreshed = $this->postJson('/oauth/token', ['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token'], 'client_id' => $clientId])
        ->assertOk()->json();

    expect($refreshed['access_token'])->not->toBe($tokens['access_token']);

    // The old refresh token no longer works.
    $this->postJson('/oauth/token', ['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token'], 'client_id' => $clientId])->assertStatus(400);
    $this->withToken($tokens['access_token'])->postJson('/api/mcp', [])->assertUnauthorized();
});

test('authorization requests with an unregistered redirect URI are refused', function () {
    $user = User::factory()->create();
    $clientId = oauthRegister($this);
    [, $challenge] = pkce();

    $this->actingAs($user)->post('/oauth/authorize', [
        'response_type' => 'code', 'client_id' => $clientId, 'redirect_uri' => 'https://evil.example/cb',
        'code_challenge' => $challenge, 'code_challenge_method' => 'S256', 'decision' => 'approve',
    ])->assertOk()->assertSee('Invalid authorization request.');
});
