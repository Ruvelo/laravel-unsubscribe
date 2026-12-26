<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Listeners;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Notifications\Events\NotificationSent;
use Ruvelo\Unsubscribe\Recipient;
use Ruvelo\Unsubscribe\Unsubscribe;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Skips email to people who unsubscribed, and adds the List-Unsubscribe
 * headers and real links to everything else.
 *
 * Notifications are checked before any work is done for them, against the
 * notifiable model and its address. Mailables only reach the mailer as a
 * message and its view data, so they are checked by address, as the
 * message is about to go out.
 */
final class EnforceUnsubscribes
{
    /**
     * Notifications being sent by mail right now, by notification id: the
     * MessageSending event that follows only carries that id. An entry goes
     * when its message is sent, or when the notification is sent or fails.
     */
    private const MAX_PENDING = 100;

    /**
     * Static, so it must not grow in a long-running worker: if a channel
     * never sends its message, nor fires Sent or Failed (another listener
     * stopped it, or it threw), the oldest entries are dropped past
     * MAX_PENDING.
     *
     * @var array<string, array{topic: string, recipient: Recipient}>
     */
    private static array $pending = [];

    /**
     * Returning false stops this channel for this notifiable.
     */
    public function notificationSending(NotificationSending $event): ?bool
    {
        $channels = config('unsubscribe.channels', ['mail']);

        if (! in_array($event->channel, is_array($channels) ? $channels : ['mail'], true)) {
            return null;
        }

        $topic = Unsubscribe::topicOf($event->notification);
        $recipient = $topic === null ? null : self::recipientFor($event->notifiable, $event->notification);

        if ($topic === null || $recipient === null || Unsubscribe::topic($topic)->required) {
            return null;
        }

        if (Unsubscribe::isUnsubscribed($recipient, $topic)) {
            return false;
        }

        if ($event->channel === 'mail' && is_string($event->notification->id)) {
            unset(self::$pending[$event->notification->id]);
            self::$pending[$event->notification->id] = ['topic' => $topic, 'recipient' => $recipient];

            if (count(self::$pending) > self::MAX_PENDING) {
                self::$pending = array_slice(self::$pending, -self::MAX_PENDING, preserve_keys: true);
            }
        }

        return null;
    }

    public function notificationDone(NotificationSent|NotificationFailed $event): void
    {
        if (is_string($event->notification->id)) {
            unset(self::$pending[$event->notification->id]);
        }
    }

    /**
     * Returning false cancels the message.
     */
    public function messageSending(MessageSending $event): ?bool
    {
        $message = $event->message;

        [$topic, $known] = $this->context($event->data);
        $switchable = $topic !== null && ! Unsubscribe::topic($topic)->required;

        if ($switchable && ! $this->dropUnsubscribed($message, $topic, $known)) {
            return false;
        }

        $addresses = [...$message->getTo(), ...$message->getCc(), ...$message->getBcc()];
        $recipient = null;

        if (count($addresses) === 1) {
            $recipient = $known !== null && $this->matches($known, $addresses[0])
                ? $known
                : Recipient::forEmail($addresses[0]->getAddress());
        }

        if ($switchable && $recipient !== null && ! $message->getHeaders()->has('List-Unsubscribe')) {
            foreach (Unsubscribe::headers($recipient, $topic) as $name => $value) {
                $message->getHeaders()->addTextHeader($name, $value);
            }
        }

        $this->fillLinks($message, $recipient);

        return null;
    }

    /**
     * Forget what's in flight. For tests.
     */
    public static function flush(): void
    {
        self::$pending = [];
    }

    /**
     * How many notifications are in flight. For tests.
     */
    public static function pending(): int
    {
        return count(self::$pending);
    }

    /**
     * The topic, and the notifiable when it's a notification.
     *
     * @param  array<array-key, mixed>  $data
     * @return array{0: string|null, 1: Recipient|null}
     */
    private function context(array $data): array
    {
        $id = $data['__laravel_notification_id'] ?? null;

        if (is_string($id) && isset(self::$pending[$id])) {
            // One notification, one message: done with it.
            ['topic' => $topic, 'recipient' => $recipient] = self::$pending[$id];
            unset(self::$pending[$id]);

            return [$topic, $recipient];
        }

        $topic = $data[Unsubscribe::TOPIC_DATA_KEY] ?? null;
        $mailable = $data['__laravel_mailable'] ?? null;

        if ((! is_string($topic) || $topic === '') && is_string($mailable)) {
            $topic = Unsubscribe::topicForClass($mailable);
        }

        return [is_string($topic) && $topic !== '' ? $topic : null, null];
    }

    /**
     * Take unsubscribed addresses off the message. False when nobody's left.
     */
    private function dropUnsubscribed(Email $message, string $topic, ?Recipient $known): bool
    {
        $left = 0;

        foreach (['to' => $message->getTo(), 'cc' => $message->getCc(), 'bcc' => $message->getBcc()] as $field => $addresses) {
            if ($addresses === []) {
                continue;
            }

            $keep = array_values(array_filter($addresses, fn (Address $address): bool => ! Unsubscribe::isUnsubscribed(
                $known !== null && $this->matches($known, $address) ? $known : Recipient::forEmail($address->getAddress()),
                $topic,
            )));

            if ($keep === []) {
                $message->getHeaders()->remove($field);
            } elseif (count($keep) !== count($addresses)) {
                $message->{$field}(...$keep);
            }

            $left += count($keep);
        }

        return $left > 0;
    }

    private function matches(Recipient $recipient, Address $address): bool
    {
        return $recipient->emailHash === Recipient::hash($address->getAddress());
    }

    private function fillLinks(Email $message, ?Recipient $recipient): void
    {
        $html = $message->getHtmlBody();
        $text = $message->getTextBody();

        if (is_string($html)) {
            $filled = Unsubscribe::fillPlaceholders($html, $recipient, true);

            if ($filled !== $html) {
                $message->html($filled, $message->getHtmlCharset() ?? 'utf-8');
            }
        }

        if (is_string($text)) {
            $filled = Unsubscribe::fillPlaceholders($text, $recipient, false);

            if ($filled !== $text) {
                $message->text($filled, $message->getTextCharset() ?? 'utf-8');
            }
        }
    }

    private static function recipientFor(mixed $notifiable, object $notification): ?Recipient
    {
        if ($notifiable instanceof Model) {
            $email = method_exists($notifiable, 'routeNotificationFor')
                ? Recipient::emailFromRoute($notifiable->routeNotificationFor('mail', $notification))
                : null;

            return Recipient::forModel($notifiable, $email);
        }

        if ($notifiable instanceof AnonymousNotifiable) {
            $email = Recipient::emailFromRoute($notifiable->routeNotificationFor('mail'));

            return $email === null ? null : Recipient::forEmail($email);
        }

        return null;
    }
}
