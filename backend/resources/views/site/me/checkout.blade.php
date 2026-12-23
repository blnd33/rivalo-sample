@php
    use App\Support\Money;

    $shop = $group['shop'];
    $key = $shop['slug'] ?? '';
    $name = $shop['name'] ?? 'RIVALO';
    $sub = $group['subtotal_minor'];
    $canPickup = $shop ? $shop['pickup'] !== null : $pickupLocations->isNotEmpty();
    $canDeliver = $shop ? $shop['delivery'] !== null : $deliveryZones->isNotEmpty();
    $fulfillment = old('fulfillment', $canPickup ? 'pickup' : 'delivery');
    $shopFee = $shop['delivery']['fee_minor'] ?? 0;
    $m = fn (int $v) => Money::format($v, $currency);
@endphp
<x-site.layout :title="__('Checkout')" :noindex="true" :back="route('bag')">
    <div class="page max-w-2xl py-6 sm:py-10">
        <a href="{{ route('bag') }}" class="-ms-2 mb-2 hidden min-h-11 items-center gap-0.5 rounded-full px-2 text-[17px] text-tint hover:opacity-80 md:inline-flex">
            <x-site.icon name="chevron-left" class="size-5 flip-rtl" stroke-width="2.2" />{{ __('Bag') }}
        </a>
        <h1 class="t-large-title">{{ __('Checkout') }}</h1>
        <p class="t-subhead mt-2 text-text-2">{{ $shop ? __(':shop hands over this order. You pay the shop in cash when you receive it.', ['shop' => $name]) : __('RIVALO hands over this order. You pay in cash when you receive it.') }}</p>

        @error('checkout')
            <x-site.alert tone="error" class="mt-6">{{ $message }}</x-site.alert>
        @enderror
        @if (! $verified)
            <x-site.alert tone="warning" class="mt-6">
                {{ __('Verify your email address before ordering.') }}
                <a href="{{ route('verification.notice') }}" class="font-semibold underline">{{ __('Verify now') }}</a>
            </x-site.alert>
        @endif

        <section class="card mt-6 divide-y divide-separator" aria-label="{{ __('Items') }}">
            @foreach ($lines as $line)
                <div class="flex items-center gap-3 px-4 py-3">
                    <span class="t-callout min-w-0 flex-1 truncate">{{ $line['quantity'] }} × {{ $line['product_name'] }} <span class="text-text-2">· {{ $line['option_label'] }}</span></span>
                    <span class="t-callout shrink-0">{{ $m($line['line_total_minor']) }}</span>
                </div>
            @endforeach
        </section>

        <form method="POST" action="{{ route('checkout') }}" class="mt-8 space-y-8" data-checkout data-subtotal="{{ $sub }}" data-currency="{{ $currency }}">
            @csrf
            <input type="hidden" name="shop" value="{{ $key }}">
            <input type="hidden" name="expected_total_minor" value="" data-expected-total>

            <fieldset>
                <legend class="t-title3 mb-3">{{ __('How do you want it?') }}</legend>
                @if (! $canPickup && ! $canDeliver)
                    <x-site.alert tone="warning">{{ __('Pickup and delivery are not available right now.') }}</x-site.alert>
                @endif
                <div class="card divide-y divide-separator">
                    @if ($canPickup)
                        <label class="flex min-h-14 cursor-pointer items-start gap-3 px-4 py-3 has-[:checked]:bg-accent/10">
                            <input type="radio" name="fulfillment" value="pickup" class="mt-0.5 size-5 accent-[var(--color-tint)]" data-fee="0" @checked($fulfillment === 'pickup')>
                            <span class="min-w-0 flex-1">
                                <span class="t-callout block font-semibold">{{ __('Pickup') }} · {{ __('Free') }}</span>
                                <span class="t-footnote block text-text-2">
                                    {{ $shop ? $shop['pickup']['address'].($shop['pickup']['hours'] ? ' · '.$shop['pickup']['hours'] : '') : __('At a RIVALO pickup point') }}
                                </span>
                            </span>
                        </label>
                    @endif
                    @if ($canDeliver)
                        <label class="flex min-h-14 cursor-pointer items-start gap-3 px-4 py-3 has-[:checked]:bg-accent/10">
                            <input type="radio" name="fulfillment" value="delivery" class="mt-0.5 size-5 accent-[var(--color-tint)]" data-fee="{{ $shop ? $shopFee : '' }}" @checked($fulfillment === 'delivery')>
                            <span class="min-w-0 flex-1">
                                <span class="t-callout block font-semibold">{{ __('Delivery') }}@if ($shop) · {{ $shopFee > 0 ? $m($shopFee) : __('Free') }}@endif</span>
                                <span class="t-footnote block text-text-2">
                                    {{ $shop ? $shop['delivery']['area'].($shop['delivery']['estimate'] ? ' · '.$shop['delivery']['estimate'] : '') : __('To your address, where RIVALO delivers') }}
                                </span>
                            </span>
                        </label>
                    @endif
                </div>
            </fieldset>

            @if (! $shop && $canPickup)
                <fieldset data-when="pickup">
                    <legend class="t-headline mb-3">{{ __('Pickup point') }}</legend>
                    <div class="card divide-y divide-separator">
                        @foreach ($pickupLocations as $loc)
                            <label class="flex min-h-14 cursor-pointer items-start gap-3 px-4 py-3 has-[:checked]:bg-accent/10">
                                <input type="radio" name="pickup_location_id" value="{{ $loc->id }}" class="mt-0.5 size-5 accent-[var(--color-tint)]" @checked((int) old('pickup_location_id', $pickupLocations->count() === 1 ? $loc->id : 0) === $loc->id)>
                                <span class="min-w-0 flex-1">
                                    <span class="t-callout block font-semibold">{{ $loc->name }}</span>
                                    <span class="t-footnote block text-text-2">{{ $loc->address }}@if ($loc->opening_hours) · {{ $loc->opening_hours }}@endif</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            @if (! $shop && $canDeliver)
                <div class="field" data-when="delivery">
                    <label for="delivery_zone_id" class="field-label">{{ __('Delivery area') }}</label>
                    <select id="delivery_zone_id" name="delivery_zone_id" class="field-input" data-zone>
                        <option value="">{{ __('Choose your area') }}</option>
                        @foreach ($deliveryZones as $zone)
                            <option value="{{ $zone->id }}" data-fee="{{ $zone->fee_minor }}" @selected((int) old('delivery_zone_id') === $zone->id)>
                                {{ $zone->name }} · {{ $zone->fee_minor > 0 ? $m($zone->fee_minor) : __('Free') }}@if ($zone->estimate) · {{ $zone->estimate }}@endif
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <fieldset class="space-y-4" @if (! $shop) data-when="delivery" @endif>
                <legend class="t-headline mb-1">{{ $shop ? __('Your contact details') : __('Delivery details') }}</legend>
                @if ($shop)
                    <p class="t-footnote -mt-2 text-text-2">{{ __(':shop uses these to reach you about this order.', ['shop' => $name]) }}</p>
                @endif
                <x-site.field name="recipient_name" :label="__('Name')" :value="$prefill['recipient_name']" autocomplete="name" maxlength="120" />
                <x-site.field name="recipient_phone" type="tel" :label="__('Phone number')" :value="$prefill['recipient_phone']" autocomplete="tel" maxlength="32" :hint="__('With the country code, for example +964 750 123 4567.')" />
                <div data-when="delivery">
                    <x-site.field name="delivery_address" :label="__('Address')" :value="$prefill['delivery_address']" autocomplete="street-address" maxlength="255" :hint="__('Area, street, building and a landmark.')" />
                </div>
            </fieldset>

            <div class="field">
                <label for="note" class="field-label">{{ __('Note for the order') }} <span class="font-normal text-text-2">({{ __('optional') }})</span></label>
                <textarea id="note" name="note" rows="2" maxlength="500" class="field-input">{{ old('note') }}</textarea>
            </div>

            @if ($shop)
                <label class="card flex cursor-pointer items-start gap-3 p-4">
                    <input type="checkbox" name="share_contact" value="1" required class="mt-0.5 size-5 shrink-0 accent-[var(--color-tint)]" @checked(old('share_contact'))>
                    <span class="t-subhead">{{ __('I agree that :shop receives my name, phone number and address to hand over this order.', ['shop' => $name]) }}</span>
                </label>
            @endif

            <section class="card p-4" aria-label="{{ __('Total') }}">
                <div class="t-subhead flex justify-between text-text-2"><span>{{ __('Subtotal') }}</span><span>{{ $m($sub) }}</span></div>
                <div class="t-subhead mt-1 flex justify-between text-text-2"><span>{{ __('Delivery') }}</span><span data-fee-label data-free-text="{{ __('Free') }}">{{ $fulfillment === 'delivery' && $shop ? ($shopFee > 0 ? $m($shopFee) : __('Free')) : ($fulfillment === 'pickup' ? __('Free') : '—') }}</span></div>
                <div class="t-headline mt-3 flex justify-between border-t border-separator pt-3"><span>{{ __('Total, in cash') }}</span><span data-total-label>{{ $m($sub + ($fulfillment === 'delivery' && $shop ? $shopFee : 0)) }}</span></div>
            </section>

            <div class="flex flex-col gap-3 sm:flex-row">
                <button type="submit" name="send" value="website" class="btn btn-primary btn-block sm:flex-1" @disabled(! $verified || (! $canPickup && ! $canDeliver))>{{ __('Place order') }}</button>
                @if ($shop && $shop['whatsapp'])
                    <button type="submit" name="send" value="whatsapp" class="btn btn-secondary btn-block sm:flex-1" @disabled(! $verified || (! $canPickup && ! $canDeliver))>{{ __('Order on WhatsApp') }}</button>
                @endif
            </div>
            @if ($shop && $shop['whatsapp'])
                <p class="t-footnote -mt-4 text-text-2">{{ __('"Order on WhatsApp" places the order here first, then opens WhatsApp with your order number so you can talk to the shop.') }}</p>
            @endif
        </form>
    </div>
</x-site.layout>
