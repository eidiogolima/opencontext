<?php

declare(strict_types=1);

use App\Http\Controllers\Api\ContextApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware(['api.token', 'throttle:120,1'])
    ->group(function () {
        Route::get('bases', [ContextApiController::class, 'bases']);
        Route::get('bases/{base}/documents', [ContextApiController::class, 'documents'])->whereNumber('base');
        Route::post('search', [ContextApiController::class, 'search']);
    });
