<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Support;

use SchilinskiAlexander\MoonShineNewsletter\Contracts\NewsletterEmailCheck;

final class NullNewsletterEmailCheck implements NewsletterEmailCheck
{
    public function reason(string $email): ?string
    {
        return null;
    }
}
