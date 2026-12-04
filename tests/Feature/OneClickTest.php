<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Ruvelo\Unsubscribe\Events\Unsubscribed;
use Ruvelo\Unsubscribe\Models\Suppression;
use Ruvelo\Unsubscribe\Recipient;
use Ruvelo\Unsubscribe\Tests\Fixtures\Newsletter;
use Ruvelo\Unsubscribe\Tests\Fixtures\ProductUpdate;
use Ruvelo\Unsubscribe\Tests\TestCase;
use Ruvelo\Unsubscribe\Unsubscribe;

class OneClickTest extends TestCase
{
    private function headerUrl(): string
    {
        Mail::to('maya@example.com')->send(new Newsletter);

        return $this->oneClickUrl($this->sent()->sole());
    }

    public function test_the_one_click_post_unsubscribes_without_login_cookies_or_csrf(): void
    {
        Event::fake([Unsubscribed::class]);
        $url = $this->headerUrl();

        // What a mailbox provider sends (RFC 8058 section 3.2).
        $response = $this->call('POST', $url, ['List-Unsubscribe' => 'One-Click'], [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded']);

        $response->assertOk();
        $this->assertFalse($response->isRedirection(), 'RFC 8058: the POST must not be redirected.');
        $response->assertSee('You’re unsubscribed', false);
        $this->assertEmpty($response->headers->getCookies());
        $this->assertTrue(Unsubscribe::isUnsubscribed('maya@example.com', 'newsletter'));
        $this->assertSame('one-click', Suppression::query()->sole()->source);
        Event::assertDispatched(Unsubscribed::class, fn (Unsubscribed $e) => $e->topic === 'newsletter' && $e->source === 'one-click');
    }

    public function test_the_routes_run_outside_the_web_group(): void
    {
        foreach (['unsubscribe.one-click', 'unsubscribe.topic', 'unsubscribe.preferences', 'unsubscribe.preferences.update'] as $name) {
            $middleware = Route::getRoutes()->getByName($name)?->gatherMiddleware() ?? ['missing'];

            $this->assertNotContains('web', $middleware, $name);
            $this->assertEmpty(array_filter($middleware, fn ($m) => is_string($m) && str_contains($m, 'Csrf')), $name);
        }
    }

    public function test_repeating_it_is_harmless(): void
    {
        $url = $this->headerUrl();

        $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk();
        $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk();

        $this->assertSame(1, Suppression::query()->count());
    }

    public function test_a_get_only_asks_so_link_scanners_unsubscribe_nobody(): void
    {
        $url = $this->headerUrl();

        $this->get($url)
            ->assertOk()
            ->assertSee('Unsubscribe from Newsletter?')
            ->assertSee('<form method="post" action="'.e(substr($url, strlen('https://halyard.test'))).'"', false);

        $this->assertSame(0, Suppression::query()->count());
    }

    public function test_the_button_on_that_page_unsubscribes(): void
    {
        $url = $this->headerUrl();

        $this->post($url)->assertOk()->assertSee('You won’t get “Newsletter” emails from Halyard any more.', false);

        $this->assertSame('link', Suppression::query()->sole()->source);
    }

    public function test_a_tampered_or_unsigned_link_is_refused(): void
    {
        $url = $this->headerUrl();
        $other = Recipient::forEmail('noor@example.com')->token();

        $this->post(preg_replace('~/newsletter\?~', '/product?', $url) ?? '')->assertForbidden();
        $this->post(preg_replace('~/unsubscribe/[^/]+/~', "/unsubscribe/{$other}/", $url) ?? '')->assertForbidden();
        $this->post(preg_replace('~signature=[0-9a-f]+~', 'signature='.str_repeat('0', 64), $url) ?? '')->assertForbidden();
        $this->post(strtok($url, '?') ?: '')->assertForbidden();

        $this->assertSame(0, Suppression::query()->count());
    }

    public function test_the_signature_survives_a_proxy_that_changes_the_scheme(): void
    {
        $url = str_replace('https://', 'http://', $this->headerUrl());

        $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk();
    }

    public function test_a_users_link_unsubscribes_the_user(): void
    {
        $user = $this->user();
        $user->notify(new ProductUpdate);

        $this->post($this->oneClickUrl($this->sent()->sole()), ['List-Unsubscribe' => 'One-Click'])->assertOk();

        $row = Suppression::query()->sole();
        $this->assertSame('product', $row->topic);
        $this->assertSame($user->getMorphClass(), $row->notifiable_type);
        $this->assertSame((string) $user->id, $row->notifiable_id);
        $this->assertTrue(Unsubscribe::isUnsubscribed($user, 'product'));
        $this->assertFalse(Unsubscribe::isUnsubscribed($user, 'newsletter'));
    }

    public function test_the_all_link_unsubscribes_from_everything(): void
    {
        $this->post(Unsubscribe::url('maya@example.com', Unsubscribe::ALL))
            ->assertOk()
            ->assertSee('You won’t get any more emails from Halyard that you can opt out of.', false);

        $this->assertTrue(Unsubscribe::unsubscribedFromAll('maya@example.com'));
    }

    public function test_required_and_unknown_topics_are_not_found(): void
    {
        $token = Recipient::forEmail('maya@example.com')->token();

        foreach (['account', 'nope'] as $topic) {
            $url = url(URL::signedRoute('unsubscribe.topic', ['recipient' => $token, 'topic' => $topic], absolute: false));
            $this->post($url)->assertNotFound();
        }

        $url = url(URL::signedRoute('unsubscribe.topic', ['recipient' => 'bm9wZQ', 'topic' => 'newsletter'], absolute: false));
        $this->post($url)->assertNotFound();
    }

    public function test_the_pages_keep_the_link_private(): void
    {
        $this->get($this->headerUrl())
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');
    }
}
