<?php

declare(strict_types=1);

use App\Http\Middleware\HandleAppearance;
use App\Models\User;

test('the stored appearance applies to the authenticated area', function () {
    $this->actingAs(User::factory()->create())
        ->withUnencryptedCookie('appearance', 'dark')
        ->get(route('dashboard'))
        ->assertSee('class="dark"', false)
        ->assertSee('data-public-page="false"', false);
});

test('the stored appearance does not apply to public pages', function (string $routeName) {
    $this->withUnencryptedCookie('appearance', 'dark')
        ->get(route($routeName))
        ->assertDontSee('class="dark"', false)
        ->assertSee('data-public-page="true"', false);
})->with(['login', 'register']);

test('only the error and authentication pages are public', function (string $component, bool $isPublic) {
    expect(HandleAppearance::isPublicPage($component))->toBe($isPublic);
})->with([
    ['ErrorPage', true],
    ['auth/Login', true],
    ['Dashboard', false],
    ['settings/Appearance', false],
]);

test('public pages follow the system appearance', function () {
    expect(HandleAppearance::appearanceFor('auth/Login', 'dark'))->toBe('system')
        ->and(HandleAppearance::appearanceFor('Dashboard', 'dark'))->toBe('dark');
});
