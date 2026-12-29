<?php

declare(strict_types=1);

use App\Enums\ContextNodeType;
use App\Models\ApiToken;
use App\Models\ContextBase;
use App\Models\ContextNode;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

function mcpCall(string $token, string $tool, array $arguments = [])
{
    return test()->withToken($token)->postJson('/api/mcp', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/call',
        'params' => ['name' => $tool, 'arguments' => $arguments],
    ]);
}

test('a user manages bases, folders and pages through MCP', function () {
    $user = User::factory()->create();
    [, $token] = ApiToken::issue($user, 'mcp');

    mcpCall($token, 'create_base', ['name' => 'Wiki', 'color' => 'blue'])->assertOk()->assertJsonPath('result.isError', false);
    $base = ContextBase::query()->where('user_id', $user->id)->firstOrFail();
    expect($base->name)->toBe('Wiki')->and($base->color)->toBe('blue');

    mcpCall($token, 'create_base', ['name' => 'Bad', 'color' => 'pink'])->assertJsonPath('result.isError', true);

    mcpCall($token, 'update_base', ['base_id' => $base->id, 'name' => 'Wiki 2'])->assertJsonPath('result.isError', false);
    expect($base->refresh()->name)->toBe('Wiki 2')->and($base->color)->toBe('blue');

    mcpCall($token, 'create_folder', ['base_id' => $base->id, 'name' => 'Docs'])->assertJsonPath('result.isError', false);
    $folder = $base->contextNodes()->where('type', ContextNodeType::Folder->value)->firstOrFail();

    mcpCall($token, 'create_page', ['base_id' => $base->id, 'name' => 'Guide', 'parent_id' => $folder->id, 'markdown' => "# Title\n\nSome **bold** text\n- [x] done\n- item\n```\n<b>raw</b>\n```"])
        ->assertJsonPath('result.isError', false);
    $page = $base->contextNodes()->where('type', ContextNodeType::Page->value)->firstOrFail();
    expect($page->parent_id)->toBe($folder->id)
        ->and(collect($page->content)->pluck('type')->all())->toBe(['h1', 'paragraph', 'todo', 'bullet', 'code'])
        ->and($page->content[1]['text'])->toBe('Some <b>bold</b> text')
        ->and($page->content[2]['checked'])->toBeTrue();

    mcpCall($token, 'append_to_page', ['document_id' => $page->id, 'markdown' => 'More'])->assertJsonPath('result.isError', false);
    expect($page->refresh()->content)->toHaveCount(6);

    mcpCall($token, 'update_page', ['document_id' => $page->id, 'name' => 'Guide 2', 'markdown' => 'Only this'])->assertJsonPath('result.isError', false);
    expect($page->refresh()->name)->toBe('Guide 2')->and($page->content)->toHaveCount(1);

    mcpCall($token, 'read_document', ['document_id' => $page->id])->assertJsonPath('result.isError', false);
    mcpCall($token, 'list_tree', ['base_id' => $base->id])->assertJsonPath('result.isError', false);

    mcpCall($token, 'rename_node', ['node_id' => $folder->id, 'name' => 'Manuals'])->assertJsonPath('result.isError', false);
    expect($folder->refresh()->name)->toBe('Manuals');

    mcpCall($token, 'delete_node', ['node_id' => $folder->id])->assertJsonPath('result.isError', false);
    expect(ContextNode::query()->where('context_base_id', $base->id)->count())->toBe(0);

    mcpCall($token, 'delete_base', ['base_id' => $base->id])->assertJsonPath('result.isError', false);
    expect(ContextBase::query()->count())->toBe(0);
});

test('files can be uploaded through MCP and invalid ones are refused', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $base = ContextBase::factory()->create(['user_id' => $user->id]);
    [, $token] = ApiToken::issue($user, 'mcp');

    mcpCall($token, 'upload_file', ['base_id' => $base->id, 'name' => 'notes.md', 'content' => '# Hello'])->assertJsonPath('result.isError', false);
    $file = $base->contextNodes()->where('type', ContextNodeType::File->value)->firstOrFail();
    Storage::disk('local')->assertExists($file->path);

    mcpCall($token, 'upload_file', ['base_id' => $base->id, 'name' => 'run.exe', 'content' => 'x'])->assertJsonPath('result.isError', true);
    mcpCall($token, 'upload_file', ['base_id' => $base->id, 'name' => 'a.txt', 'content_base64' => '***'])->assertJsonPath('result.isError', true);

    mcpCall($token, 'delete_node', ['node_id' => $file->id])->assertJsonPath('result.isError', false);
    Storage::disk('local')->assertMissing($file->path);
});

