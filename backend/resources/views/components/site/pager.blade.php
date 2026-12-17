@props(['page'])
{{-- Previous / next links for a paginated list. Renders nothing for a single page. --}}
@if ($page->hasPages())
    <nav aria-label="{{ __('Pages') }}" {{ $attributes->class('mt-10 flex items-center justify-between gap-4') }}>
        @if ($page->onFirstPage())
            <span class="btn btn-secondary btn-compact pointer-events-none opacity-40" aria-disabled="true"><x-site.icon name="chevron-left" class="size-4 flip-rtl" />{{ __('Previous') }}</span>
        @else
            <a href="{{ $page->previousPageUrl() }}" rel="prev" class="btn btn-secondary btn-compact"><x-site.icon name="chevron-left" class="size-4 flip-rtl" />{{ __('Previous') }}</a>
        @endif
        <span class="t-footnote text-text-2">{{ __('Page :current of :total', ['current' => $page->currentPage(), 'total' => $page->lastPage()]) }}</span>
        @if ($page->hasMorePages())
            <a href="{{ $page->nextPageUrl() }}" rel="next" class="btn btn-secondary btn-compact">{{ __('Next') }}<x-site.icon name="chevron-right" class="size-4 flip-rtl" /></a>
        @else
            <span class="btn btn-secondary btn-compact pointer-events-none opacity-40" aria-disabled="true">{{ __('Next') }}<x-site.icon name="chevron-right" class="size-4 flip-rtl" /></span>
        @endif
    </nav>
@endif
