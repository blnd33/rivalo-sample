@php
    $photos = $venue->photoUrls();
    $cover = $venue->coverUrl();
    $map = $venue->mapLink();
@endphp
<x-site.layout :title="$venue->name"
    :description="\Illuminate\Support\Str::limit($venue->description ?: __(':name in :city: opening hours, directions and upcoming tournaments.', ['name' => $venue->name, 'city' => $venue->city ?: 'RIVALO']), 160)"
    :image="$cover" :image-alt="$venue->name">
    <div class="relative isolate">
        <div class="dark-zone relative aspect-[16/9] max-h-[440px] w-full overflow-hidden bg-surface-sunken sm:aspect-[21/9]">
            @if ($cover)
                <img src="{{ $cover }}" alt="" class="size-full object-cover">
            @endif
            <div class="absolute inset-0 bg-gradient-to-t from-[#060A16] via-[#060A16]/40 to-transparent"></div>
            <div class="page absolute inset-x-0 bottom-0 pb-5">
                <p class="t-footnote flex items-center gap-1 text-white/70"><x-site.icon name="map-pin" class="size-3.5" />{{ $venue->city ?: __('Venue') }}</p>
                <h1 class="t-large-title mt-1">{{ $venue->name }}</h1>
            </div>
        </div>

        <div class="page grid gap-8 py-6 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div class="min-w-0 space-y-8">
                @if ($venue->description)
                    <p class="t-body whitespace-pre-line text-text-2">{{ $venue->description }}</p>
                @endif

                @if (count($photos))
                    <section aria-labelledby="venue-photos">
                        <h2 id="venue-photos" class="t-title2 mb-3">{{ __('Photos') }}</h2>
                        <ul class="-mx-4 flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 pb-2 sm:mx-0 sm:grid sm:grid-cols-3 sm:overflow-visible sm:px-0">
                            @foreach ($photos as $url)
                                <li class="w-[78%] shrink-0 snap-start sm:w-auto">
                                    <a href="{{ $url }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-[16px] bg-surface-sunken">
                                        <img src="{{ $url }}" alt="{{ __('Photo :n of :name', ['n' => $loop->iteration, 'name' => $venue->name]) }}" loading="lazy" decoding="async" class="aspect-[4/3] w-full object-cover">
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section aria-labelledby="venue-upcoming">
                    <h2 id="venue-upcoming" class="t-title2 mb-3">{{ __('Upcoming tournaments') }}</h2>
                    @if (count($upcoming))
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach ($upcoming as $t)
                                <x-site.tournament-card :t="$t" :wide="true" />
                            @endforeach
                        </div>
                    @else
                        <p class="t-subhead text-text-2">{{ __('Nothing scheduled here yet. Check back soon.') }}</p>
                    @endif
                </section>

                @if (count($past))
                    <section aria-labelledby="venue-past">
                        <h2 id="venue-past" class="t-title2 mb-3">{{ __('Recent tournaments') }}</h2>
                        <ul class="card divide-y divide-separator">
                            @foreach ($past as $t)
                                <li>
                                    <a href="{{ route('tournaments.show', $t['slug']) }}" class="flex min-h-14 items-center gap-3 px-4 py-2 hover:bg-ink/5">
                                        <x-site.icon name="trophy" class="size-5 shrink-0 text-text-2" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate font-semibold">{{ $t['name'] }}</span>
                                            <span class="t-footnote block truncate text-text-3">{{ $t['discipline']['name'] }}@if ($t['starts_at']) · {{ \App\Support\SiteFormat::date($t['starts_at'], $t['timezone'] ?? null) }}@endif</span>
                                        </span>
                                        <x-site.icon name="chevron-right" class="size-5 text-text-3 flip-rtl" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            <aside class="space-y-4">
                <div class="card p-4">
                    @if ($venue->address)
                        <p class="t-footnote text-text-2">{{ __('Address') }}</p>
                        <p class="t-body mt-0.5">{{ $venue->address }}@if ($venue->city), {{ $venue->city }}@endif</p>
                    @endif
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($map)
                            <a href="{{ $map }}" target="_blank" rel="noopener" class="btn btn-primary btn-compact">
                                <x-site.icon name="map-pin" class="size-4" />{{ __('Directions') }}
                            </a>
                        @endif
                        @if ($venue->phone)
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $venue->phone) }}" class="btn btn-secondary btn-compact" dir="ltr">{{ $venue->phone }}</a>
                        @endif
                        <button type="button" class="btn btn-secondary btn-compact" hidden data-share data-share-done="{{ __('Link copied') }}">
                            <x-site.icon name="share" class="size-4" /><span data-share-label>{{ __('Share') }}</span>
                        </button>
                    </div>
                </div>
                @if ($venue->opening_hours)
                    <div class="card p-4">
                        <p class="t-footnote flex items-center gap-1.5 text-text-2"><x-site.icon name="clock" class="size-4" />{{ __('Opening hours') }}</p>
                        <p class="t-body mt-1 whitespace-pre-line">{{ $venue->opening_hours }}</p>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</x-site.layout>
