<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @include('unsubscribe::partials.styles', ['embedded' => false])
</head>
<body class="ruvelo-unsubscribe">
    @include('unsubscribe::partials.chrome', ['embedded' => false])
</body>
</html>
