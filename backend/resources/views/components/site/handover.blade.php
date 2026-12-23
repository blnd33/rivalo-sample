@props(['shop' => null, 'currency'])
@php use App\Support\Money; @endphp
{{-- How the customer gets the items: from a shop that delivers its own orders, or from RIVALO. Cash in both cases. --}}
<ul {{ $attributes->class('card divide-y divide-separator') }}>
    @if ($shop && $shop['handover'])
        @php $h = $shop['handover']; @endphp
        @if ($h['pickup'])
            <li class="flex gap-3 p-4">
                <x-site.icon name="map-pin" class="mt-0.5 size-5 shrink-0 text-text-2" />
                <div class="min-w-0">
                    <p class="t-callout font-semibold">{{ __('Pick up at :shop', ['shop' => $shop['name']]) }}</p>
                    <p class="t-footnote mt-0.5 text-text-2">{{ $h['pickup']['address'] }}@if ($h['pickup']['hours']) · {{ $h['pickup']['hours'] }}@endif</p>
                </div>
            </li>
        @endif
        @if ($h['delivery'])
            <li class="flex gap-3 p-4">
                <x-site.icon name="arrow-right" class="mt-0.5 size-5 shrink-0 text-text-2 flip-rtl" />
                <div class="min-w-0">
                    <p class="t-callout font-semibold">{{ __(':shop delivers', ['shop' => $shop['name']]) }}</p>
                    <p class="t-footnote mt-0.5 text-text-2">
                        {{ $h['delivery']['area'] }} · {{ $h['delivery']['fee_minor'] > 0 ? __('Delivery :fee', ['fee' => Money::format($h['delivery']['fee_minor'], $currency)]) : __('Free delivery') }}@if ($h['delivery']['estimate']) · {{ $h['delivery']['estimate'] }}@endif
                    </p>
                </div>
            </li>
        @endif
        @if ($h['whatsapp'])
            <li class="flex gap-3 p-4">
                <x-site.icon name="mail" class="mt-0.5 size-5 shrink-0 text-text-2" />
                <p class="t-footnote text-text-2">{{ __('You can also send your order to the shop on WhatsApp after placing it.') }}</p>
            </li>
        @endif
    @else
        <li class="flex gap-3 p-4">
            <x-site.icon name="map-pin" class="mt-0.5 size-5 shrink-0 text-text-2" />
            <p class="t-footnote text-text-2">{{ __('Pick up at a RIVALO point or get it delivered where RIVALO delivers.') }}</p>
        </li>
    @endif
    <li class="flex gap-3 p-4">
        <x-site.icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-success" />
        <p class="t-footnote text-text-2">{{ __('Pay in cash when you receive it. No card needed.') }}</p>
    </li>
</ul>
