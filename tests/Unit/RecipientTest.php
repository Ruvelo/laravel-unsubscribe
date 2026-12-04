<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Ruvelo\Unsubscribe\Exceptions\InvalidTopic;
use Ruvelo\Unsubscribe\Recipient;
use Ruvelo\Unsubscribe\Topic;

class RecipientTest extends TestCase
{
    public function test_addresses_are_normalised_before_hashing(): void
    {
        $this->assertSame(Recipient::forEmail('maya@example.com')->emailHash, Recipient::forEmail("  MAYA@Example.com\n")->emailHash);
    }

    public function test_tokens_round_trip_and_are_url_safe(): void
    {
        $recipient = new Recipient(Recipient::hash('maya@example.com'), 'App\\Models\\User', '42');
        $token = $recipient->token();

        $this->assertMatchesRegularExpression('/\A[A-Za-z0-9_-]+\z/', $token);
        $back = Recipient::fromToken($token);
        $this->assertNotNull($back);
        $this->assertSame([$recipient->emailHash, 'App\\Models\\User', '42'], [$back->emailHash, $back->notifiableType, $back->notifiableId]);
    }

    public function test_bad_tokens_are_rejected(): void
    {
        foreach (['', 'bm9wZQ', 'e30', rtrim(base64_encode('{"e":"short"}'), '=')] as $token) {
            $this->assertNull(Recipient::fromToken($token), $token);
        }
    }

    public function test_mail_routes_in_every_shape(): void
    {
        $this->assertSame('a@example.com', Recipient::emailFromRoute('a@example.com'));
        $this->assertSame('a@example.com', Recipient::emailFromRoute(['a@example.com' => 'A']));
        $this->assertSame('a@example.com', Recipient::emailFromRoute(['a@example.com', 'b@example.com']));
        $this->assertNull(Recipient::emailFromRoute(null));
    }

    public function test_not_an_address(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Recipient::forEmail('maya');
    }

    public function test_topic_keys_are_checked(): void
    {
        $this->assertSame('Product updates', Topic::fromConfig('product-updates', [])->label);

        foreach (['all', 'Has Caps', '', '-x', str_repeat('a', 65)] as $key) {
            try {
                new Topic($key, 'x');
                $this->fail("[{$key}] was accepted.");
            } catch (InvalidTopic) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
