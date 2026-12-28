<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;

test('it creates an admin user', function () {
    $this->artisan('users:create-admin', ['email' => 'boss@example.com', '--password' => 'S3cret-pass-123'])
        ->assertSuccessful();

    $user = User::query()->where('email', 'boss@example.com')->firstOrFail();

    expect($user->role)->toBe(UserRole::Admin)
        ->and($user->email_verified_at)->not->toBeNull();
});

test('it promotes an existing user', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $this->artisan('users:create-admin', ['email' => $user->email])->assertSuccessful();

    expect($user->fresh()->role)->toBe(UserRole::Admin);
});

test('it requires a password for a new user', function () {
    $this->artisan('users:create-admin', ['email' => 'new@example.com'])->assertFailed();
});
