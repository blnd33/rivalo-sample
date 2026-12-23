<x-site.layout :title="__('Photos · :name', ['name' => $t['name']])" :description="__('Photos from :name.', ['name' => $t['name']])"
    :image="$t['photos'][0]['url'] ?? $t['cover_url']" :image-alt="$t['name']">
    <div class="page py-6 sm:py-8">
        <a href="{{ route('tournaments.show', $t['slug']) }}" class="t-subhead inline-flex items-center gap-1 text-text-2 hover:text-text">
            <x-site.icon name="chevron-left" class="size-4 flip-rtl" />{{ $t['name'] }}
        </a>
        <h1 class="t-title1 mt-2">{{ __('Photos') }}</h1>
        @if (empty($t['photos']))
            <x-site.empty-state icon="sparkles" class="mt-8" :title="__('No photos yet')" :body="__('Photos from the event appear here after the organizers add them.')" />
        @else
            <ul class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($t['photos'] as $photo)
                    <li>
                        <a href="{{ route('tournaments.photo', [$t['slug'], $photo['id']]) }}" class="block overflow-hidden rounded-[14px] bg-surface-sunken">
                            <img src="{{ $photo['url'] }}" alt="{{ $photo['caption'] ?? __('Photo :n', ['n' => $loop->iteration]) }}" loading="lazy" decoding="async" class="aspect-square w-full object-cover">
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-site.layout>
