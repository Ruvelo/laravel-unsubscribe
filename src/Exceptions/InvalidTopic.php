<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Exceptions;

final class InvalidTopic extends UnsubscribeException
{
    public static function badKey(string $key): self
    {
        return new self("[{$key}] can't be a topic key: use up to 64 lowercase letters, digits, dots, dashes and underscores, starting with a letter or digit, and not \"all\".");
    }

    public static function badDefinition(string $key, string $field): self
    {
        return new self("The topic [{$key}] has an invalid `{$field}`: it must be a string.");
    }
}
