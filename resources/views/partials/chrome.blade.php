@if ($embedded)
    <div class="unsub-main">
        @yield('content')
    </div>
@else
    <main class="unsub-main">
        <p class="unsub-brand"><span class="unsub-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) config('app.name'), 0, 1)) }}</span>{{ config('app.name') }}</p>
        @yield('content')
    </main>
@endif
