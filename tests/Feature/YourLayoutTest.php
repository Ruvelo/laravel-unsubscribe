<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Feature;

use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\ViewException;
use Ruvelo\Unsubscribe\Tests\TestCase;
use Ruvelo\Unsubscribe\Unsubscribe;

final class YourLayoutTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['view']->addLocation(__DIR__.'/../Fixtures/views');
    }

    public function test_without_a_layout_the_pages_stand_on_their_own(): void
    {
        $this->get(Unsubscribe::preferencesUrl('maya@example.com'))->assertOk()
            ->assertSee('<body class="ruvelo-unsubscribe">', false)
            ->assertSee('body.ruvelo-unsubscribe {', false)
            ->assertSee('<p class="unsub-brand">', false)
            ->assertSee('Email preferences')
            ->assertDontSee('ruvelo-unsubscribe--embedded');
    }

    public function test_inside_your_layout_between_your_header_and_footer(): void
    {
        config(['unsubscribe.layout.view' => 'site']);

        $html = $this->get(Unsubscribe::url('maya@example.com', 'newsletter'))->assertOk()
            ->assertSeeInOrder(['<title>Unsubscribe from Newsletter? · Site</title>', "The site's header", 'ruvelo-unsubscribe--embedded', 'Unsubscribe from Newsletter?', "The site's footer"], false)
            ->assertSee('var(--ruvelo-accent', false)
            ->assertDontSee('<p class="unsub-brand">', false)
            ->getContent();

        // It leaves your page alone: no colours outside its box, no colour scheme, no OS dark mode.
        $this->assertStringNotContainsString(':root', (string) $html);
        $this->assertStringNotContainsString('color-scheme', (string) $html);
        $this->assertStringNotContainsString('prefers-color-scheme', (string) $html);
    }

    public function test_styles_go_in_your_head_section_when_you_name_one(): void
    {
        config(['unsubscribe.layout.view' => 'site', 'unsubscribe.layout.head_section' => 'head']);

        $this->get(Unsubscribe::preferencesUrl('maya@example.com'))->assertOk()
            ->assertSeeInOrder(['<head>', '<style', '</head>', "The site's header", 'ruvelo-unsubscribe--embedded', 'Email preferences'], false);
    }

    public function test_the_shared_ruvelo_settings_work_and_unsubscribe_ones_win(): void
    {
        $this->assertSame('content', config('unsubscribe.layout.section'));

        putenv('RUVELO_LAYOUT=site');
        putenv('UNSUBSCRIBE_SECTION=main');
        try {
            $config = require __DIR__.'/../../config/unsubscribe.php';
        } finally {
            putenv('RUVELO_LAYOUT');
            putenv('UNSUBSCRIBE_SECTION');
        }

        $this->assertSame(['view' => 'site', 'section' => 'main', 'head_section' => null], $config['layout']);
    }

    public function test_a_broken_layout_still_lets_people_unsubscribe(): void
    {
        Exceptions::fake();
        config(['unsubscribe.layout.view' => 'broken']);
        $url = Unsubscribe::url('maya@example.com', 'newsletter');

        $this->get($url)->assertOk()->assertSee('<body class="ruvelo-unsubscribe">', false)->assertSee('Unsubscribe from Newsletter?');
        Exceptions::assertReported(ViewException::class);

        // The POST has already unsubscribed when the page fails: it is shown on its own, not run again.
        config(['unsubscribe.layout.view' => 'broken']);
        $this->post($url)->assertOk()->assertSee('<body class="ruvelo-unsubscribe">', false);
        $this->assertTrue(Unsubscribe::isUnsubscribed('maya@example.com', 'newsletter'));

        config(['unsubscribe.layout.view' => 'no-such-layout']);
        $this->get(Unsubscribe::preferencesUrl('maya@example.com'))->assertOk()->assertSee('Email preferences');
    }

    public function test_the_style_tag_carries_the_csp_nonce(): void
    {
        Vite::useCspNonce('n0nce');

        $this->get(Unsubscribe::preferencesUrl('maya@example.com'))->assertOk()->assertSee('nonce="n0nce"', false);

        config(['unsubscribe.layout.view' => 'site']);
        $this->get(Unsubscribe::preferencesUrl('maya@example.com'))->assertOk()->assertSee('nonce="n0nce"', false);
    }
}
