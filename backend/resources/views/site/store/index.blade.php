@php
    use App\Enums\ProductCategory;

    $categories = [
        'jerseys' => __('Jerseys'),
        'apparel' => __('Apparel'),
        'equipment' => __('Equipment'),
        'accessories' => __('Accessories'),
    ];
    $link = fn (array $change) => route('store.index', array_filter(array_merge(['category' => $category, 'q' => $query ?: null], $change)));
    $title = __('Store');
@endphp
<x-site.layout :title="$title" :description="__('Jerseys, equipment and accessories from RIVALO and local sports shops. Pick up or get it delivered, and pay in cash.')"
    :noindex="$page->currentPage() > 1 || $query !== ''">
    <div class="page py-6 sm:py-10">
        @if ($marketplace)
            <a href="{{ route('store.index') }}" class="-ms-2 mb-2 inline-flex min-h-11 items-center gap-0.5 rounded-full px-2 text-[17px] text-tint hover:opacity-80">
                <x-site.icon name="chevron-left" class="size-5 flip-rtl" stroke-width="2.2" />{{ __('All shops') }}
            </a>
        @endif
        <header class="mb-5">
            <h1 class="t-large-title md:text-[44px] md:leading-[1.05]">{{ __('Store') }}</h1>
            <p class="t-subhead mt-1 max-w-2xl text-text-2">{{ __('From RIVALO and local sports shops. Pick up or get it delivered, and pay in cash when you receive it.') }}</p>
        </header>

        <form method="GET" action="{{ route('store.index') }}" role="search" class="mb-6 max-w-xl">
            @if ($category)<input type="hidden" name="category" value="{{ $category }}">@endif
            <label for="store-search" class="sr-only">{{ __('Search the store') }}</label>
            <div class="relative">
                <x-site.icon name="search" class="pointer-events-none absolute start-3.5 top-1/2 size-5 -translate-y-1/2 text-text-3" />
                <input id="store-search" type="search" name="q" value="{{ $query }}" maxlength="{{ \App\Services\StoreService::SEARCH_MAX }}"
                    placeholder="{{ __('Jerseys, cues, padel balls') }}" enterkeyhint="search" autocomplete="off"
                    class="field-input !ps-11 {{ $query !== '' ? '!pe-11' : '' }}">
                @if ($query !== '')
                    <a href="{{ $link(['q' => null]) }}" class="absolute end-1.5 top-1/2 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-full text-text-3 hover:text-text">
                        <x-site.icon name="x" class="size-4" /><span class="sr-only">{{ __('Clear search') }}</span>
                    </a>
                @endif
            </div>
        </form>

        <div class="rail -mx-4 mb-6 flex scroll-px-4 gap-2 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:scroll-px-0 sm:px-0" role="group" aria-label="{{ __('Filter') }}">
            <a href="{{ $link(['category' => null]) }}" class="chip shrink-0" @if (! $category) aria-current="true" @endif>{{ __('All') }}</a>
            @foreach ($categories as $value => $label)
                <a href="{{ $link(['category' => $value]) }}" class="chip shrink-0" @if ($category === $value) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </div>

        @if ($query !== '' && count($products))
            <h2 class="t-title3 mb-3" aria-live="polite">{{ __('Results for “:query”', ['query' => $query]) }}</h2>
        @endif

        @if (count($products))
            <ul class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
                @foreach ($products as $p)
                    <li class="flex"><x-site.product-card :p="$p" class="w-full" /></li>
                @endforeach
            </ul>
            <x-site.pager :page="$page" />
        @else
            @if ($query !== '')
                <x-site.empty-state icon="search" :title="__('No products match “:query”', ['query' => $query])"
                    :body="__('Check the spelling, or search for something else.')">
                    <a href="{{ $link(['q' => null]) }}" class="btn btn-secondary btn-compact">{{ __('Clear search') }}</a>
                </x-site.empty-state>
            @else
            <x-site.empty-state icon="bag" :title="$category ? __('Nothing here yet') : __('The store is empty for now')"
                :body="$category ? __('Try another category or show everything.') : __('Products appear here as soon as they are on sale.')">
                @if ($category)
                    <a href="{{ route('store.index') }}" class="btn btn-secondary btn-compact">{{ __('Show everything') }}</a>
                @endif
            </x-site.empty-state>
            @endif
        @endif

        @if ($marketplace)
            <a href="{{ route('sell') }}" class="card card-link mt-10 flex items-center gap-4 rounded-[20px] p-5">
                <span class="icon-tile tile-purple size-12 rounded-[12px]"><x-site.icon name="bag" class="!size-6" /></span>
                <span class="min-w-0 flex-1">
                    <span class="t-headline block">{{ __('Own a sports shop?') }}</span>
                    <span class="t-subhead block text-text-2">{{ __('Sell on RIVALO. Customers order on the website or on your WhatsApp.') }}</span>
                </span>
                <x-site.icon name="chevron-right" class="size-5 shrink-0 text-text-3 flip-rtl" />
            </a>
        @endif
    </div>
</x-site.layout>
