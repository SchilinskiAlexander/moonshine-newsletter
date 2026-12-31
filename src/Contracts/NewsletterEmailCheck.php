<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Contracts;

/**
 * Prüft die Adresse einer Newsletter-Anmeldung (z. B. Wegwerf-Postfächer).
 * Die Anwendung kann eine eigene Prüfung binden; Standard: alle Adressen erlaubt.
 */
interface NewsletterEmailCheck
{
    /**
     * Grund, die Anmeldung zu verwerfen, sonst null.
     */
    public function reason(string $email): ?string;
}
