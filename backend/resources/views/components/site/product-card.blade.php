@props(['p'])
@php
    use App\Support\Money;

    $image = $p['images'][0] ?? null;
    $price = Money::format($p['price_minor'], $p['currency']);
@endphp
{{-- A product in a grid: photo, name, who sells it, price. The whole card is one link. --}}
<a href="{{ route('store.product', $p['slug']) }}" {{ $attributes->class('card card-link group flex flex-col overflow-hidden rounded-[18px] border-0') }}>
    <div class="relative aspect-square overflow-hidden bg-[radial-gradient(90%_90%_at_50%_30%,#1D2842,#0D1424)]">
        @if ($image)
            <img src="{{ $image['url'] }}" alt="{{ $image['alt'] ?? '' }}" loading="lazy" decoding="async" class="size-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
        @else
            <x-site.product-art :category="$p['category'] ?? null" :seed="$p['slug']" class="transition-transform duration-300 group-hover:scale-[1.03]" />
        @endif
        @if ($p['sold_out'])
            <x-site.pill tone="neutral" class="dark-zone absolute start-2 top-2 bg-black/60 backdrop-blur">{{ __('Sold out') }}</x-site.pill>
        @endif
    </div>
    <div class="flex flex-1 flex-col px-3 pb-3 pt-2.5">
        <h3 class="line-clamp-2 text-[15px] font-semibold leading-5">{{ $p['name'] }}</h3>
        <p class="t-footnote mt-0.5 truncate text-text-2">{{ $p['seller']['name'] ?? 'RIVALO' }}</p>
        <p class="mt-auto pt-2 text-[15px] font-bold">{{ $p['price_varies'] ? __('From :price', ['price' => $price]) : $price }}</p>
    </div>
</a>
