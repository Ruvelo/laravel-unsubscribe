<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Fixtures;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Blade;
use Ruvelo\Unsubscribe\Unsubscribable;

/**
 * Transactional: the `account` topic is required.
 */
class Receipt extends Mailable
{
    use Unsubscribable;

    protected string $unsubscribeTopic = 'account';

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your receipt');
    }

    public function content(): Content
    {
        return new Content(htmlString: Blade::render('<p>Thanks for your order.</p><x-unsubscribe::footer topic="account" />'));
    }
}
