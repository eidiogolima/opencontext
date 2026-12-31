@php($pageAppearance = \App\Http\Middleware\HandleAppearance::appearanceFor($page['component'], $appearance ?? 'dark'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-public-page="{{ \App\Http\Middleware\HandleAppearance::isPublicPage($page['component']) ? 'true' : 'false' }}"  @class(['dark' => $pageAppearance == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            (function() {
                const appearance = '{{ $pageAppearance }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="icon" href="/favicon-32x32.png" type="image/png" sizes="32x32">
        <link rel="icon" href="/favicon-16x16.png" type="image/png" sizes="16x16">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/site.webmanifest">
        <meta name="theme-color" content="#1a1a1a">

        <meta name="keywords" content="MCP server, Model Context Protocol, RAG, knowledge base, shared memory for AI agents, semantic search, pgvector, Claude, Cursor, Codex, open source">
        <link rel="canonical" href="{{ url()->current() }}">
        <link rel="alternate" type="text/plain" href="{{ url('/llms.txt') }}" title="llms.txt">
        <meta name="description" content="Open-source shared memory and RAG knowledge base for AI agents, with an MCP server (OAuth 2.1), semantic search and teams.">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('app.name', 'OpenContext') }}">
        <meta property="og:title" content="{{ config('app.name', 'OpenContext') }}">
        <meta property="og:description" content="Open-source shared memory and RAG knowledge base for AI agents, with an MCP server (OAuth 2.1), semantic search and teams.">
        <meta property="og:image" content="{{ url('/og-image.png') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ config('app.name', 'OpenContext') }}">
        <meta name="twitter:description" content="Open-source shared memory and RAG knowledge base for AI agents, with an MCP server (OAuth 2.1), semantic search and teams.">
        <meta name="twitter:image" content="{{ url('/og-image.png') }}">

        @verbatim
        <script type="application/ld+json">{"@context":"https://schema.org","@type":"SoftwareApplication","name":"OpenContext","applicationCategory":"DeveloperApplication","operatingSystem":"Web","description":"Open-source shared memory and RAG knowledge base for AI agents, with an MCP server (OAuth 2.1), semantic search and teams.","url":"https://context.zacapp.cloud","codeRepository":"https://github.com/eidiogolima/opencontext","license":"https://opensource.org/licenses/MIT","offers":{"@type":"Offer","price":"0","priceCurrency":"USD"},"author":{"@type":"Person","name":"Diogo Lima"}}</script>
        @endverbatim

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
