<?php

declare(strict_types=1);

use App\Actions\Teams\CreatePersonalTeamAction;
use App\Actions\Teams\CreateTeamAction;
use App\Actions\Teams\SwitchCurrentTeamAction;
use App\Enums\TeamRole;
use App\Models\ContextBase;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function (string $method, string $routeName) {
    $contextBase = ContextBase::factory()->create();

    $this->{$method}(route($routeName, ['context_base' => $contextBase]))
        ->assertRedirect(route('login'));
})->with([
    ['get', 'context-bases.index'],
    ['post', 'context-bases.store'],
    ['get', 'context-bases.show'],
    ['put', 'context-bases.update'],
    ['delete', 'context-bases.destroy'],
]);

test('users list only their own context bases', function () {
    $user = User::factory()->create();
    ContextBase::factory()->count(3)->create(['user_id' => $user->id]);
    ContextBase::factory()->create();

    $this->actingAs($user)
        ->get(route('context-bases.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('context-bases/Index')
            ->has('contextBases.data', 3)
            ->has('colors', 5));
});

test('users can create as many context bases as they want', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $number) {
        $this->actingAs($user)
            ->post(route('context-bases.store'), [
                'name' => "Base {$number}",
                'description' => 'Docs',
                'color' => 'green',
            ])
            ->assertRedirect();
    }

    expect(ContextBase::query()->where('user_id', $user->id)->count())->toBe(5);
});

test('creating a context base redirects to its page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('context-bases.store'), [
        'name' => 'Product docs',
        'color' => 'lilac',
    ]);

    $contextBase = ContextBase::query()->firstOrFail();
    $response->assertRedirect(route('context-bases.show', $contextBase));
    expect($contextBase->user_id)->toBe($user->id)
        ->and($contextBase->description)->toBeNull();
});

test('creating a context base validates the input', function (array $payload, string $field) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('context-bases.store'), $payload)
        ->assertSessionHasErrors($field);

    expect(ContextBase::query()->count())->toBe(0);
})->with([
    'missing name' => [['color' => 'lilac'], 'name'],
    'long name' => [['name' => str_repeat('a', 256), 'color' => 'lilac'], 'name'],
    'missing color' => [['name' => 'Docs'], 'color'],
    'unknown color' => [['name' => 'Docs', 'color' => 'pink'], 'color'],
]);

test('owners can view, update and delete a context base', function () {
    $user = User::factory()->create();
    $contextBase = ContextBase::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('context-bases.show', $contextBase))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('context-bases/Show')
            ->where('contextBase.id', $contextBase->id)
            ->where('contextBase.can_update', true)
            ->where('contextBase.can_delete', true));

    $this->actingAs($user)
        ->put(route('context-bases.update', $contextBase), [
            'name' => 'Renamed',
            'description' => null,
            'color' => 'blue',
        ])
        ->assertRedirect();

    expect($contextBase->refresh()->name)->toBe('Renamed')
        ->and($contextBase->color)->toBe('blue');

    $this->actingAs($user)
        ->delete(route('context-bases.destroy', $contextBase))
        ->assertRedirect(route('context-bases.index'));

    expect(ContextBase::query()->count())->toBe(0);
});

test('users cannot access context bases of other users', function () {
    $user = User::factory()->create();
    $contextBase = ContextBase::factory()->create();

    $this->actingAs($user)->get(route('context-bases.show', $contextBase))->assertForbidden();
    $this->actingAs($user)->put(route('context-bases.update', $contextBase), [
        'name' => 'Hacked',
        'color' => 'coral',
    ])->assertForbidden();
    $this->actingAs($user)->delete(route('context-bases.destroy', $contextBase))->assertForbidden();

    expect($contextBase->refresh()->name)->not->toBe('Hacked');
});

test('context bases follow the selected team', function () {
    $user = User::factory()->create();
    $personal = app(CreatePersonalTeamAction::class)->handle($user);
    $personalBase = ContextBase::factory()->create(['user_id' => $user->id, 'name' => 'Personal base']);

    $work = app(CreateTeamAction::class)->handle($user->refresh(), 'Work');
    $workBase = ContextBase::factory()->create(['user_id' => $user->id, 'name' => 'Work base']);

    expect($personalBase->team_id)->toBe($personal->id)
        ->and($workBase->team_id)->toBe($work->id);

    $this->actingAs($user)
        ->get(route('context-bases.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('contextBases.data', 1)
            ->where('contextBases.data.0.name', 'Work base'));

    app(SwitchCurrentTeamAction::class)->handle($user, $personal);

    $this->actingAs($user->refresh())
        ->get(route('context-bases.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('contextBases.data', 1)
            ->where('contextBases.data.0.name', 'Personal base'));
});

test('team members share the bases of the team', function () {
    $owner = User::factory()->create();
    $team = app(CreateTeamAction::class)->handle($owner, 'Shared');
    $base = ContextBase::factory()->create(['user_id' => $owner->id]);

    $member = User::factory()->create();
    $team->users()->attach($member, ['role' => TeamRole::Member->value]);
    app(SwitchCurrentTeamAction::class)->handle($member, $team);

    $this->actingAs($member->refresh())->get(route('context-bases.show', $base))->assertOk();
    $this->actingAs($member)->delete(route('context-bases.destroy', $base))->assertForbidden();

    $outsider = User::factory()->create();
    $this->actingAs($outsider)->get(route('context-bases.show', $base))->assertForbidden();
});
