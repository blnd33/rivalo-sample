@php
    $all = array_values(array_filter([$official, ...$shops]));
@endphp
<x-site.layout :title="__('Store')" :description="__('Sports shops on RIVALO: jerseys, equipment and accessories. Pick up or get it delivered, and pay in cash.')">
    <div class="page py-6 sm:py-10">
        <header class="mb-5">
            <h1 class="t-large-title md:text-[44px] md:leading-[1.05]">{{ __('Store') }}</h1>
            <p class="t-subhead mt-1 max-w-2xl text-text-2">{{ __('Pick a shop to see what it sells. Pick up or get it delivered, and pay in cash when you receive it.') }}</p>
        </header>

        <form method="GET" action="{{ route('store.index') }}" role="search" class="mb-8 max-w-xl">
            <label for="store-search" class="sr-only">{{ __('Search every shop') }}</label>
            <div class="relative">
                <x-site.icon name="search" class="pointer-events-none absolute start-3.5 top-1/2 size-5 -translate-y-1/2 text-text-3" />
                <input id="store-search" type="search" name="q" maxlength="{{ \App\Services\StoreService::SEARCH_MAX }}"
                    placeholder="{{ __('Search every shop') }}" enterkeyhint="search" autocomplete="off" class="field-input !ps-11">
            </div>
        </form>

        @if (count($all))
            <section aria-labelledby="shops-title">
                <h2 id="shops-title" class="t-title2 mb-3">{{ __('Shops') }} <span class="text-text-3">{{ count($all) }}</span></h2>
                <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($all as $s)
                        <li class="flex"><x-site.shop-card :s="$s" class="w-full" /></li>
                    @endforeach
                </ul>
            </section>
        @else
            <x-site.empty-state icon="bag" :title="__('The store is empty for now')" :body="__('Products appear here as soon as they are on sale.')" />
        @endif

        <a href="{{ route('sell') }}" class="card card-link mt-10 flex items-center gap-4 rounded-[20px] p-5">
            <span class="icon-tile tile-purple size-12 rounded-[12px]"><x-site.icon name="bag" class="!size-6" /></span>
            <span class="min-w-0 flex-1">
                <span class="t-headline block">{{ __('Own a sports shop?') }}</span>
                <span class="t-subhead block text-text-2">{{ __('Open your shop on RIVALO: add your products and photos, and customers order on the website or on your WhatsApp.') }}</span>
            </span>
            <x-site.icon name="chevron-right" class="size-5 shrink-0 text-text-3 flip-rtl" />
        </a>
    </div>
</x-site.layout>
