@props(['p'])
@php
    use App\Support\Money;

    $image = $p['images'][0] ?? null;
    $price = Money::format($p['price_minor'], $p['currency']);
@endphp
{{-- A product in a grid: photo, name, who sells it, price. The whole card is one link. --}}
<a href="{{ route('store.product', $p['slug']) }}" {{ $attributes->class('card group flex flex-col overflow-hidden transition-colors hover:border-line-strong') }}>
    <div class="relative aspect-square overflow-hidden bg-surface-raised">
        @if ($image)
            <img src="{{ $image['url'] }}" alt="{{ $image['alt'] ?? '' }}" loading="lazy" decoding="async" class="size-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
        @else
            <span class="flex size-full items-center justify-center text-text-3"><x-site.icon name="bag" class="size-10" /></span>
        @endif
        @if ($p['sold_out'])
            <x-site.pill tone="neutral" class="absolute start-2 top-2">{{ __('Sold out') }}</x-site.pill>
        @endif
    </div>
    <div class="flex flex-1 flex-col gap-1 p-3">
        <p class="t-footnote truncate text-text-2">{{ $p['seller']['name'] ?? 'RIVALO' }}</p>
        <h3 class="t-callout line-clamp-2 font-semibold">{{ $p['name'] }}</h3>
        <p class="t-headline mt-auto pt-1">{{ $p['price_varies'] ? __('From :price', ['price' => $price]) : $price }}</p>
    </div>
</a>
