<?php

declare(strict_types=1);

use App\Models\ContextBase;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

test('the retrieval benchmark measures keyword search and cleans up after itself', function () {
    config(['rag.embeddings.enabled' => false]);

    $users = User::query()->count();

    $exit = Artisan::call('rag:benchmark', ['--json' => true]);
    $output = Artisan::output();

    expect($exit)->toBe(0)
        ->and($output)->toContain('"keyword"')
        ->and($output)->not->toContain('"semantic"')
        ->and(ContextBase::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe($users);
});

test('the retrieval benchmark fails on a missing dataset', function () {
    expect(Artisan::call('rag:benchmark', ['--dataset' => 'benchmarks/nope.json']))->toBe(1);
});
