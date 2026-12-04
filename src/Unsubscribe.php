<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Ruvelo\Unsubscribe\Contracts\Unsubscribable as UnsubscribableContract;
use Ruvelo\Unsubscribe\Events\Resubscribed;
use Ruvelo\Unsubscribe\Events\Unsubscribed;
use Ruvelo\Unsubscribe\Exceptions\RequiredTopic;
use Ruvelo\Unsubscribe\Exceptions\UnknownTopic;
use Ruvelo\Unsubscribe\Models\Suppression;

/**
 * The public PHP API, and the one write path for unsubscribes.
 *
 * Wherever it takes `$who`, that is a notifiable model, an email address,
 * an anonymous notifiable (Notification::route('mail', ...)) or a Recipient.
 */
final class Unsubscribe
{
    /** Every topic that isn't required: "unsubscribe from all". */
    public const ALL = Suppression::ALL;

    /** The view-data key the trait uses to hand a Mailable's topic over. */
    public const TOPIC_DATA_KEY = '__unsubscribe_topic';

    /** Stands in for the recipient in links rendered before it is known. Plain letters and a dash, so Markdown leaves it alone. */
    public const PLACEHOLDER = 'recipient-placeholder';

    /** @var array<string, Topic> */
    private static array $registered = [];

    // --- Topics ----------------------------------------------------------

    /**
     * Register topics in code, on top of `unsubscribe.topics`.
     *
     * @param  array<string, array<array-key, mixed>|string>  $definitions
     */
    public static function topics(array $definitions): void
    {
        foreach ($definitions as $key => $definition) {
            self::$registered[$key] = Topic::fromConfig($key, $definition);
        }
    }

    /**
     * Every registered topic, config first.
     *
     * @return array<string, Topic>
     */
    public static function allTopics(): array
    {
        $topics = [];
        $configured = config('unsubscribe.topics', []);

        foreach (is_array($configured) ? $configured : [] as $key => $definition) {
            if (is_string($key) && (is_array($definition) || is_string($definition))) {
                $topics[$key] = Topic::fromConfig($key, $definition);
            }
        }

        return array_merge($topics, self::$registered);
    }

    /**
     * @throws UnknownTopic
     */
    public static function topic(string $key): Topic
    {
        return self::allTopics()[$key] ?? throw UnknownTopic::named($key);
    }

    public static function hasTopic(string $key): bool
    {
        return isset(self::allTopics()[$key]);
    }

    public static function defaultTopic(): string
    {
        $topic = config('unsubscribe.default_topic', 'newsletter');

        return is_string($topic) && $topic !== '' ? $topic : 'newsletter';
    }

    /**
     * The topic of a Mailable or Notification that uses the trait or the
     * interface; null for everything else.
     */
    public static function topicOf(object $message): ?string
    {
        $mapped = self::topicForClass($message::class);

        if ($mapped !== null) {
            return $mapped;
        }

        if ($message instanceof UnsubscribableContract) {
            return $message->unsubscribeTopic();
        }

        if (in_array(Unsubscribable::class, class_uses_recursive($message), true) && method_exists($message, 'unsubscribeTopic')) {
            $topic = $message->unsubscribeTopic();

            return is_string($topic) ? $topic : null;
        }

        return null;
    }

    /**
     * The topic `unsubscribe.classes` gives a Mailable or Notification you
     * can't edit, such as one from another package.
     */
    public static function topicForClass(string $class): ?string
    {
        $classes = config('unsubscribe.classes', []);

        foreach (is_array($classes) ? $classes : [] as $name => $topic) {
            if (is_string($name) && is_string($topic) && is_a($class, $name, true)) {
                return $topic;
            }
        }

        return null;
    }

    /**
     * Forget topics registered in code. For tests.
     */
    public static function flush(): void
    {
        self::$registered = [];
    }

    // --- Reading ---------------------------------------------------------

    /**
     * Has this person unsubscribed from the topic, from everything, or
     * through the app's global switch? Required topics: never.
     */
    public static function isUnsubscribed(Model|AnonymousNotifiable|Recipient|string $who, string $topic): bool
    {
        $recipient = Recipient::from($who);

        if ($topic !== self::ALL && self::topic($topic)->required) {
            return false;
        }

        if (self::globalSwitchIsOff($recipient)) {
            return true;
        }

        return Suppression::query()
            ->for($recipient)
            ->whereIn('topic', array_unique([$topic, self::ALL]))
            ->exists();
    }

    public static function unsubscribedFromAll(Model|AnonymousNotifiable|Recipient|string $who): bool
    {
        $recipient = Recipient::from($who);

        return self::globalSwitchIsOff($recipient)
            || Suppression::query()->for($recipient)->where('topic', self::ALL)->exists();
    }

