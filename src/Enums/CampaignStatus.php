<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Enums;

enum CampaignStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Sending = 'sending';
    case Sent = 'sent';

    public function toString(): string
    {
        return (string) __('moonshine-newsletter::newsletter.campaign_status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Scheduled => 'info',
            self::Sending => 'warning',
            self::Sent => 'success',
        };
    }

    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Scheduled;
    }
}
