<x-site.layout :title="$s['name']" :description="$s['bio'] ? \Illuminate\Support\Str::limit($s['bio'], 180) : __(':shop on RIVALO: order online, pick up or get it delivered, pay in cash.', ['shop' => $s['name']])"
    :image="$s['logo_url']" :back="route('store.index')">
    <div class="page py-6 sm:py-10">
        <a href="{{ route('store.index') }}" class="t-subhead -ms-2 mb-3 hidden min-h-11 items-center gap-1 rounded-full px-2 font-semibold text-text-2 hover:text-text md:inline-flex">
            <x-site.icon name="chevron-left" class="size-4 flip-rtl" />{{ __('Store') }}
        </a>
        <div class="grid gap-8 lg:grid-cols-[1fr_320px]">
            <div class="min-w-0">
                <header class="mb-6 flex items-center gap-4">
                    @if ($s['logo_url'])
                        <img src="{{ $s['logo_url'] }}" alt="" class="size-16 shrink-0 rounded-full object-cover sm:size-20">
                    @else
                        <span class="inline-flex size-16 shrink-0 items-center justify-center rounded-full bg-surface-raised text-text-2 sm:size-20"><x-site.icon name="bag" class="size-8" /></span>
                    @endif
                    <div class="min-w-0">
                        <h1 class="t-title1 truncate">{{ $s['name'] }}</h1>
                        <p class="t-subhead mt-1 text-text-2">{{ trans_choice('{0} No products yet|{1} 1 product|[2,*] :count products', count($products), ['count' => count($products)]) }}</p>
                    </div>
                </header>
                @if ($s['bio'])
                    <p class="t-body mb-8 max-w-2xl whitespace-pre-line text-text-2">{{ $s['bio'] }}</p>
                @endif

                @if (count($products))
                    <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
                        @foreach ($products as $p)
                            <li class="flex"><x-site.product-card :p="$p" class="w-full" /></li>
                        @endforeach
                    </ul>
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
