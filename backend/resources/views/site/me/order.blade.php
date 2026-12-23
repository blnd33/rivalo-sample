@php
    use App\Support\Money;
    use App\Support\SiteFormat;

    [$label, $tone] = SiteFormat::orderStatus($o['status'], $o['fulfillment']);
    $m = fn (int $v) => Money::format($v, $o['currency']);
    $shop = $o['shop'];
    $wa = $shop['whatsapp_url'] ?? null;
    $pickup = $o['fulfillment'] === 'pickup';
    $steps = [
        ['placed_at', __('Placed')],
        ['confirmed_at', __('Confirmed')],
        ['ready_at', $pickup ? __('Ready for pickup') : __('On its way')],
        ['completed_at', $pickup ? __('Picked up') : __('Delivered')],
    ];
@endphp
<x-site.layout :title="__('Order :number', ['number' => $o['number']])" :noindex="true" :back="route('orders.index')">
    <div class="page max-w-2xl py-6 sm:py-10">
        <a href="{{ route('orders.index') }}" class="-ms-2 mb-2 hidden min-h-11 items-center gap-0.5 rounded-full px-2 text-[17px] text-tint hover:opacity-80 md:inline-flex">
            <x-site.icon name="chevron-left" class="size-5 flip-rtl" stroke-width="2.2" />{{ __('My orders') }}
        </a>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="t-title1">{{ $o['number'] }}</h1>
            <x-site.pill :tone="$tone">{{ $label }}</x-site.pill>
        </div>
        <p class="t-subhead mt-2 text-text-2">{{ $shop ? __('From :shop', ['shop' => $shop['name']]) : __('From RIVALO') }} · {{ SiteFormat::dateTime($o['placed_at']) }}</p>

        @error('order')
            <x-site.alert tone="error" class="mt-6">{{ $message }}</x-site.alert>
        @enderror

        @if ($wa && $o['status'] !== 'cancelled')
            {{-- After "Order on WhatsApp" the page opens WhatsApp once by itself; the button is always there. --}}
            <div class="card mt-6 p-4" @if ($sendNow) data-whatsapp-auto="{{ $wa }}" data-order="{{ $o['number'] }}" @endif>
                <p class="t-callout">{{ $sendNow ? __('One more step: send your order to :shop on WhatsApp.', ['shop' => $shop['name']]) : __('Questions about this order? Message :shop on WhatsApp.', ['shop' => $shop['name']]) }}</p>
                <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn {{ $sendNow ? 'btn-primary' : 'btn-secondary' }} btn-compact mt-3">
                    {{ $sendNow ? __('Send on WhatsApp') : __('Message on WhatsApp') }}<x-site.icon name="external" class="size-4" />
                </a>
            </div>
        @endif

        @if ($o['status'] !== 'cancelled')
            <ol class="card mt-6 grid grid-cols-4 gap-2 p-4" aria-label="{{ __('Progress') }}">
                @foreach ($steps as [$field, $stepLabel])
                    @php $done = $o[$field] !== null; @endphp
                    <li class="flex flex-col items-center gap-1.5 text-center">
                        <span class="inline-flex size-8 items-center justify-center rounded-full border {{ $done ? 'border-accent bg-accent text-on-accent' : 'border-line-strong text-text-3' }}">
                            <x-site.icon :name="$done ? 'check' : 'clock'" class="size-4" />
                        </span>
                        <span class="t-caption {{ $done ? 'text-text' : 'text-text-3' }}">{{ $stepLabel }}</span>
                        <span class="sr-only">{{ $done ? __('Done') : __('Not yet') }}</span>
                    </li>
                @endforeach
            </ol>
        @else
            <x-site.alert tone="info" class="mt-6">
                {{ $o['cancelled_by'] === 'customer' ? __('You cancelled this order.') : __('This order was cancelled.') }}
                @if ($o['cancel_reason']) {{ __('Reason: :reason', ['reason' => $o['cancel_reason']]) }}@endif
            </x-site.alert>
        @endif

        <h2 class="t-headline mb-2 mt-8">{{ $pickup ? __('Pickup') : __('Delivery') }}</h2>
        <div class="card p-4">
            @if ($pickup)
                @if ($shop)
                    <p class="t-callout font-semibold">{{ $shop['name'] }}</p>
                    <p class="t-footnote mt-0.5 text-text-2">{{ $shop['pickup_address'] }}@if ($shop['pickup_hours']) · {{ $shop['pickup_hours'] }}@endif</p>
                @elseif ($o['pickup_location'])
                    <p class="t-callout font-semibold">{{ $o['pickup_location']['name'] }}</p>
                    <p class="t-footnote mt-0.5 text-text-2">{{ $o['pickup_location']['address'] }}@if ($o['pickup_location']['opening_hours']) · {{ $o['pickup_location']['opening_hours'] }}@endif</p>
                @endif
                <p class="t-footnote mt-2 text-text-2">{{ __('Bring your order number. You pay in cash on pickup.') }}</p>
            @elseif ($o['delivery'])
                <p class="t-callout font-semibold">{{ $o['delivery']['recipient_name'] }} · {{ $o['delivery']['recipient_phone'] }}</p>
                <p class="t-footnote mt-0.5 text-text-2">{{ $o['delivery']['address'] }}</p>
                <p class="t-footnote mt-2 text-text-2">{{ $o['delivery']['zone'] }}@if ($o['delivery']['estimate']) · {{ $o['delivery']['estimate'] }}@endif · {{ __('Have the cash ready: you pay when it arrives.') }}</p>
            @endif
        </div>

        <h2 class="t-headline mb-2 mt-8">{{ __('Items') }}</h2>
        <div class="card divide-y divide-separator">
            @foreach ($o['items'] as $item)
                <div class="flex items-center gap-3 px-4 py-3">
                    @if ($item['image_url'])
                        <img src="{{ $item['image_url'] }}" alt="" class="size-12 shrink-0 rounded-[var(--radius-xs)] bg-fill object-cover" loading="lazy">
                    @endif
                    <span class="t-callout min-w-0 flex-1">
                        {{ $item['quantity'] }} × {{ $item['product_name'] }} <span class="text-text-2">· {{ $item['option_label'] }}</span>
                        @if ($item['returned_quantity'])<span class="t-footnote block text-text-2">{{ __(':count returned', ['count' => $item['returned_quantity']]) }}</span>@endif
                    </span>
                    <span class="t-callout shrink-0">{{ $m($item['line_total_minor']) }}</span>
                </div>
            @endforeach
            <div class="px-4 py-3">
                <div class="t-subhead flex justify-between text-text-2"><span>{{ __('Subtotal') }}</span><span>{{ $m($o['subtotal_minor']) }}</span></div>
                <div class="t-subhead mt-1 flex justify-between text-text-2"><span>{{ __('Delivery') }}</span><span>{{ $o['delivery_fee_minor'] > 0 ? $m($o['delivery_fee_minor']) : __('Free') }}</span></div>
                <div class="t-headline mt-2 flex justify-between"><span>{{ $o['payment_status'] === 'unpaid' ? __('To pay in cash') : __('Total') }}</span><span>{{ $m($o['total_minor']) }}</span></div>
                @if ($o['payment_reference'])<p class="t-footnote mt-1 text-text-2">{{ __('Receipt :number', ['number' => $o['payment_reference']]) }}</p>@endif
            </div>
        </div>
        @if ($o['note'])
            <p class="t-footnote mt-3 text-text-2">{{ __('Your note: :note', ['note' => $o['note']]) }}</p>
        @endif

        @if ($o['can_cancel'])
            <details class="mt-8">
                <summary class="btn btn-ghost btn-compact cursor-pointer text-error">{{ __('Cancel order') }}</summary>
                <form method="POST" action="{{ route('orders.cancel', $o['number']) }}" class="card mt-3 space-y-4 p-4">
                    @csrf
                    <p class="t-subhead">{{ __('Cancel :number? The items go back on sale.', ['number' => $o['number']]) }}</p>
                    <div class="field">
                        <label for="reason" class="field-label">{{ __('Reason') }} <span class="font-normal text-text-2">({{ __('optional') }})</span></label>
                        <textarea id="reason" name="reason" rows="2" maxlength="500" class="field-input"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-compact">{{ __('Cancel order') }}</button>
                </form>
            </details>
        @elseif ($o['status'] !== 'cancelled' && $o['status'] !== 'completed')
            <p class="t-footnote mt-8 text-text-2">{{ $shop ? __('To change or cancel this order now, contact :shop.', ['shop' => $shop['name']]) : __('To change or cancel this order now, contact RIVALO.') }}</p>
        @endif
    </div>
</x-site.layout>
