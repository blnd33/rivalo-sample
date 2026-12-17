@php
    use App\Support\SiteFormat;
    use Illuminate\Support\Str;

    $description = $a['summary'] ?: Str::limit(trim(preg_replace('/\s+/u', ' ', (string) $a['body'])), 200);
@endphp
<x-site.layout :title="$a['title']" :description="$description" :image="$a['cover_url']" :image-alt="$a['title']" type="article" :back="route('news.index')" :noindex="$a['is_sample_data']">
    <x-slot:head>
        @if ($a['published_at'])<meta property="article:published_time" content="{{ $a['published_at'] }}">@endif
        <meta property="article:section" content="{{ $a['category_label'] }}">
    </x-slot:head>

    <article class="page max-w-3xl py-6 sm:py-10">
        <nav aria-label="{{ __('Breadcrumb') }}" class="t-footnote mb-4 hidden text-text-2 md:block">
            <a href="{{ route('news.index') }}" class="hover:text-text hover:underline">{{ __('News') }}</a>
            <x-site.icon name="chevron-right" class="inline size-3.5 flip-rtl" />
            <a href="{{ route('news.index', ['category' => $a['category']]) }}" class="hover:text-text hover:underline">{{ $a['category_label'] }}</a>
        </nav>

        <header>
            <div class="flex flex-wrap items-center gap-2">
                <span class="pill pill-accent">{{ $a['category_label'] }}</span>
                @if ($a['sport'])<span class="pill pill-neutral"><x-site.icon :name="'sport-'.($a['sport']['icon'] ?? 'controller')" class="size-3.5" />{{ $a['sport']['name'] }}</span>@endif
                @if ($a['is_sample_data'])<span class="pill pill-warning">{{ __('Sample') }}</span>@endif
            </div>
            <h1 class="t-title1 mt-3 md:text-[40px] md:leading-[1.1]">{{ $a['title'] }}</h1>
            @if ($a['summary'])<p class="t-callout mt-3 text-text-2">{{ $a['summary'] }}</p>@endif
            <p class="t-footnote mt-3 text-text-3">
                <time datetime="{{ $a['published_at'] }}">{{ SiteFormat::date($a['published_at']) }}</time>
                · {{ __(':minutes min read', ['minutes' => $a['reading_minutes']]) }}
            </p>
        </header>

        @if ($a['cover_url'])
            <img src="{{ $a['cover_url'] }}" alt="" decoding="async" class="mt-6 aspect-[16/9] w-full rounded-[20px] border border-line object-cover">
        @endif

        @if ($a['is_sample_data'])
            <x-site.alert tone="warning" class="mt-6">{{ __('Sample article for testing. Not real news.') }}</x-site.alert>
        @endif

        <x-site.plain-text :text="$a['body']" class="t-body mt-8" />

        @if ($a['tournament'])
            <a href="{{ route('tournaments.show', $a['tournament']['slug']) }}" class="card card-link mt-10 flex items-center gap-4 p-4">
                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-surface-raised text-accent"><x-site.icon name="trophy" class="size-6" /></span>
                <span class="min-w-0 flex-1">
                    <span class="t-footnote block text-text-2">{{ __('Tournament') }}</span>
                    <span class="t-headline block truncate">{{ $a['tournament']['name'] }}</span>
                </span>
                <x-site.icon name="chevron-right" class="size-5 text-text-3 flip-rtl" />
            </a>
        @endif
    </article>

    @if (count($related))
        <section class="page max-w-3xl pb-6">
            <x-site.section-header :title="__('More news')" :href="route('news.index')" />
            <ul class="grid gap-3">
                @foreach ($related as $r)
                    <li><x-site.news-card :a="$r" /></li>
                @endforeach
            </ul>
        </section>
    @endif
</x-site.layout>
