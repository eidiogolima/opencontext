<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

it('shows the documentation to guests', function () {
    $this->get('/docs')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('docs/Index')
            ->where('mcpUrl', url('/api/mcp'))
            ->where('apiUrl', url('/api/v1')));
});
