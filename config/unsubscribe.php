<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Topics
    |--------------------------------------------------------------------------
    |
    | The kinds of email people can unsubscribe from, keyed by a short slug
    | (lowercase letters, digits, dots, dashes and underscores). Each has a
    | `label`, an optional `description`, and can be `required`: a required
    | topic (receipts, password resets, security alerts) is listed on the
    | preferences page as always on, can't be turned off, and its emails get
    | no List-Unsubscribe headers. Labels and descriptions go through
    | Laravel's translator, so they can be translation keys.
    |
    | You can also register topics with Unsubscribe::topics([...]) in a
    | service provider.
    |
    */

    'topics' => [
        'newsletter' => [
            'label' => 'Newsletter',
            'description' => 'News, tips and announcements, now and then.',
        ],
    ],

    // The topic of a Mailable or Notification that uses the Unsubscribable
    // trait without saying which one.
    'default_topic' => 'newsletter',

    // Mailables and Notifications you can't add the trait to (from other
    // packages, say), by class: [SomePackage\DigestMail::class => 'digests'].
    'classes' => [],

    /*
    |--------------------------------------------------------------------------
    | Routing
    |--------------------------------------------------------------------------
    |
    | The links live under `path`: /unsubscribe/{recipient} is the
    | preferences page, /unsubscribe/{recipient}/{topic} the one-click
    | endpoint. Every link is signed, so no login, session or CSRF token is
    | needed (RFC 8058 forbids cookies on the one-click POST). `middleware`
    | is added to them; keep it free of `web` and `auth`.
    |
    */

    'routes' => true,

    'path' => env('UNSUBSCRIBE_PATH', 'unsubscribe'),

    'domain' => null,

    'middleware' => [],

    /*
    |--------------------------------------------------------------------------
    | Headers
    |--------------------------------------------------------------------------
    |
    | Every email with a topic that isn't required gets
    |   List-Unsubscribe: <https://…signed one-click URL…>[, <mailto:…>]
    |   List-Unsubscribe-Post: List-Unsubscribe=One-Click
    | Set `mailto` to an address you read (or process) to add a mailto: link
    | as a fallback for mail clients without one-click support. Handling
    | those emails is up to you: Unsubscribe::unsubscribe($from, $topic).
    |
    */

    'mailto' => env('UNSUBSCRIBE_MAILTO'),

    // Gmail and Yahoo only offer one-click unsubscribe for an https link.
    // Links are https even when APP_URL or the request says http (behind
    // a proxy, say); the signature doesn't cover the scheme, so they stay
    // valid. Off by default only for APP_ENV=local, where there's no TLS.
    'force_https' => (bool) env('UNSUBSCRIBE_FORCE_HTTPS', env('APP_ENV', 'production') !== 'local'),

    /*
    |--------------------------------------------------------------------------
    | Channels
    |--------------------------------------------------------------------------
    |
    | Notification channels an unsubscribe applies to. Unsubscribing from
    | the newsletter stops its emails, not the in-app notification.
    |
    */

    'channels' => ['mail'],

    /*
    |--------------------------------------------------------------------------
    | A global "all marketing" switch
    |--------------------------------------------------------------------------
    |
    | If your users table already has a column like `marketing_emails`,
    | name it here. When it is false for a notifiable model, every topic
    | that isn't required counts as unsubscribed. The package only reads it.
    |
    */

    'global_switch' => null,

    /*
    |--------------------------------------------------------------------------
    | Storage
    |--------------------------------------------------------------------------
    |
    | One table, {prefix}suppressions: one row per unsubscribe, keyed by the
    | notifiable model and/or a SHA-256 hash of the lowercased email address.
    | Plain addresses are never stored. Set `run_migrations` to false if you
    | publish the migration and run it yourself.
    |
    */

    'table_prefix' => 'unsubscribe_',

    'run_migrations' => true,

];
