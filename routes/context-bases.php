<?php

declare(strict_types=1);

use App\Http\Controllers\ContextBases\ContextBaseController;
use App\Http\Controllers\ContextNodes\ContextNodeController;
use App\Http\Controllers\Rag\ContextSearchController;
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
            Route::get('{context_base}/search', [ContextSearchController::class, 'search'])->name('search');
            Route::post('{context_base}/reindex', [ContextSearchController::class, 'reindex'])->name('reindex');

            Route::prefix('{context_base}/nodes')
                ->name('nodes.')
                ->scopeBindings()
                ->group(function () {
                    Route::post('/', [ContextNodeController::class, 'store'])->name('store');
                    Route::post('upload', [ContextNodeController::class, 'upload'])->name('upload');
                    Route::get('{context_node}', [ContextNodeController::class, 'show'])->name('show');
                    Route::put('{context_node}', [ContextNodeController::class, 'update'])->name('update');
                    Route::put('{context_node}/move', [ContextNodeController::class, 'move'])->name('move');
                    Route::put('{context_node}/content', [ContextNodeController::class, 'content'])->name('content');
                    Route::get('{context_node}/file', [ContextNodeController::class, 'file'])->name('file');
                    Route::delete('{context_node}', [ContextNodeController::class, 'destroy'])->name('destroy');
                });
        });
});
