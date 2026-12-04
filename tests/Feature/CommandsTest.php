<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Feature;

use Ruvelo\Unsubscribe\Models\Suppression;
use Ruvelo\Unsubscribe\Recipient;
use Ruvelo\Unsubscribe\Tests\TestCase;
use Ruvelo\Unsubscribe\Unsubscribe;

class CommandsTest extends TestCase
{
    private function file(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'unsub');
        $this->assertIsString($path);
        file_put_contents($path, $contents);

        return $path;
    }

    public function test_import_takes_addresses_hashes_and_csv(): void
    {
        $hash = Recipient::hash('hashed@example.com');
        $path = $this->file("email,name\nmaya@example.com,Maya\n\"noor@example.com\",Noor\n{$hash}\nnot an address\n\n");

        $this->artisan('unsubscribe:import', ['file' => $path])
            ->expectsOutputToContain('Unsubscribed 3 from all. 0 already were; 2 lines')
            ->assertSuccessful();

        $this->assertTrue(Unsubscribe::unsubscribedFromAll('maya@example.com'));
        $this->assertTrue(Unsubscribe::unsubscribedFromAll('noor@example.com'));
        $this->assertTrue(Unsubscribe::unsubscribedFromAll('hashed@example.com'));
        $this->assertSame(['import'], Suppression::query()->pluck('source')->unique()->values()->all());
    }

    public function test_import_into_topics_and_dry_run(): void
    {
        $path = $this->file("maya@example.com\nnoor@example.com\n");
        Unsubscribe::unsubscribe('maya@example.com', 'newsletter');

        $this->artisan('unsubscribe:import', ['file' => $path, '--topic' => ['newsletter'], '--dry-run' => true])
            ->expectsOutputToContain('Would unsubscribe 1 from newsletter. 1 already were')
            ->assertSuccessful();
        $this->assertSame(1, Suppression::query()->count());

        $this->artisan('unsubscribe:import', ['file' => $path, '--topic' => ['newsletter', 'product']])
            ->expectsOutputToContain('Unsubscribed 3 from newsletter, product. 1 already were')
            ->assertSuccessful();
    }

    public function test_import_refuses_required_and_unknown_topics(): void
    {
        $path = $this->file("maya@example.com\n");

        $this->artisan('unsubscribe:import', ['file' => $path, '--topic' => ['account']])->assertFailed();
        $this->artisan('unsubscribe:import', ['file' => $path, '--topic' => ['promos']])->assertFailed();
        $this->artisan('unsubscribe:import', ['file' => '/nope/missing.csv'])->assertFailed();

        $this->assertSame(0, Suppression::query()->count());
    }

    public function test_list(): void
    {
        $user = $this->user();
        Unsubscribe::unsubscribe($user, 'product', 'one-click');
        Unsubscribe::unsubscribe('noor@example.com');

        $this->artisan('unsubscribe:list')
            ->expectsOutputToContain('one-click')
            ->expectsOutputToContain('* (all)')
            ->expectsOutputToContain('2 of 2.')
            ->assertSuccessful();

        $this->artisan('unsubscribe:list', ['--email' => 'NOOR@example.com'])
            ->expectsOutputToContain('1 of 1.')
            ->assertSuccessful();

        $this->artisan('unsubscribe:list', ['--topic' => 'newsletter'])
            ->expectsOutputToContain('Nobody has unsubscribed from [newsletter].')
            ->assertSuccessful();
    }
}
