@verbatim
## Laravel Unsubscribe (ruvelo/laravel-unsubscribe)

One-click unsubscribe (RFC 8058) and an email preferences page, as Gmail and Yahoo require of bulk senders. Emails with a topic get `List-Unsubscribe` (a signed https link) and `List-Unsubscribe-Post: List-Unsubscribe=One-Click`, and are not sent to anyone who unsubscribed from that topic. Works for users and for plain email addresses (newsletter subscribers without accounts).

### Setup

- `php artisan migrate` adds one table, `unsubscribe_suppressions` (prefix: `unsubscribe.table_prefix`). Addresses are stored as SHA-256 hashes, never plain.
- Topics live in `unsubscribe.topics` (config/unsubscribe.php). `required` topics (receipts, password resets) can't be turned off and get no headers. `newsletter` is the default topic.

<code-snippet name="Topics in config/unsubscribe.php" lang="php">
'topics' => [
    'newsletter' => ['label' => 'Newsletter', 'description' => 'News, tips and announcements, now and then.'],
    'product' => ['label' => 'Product updates'],
    'account' => ['label' => 'Account emails', 'required' => true],
],
</code-snippet>

### Making an email unsubscribable

Add the `Unsubscribable` trait to a Mailable or a Notification. `$unsubscribeTopic` is optional (default: `unsubscribe.default_topic`):

<code-snippet name="A Mailable people can unsubscribe from" lang="php">
use Ruvelo\Unsubscribe\Unsubscribable;

class MonthlyNewsletter extends Mailable
{
    use Unsubscribable;

    protected string $unsubscribeTopic = 'newsletter';
}
</code-snippet>

- Notifications can implement `Ruvelo\Unsubscribe\Contracts\Unsubscribable` (`unsubscribeTopic(): string`) instead. Mailables need the trait.
- Only the `mail` channel is skipped for unsubscribed people (`unsubscribe.channels`); the database notification still arrives.
- For classes you can't edit (other packages), map them in `unsubscribe.classes`: `[DigestMail::class => 'digests']`.

### Links in the email body

Gmail and Yahoo also want a visible unsubscribe link. In the email template, use the footer component or the helpers without a recipient: the link is made for whoever the email is sent to, as it is sent.

<code-snippet name="Footer and helpers in an email template" lang="blade">
<x-unsubscribe::footer topic="newsletter" />

<a href="{{ unsubscribe_url('newsletter') }}">Unsubscribe</a>
<a href="{{ unsubscribe_preferences_url() }}">Email preferences</a>
</code-snippet>

Outside an email (a settings page, an API), pass the recipient: `unsubscribe_url('newsletter', $user)`, `Unsubscribe::preferencesUrl($user)`.

### PHP API

<code-snippet name="Ruvelo\Unsubscribe\Unsubscribe" lang="php">
use Ruvelo\Unsubscribe\Unsubscribe;

Unsubscribe::isUnsubscribed($user, 'newsletter');        // or an email address
Unsubscribe::unsubscribe('maya@example.com', 'newsletter');
Unsubscribe::unsubscribe($user);                          // from all (Unsubscribe::ALL)
Unsubscribe::resubscribe($user, 'newsletter');
Unsubscribe::preferences($user);                          // ['newsletter' => true, ...]
Unsubscribe::update($user, ['product' => false]);
Unsubscribe::url($user, 'newsletter');                    // signed one-click URL
Unsubscribe::headers($user, 'newsletter');
</code-snippet>

Events in `Ruvelo\Unsubscribe\Events`: `Unsubscribed` and `Resubscribed` (`recipient`, `topic`, `source`), fired only on change. Commands: `php artisan unsubscribe:list`, `php artisan unsubscribe:import file.csv --topic=newsletter`.

### Tests

`Mail::fake()` and `Notification::fake()` skip the mailer, so the headers and the skipping don't run under them. Use the `array` mailer and inspect what was sent, or assert on `Unsubscribe::isUnsubscribed()`. Factory: `Suppression::factory()->of($user)->topic('newsletter')->create()` (`Ruvelo\Unsubscribe\Models\Suppression`).

### Don't

- Don't add `web`, `auth` or CSRF middleware to `unsubscribe.middleware`: RFC 8058's one-click POST comes without cookies or tokens; the signed URL is the key.
- Don't redirect after the one-click POST, and don't unsubscribe on GET (link scanners fetch URLs). The package already handles both.
- Don't put the unsubscribe headers or links on transactional email: give it a `required` topic.
- Don't store or compare plain addresses for suppressions: use `Unsubscribe::isUnsubscribed()` or `Ruvelo\Unsubscribe\Recipient`.
- Keep a topic in config while sent emails may still link to it; an unknown topic's link is a 404.
@endverbatim
