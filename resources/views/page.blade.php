@extends($layout)

@section('title', __('moonshine-newsletter::newsletter.title'))

@section('content')
    <div class="max-w-xl">
        <h1 class="mb-2 text-2xl font-bold">{{ __('moonshine-newsletter::newsletter.title') }}</h1>
        <p class="mb-6 text-gray-700">{{ __('moonshine-newsletter::newsletter.intro') }}</p>
        @include('moonshine-newsletter::form')
    </div>
@endsection
