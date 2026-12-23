@php
    // Filters keep each other: switching category keeps the sport and the other way round.
    $link = fn (array $change) => route('news.index', array_filter(array_merge([
        'category' => $category,
        'sport' => $sport?->slug,
    ], $change)));
    $title = $sport ? __(':sport news', ['sport' => $sport->localizedName()]) : __('News');
@endphp
<x-site.layout :title="$title"
    :description="__('Announcements, results and guides from RIVALO tournaments.')"
    :noindex="$page->currentPage() > 1">
    <div class="page py-6 sm:py-10">
        <header class="mb-6">
            <h1 class="t-large-title">{{ $title }}</h1>
            <p class="t-subhead mt-2 text-text-2">{{ __('Announcements, results and guides from RIVALO tournaments.') }}</p>
        </header>

        <nav aria-label="{{ __('Categories') }}" class="rail -mx-4 mb-4 flex scroll-px-4 gap-2 overflow-x-auto px-4 sm:mx-0 sm:scroll-px-0 sm:px-0">
            <a href="{{ $link(['category' => null]) }}" class="chip shrink-0" @if (! $category) aria-current="page" @endif>{{ __('All news') }}</a>
            @foreach ($categories as $c)
                <a href="{{ $link(['category' => $c->value]) }}" class="chip shrink-0" @if ($category === $c->value) aria-current="page" @endif>{{ $c->label() }}</a>
            @endforeach
        </nav>

        <div class="rail -mx-4 mb-8 flex scroll-px-4 gap-2 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:scroll-px-0 sm:px-0" role="group" aria-label="{{ __('Filter') }}">
            <a href="{{ $link(['sport' => null]) }}" class="chip shrink-0" @if (! $sport) aria-current="true" @endif>{{ __('All sports') }}</a>
            @foreach ($sports as $s)
                <a href="{{ $link(['sport' => $s->slug]) }}" class="chip shrink-0" @if ($sport?->is($s)) aria-current="true" @endif>
                    <x-site.icon :name="'sport-'.$s->icon" class="size-4" />{{ $s->localizedName() }}
                </a>
            @endforeach
        </div>

        @if (count($articles))
            <ul class="grid gap-4 md:grid-cols-2">
                @foreach ($articles as $a)
                    <li class="flex"><x-site.news-card :a="$a" class="w-full" /></li>
                @endforeach
            </ul>
            <x-site.pager :page="$page" />
        @else
            <x-site.empty-state icon="news"
                :title="$category || $sport ? __('No news here yet') : __('No news yet')"
                :body="$category || $sport ? __('Try another category or show all news.') : __('Announcements and results appear here. Check back soon.')">
                @if ($category || $sport)
                    <a href="{{ route('news.index') }}" class="btn btn-secondary">{{ __('Show all news') }}</a>
                @endif
            </x-site.empty-state>
        @endif
    </div>
</x-site.layout>
