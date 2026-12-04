<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Ruvelo\Unsubscribe\Models\Suppression;
use Ruvelo\Unsubscribe\Recipient;
use Ruvelo\Unsubscribe\Unsubscribe;

/**
 * The preferences page: every topic with a switch, and "unsubscribe from
 * all". Reached through a signed link, so no login is needed, and answered
 * in place rather than redirected, as there is no session to flash to.
 */
final class PreferencesController extends Controller
{
    public function show(Request $request, string $recipient): Response
    {
        return $this->page($request, $this->recipient($recipient));
    }

    public function update(Request $request, string $recipient): Response
    {
        $who = $this->recipient($recipient);
        $action = $request->input('action', 'save');

        if ($action === 'all') {
            Unsubscribe::unsubscribe($who, Unsubscribe::ALL, 'preferences');

            return $this->page($request, $who, __('unsubscribe::messages.status_all'));
        }

        if ($action === 'resubscribe') {
            $topic = $request->input('topic');
            $definition = is_string($topic) && $topic !== '' ? $this->topic($topic) : null;

            Unsubscribe::resubscribe($who, $definition->key ?? Unsubscribe::ALL, 'preferences');

            return $this->page($request, $who, __('unsubscribe::messages.status_resubscribed'));
        }

        $sent = $request->input('topics', []);
        $choices = [];

        foreach (Unsubscribe::allTopics() as $key => $topic) {
            if (! $topic->required) {
                $choices[$key] = is_array($sent) && filter_var($sent[$key] ?? false, FILTER_VALIDATE_BOOL);
            }
        }

        Unsubscribe::update($who, $choices, 'preferences');

        return $this->page($request, $who, __('unsubscribe::messages.status_saved'));
    }

    private function page(Request $request, Recipient $who, mixed $status = null): Response
    {
        return response()->view('unsubscribe::preferences', [
            'topics' => Unsubscribe::allTopics(),
            'subscribed' => Unsubscribe::preferences($who),
            // Only the package's own "all": the app's global switch is the
            // app's to turn back on, so the page doesn't offer to.
            'all' => Suppression::query()->for($who)->where('topic', Unsubscribe::ALL)->exists(),
            'action' => $this->action($request),
            'status' => is_string($status) ? $status : null,
        ]);
    }
}
