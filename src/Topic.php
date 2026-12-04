<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe;

use Ruvelo\Unsubscribe\Exceptions\InvalidTopic;

/**
 * A kind of email people can unsubscribe from.
 */
final class Topic
{
    public const KEY_PATTERN = '[a-z0-9][a-z0-9._-]*';

    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly ?string $description = null,
        public readonly bool $required = false,
    ) {
        if (preg_match('/\A'.self::KEY_PATTERN.'\z/', $key) !== 1 || $key === 'all' || strlen($key) > 64) {
            throw InvalidTopic::badKey($key);
        }
    }

    /**
     * @param  array<array-key, mixed>|string  $definition
     */
    public static function fromConfig(string $key, array|string $definition): self
    {
        if (is_string($definition)) {
            return new self($key, $definition);
        }

        $label = $definition['label'] ?? null;
        $description = $definition['description'] ?? null;

        if ($label !== null && ! is_string($label)) {
            throw InvalidTopic::badDefinition($key, 'label');
        }

        if ($description !== null && ! is_string($description)) {
            throw InvalidTopic::badDefinition($key, 'description');
        }

        return new self(
            $key,
            $label ?? ucfirst(str_replace(['-', '_', '.'], ' ', $key)),
            $description,
            (bool) ($definition['required'] ?? false),
        );
    }

    public function label(): string
    {
        return self::translate($this->label);
    }

    public function description(): ?string
    {
        return $this->description === null ? null : self::translate($this->description);
    }

    private static function translate(string $text): string
    {
        $translated = __($text);

        return is_string($translated) ? $translated : $text;
    }
}
