@props(['s'])
@php
    $meta = collect([trans_choice('{1} 1 product|[2,*] :count products', $s['product_count'] ?? 0, ['count' => $s['product_count'] ?? 0])]);
    if ($s['delivers_own_orders'] && $s['handover']) {
        $meta = $meta->merge([$s['handover']['pickup'] ? __('Pickup') : null, $s['handover']['delivery'] ? __('Delivery') : null])->filter();
    } elseif ($s['official'] ?? false) {
        $meta->push(__('Official'));
    }
@endphp
{{-- A shop in the store list: cover, logo, name, what it offers. The whole card opens the shop. --}}
<a href="{{ $s['url'] }}" {{ $attributes->class('card card-link group flex flex-col overflow-hidden rounded-[22px] border-0') }}>
    <x-site.shop-cover :s="$s" class="aspect-[2/1]" />
    <div class="flex items-center gap-3 px-4 pb-4">
        <x-site.shop-logo :s="$s" :size="60" class="relative -mt-7 ring-4 ring-card" />
        <div class="min-w-0 flex-1 pt-2.5">
            <h3 class="t-headline flex items-center gap-1.5 truncate">
                <span class="truncate">{{ $s['name'] }}</span>
                @if ($s['official'] ?? false)<x-site.icon name="check-circle" class="size-[18px] shrink-0 text-tint" /><span class="sr-only">{{ __('Official') }}</span>@endif
            </h3>
            <p class="t-footnote mt-0.5 truncate text-text-2">{{ $meta->join(' · ') }}</p>
        </div>
        <x-site.icon name="chevron-right" class="mt-2.5 size-5 shrink-0 text-text-3 flip-rtl" />
    </div>
</a>
