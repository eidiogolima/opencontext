<?php

declare(strict_types=1);

use App\Enums\ContextNodeType;
use App\Models\ContextBase;
use App\Models\ContextNode;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    $this->user = User::factory()->create();
    $this->base = ContextBase::factory()->create(['user_id' => $this->user->id]);
});

test('guests are redirected to the login page', function () {
    $this->post(route('context-bases.nodes.store', $this->base), ['type' => 'folder', 'name' => 'A'])
        ->assertRedirect(route('login'));
});

test('owners can create folders and pages', function () {
    $this->actingAs($this->user)
        ->post(route('context-bases.nodes.store', $this->base), ['type' => 'folder', 'name' => 'Docs'])
        ->assertRedirect();

    $folder = ContextNode::query()->where('type', 'folder')->firstOrFail();

    $response = $this->actingAs($this->user)
        ->post(route('context-bases.nodes.store', $this->base), ['type' => 'page', 'name' => 'Notes', 'parent_id' => $folder->id]);

    $page = ContextNode::query()->where('type', 'page')->firstOrFail();
    $response->assertRedirect(route('context-bases.nodes.show', [$this->base, $page]));
    expect($page->parent_id)->toBe($folder->id)
        ->and($page->content)->toHaveCount(1);
});

test('node creation validates the input', function (array $payload) {
    $this->actingAs($this->user)
        ->post(route('context-bases.nodes.store', $this->base), $payload)
        ->assertSessionHasErrors();
})->with([
    'missing name' => [['type' => 'folder']],
    'file type not allowed' => [['type' => 'file', 'name' => 'x']],
]);

test('owners can upload files into a folder', function () {
    $folder = ContextNode::factory()->create(['context_base_id' => $this->base->id]);

    $this->actingAs($this->user)
        ->post(route('context-bases.nodes.upload', $this->base), [
            'parent_id' => $folder->id,
            'files' => [
                UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('notes.txt', 5, 'text/plain'),
            ],
        ])
        ->assertRedirect();

    $files = ContextNode::query()->where('type', ContextNodeType::File)->get();
    expect($files)->toHaveCount(2);

    foreach ($files as $file) {
        expect($file->parent_id)->toBe($folder->id);
        Storage::disk('local')->assertExists($file->path);
    }
});

test('uploads reject unsupported files', function () {
    $this->actingAs($this->user)
        ->post(route('context-bases.nodes.upload', $this->base), [
            'files' => [UploadedFile::fake()->create('virus.exe', 10)],
        ])
        ->assertSessionHasErrors('files.0');

    expect(ContextNode::query()->count())->toBe(0);
});

