{{-- Anmeldeformular, auch einzeln einbindbar (z. B. Footer): @include('moonshine-newsletter::form') --}}
@php
    $t = static fn (string $key, array $replace = []): string => (string) __("moonshine-newsletter::newsletter.{$key}", $replace);
    $privacyUrl = Route::has('legal.privacy') ? route('legal.privacy') : null;
    $formId = 'newsletter-'.uniqid();
@endphp

@if (session('newsletter_status'))
    <p class="mb-3 rounded border border-green-300 bg-green-50 p-3 text-sm text-green-900" role="status">{{ session('newsletter_status') }}</p>
@endif

<form method="post" action="{{ route('newsletter.store') }}" class="space-y-3" novalidate>
    @csrf
    @include('moonshine-newsletter::partials.guard')

    {{-- Vorname für die persönliche Anrede im Newsletter ({anrede}, {vorname}). --}}
    @if (config('moonshine-newsletter.name_field', true))
        <div>
            <label for="{{ $formId }}-name" class="font-medium">{{ $t('fields.name') }} <span class="font-normal">({{ $t('fields.optional') }})</span></label>
            <input type="text" id="{{ $formId }}-name" name="name" value="{{ old('name', strtok((string) auth()->user()?->name, ' ') ?: '') }}" autocomplete="given-name" maxlength="100"
                   class="mt-1 block w-full rounded border border-gray-300 px-3 py-2">
        </div>
    @endif

    <div>
        <label for="{{ $formId }}-email" class="font-medium">{{ $t('fields.email') }} *</label>
        <input type="email" id="{{ $formId }}-email" name="email" value="{{ old('email', auth()->user()?->email) }}" required autocomplete="email"
               class="mt-1 block w-full rounded border border-gray-300 px-3 py-2" @error('email') aria-invalid="true" @enderror>
        @error('email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
    </div>

    <label class="flex items-start gap-2 text-sm">
        <input type="checkbox" name="privacy" value="1" class="mt-1" required @checked(old('privacy'))>
        <span>
            {{ $t('consent', ['site' => config('app.name')]) }}
            @if ($privacyUrl)
                <a href="{{ $privacyUrl }}" target="_blank" rel="noopener">{{ $t('privacy_link') }}</a>
            @endif
        </span>
    </label>
    @error('privacy')<p class="text-sm text-red-700">{{ $message }}</p>@enderror

    <button type="submit" class="rounded bg-gray-900 px-5 py-2 font-medium text-white">{{ $t('submit') }}</button>
</form>
