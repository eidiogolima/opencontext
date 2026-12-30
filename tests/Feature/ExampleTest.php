<?php

declare(strict_types=1);

test('the root redirects to the dashboard', function () {
    $response = $this->get(route('home'));

    $response->assertRedirect('/dashboard');
});