    /**
     * Whether this person gets each registered topic: [topic => subscribed].
     * Required topics are always true. One query.
     *
     * @return array<string, bool>
     */
    public static function preferences(Model|AnonymousNotifiable|Recipient|string $who): array
    {
        $recipient = Recipient::from($who);
        $stored = Suppression::query()->for($recipient)->pluck('topic')->all();
        $all = in_array(self::ALL, $stored, true) || self::globalSwitchIsOff($recipient);

        $preferences = [];
        foreach (self::allTopics() as $key => $topic) {
            $preferences[$key] = $topic->required || (! $all && ! in_array($key, $stored, true));
        }

        return $preferences;
    }

    // --- Writing ---------------------------------------------------------

    /**
     * Unsubscribe from a topic, or from everything with Unsubscribe::ALL.
     * Returns false if they already were.
     *
     * @throws UnknownTopic
     * @throws RequiredTopic
     */
    public static function unsubscribe(Model|AnonymousNotifiable|Recipient|string $who, string $topic = self::ALL, string $source = 'api'): bool
    {
        $recipient = Recipient::from($who);
        self::assertSwitchable($topic);

        $wasUnsubscribed = self::isUnsubscribed($recipient, $topic);

        // Stored even when "all" already covers it, so the choice survives
        // undoing "unsubscribe from all".
        self::store($recipient, $topic, $source);

        if ($wasUnsubscribed) {
            return false;
        }

        Unsubscribed::dispatch($recipient, $topic, $source);

        return true;
    }

    /**
     * Subscribe again. For a single topic while "unsubscribe from all" is
     * on, "all" becomes one unsubscribe per other topic, so only this one
     * comes back. With Unsubscribe::ALL, undoes "unsubscribe from all" and
     * leaves single-topic choices as they were.
     *
     * @throws UnknownTopic
     * @throws RequiredTopic
     */
    public static function resubscribe(Model|AnonymousNotifiable|Recipient|string $who, string $topic = self::ALL, string $source = 'api'): bool
    {
        $recipient = Recipient::from($who);
        self::assertSwitchable($topic);

        $changed = DB::transaction(function () use ($recipient, $topic, $source): bool {
            $all = Suppression::query()->for($recipient)->where('topic', self::ALL)->exists();

            if ($topic === self::ALL) {
                return $all && Suppression::query()->for($recipient)->where('topic', self::ALL)->delete() > 0;
            }

            if ($all) {
                self::splitAll($recipient, $source);
            }

            return Suppression::query()->for($recipient)->where('topic', $topic)->delete() > 0 || $all;
        });

        if ($changed) {
            Resubscribed::dispatch($recipient, $topic, $source);
        }

        return $changed;
    }

    /**
     * Save choices from a preferences form: [topic => subscribed]. Only the
     * topics given change. Returns the topics that changed, with their new
     * value, and fires an event for each.
     *
     * @param  array<string, bool>  $choices
     * @return array<string, bool>
     *
     * @throws UnknownTopic
     * @throws RequiredTopic
     */
    public static function update(Model|AnonymousNotifiable|Recipient|string $who, array $choices, string $source = 'preferences'): array
    {
        $recipient = Recipient::from($who);

        foreach ($choices as $key => $subscribed) {
            if (! $subscribed || ! self::topic($key)->required) {
                self::assertSwitchable($key);
            }
        }

        $before = self::preferences($recipient);

        DB::transaction(function () use ($recipient, $choices, $source): void {
            $all = Suppression::query()->for($recipient)->where('topic', self::ALL)->exists();

            if ($all && in_array(true, $choices, true)) {
                self::splitAll($recipient, $source);
            }

            foreach ($choices as $key => $subscribed) {
                if (self::topic($key)->required) {
                    continue;
                }

                if ($subscribed) {
                    Suppression::query()->for($recipient)->where('topic', $key)->delete();
                } else {
                    self::store($recipient, $key, $source);
                }
            }
        });

        $changes = array_diff_assoc(self::preferences($recipient), $before);

        foreach ($changes as $key => $subscribed) {
            $subscribed
                ? Resubscribed::dispatch($recipient, $key, $source)
                : Unsubscribed::dispatch($recipient, $key, $source);
        }

        return $changes;
    }

    // --- Links and headers -----------------------------------------------

    /**
     * The signed one-click URL for this person and topic (or Unsubscribe::ALL).
     * A required topic gets the preferences page instead.
     */
    public static function url(Model|AnonymousNotifiable|Recipient|string $who, string $topic): string
    {
        $recipient = Recipient::from($who);

        if ($topic !== self::ALL && self::topic($topic)->required) {
            return self::preferencesUrl($recipient);
        }

        return self::signed('unsubscribe.topic', [
            'recipient' => $recipient->token(),
            'topic' => $topic === self::ALL ? 'all' : $topic,
        ]);
    }

