<?php

declare(strict_types=1);

use App\Models\ApiToken;
use App\Models\ContextBase;
use App\Models\OauthClient;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('requires login', function () {
    $this->get('/integrations')->assertRedirect('/login');
});

it('lists only the oauth connections of the user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    [$mine] = ApiToken::issue($user, 'OAuth: Claude');
    $mine->update(['oauth_client_id' => 'client-1']);
    ApiToken::issue($user, 'Manual token');
    [$theirs] = ApiToken::issue($other, 'OAuth: Cursor');
    $theirs->update(['oauth_client_id' => 'client-2']);

    $this->actingAs($user)->get('/integrations')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('integrations/Index')
            ->has('connections', 1)
            ->where('connections.0.name', 'Claude')
            ->where('mcpUrl', url('/api/mcp'))
            ->where('apiUrl', url('/api/v1')));
});

it('seeds sample context for a user only once', function () {
    $user = User::factory()->create(['email' => 'seed@example.com']);

    $this->artisan('context:seed-sample', ['email' => 'seed@example.com'])->assertSuccessful();

    expect(ContextBase::where('user_id', $user->id)->count())->toBe(2);

    $this->artisan('context:seed-sample', ['email' => 'seed@example.com'])->assertSuccessful();

    expect(ContextBase::where('user_id', $user->id)->count())->toBe(2);
    expect(ContextBase::where('name', 'Exemplo: Handbook da empresa')->first()->contextNodes()->count())->toBe(8);
});

it('fails for an unknown user', function () {
    $this->artisan('context:seed-sample', ['email' => 'nobody@example.com'])->assertFailed();
});

it('turns markdown tables into readable lists', function () {
    $user = User::factory()->create();
    [$token, $plain] = ApiToken::issue($user, 'Agent');
    $base = ContextBase::factory()->create(['user_id' => $user->id]);

    $md = "# Repos\n\n| Repo | O que é | Stack |\n|---|---|---|\n| `app` | Painel | Laravel |\n";

    $this->withToken($plain)->postJson('/api/mcp', [
        'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
        'params' => ['name' => 'create_page', 'arguments' => ['base_id' => $base->id, 'name' => 'T', 'markdown' => $md]],
    ])->assertOk();

    $text = collect($base->contextNodes()->first()->content)->pluck('text')->implode("\n");

    expect($text)->not->toContain('|---')
        ->and($text)->toContain('O que é: Painel')
        ->and($text)->toContain('Stack: Laravel');
});

it('fixes markdown tables left as plain text in existing pages', function () {
    $user = User::factory()->create();
    $base = ContextBase::factory()->create(['user_id' => $user->id]);
    $mk = fn (string $t) => ['id' => bin2hex(random_bytes(4)), 'type' => 'paragraph', 'text' => $t, 'checked' => false];
    $page = $base->contextNodes()->create(['type' => 'page', 'name' => 'P', 'content' => [
        $mk('Intro'), $mk('| Repo | Stack |'), $mk('|---|---|'), $mk('| <code>app</code> | Laravel |'),
    ]]);

    $this->artisan('context:fix-tables')->assertSuccessful();
    $texts = collect($page->fresh()->content)->pluck('text')->all();

    expect($texts)->toBe(['Intro', '<b>Repo</b> · <b>Stack</b>', '<b><code>app</code></b> — Stack: Laravel']);

    $this->artisan('context:fix-tables')->assertSuccessful();
    expect(collect($page->fresh()->content)->pluck('text')->all())->toBe($texts);
});
