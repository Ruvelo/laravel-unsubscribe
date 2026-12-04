<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe;

/**
 * For Mailables and Notifications people can unsubscribe from.
 *
 *     use Unsubscribable;
 *
 *     protected string $unsubscribeTopic = 'newsletter';   // optional
 *
 * Every email it sends gets List-Unsubscribe and List-Unsubscribe-Post
 * headers, and it isn't sent to anyone who unsubscribed from the topic.
 * Without $unsubscribeTopic, the topic is `unsubscribe.default_topic`;
 * override unsubscribeTopic() to decide at send time.
 */
trait Unsubscribable
{
    public function unsubscribeTopic(): string
    {
        $topic = property_exists($this, 'unsubscribeTopic') ? $this->unsubscribeTopic : null;

        return is_string($topic) && $topic !== '' ? $topic : Unsubscribe::defaultTopic();
    }

    /**
     * Mailables: hands the topic to the MessageSending listener with the
     * view data, the only thing it gets from a Mailable.
     *
     * @return array<string, mixed>
     */
    protected function additionalMessageData(): array
    {
        $data = is_callable([parent::class, 'additionalMessageData']) ? parent::additionalMessageData() : [];

        return array_merge($data, [Unsubscribe::TOPIC_DATA_KEY => $this->unsubscribeTopic()]);
    }
}
