@props(['t', 'wide' => false])
@php
    use App\Support\SiteFormat;
    $status = SiteFormat::tournamentStatus($t['status']);
    $countdown = SiteFormat::countdown($t);
    $cap = $t['capacity'];
    $filled = $cap['max_entrants'] > 0 ? min(100, (int) round($cap['reserved'] / $cap['max_entrants'] * 100)) : 0;
    $place = $t['venue_name'] ?: ($t['city'] ?: $t['online_region']);
@endphp
<a href="{{ route('tournaments.show', $t['slug']) }}" {{ $attributes->class(['card card-link group overflow-hidden', 'w-[82%] sm:w-80' => ! $wide]) }}>
    <div class="relative aspect-[16/9] overflow-hidden bg-surface-sunken">
        @if ($t['cover_url'])
            <img src="{{ $t['cover_url'] }}" alt="" loading="lazy" decoding="async" class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
        @else
            <x-site.sport-art :icon="$t['sport']['icon']" :seed="$t['id']" />
        @endif
        <div class="absolute inset-x-0 top-0 flex items-start justify-between gap-2 p-3">
            <x-site.pill :tone="$status['tone']" :icon="$status['icon']" class="bg-black/70 backdrop-blur">{{ $status['label'] }}</x-site.pill>
            @if ($t['is_sample_data'])
                <span class="pill pill-warning bg-black/70">{{ __('Sample') }}</span>
            @endif
        </div>
        @if ($countdown)
            <span class="absolute bottom-3 start-3 inline-flex items-center gap-1.5 rounded-full bg-black/75 px-2.5 py-1 text-[12px] font-bold backdrop-blur">
                <x-site.icon name="clock" class="size-3.5 text-accent" />{{ $countdown }}
            </span>
        @endif
    </div>
    <div class="p-4">
        <p class="t-footnote truncate font-semibold text-text-2">
            <span class="inline-flex items-center gap-1 align-middle"><x-site.icon :name="'sport-'.$t['sport']['icon']" class="size-4 text-accent" />{{ $t['discipline']['name'] }}</span>
        </p>
        <h3 class="t-headline mt-1 line-clamp-2 min-h-11">{{ $t['name'] }}</h3>
        <dl class="t-footnote mt-3 space-y-1.5 text-text-2">
            @if ($t['starts_at'])
                <div class="flex items-center gap-2"><dt class="sr-only">{{ __('Starts') }}</dt><x-site.icon name="calendar" class="size-4" /><dd class="truncate">{{ SiteFormat::dateTime($t['starts_at'], $t['timezone']) }}</dd></div>
            @endif
            @if ($place)
                <div class="flex items-center gap-2"><dt class="sr-only">{{ __('Venue') }}</dt><x-site.icon name="map-pin" class="size-4" /><dd class="truncate">{{ $place }}</dd></div>
            @endif
        </dl>
        <div class="mt-4 flex items-center justify-between gap-3 text-[13px]">
            <span class="font-bold {{ $t['entry_fee']['is_paid'] ? 'text-text' : 'text-success' }}">{{ $t['entry_fee']['is_paid'] ? $t['entry_fee']['formatted'] : __('Free') }}</span>
            <span class="text-text-2">{{ SiteFormat::placesLeft($cap['places_left']) }}</span>
        </div>
        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-surface-raised" role="presentation">
            <div class="h-full rounded-full {{ $cap['places_left'] <= 0 ? 'bg-warning' : 'bg-accent' }}" style="width: {{ $filled }}%"></div>
        </div>
    </div>
</a>
