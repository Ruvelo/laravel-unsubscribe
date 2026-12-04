<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Ruvelo\Unsubscribe\Recipient;

/**
 * Someone subscribed again to a topic, or undid "unsubscribe from all" (topic `*`).
 *
 * `source` says how: one-click, link, preferences, import or api.
 */
final class Resubscribed
{
    use Dispatchable;

    public function __construct(
        public readonly Recipient $recipient,
        public readonly string $topic,
        public readonly string $source,
    ) {}
}
