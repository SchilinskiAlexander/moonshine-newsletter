{{-- Grußformel aller Newsletter-Mails; Absendername wie im Absender der Mail. --}}
{{ __('moonshine-newsletter::newsletter.campaign_mail.closing') }}<br>
{{ filled(config('moonshine-newsletter.from.name')) ? config('moonshine-newsletter.from.name') : config('app.name') }}