    /**
     * The signed link to this person's preferences page.
     */
    public static function preferencesUrl(Model|AnonymousNotifiable|Recipient|string $who): string
    {
        return self::signed('unsubscribe.preferences', ['recipient' => Recipient::from($who)->token()]);
    }

    /**
     * The RFC 8058 headers for an email on this topic; none for required
     * topics.
     *
     * @return array<string, string>
     */
    public static function headers(Model|AnonymousNotifiable|Recipient|string $who, string $topic): array
    {
        if (self::topic($topic)->required) {
            return [];
        }

        $links = ['<'.self::url($who, $topic).'>'];
        $mailto = config('unsubscribe.mailto');

        if (is_string($mailto) && str_contains($mailto, '@')) {
            $links[] = '<mailto:'.$mailto.'?subject='.rawurlencode('unsubscribe '.$topic).'>';
        }

        return [
            'List-Unsubscribe' => implode(', ', $links),
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ];
    }

    /**
     * A link for a template that doesn't know its recipient. It is
     * replaced with the real, signed link as the email is sent.
     */
    public static function placeholderUrl(?string $topic = null): string
    {
        if ($topic !== null && $topic !== self::ALL) {
            self::topic($topic);
        }

        $base = self::absolute(self::path()).'/'.self::PLACEHOLDER;

        return match ($topic) {
            null => $base,
            self::ALL => $base.'/all',
            default => $base.'/'.$topic,
        };
    }

    /**
     * Swap placeholder links for this recipient's real ones. Without a
     * single recipient there is no right link, so they point at the site.
     */
    public static function fillPlaceholders(string $body, ?Recipient $recipient, bool $html): string
    {
        $base = self::absolute(self::path()).'/'.self::PLACEHOLDER;

        if (! str_contains($body, $base)) {
            return $body;
        }

        $pattern = '~'.preg_quote($base, '~').'(?:/('.Topic::KEY_PATTERN.'))?(?![a-z0-9._-])~';

        return (string) preg_replace_callback($pattern, function (array $match) use ($recipient, $html): string {
            $topic = $match[1] ?? '';

            $url = match (true) {
                $recipient === null => self::absolute('/'),
                $topic === '' => self::preferencesUrl($recipient),
                $topic === 'all' => self::url($recipient, self::ALL),
                default => self::hasTopic($topic) ? self::url($recipient, $topic) : self::preferencesUrl($recipient),
            };

            return $html ? e($url) : $url;
        }, $body);
    }

    public static function path(): string
    {
        $path = config('unsubscribe.path', 'unsubscribe');

        return trim(is_string($path) && $path !== '' ? $path : 'unsubscribe', '/');
    }

    // --- Plumbing --------------------------------------------------------

    /**
     * Signed over the path and query only, so the link survives proxies
     * and the http/https difference behind a load balancer. Carries the
     * locale the email was sent in, so the page speaks the same language.
     *
     * @param  array<string, string>  $parameters
     */
    private static function signed(string $route, array $parameters): string
    {
        $parameters['lang'] = app()->getLocale();

        return self::absolute(URL::signedRoute($route, $parameters, absolute: false));
    }

    /**
     * Mailbox providers only offer one-click for an https link, so links
     * are https unless `unsubscribe.force_https` is off (local development).
     */
    private static function absolute(string $path): string
    {
        $url = rtrim(url($path), '/');

        return config('unsubscribe.force_https', true) ? (string) preg_replace('~^http://~i', 'https://', $url) : $url;
    }

    private static function assertSwitchable(string $topic): void
    {
        if ($topic !== self::ALL && self::topic($topic)->required) {
            throw RequiredTopic::named($topic);
        }
    }

    private static function store(Recipient $recipient, string $topic, string $source): void
    {
        if (Suppression::query()->for($recipient)->where('topic', $topic)->exists()) {
            return;
        }

        Suppression::query()->create([
            'topic' => $topic,
            'email_hash' => $recipient->emailHash,
            'notifiable_type' => $recipient->notifiableType,
            'notifiable_id' => $recipient->notifiableId,
            'source' => $source,
        ]);
    }

    /**
     * Turn "unsubscribe from all" into one unsubscribe per topic.
     */
    private static function splitAll(Recipient $recipient, string $source): void
    {
        foreach (self::allTopics() as $key => $topic) {
            if (! $topic->required) {
                self::store($recipient, $key, $source);
            }
        }

        Suppression::query()->for($recipient)->where('topic', self::ALL)->delete();
    }

    private static function globalSwitchIsOff(Recipient $recipient): bool
    {
        $attribute = config('unsubscribe.global_switch');

        if (! is_string($attribute) || $attribute === '') {
            return false;
        }

        $model = $recipient->model();

        return $model !== null
            && array_key_exists($attribute, $model->getAttributes())
            && ! $model->getAttribute($attribute);
    }
}
