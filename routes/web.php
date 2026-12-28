<?php

declare(strict_types=1);

use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OAuth\OAuthController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');
Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('auth')->group(function () {
    Route::get('oauth/authorize', [OAuthController::class, 'authorizeShow'])->name('oauth.authorize');
    Route::post('oauth/authorize', [OAuthController::class, 'authorizeDecision'])->name('oauth.authorize.decision');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/admin.php';
require __DIR__.'/context-bases.php';
require __DIR__.'/notifications.php';
require __DIR__.'/settings.php';
require __DIR__.'/teams.php';
require __DIR__.'/auth.php';