test('owners can download a file', function () {
    $this->actingAs($this->user)->post(route('context-bases.nodes.upload', $this->base), [
        'files' => [UploadedFile::fake()->create('report.pdf', 10, 'application/pdf')],
    ]);
    $file = ContextNode::query()->where('type', ContextNodeType::File)->firstOrFail();

    $this->actingAs($this->user)
        ->get(route('context-bases.nodes.file', [$this->base, $file]))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('owners can save page content and it is sanitized', function () {
    $page = ContextNode::factory()->create([
        'context_base_id' => $this->base->id,
        'type' => ContextNodeType::Page,
        'name' => 'Notes',
    ]);

    $this->actingAs($this->user)
        ->put(route('context-bases.nodes.content', [$this->base, $page]), [
            'name' => 'Renamed',
            'content' => [
                ['id' => 'a', 'type' => 'h1', 'text' => 'Hi <b onclick="x()">there</b><script>alert(1)</script>'],
                ['id' => 'b', 'type' => 'todo', 'text' => 'Do <strike>it</strike>', 'checked' => true],
            ],
        ])
        ->assertRedirect();

    $page->refresh();
    expect($page->name)->toBe('Renamed')
        ->and($page->content[0]['text'])->toBe('Hi <b>there</b>alert(1)')
        ->and($page->content[1]['text'])->toBe('Do <s>it</s>')
        ->and($page->content[1]['checked'])->toBeTrue();

    $this->actingAs($this->user)
        ->get(route('context-bases.nodes.show', [$this->base, $page]))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->component('context-bases/Page')
            ->has('page.content', 2));
});

test('owners can rename and delete nodes, removing stored files', function () {
    $this->actingAs($this->user)->post(route('context-bases.nodes.upload', $this->base), [
        'files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
    ]);
    $file = ContextNode::query()->where('type', ContextNodeType::File)->firstOrFail();

    $this->actingAs($this->user)
        ->put(route('context-bases.nodes.update', [$this->base, $file]), ['name' => 'b.pdf'])
        ->assertRedirect();
    expect($file->refresh()->name)->toBe('b.pdf');

    $this->actingAs($this->user)
        ->delete(route('context-bases.nodes.destroy', [$this->base, $file]))
        ->assertRedirect();

    expect(ContextNode::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing($file->path);
});

test('deleting a folder removes its descendants and their files', function () {
    $folder = ContextNode::factory()->create(['context_base_id' => $this->base->id]);
    $this->actingAs($this->user)->post(route('context-bases.nodes.upload', $this->base), [
        'parent_id' => $folder->id,
        'files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
    ]);
    $path = ContextNode::query()->where('type', ContextNodeType::File)->firstOrFail()->path;

    $this->actingAs($this->user)
        ->delete(route('context-bases.nodes.destroy', [$this->base, $folder]))
        ->assertRedirect();

    expect(ContextNode::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing($path);
});

test('the explorer lists the nodes of a folder', function () {
    $folder = ContextNode::factory()->create(['context_base_id' => $this->base->id, 'name' => 'Docs']);
    ContextNode::factory()->create(['context_base_id' => $this->base->id, 'parent_id' => $folder->id, 'type' => ContextNodeType::Page, 'name' => 'Inside']);
    ContextNode::factory()->create(['context_base_id' => $this->base->id, 'type' => ContextNodeType::Page, 'name' => 'Root page']);

    $this->actingAs($this->user)
        ->get(route('context-bases.show', ['context_base' => $this->base, 'folder' => $folder->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->has('nodes', 1)
            ->where('nodes.0.name', 'Inside')
            ->has('breadcrumbs', 1));

    $this->actingAs($this->user)
        ->get(route('context-bases.show', $this->base))
        ->assertInertia(fn (Assert $inertia) => $inertia->has('nodes', 2)->where('nodes.0.name', 'Docs'));
});

test('other users cannot touch a context base nodes', function () {
    $node = ContextNode::factory()->create(['context_base_id' => $this->base->id]);
    $stranger = User::factory()->create();

    $this->actingAs($stranger)
        ->post(route('context-bases.nodes.store', $this->base), ['type' => 'folder', 'name' => 'x'])
        ->assertForbidden();
    $this->actingAs($stranger)
        ->delete(route('context-bases.nodes.destroy', [$this->base, $node]))
        ->assertForbidden();
    $this->actingAs($stranger)
        ->get(route('context-bases.nodes.show', [$this->base, $node]))
        ->assertForbidden();
});

test('nodes from another base cannot be reached through this one', function () {
    $other = ContextBase::factory()->create(['user_id' => $this->user->id]);
    $node = ContextNode::factory()->create(['context_base_id' => $other->id]);

    $this->actingAs($this->user)
        ->delete(route('context-bases.nodes.destroy', [$this->base, $node]))
        ->assertNotFound();
});

test('owners can move items between folders and back to the top level', function () {
    $one = ContextNode::factory()->create(['context_base_id' => $this->base->id, 'name' => 'One']);
    $two = ContextNode::factory()->create(['context_base_id' => $this->base->id, 'name' => 'Two', 'parent_id' => $one->id]);
    $page = ContextNode::factory()->create(['context_base_id' => $this->base->id, 'type' => ContextNodeType::Page, 'name' => 'P', 'content' => []]);

    $this->actingAs($this->user)
        ->put(route('context-bases.nodes.move', [$this->base, $page]), ['parent_id' => $two->id])
        ->assertRedirect();
    expect($page->refresh()->parent_id)->toBe($two->id);

    $this->actingAs($this->user)
        ->put(route('context-bases.nodes.move', [$this->base, $page]), ['parent_id' => null])
        ->assertRedirect();
    expect($page->refresh()->parent_id)->toBeNull();
});

test('a folder cannot be moved into itself or its subfolders', function () {
    $one = ContextNode::factory()->create(['context_base_id' => $this->base->id, 'name' => 'One']);
    $two = ContextNode::factory()->create(['context_base_id' => $this->base->id, 'name' => 'Two', 'parent_id' => $one->id]);

    foreach ([$one->id, $two->id] as $target) {
        $this->actingAs($this->user)
            ->put(route('context-bases.nodes.move', [$this->base, $one]), ['parent_id' => $target])
            ->assertRedirect();
    }

    expect($one->refresh()->parent_id)->toBeNull();
});

test('moving needs a folder of the same base and an owner', function () {
    $other = ContextBase::factory()->create(['user_id' => $this->user->id]);
    $foreign = ContextNode::factory()->create(['context_base_id' => $other->id]);
    $page = ContextNode::factory()->create(['context_base_id' => $this->base->id, 'type' => ContextNodeType::Page, 'name' => 'P', 'content' => []]);

    $this->actingAs($this->user)
        ->put(route('context-bases.nodes.move', [$this->base, $page]), ['parent_id' => $foreign->id])
        ->assertUnprocessable();

    $this->actingAs(User::factory()->create())
        ->put(route('context-bases.nodes.move', [$this->base, $page]), ['parent_id' => null])
        ->assertForbidden();
});

test('uploads and edits queue the indexing instead of running it in the request', function () {
    \Illuminate\Support\Facades\Queue::fake();

    $this->actingAs($this->user)
        ->post(route('context-bases.nodes.upload', $this->base), ['files' => [UploadedFile::fake()->create('notes.txt', 5, 'text/plain')]])
        ->assertRedirect();

    $page = ContextNode::factory()->create(['context_base_id' => $this->base->id, 'type' => ContextNodeType::Page, 'name' => 'P', 'content' => []]);
    $this->actingAs($this->user)
        ->put(route('context-bases.nodes.content', [$this->base, $page]), ['content' => [['type' => 'paragraph', 'text' => 'Hello']]])
        ->assertRedirect();

    \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\IndexContextNodeJob::class, 2);
});
