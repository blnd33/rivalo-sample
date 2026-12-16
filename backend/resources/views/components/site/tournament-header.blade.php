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
<header {{ $attributes }}>
    <a href="{{ route('tournaments.index') }}" class="t-subhead -ms-2 mb-3 inline-flex min-h-11 items-center gap-1 rounded-full px-2 font-semibold text-text-2 hover:text-text">
        <x-site.icon name="chevron-left" class="size-4 flip-rtl" />{{ __('Tournaments') }}
    </a>

    @unless ($compact)
        <div class="relative mb-6 aspect-[16/9] overflow-hidden rounded-[var(--radius-lg)] border border-line bg-surface-sunken sm:aspect-[21/9]">
            @if ($t['cover_url'])
                <img src="{{ $t['cover_url'] }}" alt="" fetchpriority="high" decoding="async" class="size-full object-cover">
            @else
                <x-site.sport-art :icon="$t['sport']['icon']" :seed="$t['id']" />
            @endif
        </div>
    @endunless

    <div class="flex flex-wrap items-center gap-2">
        <x-site.pill :tone="$status['tone']" :icon="$status['icon']">{{ $status['label'] }}</x-site.pill>
        @if ($t['is_sample_data'])
            <x-site.pill tone="warning">{{ __('Sample data') }}</x-site.pill>
        @endif
    </div>
    <h1 @class(['mt-3', 't-title1' => ! $compact, 't-title2' => $compact])>{{ $t['name'] }}</h1>
    <p class="t-subhead mt-2 inline-flex flex-wrap items-center gap-x-2 gap-y-1 text-text-2">
        <span class="inline-flex items-center gap-1.5"><x-site.icon :name="'sport-'.$t['sport']['icon']" class="size-4 text-accent" />{{ $t['sport']['name'] }}</span>
        <span aria-hidden="true">·</span><span>{{ $t['discipline']['name'] }}</span>
    </p>

    @if (count($tabs) > 1)
        <nav aria-label="{{ __('Tournament sections') }}" class="mt-6 flex gap-6 border-b border-line">
            @foreach ($tabs as $key => $tab)
                <a href="{{ $tab['href'] }}" @if ($active === $key) aria-current="page" @endif
                   @class(['-mb-px inline-flex min-h-11 items-center border-b-2 text-[15px] font-semibold',
                       'border-accent text-text' => $active === $key,
                       'border-transparent text-text-2 hover:text-text' => $active !== $key])>
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </nav>
    @endif
</header>
