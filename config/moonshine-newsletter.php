<?php

declare(strict_types=1);

return [
    /*
    | Adresse der Anmeldeseite; Bestätigen und Abmelden liegen darunter.
    */
    'path' => 'newsletter',

    /*
    | Blade-Layout mit den Sektionen `title` und `content`.
    | null = Layout des Shops (moonshine-shop.layout), sonst schlichtes Plugin-Layout.
    */
    'layout' => null,

    /*
    | Bestätigungslinks (Double-Opt-in) sind so viele Tage gültig.
    */
    'confirm_valid_days' => 7,

    /*
    | Freiwilliges Feld „Name“ im Anmeldeformular.
    */
    'name_field' => true,

    /*
    | Spamschutz der Anmeldung (ohne externe Dienste, siehe Support\SpamGuard):
    | Honeypot, Mindestzeit/Höchstalter des Formulars, JavaScript-Nachweis, Prüfung der Adresse
    | über Contracts\NewsletterEmailCheck und Anmeldungen je IP und Tag. Verworfene Anmeldungen
    | bekommen dieselbe Antwort, es wird aber nichts gespeichert und keine Mail verschickt.
    */
    'spam' => [
        'enabled' => true,
        'min_seconds' => 2,
        'max_age_hours' => 24,
        'require_js' => true,
        'per_ip_per_day' => 5,
    ],

    /*
    | Häkchen „Newsletter abonnieren“ in der Kasse (moonshine-shop).
    */
    'checkout_opt_in' => true,

    /*
    | Versand: Mails je Paket und Pause zwischen den Paketen (Sekunden).
    | Bei Plesk auf die Limits des Mailservers achten (z. B. 100 Mails pro 5 Minuten).
    */
    'batch_size' => 50,
    'batch_delay_seconds' => 120,

    /*
    | Statistik je Empfänger: Öffnungen (unsichtbares Bild), Klicks (Weiterleitung über
    | /newsletter/c/…) und Bestellungen, die bis zu `attribution_days` Tage nach einem Klick
    | eingehen. Testmails werden nicht erfasst.
    */
    'tracking' => [
        'enabled' => true,
        'attribution_days' => 3,
        // Statistikdaten werden nach so vielen Monaten gelöscht (newsletter:prune-tracking, täglich).
        'retention_months' => 24,
    ],

    /*
    | Absender der Newsletter. null = mail.from.
    */
    'from' => [
        'address' => env('NEWSLETTER_FROM_ADDRESS'),
        'name' => env('NEWSLETTER_FROM_NAME'),
    ],

    /*
    | Unbestätigte Anmeldungen nach so vielen Tagen löschen (php artisan model:prune).
    */
    'pending_retention_days' => 30,

    /*
    | Downloads als Dankeschön für die Anmeldung (z. B. ein kostenloses Theme).
    | Schlüssel => ['title' => '…', 'url' => '…']. Ein Anmeldeformular mit dem
    | Feld `download=<schlüssel>` verschickt den Link nach der Bestätigung per
    | E-Mail und zeigt ihn auf der Bestätigungsseite; bereits bestätigte
    | Abonnenten bekommen ihn sofort.
    */
    'downloads' => [],
];
