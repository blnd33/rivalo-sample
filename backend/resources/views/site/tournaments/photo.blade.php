@php
    $title = $photo['caption'] ?: __('Photo from :name', ['name' => $t['name']]);
@endphp
<x-site.layout :title="$title" :description="__('Photo :n of :count from :name.', ['n' => $index + 1, 'count' => $count, 'name' => $t['name']])"
    :image="$photo['url']" :image-alt="$title">
    <div class="page max-w-4xl py-6 sm:py-8">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('tournaments.photos', $t['slug']) }}" class="t-subhead inline-flex min-w-0 items-center gap-1 text-text-2 hover:text-text">
                <x-site.icon name="chevron-left" class="size-4 shrink-0 flip-rtl" /><span class="truncate">{{ $t['name'] }}</span>
            </a>
            <span class="t-footnote shrink-0 text-text-3 tabular-nums">{{ $index + 1 }} / {{ $count }}</span>
        </div>

        <figure class="mt-4">
            <div class="relative overflow-hidden rounded-[18px] bg-surface-sunken">
                <img src="{{ $photo['url'] }}" alt="{{ $title }}" class="max-h-[75vh] w-full object-contain">
                @if ($prev)
                    <a href="{{ route('tournaments.photo', [$t['slug'], $prev]) }}" rel="prev" aria-label="{{ __('Previous photo') }}"
                       class="glass absolute start-3 top-1/2 flex size-11 -translate-y-1/2 items-center justify-center rounded-full"><x-site.icon name="chevron-left" class="size-5 flip-rtl" /></a>
                @endif
                @if ($next)
                    <a href="{{ route('tournaments.photo', [$t['slug'], $next]) }}" rel="next" aria-label="{{ __('Next photo') }}"
                       class="glass absolute end-3 top-1/2 flex size-11 -translate-y-1/2 items-center justify-center rounded-full"><x-site.icon name="chevron-right" class="size-5 flip-rtl" /></a>
                @endif
            </div>
            @if ($photo['caption'])<figcaption class="t-subhead mt-3 text-text-2">{{ $photo['caption'] }}</figcaption>@endif
        </figure>

        <div class="mt-4 flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-compact" hidden data-share data-share-title="{{ $title }}" data-share-done="{{ __('Link copied') }}">
                <x-site.icon name="share" class="size-4" /><span data-share-label>{{ __('Share') }}</span>
            </button>
            <a href="{{ $photo['url'] }}" download class="btn btn-secondary btn-compact">{{ __('Download') }}</a>
        </div>
    </div>
</x-site.layout>
