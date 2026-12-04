{{-- Ruvelo house style tokens, scoped to {{ $scope }} so nothing leaks into the host app. Override any --unsub-* variable to re-theme. --}}
{{ $scope }} {
    --unsub-bg: #ffffff;
    --unsub-subtle: #f8f8fc;
    --unsub-muted: #f0f0f7;
    --unsub-line: #e4e4ef;
    --unsub-ink: #16162a;
    --unsub-text-2: #4b4b63;
    --unsub-text-3: #74748b;
    --unsub-accent: #3d4eff;
    --unsub-accent-2: #a78bfa;
    --unsub-accent-ink: #2b38d6;
    --unsub-accent-soft: #eef0ff;
    --unsub-on-accent: #ffffff;
    --unsub-danger: #e5384f;
    --unsub-danger-soft: #fdecef;
    --unsub-radius: 8px;
    --unsub-radius-lg: 14px;
    --unsub-sans: "Geist", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    --unsub-mono: "Geist Mono", ui-monospace, "SF Mono", "Cascadia Code", Menlo, Consolas, monospace;
}
@media (prefers-color-scheme: dark) {
    :root:not([data-theme="light"]):not(.light) {{ $scope }} {
        --unsub-bg: #11111c;
        --unsub-subtle: #171725;
        --unsub-muted: #1f1f30;
        --unsub-line: #2a2a3f;
        --unsub-ink: #f1f1f8;
        --unsub-text-2: #b6b6cc;
        --unsub-text-3: #8787a3;
        --unsub-accent: #8f9bff;
        --unsub-accent-2: #c4b5fd;
        --unsub-accent-ink: #b3bbff;
        --unsub-accent-soft: #1e2150;
        --unsub-on-accent: #0b0b1a;
        --unsub-danger: #ff6b80;
        --unsub-danger-soft: #331520;
    }
}
:root[data-theme="dark"] {{ $scope }}, :root.dark {{ $scope }} {
    --unsub-bg: #11111c;
    --unsub-subtle: #171725;
    --unsub-muted: #1f1f30;
    --unsub-line: #2a2a3f;
    --unsub-ink: #f1f1f8;
    --unsub-text-2: #b6b6cc;
    --unsub-text-3: #8787a3;
    --unsub-accent: #8f9bff;
    --unsub-accent-2: #c4b5fd;
    --unsub-accent-ink: #b3bbff;
    --unsub-accent-soft: #1e2150;
    --unsub-on-accent: #0b0b1a;
    --unsub-danger: #ff6b80;
    --unsub-danger-soft: #331520;
}
