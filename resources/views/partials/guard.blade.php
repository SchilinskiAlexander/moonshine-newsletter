{{--
    Spamschutz der Anmeldung (siehe Support\SpamGuard): Honeypot, Zeitstempel, JavaScript-Nachweis.
    In eigene Anmeldeformulare direkt nach @csrf einbinden: @include('moonshine-newsletter::partials.guard')
--}}
@php($guardTimestamp = \SchilinskiAlexander\MoonShineNewsletter\Support\SpamGuard::timestamp())
@php($guardId = 'newsletter-guard-'.uniqid())
<div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden">
    <label for="{{ $guardId }}">{{ __('moonshine-newsletter::newsletter.fields.honeypot') }}</label>
    <input type="text" id="{{ $guardId }}" name="{{ \SchilinskiAlexander\MoonShineNewsletter\Support\SpamGuard::HONEYPOT_FIELD }}" value="" tabindex="-1" autocomplete="off">
</div>
<input type="hidden" name="{{ \SchilinskiAlexander\MoonShineNewsletter\Support\SpamGuard::TIMESTAMP_FIELD }}" value="{{ $guardTimestamp }}">
<input type="hidden" name="{{ \SchilinskiAlexander\MoonShineNewsletter\Support\SpamGuard::JS_FIELD }}" value="" data-human="{{ \SchilinskiAlexander\MoonShineNewsletter\Support\SpamGuard::jsToken($guardTimestamp) }}">
<script>
    // Erst bei echter Bedienung setzen: Bots ohne Browser schicken das Feld leer.
    (() => {
        const field = document.currentScript.previousElementSibling;
        const set = () => { field.value = field.dataset.human; };
        ['pointerdown', 'keydown', 'focusin', 'touchstart'].forEach((type) => field.form?.addEventListener(type, set, { once: true }));
        field.form?.addEventListener('submit', set);
    })();
</script>
<noscript><p class="text-sm">{{ __('moonshine-newsletter::newsletter.no_js') }}</p></noscript>