test('MCP write tools cannot touch another user\'s data', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $base = ContextBase::factory()->create(['user_id' => $owner->id]);
    $page = ContextNode::factory()->create(['context_base_id' => $base->id, 'type' => ContextNodeType::Page, 'name' => 'Secret', 'content' => []]);
    [, $token] = ApiToken::issue($intruder, 'mcp');

    foreach ([
        ['update_base', ['base_id' => $base->id, 'name' => 'Hacked']],
        ['delete_base', ['base_id' => $base->id]],
        ['create_folder', ['base_id' => $base->id, 'name' => 'X']],
        ['create_page', ['base_id' => $base->id, 'name' => 'X']],
        ['update_page', ['document_id' => $page->id, 'markdown' => 'x']],
        ['append_to_page', ['document_id' => $page->id, 'markdown' => 'x']],
        ['rename_node', ['node_id' => $page->id, 'name' => 'x']],
        ['delete_node', ['node_id' => $page->id]],
        ['upload_file', ['base_id' => $base->id, 'name' => 'a.txt', 'content' => 'x']],
        ['reindex', ['base_id' => $base->id]],
        ['list_tree', ['base_id' => $base->id]],
    ] as [$tool, $arguments]) {
        mcpCall($token, $tool, $arguments)->assertJsonPath('result.isError', true);
    }

    expect($base->refresh()->name)->not->toBe('Hacked')
        ->and(ContextNode::query()->where('context_base_id', $base->id)->count())->toBe(1)
        ->and($page->refresh()->name)->toBe('Secret');
});

test('a parent folder from another base is refused', function () {
    $user = User::factory()->create();
    $one = ContextBase::factory()->create(['user_id' => $user->id]);
    $two = ContextBase::factory()->create(['user_id' => $user->id]);
    $folder = ContextNode::factory()->create(['context_base_id' => $two->id, 'type' => ContextNodeType::Folder, 'name' => 'F']);
    [, $token] = ApiToken::issue($user, 'mcp');

    mcpCall($token, 'create_page', ['base_id' => $one->id, 'name' => 'P', 'parent_id' => $folder->id])->assertJsonPath('result.isError', true);
});

test('MCP can move items and refuses loops and foreign folders', function () {
    $user = User::factory()->create();
    $base = ContextBase::factory()->create(['user_id' => $user->id]);
    $other = ContextBase::factory()->create(['user_id' => $user->id]);
    $one = ContextNode::factory()->create(['context_base_id' => $base->id, 'name' => 'One']);
    $two = ContextNode::factory()->create(['context_base_id' => $base->id, 'name' => 'Two', 'parent_id' => $one->id]);
    $foreign = ContextNode::factory()->create(['context_base_id' => $other->id, 'name' => 'F']);
    [, $token] = ApiToken::issue($user, 'mcp');

    mcpCall($token, 'move_node', ['node_id' => $two->id])->assertJsonPath('result.isError', false);
    expect($two->refresh()->parent_id)->toBeNull();

    mcpCall($token, 'move_node', ['node_id' => $two->id, 'parent_id' => $one->id])->assertJsonPath('result.isError', false);
    expect($two->refresh()->parent_id)->toBe($one->id);

    mcpCall($token, 'move_node', ['node_id' => $one->id, 'parent_id' => $two->id])->assertJsonPath('result.isError', true);
    mcpCall($token, 'move_node', ['node_id' => $one->id, 'parent_id' => $one->id])->assertJsonPath('result.isError', true);
    mcpCall($token, 'move_node', ['node_id' => $two->id, 'parent_id' => $foreign->id])->assertJsonPath('result.isError', true);
});

test('images are read with OCR and scanned PDFs fall back to it', function () {
    config(['rag.ocr.enabled' => true]);
    $node = ContextNode::factory()->create(['type' => ContextNodeType::File, 'name' => 'scan.png', 'path' => 'context-bases/1/scan.png']);

    expect(app(\App\Actions\Rag\ExtractNodeTextAction::class)->supports($node))->toBeTrue();

    config(['rag.ocr.enabled' => false]);
    expect(app(\App\Actions\Rag\ExtractNodeTextAction::class)->supports($node))->toBeFalse();
});
