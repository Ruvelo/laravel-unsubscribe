<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Orchestra\Testbench\TestCase as Orchestra;
use Ruvelo\Unsubscribe\Listeners\EnforceUnsubscribes;
use Ruvelo\Unsubscribe\Tests\Fixtures\User;
use Ruvelo\Unsubscribe\Unsubscribe;
use Ruvelo\Unsubscribe\UnsubscribeServiceProvider;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Email;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Unsubscribe::flush();
        EnforceUnsubscribes::flush();
        URL::forceRootUrl('https://halyard.test');
    }

    protected function getPackageProviders($app): array
    {
        return [UnsubscribeServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('u', 32)));
        $app['config']->set('app.url', 'https://halyard.test');
        $app['config']->set('app.name', 'Halyard');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('mail.default', 'array');
        $app['config']->set('mail.from', ['address' => 'news@halyard.test', 'name' => 'Halyard']);
        $app['config']->set('unsubscribe.topics', [
            'newsletter' => ['label' => 'Newsletter', 'description' => 'News, now and then.'],
            'product' => ['label' => 'Product updates', 'description' => 'New features, once a month.'],
            'account' => ['label' => 'Account emails', 'description' => 'Receipts and security alerts.', 'required' => true],
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->boolean('marketing_emails')->default(true);
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    protected function user(string $name = 'Maya'): User
    {
        return User::forceCreate([
            'name' => $name,
            'email' => strtolower($name).'@example.com',
        ]);
    }

    /**
     * What the array mailer sent.
     *
     * @return Collection<int, Email>
     */
    protected function sent(): Collection
    {
        /** @var ArrayTransport $transport */
        $transport = app('mailer')->getSymfonyTransport();

        return $transport->messages()->map(function (SentMessage $message): Email {
            $original = $message->getOriginalMessage();
            $this->assertInstanceOf(Email::class, $original);

            return $original;
        })->values();
    }

    protected function header(Email $email, string $name): ?string
    {
        return $email->getHeaders()->get($name)?->getBodyAsString();
    }

    /**
     * The https URL in a List-Unsubscribe header.
     */
    protected function oneClickUrl(Email $email): string
    {
        preg_match('/<(https:[^>]+)>/', (string) $this->header($email, 'List-Unsubscribe'), $match);
        $this->assertNotEmpty($match, 'No https link in List-Unsubscribe.');

        return $match[1];
    }
}
