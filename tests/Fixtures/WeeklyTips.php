<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Fixtures;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Ruvelo\Unsubscribe\Contracts\Unsubscribable;

/**
 * The interface instead of the trait.
 */
class WeeklyTips extends Notification implements Unsubscribable
{
    public function unsubscribeTopic(): string
    {
        return 'newsletter';
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Tip of the week')->line('Use keyboard shortcuts.');
    }
}
