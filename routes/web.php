<?php

declare(strict_types=1);

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OAuth\OAuthController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');
Route::get('docs', DocsController::class)->name('docs');
Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('auth')->group(function () {
    Route::get('oauth/authorize', [OAuthController::class, 'authorizeShow'])->name('oauth.authorize');
    Route::post('oauth/authorize', [OAuthController::class, 'authorizeDecision'])->name('oauth.authorize.decision');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('integrations', [IntegrationController::class, 'index'])->name('integrations.index');
});

require __DIR__.'/context-bases.php';
require __DIR__.'/notifications.php';
require __DIR__.'/settings.php';
require __DIR__.'/teams.php';
require __DIR__.'/auth.php';
