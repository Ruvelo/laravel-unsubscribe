<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Http\Controllers;

use Illuminate\Http\Request;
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
}
