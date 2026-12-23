@php
    use App\Support\Money;
    use App\Support\SiteFormat;
@endphp
<x-site.layout :title="__('My orders')" :noindex="true">
    <div class="page max-w-3xl py-6 sm:py-10">
        <h1 class="t-large-title">{{ __('My orders') }}</h1>
        @if (count($orders))
            <ul class="card mt-6 divide-y divide-separator">
                @foreach ($orders as $o)
                    @php [$label, $tone] = SiteFormat::orderStatus($o['status'], $o['fulfillment']); @endphp
                    <li>
                        <a href="{{ route('orders.show', $o['number']) }}" class="flex items-center gap-3 px-4 py-4 hover:bg-white/5">
                            <div class="min-w-0 flex-1">
                                <p class="t-callout font-semibold">{{ $o['number'] }} <span class="font-normal text-text-2">· {{ $o['shop']['name'] ?? 'RIVALO' }}</span></p>
                                <p class="t-footnote mt-0.5 text-text-2">
                                    {{ SiteFormat::date($o['placed_at']) }} · {{ trans_choice('{1} 1 item|[2,*] :count items', $o['item_count'], ['count' => $o['item_count']]) }} · {{ Money::format($o['total_minor'], $o['currency']) }}
                                </p>
                            </div>
                            <x-site.pill :tone="$tone" class="shrink-0">{{ $label }}</x-site.pill>
                            <x-site.icon name="chevron-right" class="size-5 shrink-0 text-text-3 flip-rtl" />
                        </a>
                    </li>
                @endforeach
            </ul>
            <x-site.pager :page="$page" />
        @else
            <x-site.empty-state icon="bag" class="mt-6" :title="__('No orders yet')" :body="__('Orders you place appear here, with their status.')">
                <a href="{{ route('store.index') }}" class="btn btn-primary btn-compact">{{ __('Go to the store') }}</a>
            </x-site.empty-state>
        @endif
    </div>
</x-site.layout>
