@php
    $labels = [
        'jerseys' => __('Jerseys'),
        'apparel' => __('Apparel'),
        'equipment' => __('Equipment'),
        'accessories' => __('Accessories'),
    ];
    $chosen = (array) old('categories', []);
@endphp
<x-site.layout :title="__('Sell on RIVALO')"
    :description="__('Put your sports shop in front of RIVALO players. Customers order on the website or on your WhatsApp, and you hand over the order and keep the cash.')">
    <div class="page py-6 sm:py-10">
        <div class="grid gap-10 lg:grid-cols-[1fr_420px]">
            <div class="min-w-0">
                <h1 class="t-title1">{{ __('Sell on RIVALO') }}</h1>
                <p class="t-body mt-3 max-w-2xl text-text-2">{{ __('Put your sports shop in front of RIVALO players. Customers order on the website or on your WhatsApp, and you hand over the order and keep the cash.') }}</p>
                {{-- Phones: the form is below the explanation, so offer a jump to it. --}}
                <a href="#apply" class="btn btn-primary btn-block mt-5 lg:hidden">
                    {{ $seller ? __('Open the Seller Hub') : ($pending ? __('See your application') : __('Apply to sell')) }}
                </a>

                <section aria-labelledby="how-title" class="mt-8">
                    <h2 id="how-title" class="t-title3 mb-3">{{ __('How it works') }}</h2>
                    <ol class="card divide-y divide-line">
                        @foreach ([
                            ['bag', __('List your products'), __('Add photos, sizes, prices and stock in the Seller Hub. RIVALO checks each product before it goes on sale.')],
                            ['bell', __('Customers order'), __('They order on the RIVALO website or app, or send the order to your WhatsApp. Every order gets a RIVALO order number.')],
                            ['map-pin', __('You hand it over'), __('Customers pick up at your shop or you deliver in your area. They pay you in cash, and you mark the order done in the Seller Hub.')],
                        ] as $i => [$icon, $title, $body])
                            <li class="flex items-start gap-4 px-5 py-4">
                                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-surface-raised text-accent"><x-site.icon :name="$icon" class="size-5" /></span>
                                <span class="min-w-0">
                                    <span class="t-headline block">{{ $i + 1 }}. {{ $title }}</span>
                                    <span class="t-subhead mt-1 block text-text-2">{{ $body }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ol>
                </section>

                <section aria-labelledby="fees-title" class="mt-8">
                    <h2 id="fees-title" class="t-title3 mb-3">{{ __('What it costs') }}</h2>
                    <div class="card space-y-3 p-5">
                        <p class="t-callout flex gap-3"><x-site.icon name="calendar" class="mt-0.5 size-5 shrink-0 text-text-2" /><span><strong class="font-semibold">{{ __('A monthly subscription') }}</strong> <span class="text-text-2">{{ __('for having your shop on RIVALO.') }}</span></span></p>
                        <p class="t-callout flex gap-3"><x-site.icon name="star" class="mt-0.5 size-5 shrink-0 text-text-2" /><span><strong class="font-semibold">{{ __('A commission on each sale') }}</strong> <span class="text-text-2">{{ __('counted when you mark an order handed over.') }}</span></span></p>
                        <p class="t-footnote border-t border-line pt-3 text-text-2">{{ __('The amounts are agreed with you before your shop opens. Your statement in the Seller Hub shows what you owe RIVALO at any time.') }}</p>
                    </div>
                </section>

                <section aria-labelledby="privacy-title" class="mt-8">
                    <h2 id="privacy-title" class="t-title3 mb-3">{{ __('Customer details') }}</h2>
                    <p class="t-subhead max-w-2xl text-text-2">{{ __('When a customer orders from you, they agree that you receive their name, phone number and address. Use them only to hand over that order.') }}</p>
                    @if ($sellerTerms)
                        <a href="{{ route('legal.show', \App\Models\Page::SELLER_TERMS) }}" class="t-subhead mt-3 inline-flex min-h-11 items-center gap-1 font-semibold text-accent underline">{{ __('Read the terms for selling on RIVALO') }}</a>
                    @endif
                </section>
            </div>

            <aside class="min-w-0 scroll-mt-20" id="apply">
                @error('apply')
                    <x-site.alert tone="error" class="mb-4">{{ $message }}</x-site.alert>
                @enderror

                @if (! $user)
                    <div class="card p-5">
                        <h2 class="t-title3">{{ __('Apply to sell') }}</h2>
                        <p class="t-subhead mt-2 text-text-2">{{ __('You apply with your RIVALO account. The same account signs in to the Seller Hub once your shop is approved.') }}</p>
                        <div class="mt-5 flex flex-col gap-3">
                            <a href="{{ route('login', ['return' => '/sell']) }}" class="btn btn-primary btn-block">{{ __('Sign in to apply') }}</a>
                            <a href="{{ route('register', ['return' => '/sell']) }}" class="btn btn-secondary btn-block">{{ __('Create an account') }}</a>
                        </div>
                    </div>
                @elseif ($seller)
                    <div class="card p-5">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="t-title3 truncate">{{ $seller->name }}</h2>
                            @if ($sellerActive)
                                <x-site.pill tone="success" icon="check">{{ __('Open') }}</x-site.pill>
                            @else
                                <x-site.pill tone="warning" icon="alert">{{ __('Closed') }}</x-site.pill>
                            @endif
                        </div>
                        <p class="t-subhead mt-2 text-text-2">{{ __('You already have a shop on RIVALO. Manage products, stock and orders in the Seller Hub.') }}</p>
                        @if (! $sellerActive && $seller->status_reason)
                            <p class="t-footnote mt-2 text-text-2">{{ __('Reason: :reason', ['reason' => $seller->status_reason]) }}</p>
                        @endif
                        <div class="mt-5 flex flex-col gap-3">
                            <a href="{{ url('/seller') }}" class="btn btn-primary btn-block">{{ __('Open the Seller Hub') }}<x-site.icon name="external" class="size-4" /></a>
                            @if ($sellerActive && $seller->takesOrders())
                                <a href="{{ route('store.shop', $seller->slug) }}" class="btn btn-secondary btn-block">{{ __('See your shop page') }}</a>
                            @endif
                        </div>
                        <p class="t-footnote mt-4 text-text-2">{{ __('The Seller Hub asks for a code from an authenticator app each time you sign in.') }}</p>
                    </div>
                @elseif ($pending)
                    <div class="card p-5">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="t-title3 truncate">{{ $application->business_name }}</h2>
                            <x-site.pill tone="info" icon="clock">{{ __('Under review') }}</x-site.pill>
                        </div>
                        <p class="t-subhead mt-2 text-text-2">{{ __('Sent :date. RIVALO reviews your application and contacts you on :phone to agree the fees before your shop opens.', ['date' => $application->created_at?->translatedFormat('j F Y'), 'phone' => $application->contact_phone]) }}</p>
                        <details class="mt-5">
                            <summary class="btn btn-ghost btn-compact cursor-pointer">{{ __('Withdraw application') }}</summary>
                            <form method="POST" action="{{ route('sell.withdraw') }}" class="mt-3">
                                @csrf
                                <p class="t-footnote mb-3 text-text-2">{{ __('You can apply again later.') }}</p>
                                <button type="submit" class="btn btn-secondary btn-block">{{ __('Withdraw application') }}</button>
                            </form>
                        </details>
                    </div>
                @else
                    <form method="POST" action="{{ route('sell') }}" class="card space-y-5 p-5" novalidate>
                        @csrf
                        <div>
                            <h2 class="t-title3">{{ __('Apply to sell') }}</h2>
                            <p class="t-subhead mt-1 text-text-2">{{ __('Tell us about your shop. It takes two minutes.') }}</p>
                        </div>
                        @if ($rejected)
                            <x-site.alert tone="warning">
                                {{ __('Your last application was not approved.') }}
                                @if ($application->decision_note) {{ __('Reason: :reason', ['reason' => $application->decision_note]) }}@endif
                            </x-site.alert>
                        @endif
                        @if (! $verified)
                            <x-site.alert tone="warning">
                                {{ __('Verify your email address before applying.') }}
                                <a href="{{ route('verification.notice') }}" class="font-semibold underline">{{ __('Verify now') }}</a>
                            </x-site.alert>
                        @endif
                        <x-site.field name="business_name" :label="__('Shop name')" autocomplete="organization" maxlength="120" required />
                        <x-site.field name="contact_phone" type="tel" :label="__('Phone number')" autocomplete="tel" maxlength="32" required
                            :hint="__('RIVALO calls or messages you on this number. With the country code, for example +964 750 123 4567.')" />
                        <x-site.field name="city" :label="__('City')" autocomplete="address-level2" maxlength="80" required />
                        <fieldset>
                            <legend class="field-label mb-2">{{ __('What would you sell?') }}</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($categories as $c)
                                    <label class="chip cursor-pointer has-[:checked]:border-accent has-[:checked]:bg-accent has-[:checked]:text-on-accent has-[:focus-visible]:outline-2">
                                        <input type="checkbox" name="categories[]" value="{{ $c }}" class="sr-only" @checked(in_array($c, $chosen, true))>
                                        {{ $labels[$c] ?? $c }}
                                    </label>
                                @endforeach
                            </div>
                            @error('categories')
                                <p class="field-error mt-2"><x-site.icon name="alert" class="mt-px size-4" />{{ $message }}</p>
                            @enderror
                        </fieldset>
                        <div class="field">
                            <label for="f-description" class="field-label">{{ __('About your shop') }}</label>
                            <textarea id="f-description" name="description" rows="4" minlength="20" maxlength="1000" required
                                aria-describedby="f-description-hint" @error('description') aria-invalid="true" @enderror
                                class="field-input">{{ old('description') }}</textarea>
                            <p id="f-description-hint" class="field-hint">{{ __('What you sell, brands, and where your shop is.') }}</p>
                            @error('description')
                                <p class="field-error"><x-site.icon name="alert" class="mt-px size-4" />{{ $message }}</p>
                            @enderror
                        </div>
                        <x-site.field name="link" :label="__('Instagram, Facebook or website (optional)')" maxlength="255" autocomplete="url" />
                        <label class="flex cursor-pointer items-start gap-3">
                            <input type="checkbox" name="terms" value="1" required class="mt-0.5 size-5 shrink-0 accent-[var(--color-accent)]" @checked(old('terms'))>
                            <span class="t-subhead">{{ __('I understand that RIVALO charges a monthly subscription and a commission on each sale, and that I use customers\' details only to hand over their orders.') }}</span>
                        </label>
                        @error('terms')
                            <p class="field-error -mt-3"><x-site.icon name="alert" class="mt-px size-4" />{{ $message }}</p>
                        @enderror
                        <button type="submit" class="btn btn-primary btn-block" @disabled(! $verified)>{{ __('Send application') }}</button>
                    </form>
                @endif
            </aside>
        </div>
    </div>
</x-site.layout>
