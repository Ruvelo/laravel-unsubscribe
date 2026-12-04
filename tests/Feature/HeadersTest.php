<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Ruvelo\Unsubscribe\Recipient;
use Ruvelo\Unsubscribe\Tests\Fixtures\Newsletter;
use Ruvelo\Unsubscribe\Tests\Fixtures\ProductUpdate;
use Ruvelo\Unsubscribe\Tests\Fixtures\Receipt;
use Ruvelo\Unsubscribe\Tests\Fixtures\WeeklyTips;
use Ruvelo\Unsubscribe\Tests\Fixtures\Welcome;
use Ruvelo\Unsubscribe\Tests\TestCase;
use Ruvelo\Unsubscribe\Unsubscribe;

class HeadersTest extends TestCase
{
    public function test_an_unsubscribable_mailable_gets_both_rfc_8058_headers(): void
    {
        Mail::to('maya@example.com')->send(new Newsletter);

        $email = $this->sent()->sole();

        $this->assertSame('List-Unsubscribe=One-Click', $this->header($email, 'List-Unsubscribe-Post'));
        $this->assertMatchesRegularExpression(
            '~^<https://halyard\.test/unsubscribe/[A-Za-z0-9_-]+/newsletter\?lang=en&signature=[0-9a-f]{64}>$~',
            (string) $this->header($email, 'List-Unsubscribe'),
        );
    }

    public function test_the_link_is_opaque_and_identifies_the_recipient(): void
    {
        Mail::to('Maya@Example.com')->send(new Newsletter);

        $url = $this->oneClickUrl($this->sent()->sole());

        $this->assertStringNotContainsString('maya', strtolower($url));
        preg_match('~/unsubscribe/([^/]+)/~', $url, $match);
        $this->assertSame(Recipient::hash('maya@example.com'), Recipient::fromToken($match[1])?->emailHash);
    }

    public function test_a_mailto_link_is_added_when_configured(): void
    {
        config(['unsubscribe.mailto' => 'unsubscribe@halyard.test']);

        Mail::to('maya@example.com')->send(new Newsletter);

        $this->assertMatchesRegularExpression(
            '~^<https://[^>]+>, <mailto:unsubscribe@halyard\.test\?subject=unsubscribe%20newsletter>$~',
            (string) $this->header($this->sent()->sole(), 'List-Unsubscribe'),
        );
    }

    public function test_required_topics_get_no_headers(): void
    {
        Mail::to('maya@example.com')->send(new Receipt);

        $email = $this->sent()->sole();

        $this->assertNull($this->header($email, 'List-Unsubscribe'));
        $this->assertNull($this->header($email, 'List-Unsubscribe-Post'));
    }

    public function test_other_mail_is_left_alone(): void
    {
        Mail::to('maya@example.com')->send(new Welcome);

        $this->assertNull($this->header($this->sent()->sole(), 'List-Unsubscribe'));
    }

    public function test_a_notification_gets_headers_that_point_at_the_notifiable(): void
    {
        $user = $this->user();

        $user->notify(new ProductUpdate);

        $url = $this->oneClickUrl($this->sent()->sole());
        $this->assertStringContainsString('/product?', $url);

        preg_match('~/unsubscribe/([^/]+)/~', $url, $match);
        $recipient = Recipient::fromToken($match[1]);
        $this->assertNotNull($recipient);
        $this->assertSame($user->getMorphClass(), $recipient->notifiableType);
        $this->assertSame((string) $user->id, $recipient->notifiableId);
        $this->assertSame(Recipient::hash('maya@example.com'), $recipient->emailHash);
    }

    public function test_a_notification_with_the_interface_gets_headers_too(): void
    {
        $this->user()->notify(new WeeklyTips);

        $this->assertStringContainsString('/newsletter?', $this->oneClickUrl($this->sent()->sole()));
    }

    public function test_links_in_the_body_are_made_for_the_recipient(): void
    {
        Mail::to('maya@example.com')->send(new Newsletter);

        $email = $this->sent()->sole();
        $html = (string) $email->getHtmlBody();

        $this->assertStringNotContainsString(Unsubscribe::PLACEHOLDER, $html);
        $this->assertStringContainsString('href="'.e($this->oneClickUrl($email)).'"', $html);
        $this->assertMatchesRegularExpression('~href="https://halyard\.test/unsubscribe/[A-Za-z0-9_-]+\?lang=en&amp;signature=[0-9a-f]{64}"~', $html);
        $this->assertStringContainsString('because you subscribed to Newsletter', $html);
    }

    public function test_links_in_a_notification_are_filled_in_html_and_text(): void
    {
        $this->user()->notify(new ProductUpdate);

        $email = $this->sent()->sole();
        $html = (string) $email->getHtmlBody();
        $text = (string) $email->getTextBody();
        $oneClick = $this->oneClickUrl($email);

        $this->assertStringNotContainsString(Unsubscribe::PLACEHOLDER, $html.$text);
        $this->assertStringContainsString('Unsubscribe: '.$oneClick, $text);
        $this->assertStringContainsString(e($oneClick), $html);
        $this->assertMatchesRegularExpression('~href="https://halyard\.test/unsubscribe/[A-Za-z0-9_-]+\?lang=en&amp;signature=[0-9a-f]+"~', $html, 'The action button links to the preferences page.');
    }

    public function test_the_footer_of_a_transactional_email_only_links_to_preferences(): void
    {
        Mail::to('maya@example.com')->send(new Receipt);

        $html = (string) $this->sent()->sole()->getHtmlBody();

        $this->assertStringContainsString('Email preferences', $html);
        $this->assertStringNotContainsString('because you subscribed', $html);
        $this->assertStringNotContainsString(Unsubscribe::PLACEHOLDER, $html);
    }

    public function test_with_several_recipients_there_is_no_personal_link_to_give(): void
    {
        Mail::to(['maya@example.com', 'noor@example.com'])->send(new Newsletter);

        $email = $this->sent()->sole();

        $this->assertNull($this->header($email, 'List-Unsubscribe'));
        $this->assertStringNotContainsString(Unsubscribe::PLACEHOLDER, (string) $email->getHtmlBody());
        $this->assertStringContainsString('href="https://halyard.test"', (string) $email->getHtmlBody());
    }

    public function test_the_link_carries_the_language_the_email_was_sent_in(): void
    {
        Mail::to('maya@example.com')->locale('fr')->send(new Newsletter);

        $email = $this->sent()->sole();

        $this->assertStringContainsString('lang=fr', $this->oneClickUrl($email));
        $this->assertStringContainsString('Vous recevez cet e-mail car vous êtes abonné à « Newsletter »', (string) $email->getHtmlBody());
    }

    public function test_links_stay_http_when_force_https_is_off(): void
    {
        config(['unsubscribe.force_https' => false]);
        URL::forceRootUrl('http://halyard.test');

        Mail::to('maya@example.com')->send(new Newsletter);

        $this->assertStringStartsWith('<http://halyard.test/unsubscribe/', (string) $this->header($this->sent()->sole(), 'List-Unsubscribe'));
    }

    public function test_a_header_the_app_set_itself_is_kept(): void
    {
        Mail::to('maya@example.com')->send((new Newsletter)->withSymfonyMessage(
            fn ($message) => $message->getHeaders()->addTextHeader('List-Unsubscribe', '<https://esp.example/u/1>'),
        ));

        $this->assertSame('<https://esp.example/u/1>', $this->header($this->sent()->sole(), 'List-Unsubscribe'));
    }
}
