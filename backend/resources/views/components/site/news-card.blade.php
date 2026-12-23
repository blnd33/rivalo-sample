@props(['a', 'layout' => 'row'])
@php use App\Support\SiteFormat; @endphp
@if ($layout === 'row')
    <a href="{{ url('/news/'.$a['slug']) }}" {{ $attributes->class('card card-link flex gap-4 p-3') }}>
        <div class="relative aspect-square w-24 shrink-0 overflow-hidden rounded-[10px] bg-surface-sunken sm:w-28">
            @if ($a['cover_url'])
                <img src="{{ $a['cover_url'] }}" alt="" loading="lazy" decoding="async" class="size-full object-cover">
            @else
                <x-site.sport-art :icon="$a['sport']['icon'] ?? null" :seed="$a['id']" />
            @endif
        </div>
        <div class="min-w-0 flex-1 py-1">
            <p class="t-eyebrow text-tint">{{ $a['category_label'] }}</p>
            <h3 class="t-headline mt-1.5 line-clamp-2">{{ $a['title'] }}</h3>
            <p class="t-footnote mt-1.5 text-text-3">
                {{ SiteFormat::date($a['published_at']) }} · {{ __(':minutes min read', ['minutes' => $a['reading_minutes']]) }}
                @if ($a['is_sample_data']) · <span class="text-warning">{{ __('Sample') }}</span>@endif
            </p>
        </div>
    </a>
@else
    {{-- Featured slide --}}
    <a href="{{ url('/news/'.$a['slug']) }}" {{ $attributes->class('group relative block overflow-hidden rounded-[24px] border border-separator bg-surface-sunken') }}>
        <div class="aspect-[4/5] sm:aspect-[16/9] md:aspect-[21/9]">
            @if ($a['cover_url'])
                <img src="{{ $a['cover_url'] }}" alt="" decoding="async" class="size-full object-cover transition-transform duration-700 group-hover:scale-[1.02]">
            @else
                <x-site.sport-art :icon="$a['sport']['icon'] ?? null" :seed="$a['id']" />
            @endif
        </div>
        <div class="absolute inset-0 bg-gradient-to-t from-black via-black/40 to-transparent"></div>
        <div class="absolute inset-x-0 bottom-0 p-5 md:p-8">
            <div class="flex flex-wrap items-center gap-2">
                <span class="pill pill-accent bg-black/60">{{ $a['category_label'] }}</span>
                @if ($a['is_sample_data'])<span class="pill pill-warning bg-black/60">{{ __('Sample') }}</span>@endif
            </div>
            <h3 class="t-title1 mt-3 max-w-3xl line-clamp-3 md:text-[36px] md:leading-[1.15]">{{ $a['title'] }}</h3>
            @if ($a['summary'])<p class="t-callout mt-2 line-clamp-2 max-w-2xl text-text-2">{{ $a['summary'] }}</p>@endif
            <p class="t-footnote mt-3 text-text-2">{{ SiteFormat::date($a['published_at']) }} · {{ __(':minutes min read', ['minutes' => $a['reading_minutes']]) }}</p>
        </div>
    </a>
@endif
