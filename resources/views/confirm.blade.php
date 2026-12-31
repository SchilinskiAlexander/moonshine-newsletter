@extends($layout)

@section('title', __('moonshine-newsletter::newsletter.confirm_title'))

@section('content')
    <div class="max-w-xl">
        <h1 class="mb-4 text-2xl font-bold">{{ __('moonshine-newsletter::newsletter.confirm_title') }}</h1>

        @if ($subscriber->isSubscribed())
            <p role="status">{{ __('moonshine-newsletter::newsletter.confirmed') }}</p>
        @else
            {{-- Bestätigung per Button (POST), damit Link-Scanner in Postfächern nicht versehentlich bestätigen. --}}
            <p class="mb-4">{{ __('moonshine-newsletter::newsletter.confirm_text', ['email' => $subscriber->email]) }}</p>
            <form method="post" action="{{ route('newsletter.confirm.store', ['token' => $subscriber->token]) }}">
                @csrf
                <button type="submit" class="rounded bg-gray-900 px-5 py-2 font-medium text-white">{{ __('moonshine-newsletter::newsletter.confirm_button') }}</button>
            </form>
        @endif
    </div>
@endsection
