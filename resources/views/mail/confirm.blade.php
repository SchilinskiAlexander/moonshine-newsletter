<x-mail::message>
# {{ __('moonshine-newsletter::newsletter.confirm_mail.heading') }}

@php($firstName = $subscriber->firstName())
{{ $firstName !== null ? __('moonshine-newsletter::newsletter.campaign_mail.greeting_name', ['name' => $firstName]) : __('moonshine-newsletter::newsletter.campaign_mail.greeting') }}

{{ __('moonshine-newsletter::newsletter.confirm_mail.text', ['site' => config('app.name')]) }}

<x-mail::button :url="$url">
{{ __('moonshine-newsletter::newsletter.confirm_mail.button') }}
</x-mail::button>

{{ __('moonshine-newsletter::newsletter.confirm_mail.valid', ['days' => $days]) }}

{{ __('moonshine-newsletter::newsletter.confirm_mail.ignore') }}

@include('moonshine-newsletter::mail.partials.closing')
</x-mail::message>
