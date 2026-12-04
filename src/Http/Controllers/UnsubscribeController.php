<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Ruvelo\Unsubscribe\Unsubscribe;

/**
 * The link in List-Unsubscribe and in the email body.
 *
 * GET only asks: mail scanners and link previews fetch URLs, and must not
 * unsubscribe anyone. POST unsubscribes, whether it comes from a mailbox
 * provider's one-click button (RFC 8058: no cookies, no CSRF token, and
 * never a redirect) or from the button on the GET page.
 */
final class UnsubscribeController extends Controller
{
    public function show(Request $request, string $recipient, string $topic): Response
    {
        $this->recipient($recipient);

        return response()->view('unsubscribe::confirm', [
            'topic' => $this->topic($topic),
            'action' => $this->action($request),
        ]);
    }

    public function store(Request $request, string $recipient, string $topic): Response
    {
        $who = $this->recipient($recipient);
        $definition = $this->topic($topic);
        $source = $request->input('List-Unsubscribe') === 'One-Click' ? 'one-click' : 'link';

        Unsubscribe::unsubscribe($who, $definition->key ?? Unsubscribe::ALL, $source);

        return response()->view('unsubscribe::done', [
            'topic' => $definition,
            'preferencesUrl' => Unsubscribe::preferencesUrl($who),
        ]);
    }
}
