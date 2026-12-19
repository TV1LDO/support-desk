<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Support Desk')</title>
    <style>
        :root { --ink:#1f2328; --muted:#656d76; --line:#d0d7de; --bg:#f6f8fa; --accent:#0969da; }
        * { box-sizing: border-box; }
        body { margin:0; font:15px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif; color:var(--ink); background:var(--bg); }
        header { background:#fff; border-bottom:1px solid var(--line); }
        header .wrap { display:flex; gap:1.5rem; align-items:center; }
        header strong { font-size:1.05rem; }
        nav a { color:var(--muted); text-decoration:none; margin-right:1rem; }
        nav a.on, nav a:hover { color:var(--ink); }
        .wrap { max-width:960px; margin:0 auto; padding:.9rem 1.25rem; }
        .card { background:#fff; border:1px solid var(--line); border-radius:8px; padding:1rem 1.25rem; margin-bottom:1rem; }
        table { width:100%; border-collapse:collapse; background:#fff; border:1px solid var(--line); border-radius:8px; overflow:hidden; }
        th, td { text-align:left; padding:.55rem .75rem; border-bottom:1px solid var(--line); vertical-align:top; }
        th { background:var(--bg); font-weight:600; font-size:.85rem; color:var(--muted); }
        a { color:var(--accent); }
        .pill { display:inline-block; padding:.05rem .5rem; border-radius:999px; font-size:.78rem; border:1px solid var(--line); background:var(--bg); white-space:nowrap; }
        .s-open { background:#ddf4ff; border-color:#54aeff; } .s-pending { background:#fff8c5; border-color:#d4a72c; }
        .s-resolved { background:#dafbe1; border-color:#4ac26b; } .s-closed { background:#eaeef2; }
        .p-urgent { background:#ffebe9; border-color:#ff8182; } .p-high { background:#fff1e5; border-color:#fb8f44; }
        .muted { color:var(--muted); font-size:.88rem; }
        .flash { background:#dafbe1; border:1px solid #4ac26b; padding:.5rem .75rem; border-radius:6px; margin-bottom:1rem; }
        .error { background:#ffebe9; border:1px solid #ff8182; padding:.5rem .75rem; border-radius:6px; margin-bottom:1rem; }
        input, textarea, select { font:inherit; padding:.45rem .6rem; border:1px solid var(--line); border-radius:6px; width:100%; }
        textarea { min-height:7rem; }
        button, .btn { font:inherit; padding:.45rem .9rem; border-radius:6px; border:1px solid #1f883d; background:#1f883d; color:#fff; cursor:pointer; text-decoration:none; display:inline-block; }
        .btn-light { background:#fff; color:var(--ink); border-color:var(--line); }
        .row { display:flex; gap:.6rem; align-items:center; flex-wrap:wrap; }
        .row > * { width:auto; }
        label { display:block; font-weight:600; margin:.6rem 0 .25rem; }
        .msg { border-left:3px solid var(--line); padding:.4rem .9rem; margin:.6rem 0; white-space:pre-wrap; }
        .msg.agent { border-color:#1f883d; background:#f6fff8; } .msg.customer { border-color:var(--accent); }
        pre { background:var(--bg); padding:.5rem; border-radius:6px; overflow:auto; font-size:.8rem; max-height:12rem; }
    </style>
</head>
<body>
<header>
    <div class="wrap">
        <strong>Support Desk</strong>
        <nav>
            <a href="{{ route('tickets.index') }}" @class(['on' => request()->routeIs('tickets.index', 'tickets.show')])>Tickets</a>
            <a href="{{ route('tickets.create') }}" @class(['on' => request()->routeIs('tickets.create')])>New ticket</a>
            <a href="{{ route('webhooks.index') }}" @class(['on' => request()->routeIs('webhooks.index')])>Webhook log</a>
        </nav>
    </div>
</header>
<main class="wrap">
    @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
    @yield('content')
</main>
</body>
</html>
