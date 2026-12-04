# Contributing to Laravel Unsubscribe

Thanks for helping! Bug reports, docs fixes and features are all welcome.

## Before you start

- **Bugs:** [open an issue](https://github.com/Ruvelo/laravel-unsubscribe/issues/new/choose) with the steps to reproduce, or go straight to a pull request with a failing test.
- **Features:** open an issue first if it's more than a small change, so we can agree on the shape before you spend time on it.
- **Security issues:** don't open an issue. See [SECURITY.md](https://github.com/Ruvelo/.github/blob/main/SECURITY.md).

## Setup

You need PHP 8.3+ and Composer. No database server: tests run on in-memory SQLite.

```bash
git clone https://github.com/<you>/laravel-unsubscribe && cd laravel-unsubscribe
composer install
composer check
```

`composer check` runs exactly what CI runs:

| Command | What it does |
|---|---|
| `composer test` | PHPUnit, through Orchestra Testbench |
| `composer lint` | Code style check (Laravel Pint) |
| `composer format` | Fix code style |
| `composer analyse` | Static analysis (PHPStan level 8 with Larastan) |

## Making a change

1. Branch from `main`.
2. Write a test that fails without your change. Feature tests live in `tests/Feature`, unit tests in `tests/Unit`.
3. Keep the public API stable: `Ruvelo\Unsubscribe\Unsubscribe`, `Recipient`, `Topic`, the `Unsubscribable` trait and interface, the helpers, the footer component, the model, events, exceptions, commands, config keys, routes and the token format in links already sent. If you must change one, say so in the PR.
4. Run `composer format` and `composer check`.
5. Add a line under **Unreleased** in [CHANGELOG.md](CHANGELOG.md).
6. Open the pull request. Screenshots help for anything visual.

## Where things live

```
src/Unsubscribe.php              The public PHP API, and the one write path for unsubscribes
src/Recipient.php                Who: a model and/or an address hash, and the token in links
src/Unsubscribable.php           The trait; src/Contracts/ has the interface
src/Listeners/                   Skips mail to unsubscribed people, adds headers, fills in links
src/Http/                        The one-click endpoint and the preferences page
src/Console/                     unsubscribe:list and unsubscribe:import
resources/views/                 The pages, and components/footer.blade.php for emails
lang/                            en, fr, es, de: add a language by copying lang/en
```

## Style

- `declare(strict_types=1)` everywhere, typed properties and return types.
- No `@phpstan-ignore` or baseline entries: fix the cause.
- Comments explain *why*, not *what*.
- UI follows the [Ruvelo house style](https://github.com/Ruvelo/.github/blob/main/BRAND.md): CSS variables, no build step, works without JavaScript, light and dark. Every string on the pages and in the footer is translated: add it to all four files in `lang/`.

By contributing you agree that your work is released under the [MIT license](LICENSE) and that you'll follow the [code of conduct](https://github.com/Ruvelo/.github/blob/main/CODE_OF_CONDUCT.md).
