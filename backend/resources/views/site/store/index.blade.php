@php
    use App\Enums\ProductCategory;

    $categories = [
        'jerseys' => __('Jerseys'),
        'apparel' => __('Apparel'),
        'equipment' => __('Equipment'),
        'accessories' => __('Accessories'),
    ];
    $link = fn (array $change) => route('store.index', array_filter(array_merge(['category' => $category, 'shop' => $shop?->slug, 'q' => $query ?: null], $change)));
    $title = $shop ? $shop->name : __('Store');
@endphp
<x-site.layout :title="$title" :description="__('Jerseys, equipment and accessories from RIVALO and local sports shops. Pick up or get it delivered, and pay in cash.')"
    :noindex="$page->currentPage() > 1 || $query !== ''">
    <div class="page py-6 sm:py-10">
        <header class="mb-5">
            <h1 class="t-large-title md:text-[44px] md:leading-[1.05]">{{ __('Store') }}</h1>
            <p class="t-subhead mt-1 max-w-2xl text-text-2">{{ __('From RIVALO and local sports shops. Pick up or get it delivered, and pay in cash when you receive it.') }}</p>
        </header>

        <form method="GET" action="{{ route('store.index') }}" role="search" class="mb-6 max-w-xl">
            @if ($category)<input type="hidden" name="category" value="{{ $category }}">@endif
            @if ($shop)<input type="hidden" name="shop" value="{{ $shop->slug }}">@endif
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

        @if (count($shops) && $query === '')
            <section aria-labelledby="shops-title" class="mb-8">
                <h2 id="shops-title" class="t-title2 mb-3">{{ __('Shops') }}</h2>
                <ul class="rail -mx-4 flex scroll-px-4 gap-3 overflow-x-auto px-4 sm:mx-0 sm:scroll-px-0 sm:px-0">
                    @foreach ($shops as $s)
                        <li class="w-64 shrink-0">
                            <a href="{{ route('store.shop', $s['slug']) }}" class="card card-link flex h-full items-center gap-3 rounded-[18px] p-3">
                                @if ($s['logo_url'])
                                    <img src="{{ $s['logo_url'] }}" alt="" class="size-12 shrink-0 rounded-full object-cover" loading="lazy">
                                @else
                                    <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-full bg-fill text-text-2"><x-site.icon name="bag" class="size-6" /></span>
                                @endif
                                <span class="min-w-0">
                                    <span class="t-callout block truncate font-semibold">{{ $s['name'] }}</span>
                                    <span class="t-footnote block truncate text-text-2">
                                        @if ($s['delivers_own_orders'])
                                            {{ collect([$s['handover']['pickup'] ? __('Pickup') : null, $s['handover']['delivery'] ? __('Delivery') : null, $s['handover']['whatsapp'] ? __('WhatsApp') : null])->filter()->join(' · ') }}
                                        @else
                                            {{ __('Sold through RIVALO') }}
                                        @endif
                                    </span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="rail -mx-4 mb-6 flex scroll-px-4 gap-2 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:scroll-px-0 sm:px-0" role="group" aria-label="{{ __('Filter') }}">
            <a href="{{ $link(['category' => null]) }}" class="chip shrink-0" @if (! $category) aria-current="true" @endif>{{ __('All') }}</a>
            @foreach ($categories as $value => $label)
                <a href="{{ $link(['category' => $value]) }}" class="chip shrink-0" @if ($category === $value) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
            @if ($shop)
                <span class="mx-1 hidden w-px self-stretch bg-line sm:block" aria-hidden="true"></span>
                <a href="{{ $link(['shop' => null]) }}" class="chip shrink-0" aria-pressed="true"><x-site.icon name="x" class="size-4" />{{ $shop->name }}</a>
            @endif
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
            <x-site.empty-state icon="bag" :title="$category || $shop ? __('Nothing here yet') : __('The store is empty for now')"
                :body="$category || $shop ? __('Try another category or show everything.') : __('Products appear here as soon as they are on sale.')">
                @if ($category || $shop)
                    <a href="{{ route('store.index') }}" class="btn btn-secondary btn-compact">{{ __('Show everything') }}</a>
                @endif
            </x-site.empty-state>
            @endif
        @endif

        @if (\App\Services\SellerService::marketplaceOpen())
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
