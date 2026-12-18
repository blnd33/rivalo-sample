@php
    use App\Enums\ProductCategory;

    $categories = [
        'jerseys' => __('Jerseys'),
        'apparel' => __('Apparel'),
        'equipment' => __('Equipment'),
        'accessories' => __('Accessories'),
    ];
    $link = fn (array $change) => route('store.index', array_filter(array_merge(['category' => $category, 'shop' => $shop?->slug], $change)));
    $title = $shop ? $shop->name : __('Store');
@endphp
<x-site.layout :title="$title" :description="__('Jerseys, equipment and accessories from RIVALO and local sports shops. Pick up or get it delivered, and pay in cash.')"
    :noindex="$page->currentPage() > 1">
    <div class="page py-6 sm:py-10">
        <header class="mb-6">
            <h1 class="t-title1">{{ __('Store') }}</h1>
            <p class="t-subhead mt-2 text-text-2">{{ __('From RIVALO and local sports shops. Pick up or get it delivered, and pay in cash when you receive it.') }}</p>
        </header>

        @if (count($shops))
            <section aria-labelledby="shops-title" class="mb-8">
                <h2 id="shops-title" class="t-title3 mb-3">{{ __('Shops') }}</h2>
                <ul class="rail -mx-4 flex scroll-px-4 gap-3 overflow-x-auto px-4 sm:mx-0 sm:scroll-px-0 sm:px-0">
                    @foreach ($shops as $s)
                        <li class="w-60 shrink-0">
                            <a href="{{ route('store.shop', $s['slug']) }}" class="card flex h-full items-center gap-3 p-3 hover:border-line-strong">
                                @if ($s['logo_url'])
                                    <img src="{{ $s['logo_url'] }}" alt="" class="size-12 shrink-0 rounded-full object-cover" loading="lazy">
                                @else
                                    <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-full bg-surface-raised text-text-2"><x-site.icon name="bag" class="size-6" /></span>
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

        @if (count($products))
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
                @foreach ($products as $p)
                    <li class="flex"><x-site.product-card :p="$p" class="w-full" /></li>
                @endforeach
            </ul>
            <x-site.pager :page="$page" />
        @else
            <x-site.empty-state icon="bag" :title="$category || $shop ? __('Nothing here yet') : __('The store is empty for now')"
                :body="$category || $shop ? __('Try another category or show everything.') : __('Products appear here as soon as they are on sale.')">
                @if ($category || $shop)
                    <a href="{{ route('store.index') }}" class="btn btn-secondary btn-compact">{{ __('Show everything') }}</a>
                @endif
            </x-site.empty-state>
        @endif

        @if (\App\Services\SellerService::marketplaceOpen())
            <a href="{{ route('sell') }}" class="card mt-10 flex items-center gap-4 p-5 hover:border-line-strong">
                <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-full bg-surface-raised text-accent"><x-site.icon name="bag" class="size-6" /></span>
                <span class="min-w-0 flex-1">
                    <span class="t-headline block">{{ __('Own a sports shop?') }}</span>
                    <span class="t-subhead block text-text-2">{{ __('Sell on RIVALO. Customers order on the website or on your WhatsApp.') }}</span>
                </span>
                <x-site.icon name="chevron-right" class="size-5 shrink-0 text-text-3 flip-rtl" />
            </a>
        @endif
    </div>
</x-site.layout>
