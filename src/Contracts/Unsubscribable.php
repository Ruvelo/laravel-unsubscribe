<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Contracts;

/**
 * A Notification whose emails people can unsubscribe from, for classes
 * that prefer an interface to the Ruvelo\Unsubscribe\Unsubscribable trait.
 * Mailables need the trait: it is what hands their topic to the mailer.
 */
interface Unsubscribable
{
    /**
     * The topic key, as registered in `unsubscribe.topics`.
     */
    public function unsubscribeTopic(): string;
}
