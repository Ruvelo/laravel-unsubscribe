<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Exceptions;

final class RequiredTopic extends UnsubscribeException
{
    public static function named(string $key): self
    {
        return new self("The topic [{$key}] is required: people can't unsubscribe from it.");
    }
}
