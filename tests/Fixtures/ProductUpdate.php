<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Fixtures;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Ruvelo\Unsubscribe\Unsubscribable;

class ProductUpdate extends Notification
{
    use Unsubscribable;

    protected string $unsubscribeTopic = 'product';

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('What’s new')
            ->line('We shipped dark mode.')
            ->line('Not interested? Unsubscribe: '.unsubscribe_url('product'))
            ->action('Manage your emails', unsubscribe_preferences_url());
    }

    /**
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return ['title' => 'We shipped dark mode'];
    }
}
