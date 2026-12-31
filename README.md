# moonshine-newsletter

**English** | [Deutsch](README.de.md) | [Русский](README.ru.md)

Newsletter for [MoonShine](https://getmoonshine.app) v5 (Laravel 13): sign-up with double opt-in, lists, queued campaigns and unsubscribing.

With `schilinskialexander/moonshine-shop` there is also a checkbox in the checkout.

![moonshine-newsletter: Screenshot 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-newsletter/main/docs/images/newsletter.png)

![moonshine-newsletter: Screenshot 2](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-newsletter/main/docs/images/newsletter-campaign.png)

## Features

- **Sign-up** at `/newsletter` (or `@include('moonshine-newsletter::form')`), with an optional first name (at the top) and consent text.
- **Personal greeting:** in the subject and content of a campaign, `{anrede}` becomes “Hallo Eva,” (without a first name “Hallo,”) and `{vorname}` becomes the first name. The first name comes from the name field (`Subscriber::firstName()`); sender or company names, random characters and, for legacy data, the bare part of the email address are left out.
- **Spam protection without external services** (`Support\SpamGuard`): honeypot, fill-in time, JavaScript proof (the field is only set once the form is used in the browser),
  address check via `Contracts\NewsletterEmailCheck` (default: all allowed; the application binds its own check),
  5 requests per minute and 5 sign-ups per day and IP. Rejected sign-ups get the same response, but nothing
  is stored and no confirmation email is sent (no emails to third-party addresses). Custom sign-up forms include the partial
  `@include('moonshine-newsletter::partials.guard')` directly after `@csrf`.
- **Double opt-in:** confirmation email; confirmation is done with a button (POST), so that link scanners in mailboxes do not confirm by accident. Links are valid for 7 days.
- **Proof of consent:** consent text, time and truncated IP of sign-up and confirmation are stored.
- **Checkout:** optional “subscribe to newsletter” checkbox; the double opt-in starts after the order. Existing consents (e.g. from moonshine-legal-de) are kept.
- **Campaigns** (admin: Newsletter → Campaigns): subject, preview text, content (Markdown/HTML), lists, optional send time.
  “Send test” and “Send” (immediately or scheduled). Sending in batches with a pause via the queue; every recipient exactly once, unsubscribes during sending are taken into account. Sent campaigns are read-only.
- **Unsubscribing** via the personal link in every email and with one click in the mail client (`List-Unsubscribe`, RFC 8058).
- **Admin:** subscribers (filter by status, change lists, view proof of consent), lists (default lists for new sign-ups).
- Unconfirmed sign-ups are deleted after 30 days (`model:prune`).

## Installation

```bash
composer require schilinskialexander/moonshine-newsletter
php artisan migrate
```

Requirements in production:

- Queue worker (`php artisan queue:work`, on Plesk e.g. via cron with `--stop-when-empty`)
- Scheduler (`php artisan schedule:run` every minute) for scheduled campaigns and `model:prune`

`.env` (optional):

```
NEWSLETTER_FROM_ADDRESS=newsletter@example.com
NEWSLETTER_FROM_NAME="Demo-Shop"
```

## Configuration

```bash
php artisan vendor:publish --tag=moonshine-newsletter-config
php artisan vendor:publish --tag=moonshine-newsletter-lang
php artisan vendor:publish --tag=moonshine-newsletter-views
```

| Key | Default | Meaning |
|---|---|---|
| `path` | `newsletter` | Address of the sign-up page |
| `layout` | `null` | Blade layout; `null` = shop layout |
| `confirm_valid_days` | `7` | Validity of the confirmation links |
| `name_field` | `true` | Optional “first name” field in the form |
| `spam.*` | see file | Spam protection: times, JavaScript proof, sign-ups per IP and day |
| `checkout_opt_in` | `true` | Checkbox in the checkout |
| `batch_size`, `batch_delay_seconds` | `50`, `120` | Batch size and pause when sending (observe the mail server's limits) |
| `from.address`, `from.name` | `NEWSLETTER_FROM_*` | Sender |
| `pending_retention_days` | `30` | Retention of unconfirmed sign-ups |

## Development

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Downloads as a thank-you

A sign-up can unlock a download (e.g. a free theme). Add it to the configuration:

```php
'downloads' => [
    'theme-7' => ['title' => 'Theme_7 for Demo_Player', 'url' => 'https://…/Theme_7.zip'],
],
```

The sign-up form additionally sends `download=theme-7` (optionally `anchor=<id>` to jump back to the form after submitting). After confirmation (double opt-in) the link appears on the confirmation page and is sent by email. Subscribers who are already confirmed get it immediately, without it being visible from outside whether an address was already subscribed.

## Statistics

Per campaign (Admin → open campaign): delivered, opened, clicked, unsubscribes, orders and paid revenue, clicks per link and a recipient list. The campaign list shows open rate, click rate and revenue.

- **Opens:** invisible image `/newsletter/o/{token}.gif`. Inaccurate, because images are blocked or (Apple Mail) preloaded; a click always counts as an open too.
- **Clicks:** links in the email go through `/newsletter/c/{token}` (signed, no foreign targets) and set the cookie `newsletter_ref`.
- **Orders:** listener on `OrderPlaced` (moonshine-shop) – by cookie or the same email address, up to `tracking.attribution_days` (3) days after the click. Revenue only from paid orders.
- **Deletion:** `newsletter:prune-tracking` (daily at 03:30) deletes the data after `tracking.retention_months` (24) months.
- Test emails are not tracked. Turn off with `tracking.enabled => false`.
- The performance tracking must be mentioned in the consent text and the privacy policy.

## Related packages

| Package | Purpose | Relation |
|---|---|---|
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop) | Shop for MoonShine: catalogue, cart, checkout, orders, promotions and customer accounts | optional |
| [moonshine-crm](https://github.com/SchilinskiAlexander/moonshine-crm) | Customer relationships: customer record, notes, timeline, tags, segments and tasks | optional integration |
| [moonshine-reviews](https://github.com/SchilinskiAlexander/moonshine-reviews) | Product reviews after completed orders with notices and reminders | optional integration |

All packages target MoonShine 5: [overview on Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Support

If this package saves you time, you can say thank you via [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). I am saving up for a sailing catamaran. ⛵

## License

MIT, see [LICENSE](LICENSE).
