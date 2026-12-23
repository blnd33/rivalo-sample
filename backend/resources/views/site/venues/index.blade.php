<x-site.layout :title="__('Venues')" :description="__('Where RIVALO tournaments are played: photos, opening hours, directions and upcoming tournaments.')">
    <div class="page py-6 sm:py-10">
        <h1 class="t-large-title">{{ __('Venues') }}</h1>
        <p class="t-subhead mt-1 text-text-2">{{ __('Where tournaments are played. Open a venue for directions, opening hours and what’s on.') }}</p>

        @if ($venues->isEmpty())
            <x-site.empty-state icon="map-pin" class="mt-8" :title="__('No venues yet')" />
        @else
            <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($venues as $v)
                    <li>
                        <a href="{{ route('venues.show', $v) }}" class="card card-link group block overflow-hidden rounded-[20px] border-0">
                            <div class="relative aspect-[16/9] overflow-hidden bg-surface-sunken">
                                @if ($v->coverUrl())
                                    <img src="{{ $v->coverUrl() }}" alt="" loading="lazy" decoding="async" class="size-full object-cover transition-transform duration-700 group-hover:scale-[1.04]">
                                @else
                                    <span class="flex size-full items-center justify-center text-text-3"><x-site.icon name="map-pin" class="size-10" /></span>
                                @endif
                                @if ($v->upcoming_count)
                                    <span class="glass absolute start-3 top-3 inline-flex min-h-7 items-center rounded-full px-2.5 text-[13px] font-semibold">
                                        {{ trans_choice(':count upcoming tournament|:count upcoming tournaments', $v->upcoming_count, ['count' => $v->upcoming_count]) }}
                                    </span>
                                @endif
                            </div>
                            <div class="p-4">
                                <h2 class="t-headline truncate">{{ $v->name }}</h2>
                                <p class="t-footnote mt-0.5 truncate text-text-2">{{ collect([$v->city, $v->address])->filter()->join(' · ') }}</p>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-site.layout>
