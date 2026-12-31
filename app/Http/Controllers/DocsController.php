<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class DocsController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('docs/Index', [
            'siteUrl' => url('/'),
            'mcpUrl' => url('/api/mcp'),
            'apiUrl' => url('/api/v1'),
            'appUrl' => url('/dashboard'),
        ]);
    }
}
