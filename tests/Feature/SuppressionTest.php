<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Ruvelo\Unsubscribe\Tests\Fixtures\Newsletter;
use Ruvelo\Unsubscribe\Tests\Fixtures\ProductUpdate;
use Ruvelo\Unsubscribe\Tests\Fixtures\Receipt;
use Ruvelo\Unsubscribe\Tests\Fixtures\TeamInvite;
use Ruvelo\Unsubscribe\Tests\Fixtures\WeeklyTips;
use Ruvelo\Unsubscribe\Tests\Fixtures\Welcome;
use Ruvelo\Unsubscribe\Tests\TestCase;
use Ruvelo\Unsubscribe\Unsubscribe;
use Symfony\Component\Mime\Address;

class SuppressionTest extends TestCase
{
    public function test_a_mailable_is_not_sent_to_someone_who_unsubscribed(): void
    {
        Unsubscribe::unsubscribe('maya@example.com', 'newsletter');

        Mail::to('MAYA@example.com')->send(new Newsletter);

        $this->assertCount(0, $this->sent());
    }

    public function test_other_topics_still_arrive(): void
    {
        Unsubscribe::unsubscribe('maya@example.com', 'product');

        Mail::to('maya@example.com')->send(new Newsletter);

        $this->assertCount(1, $this->sent());
    }

    public function test_unsubscribe_from_all_stops_everything_but_required_topics(): void
    {
        Unsubscribe::unsubscribe('maya@example.com');

        Mail::to('maya@example.com')->send(new Newsletter);
        Mail::to('maya@example.com')->send(new Receipt);

        $this->assertSame(['Your receipt'], $this->sent()->map->getSubject()->all());
    }

    public function test_only_the_unsubscribed_recipients_are_dropped(): void
    {
        Unsubscribe::unsubscribe('noor@example.com', 'newsletter');

        Mail::to(['maya@example.com', 'noor@example.com'])->cc('sam@example.com')->bcc('noor@example.com')->send(new Newsletter);

        $email = $this->sent()->sole();
        $this->assertSame(['maya@example.com'], array_map(fn (Address $a) => $a->getAddress(), $email->getTo()));
        $this->assertSame(['sam@example.com'], array_map(fn (Address $a) => $a->getAddress(), $email->getCc()));
        $this->assertSame([], $email->getBcc());
    }

    public function test_a_notification_skips_the_mail_channel_only(): void
    {
        $user = $this->user();
        Unsubscribe::unsubscribe($user, 'product');

        $user->notify(new ProductUpdate);

        $this->assertCount(0, $this->sent());
        $this->assertSame(1, $user->notifications()->count(), 'The in-app notification still arrives.');
    }

    public function test_a_users_unsubscribe_by_email_link_applies_to_their_notifications(): void
    {
        $user = $this->user();
        Unsubscribe::unsubscribe('maya@example.com', 'product');

        $user->notify(new ProductUpdate);

        $this->assertCount(0, $this->sent());
    }

    public function test_a_users_unsubscribe_follows_them_to_a_new_address(): void
    {
        $user = $this->user();
        Unsubscribe::unsubscribe($user, 'product');

        $user->forceFill(['email' => 'maya@new.example'])->save();
        $user->notify(new ProductUpdate);

        $this->assertCount(0, $this->sent());
    }

    public function test_on_demand_notifications_are_checked_by_address(): void
    {
        Unsubscribe::unsubscribe('lead@example.com', 'newsletter');

        Notification::route('mail', 'lead@example.com')->notify(new WeeklyTips);
        Notification::route('mail', ['other@example.com' => 'Other'])->notify(new WeeklyTips);

        $this->assertSame([['other@example.com']], $this->sent()->map(fn ($email) => array_map(fn (Address $a) => $a->getAddress(), $email->getTo()))->all());
    }

    public function test_notifications_with_the_interface_are_skipped_too(): void
    {
        $user = $this->user();
        Unsubscribe::unsubscribe($user, 'newsletter');

        $user->notify(new WeeklyTips);

        $this->assertCount(0, $this->sent());
    }

    public function test_the_global_switch_counts_as_unsubscribed_from_everything_optional(): void
    {
        config(['unsubscribe.global_switch' => 'marketing_emails']);
        $user = $this->user();
        $user->forceFill(['marketing_emails' => false])->save();

        $user->notify(new ProductUpdate);
        $user->notify(new WeeklyTips);

        $this->assertCount(0, $this->sent());
        $this->assertTrue(Unsubscribe::unsubscribedFromAll($user));
        $this->assertFalse(Unsubscribe::isUnsubscribed($user, 'account'));
    }

    public function test_the_global_switch_is_ignored_unless_configured(): void
    {
        $user = $this->user();
        $user->forceFill(['marketing_emails' => false])->save();

        $user->notify(new ProductUpdate);

        $this->assertCount(1, $this->sent());
    }

    public function test_other_channels_can_be_included(): void
    {
        config(['unsubscribe.channels' => ['mail', 'database']]);
        $user = $this->user();
        Unsubscribe::unsubscribe($user, 'product');

        $user->notify(new ProductUpdate);

        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_classes_you_cant_edit_get_a_topic_from_config(): void
    {
        config(['unsubscribe.classes' => [Welcome::class => 'product', TeamInvite::class => 'product']]);
        Unsubscribe::unsubscribe('maya@example.com', 'product');
        $noor = $this->user('Noor');

        Mail::to('maya@example.com')->send(new Welcome);
        Mail::to('sam@example.com')->send(new Welcome);
        $noor->notify(new TeamInvite);

        $this->assertSame([['sam@example.com'], ['noor@example.com']], $this->sent()->map(fn ($email) => array_map(fn (Address $a) => $a->getAddress(), $email->getTo()))->all());
        $this->assertTrue($this->sent()->every(fn ($email) => $this->header($email, 'List-Unsubscribe') !== null));
    }
}
