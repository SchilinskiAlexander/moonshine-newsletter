@extends($layout)

@section('title', __('moonshine-newsletter::newsletter.title'))

@section('content')
    <div class="max-w-xl">
        <h1 class="mb-4 text-2xl font-bold">{{ __('moonshine-newsletter::newsletter.title') }}</h1>
        <p role="status" class="{{ $success ? 'text-green-900' : 'text-red-800' }}">{{ $message }}</p>
        @if (! empty($download))
            <div class="mt-6">
                <p>{{ __('moonshine-newsletter::newsletter.download_ready', ['title' => $download['title']]) }}</p>
                <p class="mt-3">
                    <a href="{{ $download['url'] }}" class="btn btn-primary" rel="nofollow">{{ __('moonshine-newsletter::newsletter.download_mail.button') }}</a>
                </p>
                <p class="mt-3 text-sm">{{ __('moonshine-newsletter::newsletter.download_also_mail') }}</p>
            </div>
        @endif

        @unless ($success)
            <p class="mt-4"><a href="{{ route('newsletter.show') }}">{{ __('moonshine-newsletter::newsletter.subscribe_again') }}</a></p>
        @endunless
    </div>
@endsection
