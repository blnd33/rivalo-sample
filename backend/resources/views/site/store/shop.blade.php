@php
    $labels = ['jerseys' => __('Jerseys'), 'apparel' => __('Apparel'), 'equipment' => __('Equipment'), 'accessories' => __('Accessories')];
    $shown = array_intersect_key($labels, array_flip($categories));
    $base = $s['url'] ?? route('store.shop', $s['slug']);
    $link = fn (array $change) => $base.(($q = http_build_query(array_filter(array_merge(['category' => $category, 'q' => $query ?: null], $change)))) ? '?'.$q : '');
    $s['official'] ??= false;
    $filtered = $category || $query !== '';
@endphp
<x-site.layout :title="$s['name']" :description="$s['bio'] ? \Illuminate\Support\Str::limit($s['bio'], 180) : __(':shop on RIVALO: order online, pick up or get it delivered, pay in cash.', ['shop' => $s['name']])"
    :image="$s['cover_url'] ?? $s['logo_url']" :back="route('store.index')" :noindex="$filtered">
    {{-- Cover across the top, then the shop's logo, name and about text. --}}
    <x-site.shop-cover :s="$s" :mark="false" class="aspect-[2/1] max-h-[300px] w-full sm:aspect-[4/1]" />
    <div class="page pb-6 sm:pb-10">
        <x-site.shop-logo :s="$s" :size="88" class="relative -mt-11 ring-4 ring-[#060A16] sm:-mt-14" />
        <h1 class="t-title1 mt-3 flex items-center gap-2">
            <span>{{ $s['name'] }}</span>
            @if ($s['official'])<x-site.icon name="check-circle" class="size-6 shrink-0 text-tint" /><span class="sr-only">{{ __('Official') }}</span>@endif
        </h1>
        <p class="t-subhead mt-0.5 text-text-2">{{ trans_choice('{0} No products yet|{1} 1 product|[2,*] :count products', $total, ['count' => $total]) }}</p>
        @if ($s['bio'])
            <p class="t-body mt-4 max-w-2xl whitespace-pre-line text-text-2">{{ $s['bio'] }}</p>
        @endif

        <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_320px]">
            <div class="min-w-0">
                @if ($total > 6 || $query !== '')
                    <form method="GET" action="{{ $base }}" role="search" class="mb-4 max-w-md">
                        @if ($category)<input type="hidden" name="category" value="{{ $category }}">@endif
                        <label for="shop-search" class="sr-only">{{ __('Search :shop', ['shop' => $s['name']]) }}</label>
                        <div class="relative">
                            <x-site.icon name="search" class="pointer-events-none absolute start-3.5 top-1/2 size-5 -translate-y-1/2 text-text-3" />
                            <input id="shop-search" type="search" name="q" value="{{ $query }}" maxlength="{{ \App\Services\StoreService::SEARCH_MAX }}"
                                placeholder="{{ __('Search :shop', ['shop' => $s['name']]) }}" enterkeyhint="search" autocomplete="off" class="field-input !ps-11">
                        </div>
                    </form>
                @endif

                @if (count($shown) > 1)
                    <div class="rail -mx-4 mb-5 flex scroll-px-4 gap-2 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:px-0" role="group" aria-label="{{ __('Filter') }}">
                        <a href="{{ $link(['category' => null]) }}" class="chip shrink-0" @if (! $category) aria-current="page" @endif>{{ __('All') }}</a>
                        @foreach ($shown as $value => $label)
                            <a href="{{ $link(['category' => $value]) }}" class="chip shrink-0" @if ($category === $value) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </div>
                @endif

                @if (count($products))
                    <ul class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-4">
                        @foreach ($products as $p)
                            <li class="flex"><x-site.product-card :p="$p" class="w-full" /></li>
                        @endforeach
                    </ul>
                @elseif ($filtered)
                    <x-site.empty-state icon="search" :title="__('Nothing here yet')" :body="__('Try another category or show everything.')">
                        <a href="{{ $base }}" class="btn btn-secondary btn-compact">{{ __('Show everything') }}</a>
                    </x-site.empty-state>
                @else
                    <x-site.empty-state icon="bag" :title="__('No products yet')" :body="__('This shop has nothing on sale right now.')" />
                @endif
            </div>
            <aside>
                <h2 class="t-headline mb-2">{{ __('Getting your order') }}</h2>
                <x-site.handover :shop="$s['delivers_own_orders'] ? $s : null" :currency="\App\Services\StoreService::currency()" />
            </aside>
        </div>
    </div>
</x-site.layout>
