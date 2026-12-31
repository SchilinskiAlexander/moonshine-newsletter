@extends($layout)

@section('title', __('moonshine-newsletter::newsletter.unsubscribe_title'))

@section('content')
    <div class="max-w-xl">
        <h1 class="mb-4 text-2xl font-bold">{{ __('moonshine-newsletter::newsletter.unsubscribe_title') }}</h1>
        <p class="mb-4">{{ __('moonshine-newsletter::newsletter.unsubscribe_text', ['email' => $subscriber->email]) }}</p>
        <form method="post" action="{{ route('newsletter.unsubscribe.store', ['token' => $subscriber->token]) }}">
            @csrf
            <button type="submit" class="rounded bg-gray-900 px-5 py-2 font-medium text-white">{{ __('moonshine-newsletter::newsletter.unsubscribe_button') }}</button>
        </form>
    </div>
@endsection
