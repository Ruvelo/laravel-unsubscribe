<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\ViewException;
use Ruvelo\Unsubscribe\Recipient;
use Ruvelo\Unsubscribe\Topic;
use Ruvelo\Unsubscribe\Unsubscribe;

abstract class Controller
{
    protected function recipient(string $token): Recipient
    {
        return Recipient::fromToken($token) ?? abort(404);
    }

    /**
     * A registered topic people can leave, or null for "all".
     */
    protected function topic(string $key): ?Topic
    {
        if ($key === 'all') {
            return null;
        }

        $topic = Unsubscribe::hasTopic($key) ? Unsubscribe::topic($key) : null;

        abort_if($topic === null || $topic->required, 404);

        return $topic;
    }

    /**
     * Where the page's forms post: the signed link itself, relative, so it
     * works whatever scheme or host the request came in on.
     */
    protected function action(Request $request): string
    {
        return $request->getRequestUri();
    }

    /**
     * A page, inside your layout if you named one (unsubscribe.layout.view).
     * If your layout fails to render, the page is shown on its own instead,
     * and the failure is reported: an unsubscribe link must always work.
     * Rendered here rather than retried, as a POST has already acted.
     *
     * @param  array<string, mixed>  $data
     */
    protected function view(string $view, array $data): Response
    {
        try {
            return response()->view($view, $data);
        } catch (ViewException $e) {
            if (! config('unsubscribe.layout.view')) {
                throw $e;
            }

            report($e);
            config(['unsubscribe.layout.view' => null]);

            return response()->view($view, $data);
        }
    }
}
