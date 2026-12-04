<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Speaks the language the email was sent in (the signed `lang` parameter),
 * and keeps the signed links out of caches, search engines and the
 * Referer header of any link the page leads to.
 */
final class PrepareUnsubscribePage
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->query('lang');

        if (is_string($locale) && preg_match('/\A[A-Za-z]{2,3}(?:[_-][A-Za-z0-9]{2,8})?\z/', $locale) === 1) {
            app()->setLocale($locale);
        }

        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
