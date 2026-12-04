<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Ruvelo\Unsubscribe\Recipient;
use Ruvelo\Unsubscribe\Unsubscribe;

if (! function_exists('unsubscribe_url')) {
    /**
     * The one-click unsubscribe link for a topic. In an email template,
     * leave out the recipient: the link is made for whoever the email is
     * sent to, as it is sent.
     */
    function unsubscribe_url(?string $topic = null, Model|Recipient|string|null $to = null): string
    {
        $topic ??= Unsubscribe::defaultTopic();

        return $to === null ? Unsubscribe::placeholderUrl($topic) : Unsubscribe::url($to, $topic);
    }
}

if (! function_exists('unsubscribe_preferences_url')) {
    /**
     * The email preferences page. Same rule: no recipient in a template.
     */
    function unsubscribe_preferences_url(Model|Recipient|string|null $to = null): string
    {
        return $to === null ? Unsubscribe::placeholderUrl() : Unsubscribe::preferencesUrl($to);
    }
}
