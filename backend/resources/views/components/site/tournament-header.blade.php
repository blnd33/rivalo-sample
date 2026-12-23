@props(['t', 'active' => 'overview', 'hasFixtures' => true, 'compact' => false])
@php
    use App\Support\SiteFormat;
    $status = SiteFormat::tournamentStatus($t['status']);
    $tabs = [
        'overview' => ['label' => __('Overview'), 'href' => route('tournaments.show', $t['slug'])],
        'fixtures' => ['label' => __('Fixtures'), 'href' => route('tournaments.fixtures', $t['slug'])],
    ];
    if (! $hasFixtures) {
        unset($tabs['fixtures']);
    }
@endphp
{{-- Tournament header. Full: a big cover photo with the name on it and frosted buttons. Compact: name only. --}}
<header {{ $attributes }}>
    @if ($compact)
        <a href="{{ route('tournaments.index') }}" class="-ms-2 mb-2 inline-flex min-h-11 items-center gap-0.5 rounded-full px-2 text-[17px] text-tint hover:opacity-80">
            <x-site.icon name="chevron-left" class="size-5 flip-rtl" stroke-width="2.2" />{{ __('Tournaments') }}
        </a>
    @endif

    @unless ($compact)
        <div class="bleed relative -mt-6 overflow-hidden bg-surface-sunken sm:mt-0 sm:rounded-[28px]">
            <div class="aspect-[4/3] sm:aspect-[21/9]">
                @if ($t['cover_url'])
                    <img src="{{ $t['cover_url'] }}" alt="" fetchpriority="high" decoding="async" class="size-full object-cover">
                @else
                    <x-site.sport-art :icon="$t['sport']['icon']" :seed="$t['id']" />
                @endif
            </div>
            <div class="scrim-top pointer-events-none absolute inset-0"></div>
            <div class="absolute inset-x-0 top-0 flex items-center justify-between p-4">
                <a href="{{ route('tournaments.index') }}" class="glass icon-btn" aria-label="{{ __('Tournaments') }}">
                    <x-site.icon name="chevron-left" class="size-5 flip-rtl" stroke-width="2.4" />
                </a>
                <button type="button" hidden class="glass icon-btn" data-share data-share-title="{{ $t['name'] }}" data-share-url="{{ route('tournaments.show', $t['slug']) }}" data-share-done="{{ __('Link copied') }}">
                    <x-site.icon name="share" class="size-5" /><span data-share-label class="sr-only" aria-live="polite">{{ __('Share') }}</span>
                </button>
            </div>
            <div class="absolute inset-x-0 bottom-0 px-4 pb-4 sm:px-8 sm:pb-7">
                <div class="flex flex-wrap items-center gap-2">
                    <x-site.pill :tone="$status['tone']" :icon="$status['icon']" class="backdrop-blur">{{ $status['label'] }}</x-site.pill>
                    <span class="glass inline-flex min-h-[26px] items-center gap-1.5 rounded-full px-2.5 text-[13px] font-semibold">
                        <x-site.icon :name="'sport-'.$t['sport']['icon']" class="size-3.5" />{{ $t['discipline']['name'] }}
                    </span>
                    @if ($t['is_sample_data'])
                        <x-site.pill tone="warning" class="backdrop-blur">{{ __('Sample data') }}</x-site.pill>
                    @endif
                </div>
                <h1 class="mt-2 text-[30px] font-bold leading-[1.08] tracking-[-0.02em] sm:text-[44px]">{{ $t['name'] }}</h1>
                <p class="t-subhead mt-1 text-white/75">{{ $t['sport']['name'] }}</p>
            </div>
        </div>
    @else
        <div class="flex flex-wrap items-center gap-2">
            <x-site.pill :tone="$status['tone']" :icon="$status['icon']">{{ $status['label'] }}</x-site.pill>
            @if ($t['is_sample_data'])
                <x-site.pill tone="warning">{{ __('Sample data') }}</x-site.pill>
            @endif
        </div>
        <h1 class="t-title2 mt-3">{{ $t['name'] }}</h1>
        <p class="t-subhead mt-1 inline-flex flex-wrap items-center gap-x-2 gap-y-1 text-text-2">
            <span class="inline-flex items-center gap-1.5"><x-site.icon :name="'sport-'.$t['sport']['icon']" class="size-4 text-tint" />{{ $t['sport']['name'] }}</span>
            <span aria-hidden="true">·</span><span>{{ $t['discipline']['name'] }}</span>
        </p>
    @endif

    <x-site.sponsor-strip :sponsors="$t['sponsors'] ?? []" class="mt-4" />

    @if (count($tabs) > 1)
        <nav aria-label="{{ __('Tournament sections') }}" class="segmented mt-5 sm:max-w-sm">
            @foreach ($tabs as $key => $tab)
                <a href="{{ $tab['href'] }}" @if ($active === $key) aria-current="page" @endif>{{ $tab['label'] }}</a>
            @endforeach
        </nav>
    @endif
</header>
