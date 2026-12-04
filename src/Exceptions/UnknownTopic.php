<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Exceptions;

final class UnknownTopic extends UnsubscribeException
{
    public static function named(string $key): self
    {
        return new self("The unsubscribe topic [{$key}] isn't registered. Add it to `unsubscribe.topics` in config/unsubscribe.php, or with Unsubscribe::topics().");
    }
}
