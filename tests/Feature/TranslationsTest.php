<?php

declare(strict_types=1);

namespace Ruvelo\Unsubscribe\Tests\Feature;

use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Ruvelo\Unsubscribe\Tests\Fixtures\Newsletter;
use Ruvelo\Unsubscribe\Tests\TestCase;
use Ruvelo\Unsubscribe\Unsubscribe;

class TranslationsTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function locales(): array
    {
        return ['French' => ['fr'], 'Spanish' => ['es'], 'German' => ['de']];
    }

    #[DataProvider('locales')]
    public function test_every_language_has_every_string(string $locale): void
    {
        $english = require __DIR__.'/../../lang/en/messages.php';
        $other = require __DIR__."/../../lang/{$locale}/messages.php";

        $this->assertSame(array_keys($english), array_keys($other));
        $this->assertSame([], array_keys(array_filter($other, fn ($text) => ! is_string($text) || $text === '')));

        foreach ($english as $key => $text) {
            preg_match_all('/:[a-z]+/', $text, $placeholders);
            foreach ($placeholders[0] as $placeholder) {
                $this->assertStringContainsString($placeholder, $other[$key], "{$locale}.{$key} lost {$placeholder}");
            }
        }
    }

    public function test_the_pages_speak_the_language_of_the_email(): void
    {
        Mail::to('maya@example.com')->locale('de')->send(new Newsletter);
        $url = $this->oneClickUrl($this->sent()->sole());

        $this->get($url)->assertSee('<html lang="de">', false)->assertSee('„Newsletter“ abbestellen?', false);
        $this->post($url)->assertSee('Du hast abbestellt');
    }

    public function test_the_preferences_page_in_french_and_spanish(): void
    {
        app()->setLocale('fr');
        $this->get(Unsubscribe::preferencesUrl('maya@example.com'))
            ->assertSee('Préférences e-mail')
            ->assertSee('Toujours actif');

        app()->setLocale('es');
        $this->get(Unsubscribe::preferencesUrl('maya@example.com'))
            ->assertSee('Preferencias de correo')
            ->assertSee('Darme de baja de todo');
    }

    public function test_an_unknown_language_falls_back_to_english(): void
    {
        app()->setLocale('xx');

        $this->get(Unsubscribe::preferencesUrl('maya@example.com'))->assertSee('Email preferences');
    }

    public function test_topic_labels_go_through_the_translator(): void
    {
        app('translator')->addLines(['*.Newsletter' => 'Lettre d’information'], 'fr');
        app()->setLocale('fr');

        $this->get(Unsubscribe::preferencesUrl('maya@example.com'))->assertSee('Lettre d’information', false);
    }
}
