<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · OpenContext</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:#1a1a1a;color:#f2f2f2;font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
        .card{width:100%;max-width:440px;background:#212121;border:1px solid #2e2e2e;border-radius:28px;padding:32px}
        h1{margin:0 0 8px;font-size:24px;font-weight:500}
        p{margin:0 0 16px;color:#a8a8a8;line-height:1.5;font-size:15px}
        strong{color:#f2f2f2}
        .row{display:flex;gap:12px;margin-top:24px}
        button{flex:1;height:44px;border-radius:999px;border:1px solid #3a3a3a;background:#2a2a2a;color:#f2f2f2;font-size:15px;cursor:pointer}
        button.primary{background:#f2f2f2;color:#1a1a1a;border-color:#f2f2f2}
        .muted{font-size:13px;color:#777}
    </style>
</head>
<body>
    <main class="card">@yield('content')</main>
</body>
</html>
