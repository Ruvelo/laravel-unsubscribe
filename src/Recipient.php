<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Notifications\AnonymousNotifiable;
use InvalidArgumentException;

/**
 * Who an unsubscribe is about: a notifiable model, an email address, or
 * both. Addresses are only ever kept as a SHA-256 hash of the lowercased
 * address, so a suppression list never holds plain addresses.
 */
final class Recipient
{
    private ?Model $model;

    private bool $resolved;

    public function __construct(
        public readonly ?string $emailHash,
        public readonly ?string $notifiableType = null,
        public readonly ?string $notifiableId = null,
        ?Model $model = null,
    ) {
        if ($emailHash === null && ($notifiableType === null || $notifiableId === null)) {
            throw new InvalidArgumentException('A recipient needs an email address or a notifiable model.');
        }

        $this->model = $model;
        $this->resolved = $model !== null;
    }

    /**
     * A model, an email address, an anonymous notifiable or a recipient.
     */
    public static function from(Model|AnonymousNotifiable|Recipient|string $who): self
    {
        return match (true) {
            $who instanceof self => $who,
            $who instanceof Model => self::forModel($who),
            $who instanceof AnonymousNotifiable => self::forEmail(self::emailFromRoute($who->routeNotificationFor('mail')) ?? throw new InvalidArgumentException('The anonymous notifiable has no mail route.')),
            default => self::forEmail($who),
        };
    }

    public static function forEmail(string $email): self
    {
        $email = trim($email);

        if ($email === '' || ! str_contains($email, '@')) {
            throw new InvalidArgumentException("[{$email}] is not an email address.");
        }

        return new self(self::hash($email));
    }

    /**
     * A recipient from a hash made by self::hash(), e.g. from an import.
     */
    public static function forHash(string $hash): self
    {
        if (preg_match('/\A[0-9a-f]{64}\z/', $hash) !== 1) {
            throw new InvalidArgumentException('Expected a lowercase hex SHA-256 hash.');
        }

        return new self($hash);
    }

    /**
     * The model, keyed by its morph class and key, and by the address it
     * receives mail at (its mail route, or its `email` attribute).
     */
    public static function forModel(Model $model, ?string $email = null): self
    {
        $email ??= method_exists($model, 'routeNotificationFor')
            ? self::emailFromRoute($model->routeNotificationFor('mail'))
            : null;
        $email ??= is_string($model->getAttribute('email')) ? $model->getAttribute('email') : null;

        $key = $model->getKey();

        return new self(
            $email !== null && $email !== '' ? self::hash($email) : null,
            $model->getMorphClass(),
            is_scalar($key) ? (string) $key : null,
            $model,
        );
    }

    public static function hash(string $email): string
    {
        return hash('sha256', mb_strtolower(trim($email)));
    }

    /**
     * The first address out of a mail route: a string, a list, or
     * [address => name].
     */
    public static function emailFromRoute(mixed $route): ?string
    {
        if (is_string($route)) {
            return $route === '' ? null : $route;
        }

        if (is_array($route) && $route !== []) {
            $key = array_key_first($route);
            $value = $route[$key];

            return is_string($key) ? $key : (is_string($value) ? $value : null);
        }

        return null;
    }

    /**
     * An opaque, URL-safe identifier for signed links.
     */
    public function token(): string
    {
        $payload = array_filter([
            'e' => $this->emailHash,
            't' => $this->notifiableType,
            'i' => $this->notifiableId,
        ], fn (?string $value): bool => $value !== null);

        return rtrim(strtr(base64_encode((string) json_encode($payload)), '+/', '-_'), '=');
    }

    public static function fromToken(string $token): ?self
    {
        $json = base64_decode(strtr($token, '-_', '+/'), true);
        $payload = is_string($json) ? json_decode($json, true) : null;

        if (! is_array($payload)) {
            return null;
        }

        $hash = $payload['e'] ?? null;
        $type = $payload['t'] ?? null;
        $id = $payload['i'] ?? null;

        if (($hash !== null && (! is_string($hash) || preg_match('/\A[0-9a-f]{64}\z/', $hash) !== 1))
            || ($type !== null && ! is_string($type))
            || ($id !== null && ! is_string($id))
            || ($hash === null && ($type === null || $id === null))) {
            return null;
        }

        return new self($hash, $type, $id);
    }

    /**
     * The notifiable model, if there is one and it still exists.
     */
    public function model(): ?Model
    {
        if ($this->resolved) {
            return $this->model;
        }

        $this->resolved = true;

        if ($this->notifiableType === null || $this->notifiableId === null) {
            return null;
        }

        $class = Relation::getMorphedModel($this->notifiableType) ?? $this->notifiableType;

        if (! class_exists($class) || ! is_subclass_of($class, Model::class)) {
            return null;
        }

        return $this->model = $class::query()->find($this->notifiableId);
    }

    public function is(self $other): bool
    {
        return ($this->emailHash !== null && $this->emailHash === $other->emailHash)
            || ($this->notifiableType !== null && $this->notifiableType === $other->notifiableType && $this->notifiableId === $other->notifiableId);
    }
}
