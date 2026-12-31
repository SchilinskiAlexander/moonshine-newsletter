# moonshine-newsletter

[English](README.md) | **Deutsch** | [Русский](README.ru.md)

Newsletter für [MoonShine](https://getmoonshine.app) v5 (Laravel 13): Anmeldung mit Double-Opt-in, Listen, Kampagnen über die Queue und Abmeldung.

Mit `schilinskialexander/moonshine-shop` gibt es zusätzlich das Häkchen in der Kasse.

![moonshine-newsletter: Bildschirmfoto 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-newsletter/main/docs/images/newsletter.png)

![moonshine-newsletter: Bildschirmfoto 2](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-newsletter/main/docs/images/newsletter-campaign.png)

## Funktionen

- **Anmeldung** unter `/newsletter` (oder `@include('moonshine-newsletter::form')`), mit freiwilligem Vornamen (oben) und Einwilligungstext.
- **Persönliche Anrede:** in Betreff und Inhalt einer Kampagne wird `{anrede}` zu „Hallo Eva,“ (ohne Vornamen „Hallo,“) und `{vorname}` zum Vornamen. Der Vorname kommt aus dem Namensfeld (`Subscriber::firstName()`); Sender-/Firmennamen, Zufallszeichen und bei Altdaten der bloße Adressteil werden ausgelassen.
- **Spamschutz ohne externe Dienste** (`Support\SpamGuard`): Honeypot, Ausfüllzeit, JavaScript-Nachweis (Feld wird erst bei Bedienung im Browser gesetzt),
  Prüfung der Adresse über `Contracts\NewsletterEmailCheck` (Standard: alle erlaubt; die Anwendung bindet eine eigene Prüfung),
  5 Anfragen je Minute und 5 Anmeldungen je Tag und IP. Verworfene Anmeldungen bekommen dieselbe Antwort, es wird aber nichts
  gespeichert und keine Bestätigungsmail verschickt (keine Mails an fremde Adressen). Eigene Anmeldeformulare binden direkt
  nach `@csrf` das Partial `@include('moonshine-newsletter::partials.guard')` ein.
- **Double-Opt-in:** Bestätigungsmail; bestätigt wird per Button (POST), damit Link-Scanner in Postfächern nicht versehentlich bestätigen. Links sind 7 Tage gültig.
- **Nachweis:** Einwilligungstext, Zeitpunkt und gekürzte IP von Anmeldung und Bestätigung werden gespeichert.
- **Kasse:** freiwilliges Häkchen „Newsletter abonnieren“; nach der Bestellung startet der Double-Opt-in. Die vorhandenen Einwilligungen (z. B. aus moonshine-legal-de) bleiben erhalten.
- **Kampagnen** (Admin: Newsletter → Kampagnen): Betreff, Vorschautext, Inhalt (Markdown/HTML), Listen, optional Zeitpunkt.
  „Testmail senden“ und „Senden“ (sofort oder geplant). Versand in Paketen mit Pause über die Queue; jeder Empfänger genau einmal, Abmeldungen während des Versands werden berücksichtigt. Versendete Kampagnen sind schreibgeschützt.
- **Abmeldung** über den persönlichen Link in jeder Mail und per One-Click im Mailprogramm (`List-Unsubscribe`, RFC 8058).
- **Admin:** Abonnenten (Filter nach Status, Listen ändern, Nachweis ansehen), Listen (Standardlisten für neue Anmeldungen).
- Unbestätigte Anmeldungen werden nach 30 Tagen gelöscht (`model:prune`).

## Installation

```bash
composer require schilinskialexander/moonshine-newsletter
php artisan migrate
```

Voraussetzungen im Betrieb:

- Queue-Worker (`php artisan queue:work`, auf Plesk z. B. per Cron mit `--stop-when-empty`)
- Scheduler (`php artisan schedule:run` minütlich) für geplante Kampagnen und `model:prune`

`.env` (optional):

```
NEWSLETTER_FROM_ADDRESS=newsletter@example.com
NEWSLETTER_FROM_NAME="Demo-Shop"
```

## Konfiguration

```bash
php artisan vendor:publish --tag=moonshine-newsletter-config
php artisan vendor:publish --tag=moonshine-newsletter-lang
php artisan vendor:publish --tag=moonshine-newsletter-views
```

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `path` | `newsletter` | Adresse der Anmeldeseite |
| `layout` | `null` | Blade-Layout; `null` = Shop-Layout |
| `confirm_valid_days` | `7` | Gültigkeit der Bestätigungslinks |
| `name_field` | `true` | Freiwilliges Feld „Vorname“ im Formular |
| `spam.*` | siehe Datei | Spamschutz: Zeiten, JavaScript-Nachweis, Anmeldungen je IP und Tag |
| `checkout_opt_in` | `true` | Häkchen in der Kasse |
| `batch_size`, `batch_delay_seconds` | `50`, `120` | Paketgröße und Pause beim Versand (Limits des Mailservers beachten) |
| `from.address`, `from.name` | `NEWSLETTER_FROM_*` | Absender |
| `pending_retention_days` | `30` | Aufbewahrung unbestätigter Anmeldungen |

## Entwicklung

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Downloads als Dankeschön

Eine Anmeldung kann einen Download freischalten (z. B. ein kostenloses Theme). In der Konfiguration eintragen:

```php
'downloads' => [
    'theme-7' => ['title' => 'Theme_7 für Demo_Player', 'url' => 'https://…/Theme_7.zip'],
],
```

Das Anmeldeformular schickt zusätzlich `download=theme-7` mit (optional `anchor=<id>`, um nach dem Absenden zum Formular zurückzuspringen). Nach der Bestätigung (Double-Opt-in) erscheint der Link auf der Bestätigungsseite und kommt per E-Mail. Bereits bestätigte Abonnenten bekommen ihn sofort, ohne dass nach außen erkennbar ist, ob eine Adresse schon angemeldet war.

## Statistik

Je Kampagne (Admin → Kampagne öffnen): zugestellt, geöffnet, geklickt, Abmeldungen, Bestellungen und bezahlter Umsatz, Klicks je Link und eine Empfängerliste. In der Kampagnenliste stehen Öffnungsrate, Klickrate und Umsatz.

- **Öffnungen:** unsichtbares Bild `/newsletter/o/{token}.gif`. Ungenau, weil Bilder blockiert oder (Apple Mail) vorab geladen werden; ein Klick zählt immer auch als Öffnung.
- **Klicks:** Links der Mail laufen über `/newsletter/c/{token}` (signiert, keine fremden Ziele) und setzen das Cookie `newsletter_ref`.
- **Bestellungen:** Listener auf `OrderPlaced` (moonshine-shop) – per Cookie oder gleicher E-Mail-Adresse, bis `tracking.attribution_days` (3) Tage nach dem Klick. Umsatz nur aus bezahlten Bestellungen.
- **Löschung:** `newsletter:prune-tracking` (täglich 03:30) löscht die Daten nach `tracking.retention_months` (24) Monaten.
- Testmails werden nicht erfasst. Abschalten mit `tracking.enabled => false`.
- Die Erfolgsmessung muss in Einwilligungstext und Datenschutzerklärung genannt sein.

## Verwandte Pakete

| Paket | Zweck | Beziehung |
|---|---|---|
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.de.md) | Shop: Katalog, Warenkorb, Kasse, Bestellungen, Kundenkonto | optional |
| [moonshine-crm](https://github.com/SchilinskiAlexander/moonshine-crm/blob/main/README.de.md) | Kundenakte, Notizen, Verlauf, Segmente und Aufgaben | optionale Anbindung |
| [moonshine-reviews](https://github.com/SchilinskiAlexander/moonshine-reviews/blob/main/README.de.md) | Produktbewertungen nach abgeschlossener Bestellung | optionale Anbindung |

Alle Pakete sind für MoonShine 5: [Übersicht auf Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Unterstützen

Wenn dir dieses Paket Zeit spart, kannst du dich über [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander) bedanken. Ich spare auf einen Segelkatamaran. ⛵

## Lizenz

MIT, siehe [LICENSE](LICENSE).
