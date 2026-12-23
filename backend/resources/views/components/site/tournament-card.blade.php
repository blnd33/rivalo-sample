@props(['t', 'wide' => false])
@php
    use App\Support\SiteFormat;
    $status = SiteFormat::tournamentStatus($t['status']);
    $countdown = SiteFormat::countdown($t);
    $cap = $t['capacity'];
    $filled = $cap['max_entrants'] > 0 ? min(100, (int) round($cap['reserved'] / $cap['max_entrants'] * 100)) : 0;
    $place = $t['venue_name'] ?: ($t['city'] ?: $t['online_region']);
    $toneText = ['success' => 'text-[#30D158]', 'warning' => 'text-[#FFB340]', 'error' => 'text-[#FF6961]', 'accent' => 'text-[#FF6961]', 'info' => 'text-[#64B5FF]'][$status['tone']] ?? 'text-text-2';
@endphp
{{-- A tournament as a photo card: cover with frosted status, then name, when, where, price and places. --}}
<a href="{{ route('tournaments.show', $t['slug']) }}" {{ $attributes->class(['card card-link group overflow-hidden rounded-[20px] border-0', 'w-[78%] sm:w-80' => ! $wide]) }}>
    <div class="relative aspect-[16/9] overflow-hidden bg-surface-sunken">
        @if ($t['cover_url'])
            <img src="{{ $t['cover_url'] }}" alt="" loading="lazy" decoding="async" class="size-full object-cover transition-transform duration-700 group-hover:scale-[1.04]">
        @else
            <x-site.sport-art :icon="$t['sport']['icon']" :seed="$t['id']" />
        @endif
        <div class="absolute inset-x-0 top-0 flex items-start justify-between gap-2 p-3">
            <span class="glass inline-flex min-h-7 items-center gap-1.5 rounded-full px-2.5 text-[13px] font-semibold">
                <x-site.icon :name="$status['icon'] ?? 'info'" class="size-3.5 {{ $toneText }}" />{{ $status['label'] }}
            </span>
            @if ($t['is_sample_data'])
                <span class="pill pill-warning bg-black/60 backdrop-blur">{{ __('Sample') }}</span>
            @endif
        </div>
        @if ($countdown)
            <span class="glass absolute bottom-3 start-3 inline-flex min-h-7 items-center gap-1.5 rounded-full px-2.5 text-[13px] font-semibold">
                <x-site.icon name="clock" class="size-3.5" />{{ $countdown }}
            </span>
        @endif
    </div>
    <div class="px-4 pb-4 pt-3">
        <p class="t-footnote inline-flex max-w-full items-center gap-1.5 truncate text-text-2">
            <x-site.icon :name="'sport-'.$t['sport']['icon']" class="size-4 text-tint" />{{ $t['discipline']['name'] }}
        </p>
        <h3 class="mt-1 line-clamp-2 text-[17px] font-semibold leading-[22px]">{{ $t['name'] }}</h3>
        <dl class="t-footnote mt-1.5 text-text-2">
            @if ($t['starts_at'])
                <div class="flex items-center gap-1.5"><dt class="sr-only">{{ __('Starts') }}</dt><x-site.icon name="calendar" class="size-3.5" /><dd class="truncate">{{ SiteFormat::dateTime($t['starts_at'], $t['timezone']) }}</dd></div>
            @endif
            @if ($place)
                <div class="flex items-center gap-1.5"><dt class="sr-only">{{ __('Venue') }}</dt><x-site.icon name="map-pin" class="size-3.5" /><dd class="truncate">{{ $place }}</dd></div>
            @endif
        </dl>
        <div class="meter mt-3" role="presentation"><span class="{{ $cap['places_left'] <= 0 ? '!bg-warning' : '' }}" style="width: {{ $filled }}%"></span></div>
        <div class="mt-2 flex items-center justify-between gap-3 text-[13px]">
            <span class="text-text-2">{{ SiteFormat::placesLeft($cap['places_left']) }}</span>
            <span class="font-semibold {{ $t['entry_fee']['is_paid'] ? 'text-text' : 'text-success' }}">{{ $t['entry_fee']['is_paid'] ? $t['entry_fee']['formatted'] : __('Free') }}</span>
        </div>
    </div>
</a>
