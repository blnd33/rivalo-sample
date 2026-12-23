@php
    $items = $this->items();
    // Icon square colour follows the tone: red needs action now, orange is waiting, blue is information.
    $toneColor = ['danger' => '#FF453A', 'warning' => '#FF9F0A', 'info' => '#0A84FF'];
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">{{ __('Needs your attention') }}</x-slot>
        <x-slot name="description">{{ __('Only what you can act on. Counts come straight from the database.') }}</x-slot>

        @if (empty($items))
            <div style="display:flex;align-items:center;gap:.6rem;opacity:.8">
                <x-filament::icon icon="heroicon-o-check-circle" style="width:1.25rem;height:1.25rem;color:#30D158" />
                <span>{{ __('Nothing needs your attention right now.') }}</span>
            </div>
        @else
            <ul class="rv-tiles">
                @foreach ($items as $item)
                    <li>
                        <{{ $item['url'] ? 'a' : 'div' }} @if ($item['url']) href="{{ $item['url'] }}" @endif class="rv-tile">
                            <span class="rv-tile-icon" style="background:{{ $toneColor[$item['tone']] ?? '#FF453A' }}" aria-hidden="true">
                                <x-filament::icon :icon="$item['icon']" />
                            </span>
                            <span class="rv-tile-text">
                                <span class="rv-tile-label">{{ $item['label'] }}</span>
                                @if ($item['detail'])
                                    <span class="rv-tile-detail">{{ $item['detail'] }}</span>
                                @endif
                            </span>
                            <span class="rv-tile-count">{{ $item['count'] }}</span>
                        </{{ $item['url'] ? 'a' : 'div' }}>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
