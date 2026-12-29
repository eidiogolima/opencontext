<?php

declare(strict_types=1);

use App\Actions\Rag\IndexContextNodeAction;
use App\Enums\ContextNodeType;
use App\Models\ApiToken;
use App\Models\ContextBase;
use App\Models\ContextNode;
use App\Models\ContextQuery;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the dashboard shows real queries, agents, sources and activity', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $base = ContextBase::factory()->create(['user_id' => $user->id, 'name' => 'Handbook']);
    $page = ContextNode::factory()->create([
        'context_base_id' => $base->id,
        'type' => ContextNodeType::Page,
        'name' => 'Pricing',
        'content' => [['type' => 'paragraph', 'text' => 'The refund policy lasts thirty days.']],
    ]);
    app(IndexContextNodeAction::class)->handle($page);

    [, $plain] = ApiToken::issue($user, 'OAuth: Claude');

    $this->withToken($plain)->postJson('/api/v1/search', ['query' => 'refund policy'])->assertOk();
    $this->withToken($plain)->postJson('/api/v1/search', ['query' => 'zzqqxx unknown'])->assertOk();

    expect(ContextQuery::query()->where('user_id', $user->id)->count())->toBe(2);

    ContextQuery::query()->create([
        'user_id' => $other->id,
        'channel' => 'web',
        'agent' => 'Web',
        'query' => 'not mine',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('stats.queries.value', 2)
            ->where('stats.answered.value', 50)
            ->where('stats.sources.value', 1)
            ->where('agents.0.name', 'Claude')
            ->where('agents.0.queries', 2)
            ->where('sources.0.name', 'Handbook')
            ->where('sources.0.chunks', 1)
            ->has('series', 30)
            ->has('activity', 2));
});

test('the dashboard is empty for a new user', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('stats.queries.value', 0)
            ->where('stats.answered.value', null)
            ->where('agents', [])
            ->where('sources', [])
            ->where('activity', []));
});
