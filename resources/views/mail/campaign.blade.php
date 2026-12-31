<x-mail::message>
@if ($campaign->preheader)
<span style="display:none;max-height:0;overflow:hidden">{{ $campaign->preheader }}</span>
@endif

{!! $contentHtml !!}

@include('moonshine-newsletter::mail.partials.closing')

<x-slot:subcopy>
@if ($unsubscribeUrl)
{{ __('moonshine-newsletter::newsletter.campaign_mail.reason', ['site' => config('app.name')]) }}
[{{ __('moonshine-newsletter::newsletter.campaign_mail.unsubscribe') }}]({{ $unsubscribeUrl }})
@endif
@if (Route::has('legal.imprint'))
· [{{ __('moonshine-newsletter::newsletter.campaign_mail.imprint') }}]({{ route('legal.imprint') }})
@endif
</x-slot:subcopy>
</x-mail::message>
