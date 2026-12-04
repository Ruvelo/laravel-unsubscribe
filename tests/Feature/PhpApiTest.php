<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Ruvelo\Unsubscribe\Events\Resubscribed;
use Ruvelo\Unsubscribe\Events\Unsubscribed;
use Ruvelo\Unsubscribe\Exceptions\RequiredTopic;
use Ruvelo\Unsubscribe\Exceptions\UnknownTopic;
use Ruvelo\Unsubscribe\Models\Suppression;
use Ruvelo\Unsubscribe\Recipient;
use Ruvelo\Unsubscribe\Tests\Fixtures\Newsletter;
use Ruvelo\Unsubscribe\Tests\TestCase;
use Ruvelo\Unsubscribe\Unsubscribe;

class PhpApiTest extends TestCase
{
    public function test_unsubscribe_and_resubscribe_fire_events_only_on_change(): void
    {
        Event::fake([Unsubscribed::class, Resubscribed::class]);

        $this->assertTrue(Unsubscribe::unsubscribe('maya@example.com', 'newsletter'));
        $this->assertFalse(Unsubscribe::unsubscribe('maya@example.com', 'newsletter'));
        $this->assertTrue(Unsubscribe::resubscribe('maya@example.com', 'newsletter'));
        $this->assertFalse(Unsubscribe::resubscribe('maya@example.com', 'newsletter'));

        Event::assertDispatchedTimes(Unsubscribed::class, 1);
        Event::assertDispatchedTimes(Resubscribed::class, 1);
    }

    public function test_addresses_are_stored_hashed_never_plain(): void
    {
        Unsubscribe::unsubscribe(' Maya@Example.COM ', 'newsletter');

        $row = Suppression::query()->sole();
        $this->assertSame(hash('sha256', 'maya@example.com'), $row->email_hash);
        $this->assertNull($row->notifiable_type);
        $this->assertTrue(Unsubscribe::isUnsubscribed('maya@example.com', 'newsletter'));
    }

    public function test_a_model_is_stored_by_morph_and_address(): void
    {
        $user = $this->user();

        Unsubscribe::unsubscribe($user, 'product');

        $row = Suppression::query()->sole();
        $this->assertSame($user->getMorphClass(), $row->notifiable_type);
        $this->assertSame((string) $user->id, $row->notifiable_id);
        $this->assertSame(Recipient::hash('maya@example.com'), $row->email_hash);
    }

    public function test_a_topic_choice_survives_undoing_unsubscribe_from_all(): void
    {
        Unsubscribe::unsubscribe('maya@example.com', 'product');
        Unsubscribe::unsubscribe('maya@example.com');
        Unsubscribe::resubscribe('maya@example.com');

        $this->assertSame(['newsletter' => true, 'product' => false, 'account' => true], Unsubscribe::preferences('maya@example.com'));
    }

    public function test_update_returns_what_changed(): void
    {
        $changes = Unsubscribe::update('maya@example.com', ['newsletter' => false, 'product' => true, 'account' => true]);

        $this->assertSame(['newsletter' => false], $changes);
    }

    public function test_required_topics_cant_be_left(): void
    {
        $this->expectException(RequiredTopic::class);

        Unsubscribe::unsubscribe('maya@example.com', 'account');
    }

    public function test_unknown_topics_are_a_clear_error(): void
    {
        $this->expectException(UnknownTopic::class);
        $this->expectExceptionMessage('Add it to `unsubscribe.topics`');

        Unsubscribe::url('maya@example.com', 'promos');
    }

    public function test_topics_can_be_registered_in_code(): void
    {
        Unsubscribe::topics(['events' => ['label' => 'Events near you']]);

        $this->assertSame('Events near you', Unsubscribe::topic('events')->label());
        $this->assertArrayHasKey('events', Unsubscribe::preferences('maya@example.com'));
    }

    public function test_headers_for_a_required_topic_are_empty(): void
    {
        $this->assertSame([], Unsubscribe::headers('maya@example.com', 'account'));
        $this->assertSame('List-Unsubscribe=One-Click', Unsubscribe::headers('maya@example.com', 'newsletter')['List-Unsubscribe-Post']);
    }

    public function test_the_helpers_with_a_recipient_give_real_links(): void
    {
        $this->assertSame(Unsubscribe::url('maya@example.com', 'product'), unsubscribe_url('product', 'maya@example.com'));
        $this->assertSame(Unsubscribe::preferencesUrl('maya@example.com'), unsubscribe_preferences_url('maya@example.com'));
        $this->assertSame(Unsubscribe::preferencesUrl('maya@example.com'), Unsubscribe::url('maya@example.com', 'account'));
    }

    public function test_the_helpers_without_one_give_placeholders_filled_at_send(): void
    {
        $this->assertSame('https://halyard.test/unsubscribe/recipient-placeholder/newsletter', unsubscribe_url());
        $this->assertSame('https://halyard.test/unsubscribe/recipient-placeholder', unsubscribe_preferences_url());
    }

    public function test_the_factory(): void
    {
        $user = $this->user();
        Suppression::factory()->of($user)->topic('product')->create();
        Suppression::factory()->of('noor@example.com')->create();

        $this->assertTrue(Unsubscribe::isUnsubscribed($user, 'product'));
        $this->assertTrue(Unsubscribe::unsubscribedFromAll('noor@example.com'));
    }

    public function test_an_unknown_topic_on_a_mailable_fails_loudly(): void
    {
        config(['unsubscribe.default_topic' => 'promos']);

        $this->expectException(UnknownTopic::class);

        Mail::to('maya@example.com')->send(new Newsletter);
    }
}
