<x-mail::message>
# {{ __('moonshine-newsletter::newsletter.download_mail.heading', ['title' => $title]) }}

@php($firstName = $subscriber->firstName())
{{ $firstName !== null ? __('moonshine-newsletter::newsletter.campaign_mail.greeting_name', ['name' => $firstName]) : __('moonshine-newsletter::newsletter.campaign_mail.greeting') }}

{{ __('moonshine-newsletter::newsletter.download_mail.text', ['title' => $title, 'site' => config('app.name')]) }}

<x-mail::button :url="$url">
{{ __('moonshine-newsletter::newsletter.download_mail.button') }}
</x-mail::button>

@include('moonshine-newsletter::mail.partials.closing')

{{ __('moonshine-newsletter::newsletter.download_mail.fallback') }}
{{ $url }}

<small>{{ __('moonshine-newsletter::newsletter.download_mail.unsubscribe') }} [{{ __('moonshine-newsletter::newsletter.download_mail.unsubscribe_link') }}]({{ $unsubscribeUrl }})</small>
</x-mail::message>
