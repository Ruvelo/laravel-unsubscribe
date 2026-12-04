<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Fixtures;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Blade;
use Ruvelo\Unsubscribe\Unsubscribable;

/**
 * Uses the default topic: newsletter.
 */
class Newsletter extends Mailable
{
    use Unsubscribable;

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'November news');
    }

    public function content(): Content
    {
        return new Content(htmlString: Blade::render(<<<'BLADE'
            <h1>November news</h1>
            <p>Here is what happened.</p>
            <x-unsubscribe::footer topic="newsletter" />
            BLADE));
    }
}
