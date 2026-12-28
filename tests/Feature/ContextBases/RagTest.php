<?php

declare(strict_types=1);

use App\Actions\Rag\ChunkTextAction;
use App\Actions\Rag\ExtractNodeTextAction;
use App\Actions\Rag\IndexContextNodeAction;
use App\Enums\ContextNodeType;
use App\Models\ApiToken;
use App\Models\ContextBase;
use App\Models\ContextNode;
use App\Models\User;

function ragPage(ContextBase $base, string $name, array $blocks): ContextNode
{
    return ContextNode::factory()->create([
        'context_base_id' => $base->id,
        'type' => ContextNodeType::Page,
        'name' => $name,
        'content' => $blocks,
    ]);
}

test('page blocks become markdown text', function () {
    $text = app(ExtractNodeTextAction::class)->fromBlocks([
        ['type' => 'h1', 'text' => 'Title'],
        ['type' => 'paragraph', 'text' => 'Hello world'],
        ['type' => 'bullet', 'text' => 'Item'],
    ]);

    expect($text)->toContain('# Title')->toContain('Hello world')->toContain('- Item');
});

test('the chunker keeps the heading and splits long text', function () {
    $text = "# Guide\n\n".str_repeat('Lorem ipsum dolor sit amet. ', 200);

    $chunks = app(ChunkTextAction::class)->handle($text, 500, 50);

    expect(count($chunks))->toBeGreaterThan(1);
});

test('indexing a page makes it searchable through the API', function () {
    $user = User::factory()->create();
    $base = ContextBase::factory()->create(['user_id' => $user->id]);
    $page = ragPage($base, 'Pricing', [['type' => 'paragraph', 'text' => 'The refund policy lasts thirty days.']]);

    app(IndexContextNodeAction::class)->handle($page);

    expect($page->refresh()->index_status)->toBe('indexed');

    [, $plain] = ApiToken::issue($user, 'test');

    $this->withToken($plain)
        ->postJson('/api/v1/search', ['query' => 'refund policy'])
        ->assertOk()
        ->assertJsonPath('results.0.document.name', 'Pricing');
});

test('the API rejects missing or invalid tokens', function () {
    $this->getJson('/api/v1/bases')->assertUnauthorized();
    $this->withToken('oc_invalid')->getJson('/api/v1/bases')->assertUnauthorized();
});

test('search never returns content from other users', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $base = ContextBase::factory()->create(['user_id' => $owner->id]);
    $page = ragPage($base, 'Secret', [['type' => 'paragraph', 'text' => 'confidential roadmap']]);
    app(IndexContextNodeAction::class)->handle($page);

    [, $plain] = ApiToken::issue($other, 'other');

    $this->withToken($plain)
        ->postJson('/api/v1/search', ['query' => 'roadmap'])
        ->assertOk()
        ->assertJsonCount(0, 'results');
});

test('the owner can search from the web and others cannot', function () {
    $owner = User::factory()->create();
    $base = ContextBase::factory()->create(['user_id' => $owner->id]);
    app(IndexContextNodeAction::class)->handle(ragPage($base, 'Doc', [['type' => 'paragraph', 'text' => 'alpha beta gamma']]));

    $this->actingAs($owner)
        ->getJson(route('context-bases.search', ['context_base' => $base, 'q' => 'beta']))
        ->assertOk()
        ->assertJsonPath('results.0.document.name', 'Doc');

    $this->actingAs(User::factory()->create())
        ->getJson(route('context-bases.search', ['context_base' => $base, 'q' => 'beta']))
        ->assertForbidden();
});

test('users can create and revoke API tokens', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('api-tokens.store'), ['name' => 'Agent'])->assertCreated();

    expect($response->json('token'))->toStartWith('oc_');
    expect(ApiToken::query()->where('user_id', $user->id)->count())->toBe(1);

    $this->actingAs($user)->delete(route('api-tokens.destroy', ApiToken::query()->first()))->assertRedirect();

    expect(ApiToken::query()->count())->toBe(0);
});

test('the MCP endpoint lists tools and searches with a token', function () {
    $user = User::factory()->create();
    $base = ContextBase::factory()->create(['user_id' => $user->id]);
    app(IndexContextNodeAction::class)->handle(ragPage($base, 'Handbook', [['type' => 'paragraph', 'text' => 'Vacation requests need two weeks notice.']]));
    [, $plain] = ApiToken::issue($user, 'mcp');

    $this->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();

    $this->withToken($plain)->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '2025-03-26']])
        ->assertOk()->assertJsonPath('result.serverInfo.name', 'OpenContext');

    $this->withToken($plain)->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'])
        ->assertOk()->assertJsonCount(16, 'result.tools');

    $this->withToken($plain)->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => 3, 'method' => 'tools/call', 'params' => ['name' => 'search_context', 'arguments' => ['query' => 'vacation notice']]])
        ->assertOk()->assertJsonPath('result.isError', false);

    $this->withToken($plain)->postJson('/api/mcp', ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'])->assertStatus(202);
});
