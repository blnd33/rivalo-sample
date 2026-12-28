@props(['interval' => 20])
{{--
    "Live" marker for pages that refresh themselves during an event (resources/js/app.js, "Live").
    Hidden until JavaScript runs; without it the page is the same, just reload to update.
    The script refreshes every [data-live-region] on the page and stops once the page no longer
    renders this marker (the event or match is over).
--}}
<p {{ $attributes->merge(['class' => 't-footnote inline-flex items-center gap-2 text-text-2']) }} data-live data-live-interval="{{ $interval }}"
    data-live-template="{{ __('Updated :time') }}" hidden>
    <span class="relative inline-flex size-2.5" aria-hidden="true">
        <span class="absolute inset-0 animate-ping rounded-full bg-[#FF453A] opacity-60 motion-reduce:hidden"></span>
        <span class="relative inline-flex size-2.5 rounded-full bg-[#FF453A]"></span>
    </span>
    <span class="font-semibold text-[var(--pill-error)]">{{ __('Live') }}</span>
    <span>·</span>
    <span data-live-time>{{ __('Updates by itself') }}</span>
</p>
