<?php

declare(strict_types=1);

use App\Http\Controllers\ContextBases\ContextBaseController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::prefix('context-bases')
        ->name('context-bases.')
        ->group(function () {
            Route::get('/', [ContextBaseController::class, 'index'])->name('index');
            Route::post('/', [ContextBaseController::class, 'store'])->name('store');
            Route::get('{context_base}', [ContextBaseController::class, 'show'])->name('show');
            Route::put('{context_base}', [ContextBaseController::class, 'update'])->name('update');
            Route::delete('{context_base}', [ContextBaseController::class, 'destroy'])->name('destroy');
        });
});
