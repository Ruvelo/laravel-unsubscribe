<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Collection;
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
        $app['config']->set('database.connections.testing', self::database());
        $app['config']->set('mail.default', 'array');
        $app['config']->set('mail.from', ['address' => 'news@halyard.test', 'name' => 'Halyard']);
        $app['config']->set('unsubscribe.topics', [
            'newsletter' => ['label' => 'Newsletter', 'description' => 'News, now and then.'],
            'product' => ['label' => 'Product updates', 'description' => 'New features, once a month.'],
            'account' => ['label' => 'Account emails', 'description' => 'Receipts and security alerts.', 'required' => true],
        ]);
    }

    /**
     * SQLite in memory, or the MySQL, MariaDB or PostgreSQL that
     * DB_CONNECTION names (CI runs the suite on each).
     *
     * @return array<string, mixed>
     */
    private static function database(): array
    {
        $driver = getenv('DB_CONNECTION') ?: 'sqlite';
        $driver = $driver === 'testing' ? 'sqlite' : $driver;

        if ($driver === 'sqlite') {
            return ['driver' => 'sqlite', 'database' => getenv('DB_DATABASE') ?: ':memory:', 'prefix' => '', 'foreign_key_constraints' => true];
        }

        return [
            'driver' => $driver,
            'host' => getenv('DB_HOST') ?: '127.0.0.1',
            'port' => getenv('DB_PORT') ?: ($driver === 'pgsql' ? '5432' : '3306'),
            'database' => getenv('DB_DATABASE') ?: 'unsubscribe_test',
            'username' => getenv('DB_USERNAME') ?: 'root',
            'password' => getenv('DB_PASSWORD') ?: '',
            'charset' => $driver === 'pgsql' ? 'utf8' : 'utf8mb4',
            'collation' => $driver === 'pgsql' ? null : 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
        ];
    }

    /**
     * The app's own tables (users, and Laravel's notifications table) are a
     * fixture migration, so RefreshDatabase builds them with the package's.
     */
    protected function defineDatabaseMigrations(): void
    {
        $this->app->afterResolving('migrator', fn ($migrator) => $migrator->path(__DIR__.'/Fixtures/migrations'));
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
