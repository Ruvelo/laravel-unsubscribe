<?php

declare(strict_types=1);

use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Support\Facades\Route;
use Ruvelo\Unsubscribe\Http\Controllers\PreferencesController;
use Ruvelo\Unsubscribe\Http\Controllers\UnsubscribeController;
use Ruvelo\Unsubscribe\Http\Middleware\PrepareUnsubscribePage;
use Ruvelo\Unsubscribe\Topic;
use Ruvelo\Unsubscribe\Unsubscribe;

// No `web` group: no session, no cookies, no CSRF. The signature is the
// key, and RFC 8058's one-click POST arrives without any of them.
$middleware = config('unsubscribe.middleware', []);
$domain = config('unsubscribe.domain');

$routes = Route::prefix(Unsubscribe::path());

if (is_string($domain) && $domain !== '') {
    $routes->domain($domain);
}

$routes->middleware([...(is_array($middleware) ? $middleware : []), PrepareUnsubscribePage::class, ValidateSignature::relative()])
    ->name('unsubscribe.')
    ->where(['recipient' => '[A-Za-z0-9_-]+', 'topic' => Topic::KEY_PATTERN])
    ->group(function (): void {
        Route::get('{recipient}', [PreferencesController::class, 'show'])->name('preferences');
        Route::post('{recipient}', [PreferencesController::class, 'update'])->name('preferences.update');
        Route::get('{recipient}/{topic}', [UnsubscribeController::class, 'show'])->name('topic');
        Route::post('{recipient}/{topic}', [UnsubscribeController::class, 'store'])->name('one-click');
    });
