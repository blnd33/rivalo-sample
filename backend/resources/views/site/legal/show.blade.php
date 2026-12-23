@php
    use App\Support\SiteFormat;
    use Illuminate\Support\Str;
@endphp
<x-site.layout :title="$title" :description="Str::limit(trim(preg_replace('/\s+/u', ' ', $body)), 200)" type="article">
    <article class="page max-w-3xl py-6 sm:py-10">
        <header class="mb-6">
            <h1 class="t-title1">{{ $title }}</h1>
            <p class="t-footnote mt-2 text-text-3">
                {{ __('Version :version · :date', ['version' => $version, 'date' => SiteFormat::date($publishedAt)]) }}
            </p>
        </header>

        @if ($pendingLegalReview)
            <x-site.alert tone="warning" class="mb-4">
                <strong class="font-semibold">{{ __('Draft: pending legal review') }}.</strong>
                {{ __('This text has not been reviewed by a lawyer yet and may change before RIVALO launches publicly.') }}
            </x-site.alert>
        @endif
        @if ($translationPending)
            <x-site.alert tone="info" class="mb-4">{{ __('Not translated yet. Showing the English text.') }}</x-site.alert>
        @endif

        {{-- English text keeps left-to-right layout on an Arabic page. --}}
        <x-site.plain-text :text="$body" class="t-body mt-8" :dir="$translationPending ? 'ltr' : null" :lang="$translationPending ? 'en' : null" />

        <nav aria-label="{{ __('Legal') }}" class="mt-12 flex flex-wrap gap-2 border-t border-separator pt-6">
            @foreach (['terms' => __('Terms of use'), 'privacy' => __('Privacy policy'), 'community-guidelines' => __('Community guidelines')] as $s => $label)
                <a href="{{ route('legal.show', $s) }}" class="chip" @if ($s === $slug) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </article>
</x-site.layout>
