@php
    use App\Support\Money;

    $cur = $bag['currency'];
    $byShop = collect($bag['lines'])->groupBy(fn ($l) => $l['shop'] ?? '');
    $several = count($bag['groups']) > 1;
@endphp
<x-site.layout :title="__('Bag')" :noindex="true">
    <div class="page max-w-3xl py-6 sm:py-10">
        <h1 class="t-title1">{{ __('Bag') }}</h1>
        @if ($several)
            <p class="t-subhead mt-2 text-text-2">{{ __('Each shop hands over its own items, so you check out one shop at a time.') }}</p>
        @endif

        @error('bag')
            <x-site.alert tone="error" class="mt-6">{{ $message }}</x-site.alert>
        @enderror

        @forelse ($bag['groups'] as $group)
            @php
                $key = $group['shop']['slug'] ?? '';
                $name = $group['shop']['name'] ?? 'RIVALO';
            @endphp
            <section class="card mt-6 overflow-hidden" aria-labelledby="g-{{ $key ?: 'rivalo' }}">
                <header class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
                    <h2 id="g-{{ $key ?: 'rivalo' }}" class="t-headline truncate">
                        @if ($group['shop'])
                            <a href="{{ route('store.shop', $key) }}" class="hover:underline">{{ $name }}</a>
                        @else
                            {{ $name }}
                        @endif
                    </h2>
                    <span class="t-footnote shrink-0 text-text-2">{{ $group['shop'] ? __('The shop hands it over') : __('RIVALO hands it over') }}</span>
                </header>
                <ul class="divide-y divide-line">
                    @foreach ($byShop[$key] ?? [] as $line)
                        <li class="flex gap-3 p-4">
                            <a href="{{ route('store.product', $line['product_slug']) }}" class="shrink-0">
                                @if ($line['image_url'])
                                    <img src="{{ $line['image_url'] }}" alt="" class="size-20 rounded-[var(--radius-sm)] bg-surface-raised object-cover">
                                @else
                                    <span class="flex size-20 items-center justify-center rounded-[var(--radius-sm)] bg-surface-raised text-text-3"><x-site.icon name="bag" class="size-8" /></span>
                                @endif
                            </a>
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('store.product', $line['product_slug']) }}" class="t-callout line-clamp-2 font-semibold hover:underline">{{ $line['product_name'] }}</a>
                                <p class="t-footnote mt-0.5 text-text-2">{{ $line['option_label'] }} · {{ Money::format($line['unit_price_minor'], $cur) }}</p>
                                @if ($line['status'] === 'unavailable')
                                    <x-site.pill tone="error" icon="alert" class="mt-2">{{ __('No longer available') }}</x-site.pill>
                                @elseif ($line['status'] === 'reduced_stock')
                                    <x-site.pill tone="warning" icon="alert" class="mt-2">{{ __('Only :count left', ['count' => $line['available']]) }}</x-site.pill>
                                @endif
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    @if ($line['status'] !== 'unavailable')
                                        <form method="POST" action="{{ route('bag.update', $line['variant_id']) }}" class="flex items-center gap-2" data-autosubmit>
                                            @csrf
                                            <label for="q-{{ $line['variant_id'] }}" class="sr-only">{{ __('Quantity') }}</label>
                                            <select id="q-{{ $line['variant_id'] }}" name="quantity" class="field-input !min-h-11 !w-20 !py-1.5">
                                                @for ($q = 1; $q <= max(1, min(10, $line['available'])); $q++)
                                                    <option value="{{ $q }}" @selected($q === min($line['quantity'], max(1, $line['available'])))>{{ $q }}</option>
                                                @endfor
                                            </select>
                                            <button type="submit" class="btn btn-ghost btn-compact" data-autosubmit-button>{{ __('Update') }}</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('bag.update', $line['variant_id']) }}">
                                        @csrf
                                        <input type="hidden" name="quantity" value="0">
                                        <button type="submit" class="btn btn-ghost btn-compact text-text-2">{{ __('Remove') }}</button>
                                    </form>
                                </div>
                            </div>
                            <p class="t-callout shrink-0 font-semibold">{{ Money::format($line['line_total_minor'], $cur) }}</p>
                        </li>
                    @endforeach
                </ul>
                <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-4 py-3">
                    <p class="t-callout">{{ __('Subtotal') }} <strong class="font-semibold">{{ Money::format($group['subtotal_minor'], $cur) }}</strong></p>
                    @if ($group['ready'])
                        <a href="{{ route('checkout', array_filter(['shop' => $key ?: null])) }}" class="btn btn-primary btn-compact">
                            {{ $several ? __('Check out :shop', ['shop' => $name]) : __('Check out') }}<x-site.icon name="arrow-right" class="size-4 flip-rtl" />
                        </a>
                    @else
                        <p class="t-footnote text-warning">{{ __('Update or remove the marked items to check out.') }}</p>
                    @endif
                </footer>
            </section>
        @empty
            <x-site.empty-state icon="bag" class="mt-6" :title="__('Your bag is empty')" :body="__('Find jerseys, equipment and accessories in the store.')">
                <a href="{{ route('store.index') }}" class="btn btn-primary btn-compact">{{ __('Go to the store') }}</a>
            </x-site.empty-state>
        @endforelse

        <p class="mt-8"><a href="{{ route('orders.index') }}" class="t-subhead font-semibold text-text-2 underline hover:text-text">{{ __('My orders') }}</a></p>
    </div>
</x-site.layout>
