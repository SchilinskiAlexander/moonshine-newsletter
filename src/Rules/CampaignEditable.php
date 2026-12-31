<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use SchilinskiAlexander\MoonShineNewsletter\Models\Campaign;
use SchilinskiAlexander\MoonShineNewsletter\MoonShine\Label;

/**
 * Versendete Kampagnen bleiben unverändert (Nachweis, was verschickt wurde).
 */
final readonly class CampaignEditable implements ValidationRule
{
    public function __construct(private Campaign $campaign) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->campaign->exists && ! $this->campaign->status->isEditable()) {
            $fail(Label::get('not_editable'));
        }
    }
}
