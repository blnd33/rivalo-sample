{{-- Photo gallery (GalleryService): a strip of photos on the tournament page. --}}
@if (! empty($t['photos']))
    @php $shown = array_slice($t['photos'], 0, 8); $more = count($t['photos']) - count($shown); @endphp
    <section id="photos" aria-labelledby="photos-title" class="mt-6">
        <div class="mb-3 flex items-baseline justify-between gap-3">
            <h2 id="photos-title" class="t-title2">{{ __('Photos') }}</h2>
            <a href="{{ route('tournaments.photos', $t['slug']) }}" class="t-subhead text-tint hover:opacity-80">
                {{ trans_choice('See all :count photo|See all :count photos', count($t['photos']), ['count' => count($t['photos'])]) }}
            </a>
        </div>
        <ul class="grid grid-cols-3 gap-1.5 sm:grid-cols-4 sm:gap-2">
            @foreach ($shown as $photo)
                <li @class(['relative', 'col-span-2 row-span-2' => $loop->first])>
                    <a href="{{ route('tournaments.photo', [$t['slug'], $photo['id']]) }}" class="block overflow-hidden rounded-[12px] bg-surface-sunken">
                        <img src="{{ $photo['url'] }}" alt="{{ $photo['caption'] ?? __('Photo :n', ['n' => $loop->iteration]) }}" loading="lazy" decoding="async"
                            class="aspect-square w-full object-cover transition-transform duration-500 hover:scale-[1.04]">
                    </a>
                    @if ($loop->last && $more > 0)
                        <a href="{{ route('tournaments.photos', $t['slug']) }}" class="absolute inset-0 flex items-center justify-center rounded-[12px] bg-black/60 text-[20px] font-bold">+{{ $more }}</a>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
