<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineNewsletter\Enums;

enum SubscriberStatus: string
{
    case Pending = 'pending';
    case Subscribed = 'subscribed';
    case Unsubscribed = 'unsubscribed';

    public function toString(): string
    {
        return (string) __('moonshine-newsletter::newsletter.subscriber_status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Subscribed => 'success',
            self::Unsubscribed => 'gray',
        };
    }
}
