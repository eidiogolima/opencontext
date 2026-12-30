<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Models\User;

test('registering creates a personal team owned by the new user', function () {
    $this->post(route('register.store'), [
        'name' => 'Maria Silva',
        'email' => 'maria@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::query()->where('email', 'maria@example.com')->firstOrFail();

    expect($user->currentTeam?->name)->toBe(__('messages.team.personal_name', ['name' => 'Maria Silva']))
        ->and($user->currentTeam?->roleOf($user))->toBe(TeamRole::Owner);
});
