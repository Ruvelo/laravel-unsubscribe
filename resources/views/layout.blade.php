<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <style>
        @include('unsubscribe::partials.tokens', ['scope' => 'body.unsub-page'])
        body.unsub-page { margin: 0; min-height: 100vh; background: var(--unsub-subtle); color: var(--unsub-ink); font: 400 15px/1.6 var(--unsub-sans); -webkit-font-smoothing: antialiased; color-scheme: light dark; }
        body.unsub-page::before { content: ""; position: fixed; inset: 0 0 auto; height: 3px; background: linear-gradient(90deg, var(--unsub-accent), var(--unsub-accent-2)); }
        .unsub-page *, .unsub-page *::before, .unsub-page *::after { box-sizing: border-box; }
        .unsub-page a { color: var(--unsub-accent); text-underline-offset: 3px; }
        .unsub-page :focus-visible { outline: 2px solid var(--unsub-accent); outline-offset: 2px; border-radius: 4px; }
        .unsub-main { max-width: 34rem; margin: 0 auto; padding: 3rem 16px 4rem; }
        .unsub-brand { display: flex; align-items: center; gap: .6rem; margin: 0 0 1.5rem; font-weight: 600; font-size: .95rem; letter-spacing: -.01em; }
        .unsub-mark { display: grid; place-items: center; width: 1.75rem; height: 1.75rem; border-radius: 7px; background: linear-gradient(135deg, var(--unsub-accent), var(--unsub-accent-2)); color: #fff; font-size: .85rem; font-weight: 700; }
        .unsub-card { background: var(--unsub-bg); border: 1px solid var(--unsub-line); border-radius: var(--unsub-radius-lg); padding: 1.75rem; }
        .unsub-page h1 { margin: 0 0 .5rem; font-size: 1.5rem; font-weight: 600; letter-spacing: -.02em; line-height: 1.25; }
        .unsub-page h2 { margin: 0 0 .25rem; font-size: 1rem; font-weight: 600; letter-spacing: -.01em; }
        .unsub-page p { margin: 0 0 1rem; color: var(--unsub-text-2); }
        .unsub-page form { margin: 0; }
        .unsub-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem 1rem; margin-top: 1.5rem; }
        .unsub-btn { display: inline-flex; align-items: center; justify-content: center; font: 500 .9rem/1 var(--unsub-sans); padding: .7rem 1.05rem; border-radius: var(--unsub-radius); border: 1px solid var(--unsub-accent); background: var(--unsub-accent); color: var(--unsub-on-accent); cursor: pointer; box-shadow: 0 6px 16px -8px color-mix(in srgb, var(--unsub-accent) 70%, transparent); }
        .unsub-btn:hover { background: var(--unsub-accent-ink); border-color: var(--unsub-accent-ink); }
        .unsub-btn--quiet { background: var(--unsub-bg); color: var(--unsub-ink); border-color: var(--unsub-line); box-shadow: none; }
        .unsub-btn--quiet:hover { background: var(--unsub-subtle); border-color: var(--unsub-text-3); }
        .unsub-btn--danger { background: var(--unsub-bg); color: var(--unsub-danger); border-color: color-mix(in srgb, var(--unsub-danger) 40%, transparent); box-shadow: none; }
        .unsub-btn--danger:hover { background: var(--unsub-danger-soft); border-color: var(--unsub-danger); }
        .unsub-status { display: flex; align-items: center; gap: .6rem; margin: 0 0 1.25rem; padding: .6rem .9rem; border-radius: var(--unsub-radius); background: var(--unsub-accent-soft); color: var(--unsub-accent-ink); font-size: .9rem; }
        .unsub-status::before { content: ""; width: .5rem; height: .5rem; border-radius: 50%; background: var(--unsub-accent); flex: none; }
        .unsub-topics { margin: 1.5rem 0 0; padding: 0; border: 0; min-width: 0; }
        .unsub-topics legend { padding: 0; margin: 0 0 .5rem; font-size: .8rem; font-weight: 500; color: var(--unsub-text-3); }
        .unsub-topic { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: .9rem 0; border-top: 1px solid var(--unsub-line); cursor: pointer; }
        .unsub-topic:last-child { border-bottom: 1px solid var(--unsub-line); }
        .unsub-topic-label { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; font-weight: 500; }
        .unsub-topic-desc { display: block; margin-top: .15rem; color: var(--unsub-text-3); font-size: .875rem; line-height: 1.5; }
        .unsub-chip { display: inline-block; padding: .05rem .55rem; border-radius: 999px; background: var(--unsub-accent-soft); color: var(--unsub-accent-ink); font-size: .75rem; font-weight: 500; }
        .unsub-switch { position: relative; flex: none; width: 2.25rem; height: 1.3rem; margin-top: .15rem; }
        .unsub-switch input { appearance: none; margin: 0; position: absolute; inset: 0; width: 100%; height: 100%; border-radius: 999px; background: var(--unsub-line); cursor: pointer; transition: background-color .15s; }
        .unsub-switch input::after { content: ""; position: absolute; top: .15rem; left: .15rem; width: 1rem; height: 1rem; border-radius: 50%; background: #fff; transition: transform .15s; box-shadow: 0 1px 2px rgb(22 22 42 / .2); }
        .unsub-switch input:checked { background: var(--unsub-accent); }
        .unsub-switch input:checked::after { transform: translateX(.95rem); }
        .unsub-switch input:disabled { opacity: .55; cursor: not-allowed; }
        .unsub-switch input:focus-visible { outline: 2px solid var(--unsub-accent); outline-offset: 2px; }
        .unsub-note { margin: .75rem 0 0; color: var(--unsub-text-3); font-size: .85rem; }
        .unsub-all { margin-top: 1.25rem; padding: 1.25rem 1.75rem; }
        .unsub-all p { margin-bottom: 1rem; font-size: .9rem; }
        @media (prefers-reduced-motion: reduce) { .unsub-switch input, .unsub-switch input::after { transition: none; } }
        @media (max-width: 30rem) { .unsub-main { padding-top: 1.75rem; } .unsub-card, .unsub-all { padding: 1.25rem; } .unsub-actions .unsub-btn { flex: 1 1 100%; } }
    </style>
</head>
<body class="unsub-page">
    <main class="unsub-main">
        <p class="unsub-brand"><span class="unsub-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) config('app.name'), 0, 1)) }}</span>{{ config('app.name') }}</p>
        @yield('content')
    </main>
</body>
</html>
