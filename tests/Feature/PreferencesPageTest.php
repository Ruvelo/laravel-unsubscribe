<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Ruvelo\Unsubscribe\Events\Resubscribed;
use Ruvelo\Unsubscribe\Events\Unsubscribed;
use Ruvelo\Unsubscribe\Tests\TestCase;
use Ruvelo\Unsubscribe\Unsubscribe;

class PreferencesPageTest extends TestCase
{
    public function test_it_lists_every_topic_with_a_switch(): void
    {
        $this->get(Unsubscribe::preferencesUrl('maya@example.com'))
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Email preferences')
            ->assertSeeInOrder(['Newsletter', 'News, now and then.', 'Product updates', 'Account emails', 'Always on'])
            ->assertSee('name="topics[newsletter]"', false)
            ->assertSee('role="switch"', false)
            ->assertSee('Unsubscribe from all');
    }

    public function test_required_topics_are_shown_on_and_locked(): void
    {
        $html = $this->get(Unsubscribe::preferencesUrl('maya@example.com'))->getContent();

        $this->assertMatchesRegularExpression('~name="topics\[account\]"[^>]*checked[^>]*disabled~s', (string) $html);
    }

    public function test_it_needs_a_signed_link(): void
    {
        $url = Unsubscribe::preferencesUrl('maya@example.com');

        $this->get(strtok($url, '?') ?: '')->assertForbidden();
        $this->get($url.'x')->assertForbidden();
    }

    public function test_saving_switches_topics_off_and_on(): void
    {
        Event::fake([Unsubscribed::class, Resubscribed::class]);
        $url = Unsubscribe::preferencesUrl('maya@example.com');

        $this->post($url, ['action' => 'save', 'topics' => ['newsletter' => '1']])
            ->assertOk()
            ->assertSee('Your preferences are saved.');

        $this->assertSame(['newsletter' => true, 'product' => false, 'account' => true], Unsubscribe::preferences('maya@example.com'));
        Event::assertDispatched(Unsubscribed::class, fn (Unsubscribed $e) => $e->topic === 'product' && $e->source === 'preferences');
        Event::assertNotDispatched(Resubscribed::class);

        $this->post($url, ['action' => 'save', 'topics' => ['newsletter' => '1', 'product' => '1']])->assertOk();

        $this->assertFalse(Unsubscribe::isUnsubscribed('maya@example.com', 'product'));
        Event::assertDispatched(Resubscribed::class, fn (Resubscribed $e) => $e->topic === 'product');
    }

    public function test_the_required_topic_cant_be_turned_off_from_the_form(): void
    {
        $this->post(Unsubscribe::preferencesUrl('maya@example.com'), ['action' => 'save', 'topics' => ['newsletter' => '1', 'product' => '1']])->assertOk();

        $this->assertTrue(Unsubscribe::preferences('maya@example.com')['account']);
    }

    public function test_unsubscribe_from_all_and_back(): void
    {
        $url = Unsubscribe::preferencesUrl('maya@example.com');

        $this->post($url, ['action' => 'all'])
            ->assertOk()
            ->assertSee('You’re unsubscribed from all emails you can opt out of.', false)
            ->assertDontSee('name="action" value="all"', false);

        $this->assertTrue(Unsubscribe::unsubscribedFromAll('maya@example.com'));

        $this->post($url, ['action' => 'resubscribe'])->assertOk()->assertSee('You’re subscribed again.', false);

        $this->assertFalse(Unsubscribe::unsubscribedFromAll('maya@example.com'));
    }

    public function test_switching_one_topic_back_on_keeps_the_rest_off(): void
    {
        Unsubscribe::unsubscribe('maya@example.com');

        $this->post(Unsubscribe::preferencesUrl('maya@example.com'), ['action' => 'save', 'topics' => ['product' => '1']])->assertOk();

        $this->assertSame(['newsletter' => false, 'product' => true, 'account' => true], Unsubscribe::preferences('maya@example.com'));
        $this->assertFalse(Unsubscribe::unsubscribedFromAll('maya@example.com'));
    }

    public function test_undo_on_the_confirmation_page(): void
    {
        $done = $this->post(Unsubscribe::url('maya@example.com', 'newsletter'))->assertOk();

        preg_match('~<form method="post" action="([^"]+)">\s*<input type="hidden" name="action" value="resubscribe">~', (string) $done->getContent(), $match);
        $this->assertNotEmpty($match);

        $this->post(html_entity_decode($match[1]), ['action' => 'resubscribe', 'topic' => 'newsletter'])->assertOk();

        $this->assertFalse(Unsubscribe::isUnsubscribed('maya@example.com', 'newsletter'));
    }

    public function test_it_works_for_users_too(): void
    {
        $user = $this->user();

        $this->post(Unsubscribe::preferencesUrl($user), ['action' => 'save', 'topics' => []])->assertOk();

        $this->assertTrue(Unsubscribe::isUnsubscribed($user, 'newsletter'));
        $this->assertTrue(Unsubscribe::isUnsubscribed('maya@example.com', 'product'), 'Stored by address as well.');
    }

    public function test_the_global_switch_shows_topics_off_without_offering_to_undo_it(): void
    {
        config(['unsubscribe.global_switch' => 'marketing_emails']);
        $user = $this->user();
        $user->forceFill(['marketing_emails' => false])->save();

        $html = (string) $this->get(Unsubscribe::preferencesUrl($user))->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('~name="topics\[newsletter\]"[^>]*checked~', $html);
        $this->assertStringNotContainsString('name="action" value="resubscribe"', $html);
    }
}
