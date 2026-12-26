<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Feature;

use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Str;
use Ruvelo\Unsubscribe\Listeners\EnforceUnsubscribes;
use Ruvelo\Unsubscribe\Tests\Fixtures\ProductUpdate;
use Ruvelo\Unsubscribe\Tests\TestCase;

/**
 * The listener remembers notifications between NotificationSending and the
 * mail they produce. That memory is static: it must stay small in a queue
 * worker that runs for days.
 */
class PendingTest extends TestCase
{
    public function test_nothing_is_left_in_flight_after_a_notification_is_sent(): void
    {
        $user = $this->user();

        $user->notify(new ProductUpdate);
        $user->notify(new ProductUpdate);

        $this->assertCount(2, $this->sent());
        $this->assertSame(0, EnforceUnsubscribes::pending());
    }

    public function test_notifications_that_never_send_their_mail_are_not_kept_forever(): void
    {
        $user = $this->user();
        $listener = new EnforceUnsubscribes;

        // As if another listener stopped the channel after ours: no message,
        // no Sent or Failed event.
        for ($i = 0; $i < 250; $i++) {
            $notification = new ProductUpdate;
            $notification->id = (string) Str::uuid();
            $listener->notificationSending(new NotificationSending($user, $notification, 'mail'));
        }

        $this->assertSame(100, EnforceUnsubscribes::pending());

        $user->notify(new ProductUpdate);
        $this->assertCount(1, $this->sent());
        $this->assertNotNull($this->header($this->sent()->sole(), 'List-Unsubscribe'), 'The newest one still gets its headers.');
    }
}
