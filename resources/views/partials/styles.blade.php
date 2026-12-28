<style @if (\Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" @endif>
@if ($embedded)
    /* Inside your layout: your site's colours through the --ruvelo-* variables, the rest worked out from them. */
    :where(.ruvelo-unsubscribe) {
        --unsub-bg: var(--ruvelo-bg, #ffffff);
        --unsub-ink: var(--ruvelo-ink, #16162a);
        --unsub-line: var(--ruvelo-line, color-mix(in srgb, var(--unsub-ink) 12%, var(--unsub-bg)));
        --unsub-accent: var(--ruvelo-accent, #3d4eff);
        --unsub-on-accent: var(--ruvelo-on-accent, #ffffff);
        --unsub-subtle: color-mix(in srgb, var(--unsub-ink) 3%, var(--unsub-bg));
        --unsub-muted: color-mix(in srgb, var(--unsub-ink) 6%, var(--unsub-bg));
        --unsub-text-2: var(--ruvelo-muted, color-mix(in srgb, var(--unsub-ink) 72%, var(--unsub-bg)));
        --unsub-text-3: color-mix(in srgb, var(--unsub-text-2) 75%, var(--unsub-bg));
        --unsub-accent-2: var(--ruvelo-accent-2, var(--unsub-accent));
        --unsub-accent-ink: color-mix(in srgb, var(--unsub-accent) 80%, var(--unsub-ink));
        --unsub-accent-soft: color-mix(in srgb, var(--unsub-accent) 12%, var(--unsub-bg));
        --unsub-danger: color-mix(in srgb, #e5384f 80%, var(--unsub-ink));
        --unsub-danger-soft: color-mix(in srgb, #e5384f 14%, var(--unsub-bg));
        --unsub-radius: var(--ruvelo-radius, 8px);
        --unsub-radius-lg: calc(var(--unsub-radius) * 1.75);
        --unsub-sans: var(--ruvelo-font, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif);
        --unsub-mono: var(--ruvelo-mono, ui-monospace, "SF Mono", "Cascadia Code", Menlo, Consolas, monospace);
    }
@else
    /* Ruvelo house style. Override any --unsub-* variable to re-theme. */
    @include('unsubscribe::partials.tokens', ['scope' => 'body.ruvelo-unsubscribe'])
@endif
    /* Every rule is inside .ruvelo-unsubscribe at no extra weight, so it never reaches the rest of your page and any rule of yours wins. */
    :where(.ruvelo-unsubscribe) {
        &, & *, & *::before, & *::after { box-sizing: border-box; }
        @if ($embedded)
        & { color: var(--unsub-ink); font: 400 15px/1.6 var(--unsub-sans); -webkit-font-smoothing: antialiased; }
        @else
        & { margin: 0; min-height: 100vh; background: var(--unsub-subtle); color: var(--unsub-ink); font: 400 15px/1.6 var(--unsub-sans); -webkit-font-smoothing: antialiased; color-scheme: light dark; }
        &::before { content: ""; position: fixed; inset: 0 0 auto; height: 3px; background: linear-gradient(90deg, var(--unsub-accent), var(--unsub-accent-2)); }
        @endif
        a { color: var(--unsub-accent); text-underline-offset: 3px; }
        :focus-visible { outline: 2px solid var(--unsub-accent); outline-offset: 2px; border-radius: 4px; }
        h1 { margin: 0 0 .5rem; font-size: 1.5rem; font-weight: 600; letter-spacing: -.02em; line-height: 1.25; }
        h2 { margin: 0 0 .25rem; font-size: 1rem; font-weight: 600; letter-spacing: -.01em; }
        p { margin: 0 0 1rem; color: var(--unsub-text-2); }
        form { margin: 0; }
        .unsub-main { max-width: 34rem; margin: 0 auto; padding: 3rem 16px 4rem; }
        .unsub-brand { display: flex; align-items: center; gap: .6rem; font-weight: 600; font-size: .95rem; letter-spacing: -.01em; }
        .unsub-mark { display: grid; place-items: center; width: 1.75rem; height: 1.75rem; border-radius: 7px; background: linear-gradient(135deg, var(--unsub-accent), var(--unsub-accent-2)); color: #fff; font-size: .85rem; font-weight: 700; }
        .unsub-card { background: var(--unsub-bg); border: 1px solid var(--unsub-line); border-radius: var(--unsub-radius-lg); padding: 1.75rem; }
        .unsub-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem 1rem; }
        div.unsub-actions { margin-top: 1.5rem; }
        .unsub-btn { display: inline-flex; align-items: center; justify-content: center; font: 500 .9rem/1 var(--unsub-sans); padding: .7rem 1.05rem; border-radius: var(--unsub-radius); border: 1px solid var(--unsub-accent); background: var(--unsub-accent); color: var(--unsub-on-accent); cursor: pointer; box-shadow: 0 6px 16px -8px color-mix(in srgb, var(--unsub-accent) 70%, transparent); }
        .unsub-btn:hover { background: var(--unsub-accent-ink); border-color: var(--unsub-accent-ink); }
        .unsub-btn--quiet { background: var(--unsub-bg); color: var(--unsub-ink); border-color: var(--unsub-line); box-shadow: none; }
        .unsub-btn--quiet:hover { background: var(--unsub-subtle); border-color: var(--unsub-text-3); }
        .unsub-btn--danger { background: var(--unsub-bg); color: var(--unsub-danger); border-color: color-mix(in srgb, var(--unsub-danger) 40%, transparent); box-shadow: none; }
        .unsub-btn--danger:hover { background: var(--unsub-danger-soft); border-color: var(--unsub-danger); }
        .unsub-status { display: flex; align-items: center; gap: .6rem; padding: .6rem .9rem; border-radius: var(--unsub-radius); background: var(--unsub-accent-soft); font-size: .9rem; }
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
        .unsub-note { font-size: .85rem; }
        .unsub-all { margin-top: 1.25rem; padding: 1.25rem 1.75rem; }
        .unsub-all p { margin-bottom: 1rem; font-size: .9rem; }
        @media (prefers-reduced-motion: reduce) { .unsub-switch input, .unsub-switch input::after { transition: none; } }
        @media (max-width: 30rem) { .unsub-main { padding-top: 1.75rem; } .unsub-card, .unsub-all { padding: 1.25rem; } .unsub-actions .unsub-btn { flex: 1 1 100%; } }
    }
</style>
