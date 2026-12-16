@php
    use App\Support\Money;

    $user = auth()->user();
    $images = $p['images'];
    $available = collect($p['variants'])->where('availability', '!=', 'sold_out');
    $selected = old('variant', $available->count() === 1 ? $available->first()['id'] : null);
    $maxQty = min(10, $p['max_per_order']);
    $price = Money::format($p['price_minor'], $p['currency']);
    $from = $seller ? $seller['name'] : 'RIVALO';
@endphp
<x-site.layout :title="$p['name']" :description="$p['description'] ? \Illuminate\Support\Str::limit($p['description'], 180) : __(':product from :shop on RIVALO.', ['product' => $p['name'], 'shop' => $from])"
    :image="$images[0]['url'] ?? null" type="product" :back="route('store.index')">
    <div class="page py-6 sm:py-10">
        <a href="{{ route('store.index') }}" class="t-subhead -ms-2 mb-3 hidden min-h-11 items-center gap-1 rounded-full px-2 font-semibold text-text-2 hover:text-text md:inline-flex">
            <x-site.icon name="chevron-left" class="size-4 flip-rtl" />{{ __('Store') }}
        </a>

        <div class="grid gap-8 md:grid-cols-2 md:gap-10">
            {{-- Photos: swipe on phones, all visible on wide screens. --}}
            <div>
                @if (count($images))
                    <ul class="rail -mx-4 flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 md:mx-0 md:grid md:grid-cols-2 md:overflow-visible md:px-0" aria-label="{{ __('Photos') }}">
                        @foreach ($images as $i => $img)
                            <li class="w-[85%] shrink-0 snap-center md:w-auto {{ $i === 0 ? 'md:col-span-2' : '' }}">
                                <img src="{{ $img['url'] }}" alt="{{ $img['alt'] ?? ($i === 0 ? $p['name'] : '') }}" class="aspect-square w-full rounded-[var(--radius-lg)] bg-surface-raised object-cover" @if ($i > 0) loading="lazy" @endif>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="flex aspect-square items-center justify-center rounded-[var(--radius-lg)] bg-surface-raised text-text-3"><x-site.icon name="bag" class="size-16" /></div>
                @endif
            </div>

            <div>
                <p class="t-subhead text-text-2">
                    @if ($seller)
                        {{ __('Sold by') }} <a href="{{ route('store.shop', $seller['slug']) }}" class="font-semibold text-text underline">{{ $seller['name'] }}</a>
                    @else
                        RIVALO
                    @endif
                </p>
                <h1 class="t-title1 mt-1">{{ $p['name'] }}</h1>
                <p class="t-title2 mt-3">{{ $p['price_varies'] ? __('From :price', ['price' => $price]) : $price }}</p>

                @error('bag')
                    <x-site.alert tone="error" class="mt-5">{{ $message }}</x-site.alert>
                @enderror

                @if ($p['sold_out'])
                    <x-site.alert tone="info" class="mt-6">{{ __('Sold out for now.') }}</x-site.alert>
                @elseif ($user)
                    <form method="POST" action="{{ route('store.bag.add') }}" class="mt-6 space-y-5">
                        @csrf
                        <fieldset>
                            <legend class="t-headline mb-2">{{ count($p['variants']) > 1 ? __('Choose a size or option') : __('Option') }}</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($p['variants'] as $v)
                                    @php $out = $v['availability'] === 'sold_out'; @endphp
                                    <label class="chip cursor-pointer has-[:checked]:border-accent has-[:checked]:bg-accent has-[:checked]:text-on-accent has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-40 has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-accent">
                                        <input type="radio" name="variant" value="{{ $v['id'] }}" class="sr-only" required @checked((string) $selected === (string) $v['id']) @disabled($out)>
                                        {{ $v['label'] }}
                                        @if ($v['price_minor'] !== $p['price_minor']) · {{ Money::format($v['price_minor'], $p['currency']) }}@endif
                                        @if ($out) · {{ __('Sold out') }}@elseif ($v['left']) · {{ __('Only :count left', ['count' => $v['left']]) }}@endif
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <div class="field max-w-40">
                            <label for="quantity" class="field-label">{{ __('Quantity') }}</label>
                            <select id="quantity" name="quantity" class="field-input">
                                @for ($q = 1; $q <= $maxQty; $q++)
                                    <option value="{{ $q }}" @selected((int) old('quantity', 1) === $q)>{{ $q }}</option>
                                @endfor
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block sm:w-auto"><x-site.icon name="bag" class="size-5" />{{ __('Add to bag') }}</button>
                    </form>
                @else
                    <div class="mt-6">
                        <a href="{{ route('login', ['return' => request()->getRequestUri()]) }}" class="btn btn-primary btn-block sm:w-auto">{{ __('Sign in to buy') }}</a>
                        <p class="t-footnote mt-2 text-text-2">{{ __('You need a RIVALO account to order, so the shop can reach you about your order.') }}</p>
                    </div>
                @endif

                <h2 class="t-headline mb-2 mt-8">{{ __('Getting it') }}</h2>
                <x-site.handover :shop="$shop" :currency="$p['currency']" />

                @if ($p['description'])
                    <h2 class="t-headline mb-2 mt-8">{{ __('About this product') }}</h2>
                    <div class="t-body whitespace-pre-line text-text-2">{{ $p['description'] }}</div>
                @endif
            </div>
        </div>
    </div>
</x-site.layout>
