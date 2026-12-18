@php use App\Support\SiteFormat; @endphp
<x-site.layout :description="__('Join local tournaments in football, padel, cue sports and e-sports. Points come only from approved results.')">
    <div class="page space-y-12 pt-5 md:space-y-16 md:pt-8">

        {{-- Featured news slider --}}
        @if (count($featured))
            <section aria-roledescription="carousel" aria-label="{{ __('Featured news') }}" data-slider class="fade-up">
                <div class="rail gap-3" data-slider-track tabindex="0">
                    @foreach ($featured as $i => $article)
                        <x-site.news-card :a="$article" layout="featured" class="w-full" role="group" aria-roledescription="slide"
                                          aria-label="{{ __(':current of :total', ['current' => $i + 1, 'total' => count($featured)]) }}" />
                    @endforeach
                </div>
                @if (count($featured) > 1)
                    <div class="mt-3 flex justify-center gap-1" data-slider-dots>
                        @foreach ($featured as $i => $article)
                            <button type="button" class="group inline-flex size-6 items-center justify-center" data-slide-to="{{ $i }}"
                                    aria-label="{{ __('Show story :number', ['number' => $i + 1]) }}" @if ($i === 0) aria-current="true" @endif>
                                <span class="h-1.5 w-1.5 rounded-full bg-line-strong transition-all group-aria-[current=true]:w-5 group-aria-[current=true]:bg-accent"></span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- Welcome (signed out) or the player's next step (signed in) --}}
        @guest
            <section class="card relative overflow-hidden px-6 py-8 md:px-10 md:py-12">
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(90%_120%_at_100%_0%,rgb(188_2_2/0.35),transparent_60%)]"></div>
                <div class="relative max-w-2xl">
                    <p class="t-eyebrow text-accent">{{ __('Play. Win. Rise.') }}</p>
                    <h1 class="t-large-title mt-3 md:text-[48px] md:leading-[1.05]">{{ __('Your game. Your rival.') }}</h1>
                    <p class="t-callout mt-4 text-text-2">{{ __('Join local tournaments in football, padel, cue sports and e-sports. Points come only from approved results.') }}</p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="{{ route('register') }}" class="btn btn-primary">{{ __('Create account') }}</a>
                        <a href="{{ route('login') }}" class="btn btn-secondary">{{ __('Sign in') }}</a>
                    </div>
                </div>
            </section>
        @else
            <section>
                <h1 class="t-title1">{{ __('Hi, :name', ['name' => $user->display_name ?: '@'.$user->username]) }}</h1>

                @if ($next)
                    @php
                        $t = $next['tournament'];
                        $status = SiteFormat::tournamentStatus($t['status']);
                        $countdown = SiteFormat::countdown($t);
                    @endphp
                    <p class="t-eyebrow mb-3 mt-6 text-text-3">{{ __('Your next tournament') }}</p>
                    <a href="{{ route('tournaments.show', $t['slug']) }}" class="card card-link group grid overflow-hidden md:grid-cols-[minmax(0,5fr)_minmax(0,4fr)]">
                        <div class="relative aspect-[16/9] bg-surface-sunken md:aspect-auto md:min-h-64">
                            @if ($t['cover_url'])
                                <img src="{{ $t['cover_url'] }}" alt="" class="absolute inset-0 size-full object-cover">
                            @else
                                <x-site.sport-art :icon="$t['sport']['icon']" :seed="$t['id']" class="absolute inset-0" />
                            @endif
                        </div>
                        <div class="flex flex-col p-5 md:p-7">
                            <div class="flex flex-wrap gap-2">
                                <x-site.pill :tone="$status['tone']" :icon="$status['icon']">{{ $status['label'] }}</x-site.pill>
                                @if ($next['registration_status'] === 'waitlisted')
                                    <x-site.pill tone="warning" icon="clock">{{ __('Waitlist #:position', ['position' => $next['waitlist_position']]) }}</x-site.pill>
                                @else
                                    <x-site.pill tone="success" icon="check">{{ __('Reserved') }}</x-site.pill>
                                @endif
                            </div>
                            <h2 class="t-title2 mt-4">{{ $t['name'] }}</h2>
                            <p class="t-subhead mt-1 text-text-2">{{ $t['discipline']['name'] }}@if ($t['venue_name']) · {{ $t['venue_name'] }}@endif</p>
                            <div class="mt-auto flex flex-wrap items-end justify-between gap-3 pt-6">
                                <div>
                                    <p class="t-footnote text-text-3">{{ __('Starts') }}</p>
                                    <p class="t-headline">{{ SiteFormat::dateTime($t['starts_at'], $t['timezone']) ?? __('To be announced') }}</p>
                                </div>
                                @if ($countdown)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-accent/50 bg-accent/10 px-3 py-1.5 text-[13px] font-bold text-accent">
                                        <x-site.icon name="clock" class="size-4" />{{ $countdown }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </a>
                @elseif (! $hasSports)
                    <div class="card mt-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
                        <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-full bg-surface-raised text-accent"><x-site.icon name="trophy" /></span>
                        <div class="flex-1">
                            <h2 class="t-headline">{{ __('Pick your sports') }}</h2>
                            <p class="t-subhead mt-0.5 text-text-2">{{ __('Select what you play to see relevant tournaments.') }}</p>
                        </div>
                        <a href="{{ route('onboarding.sports') }}" class="btn btn-primary btn-compact">{{ __('Choose sports') }}</a>
                    </div>
                @else
                    <p class="t-callout mt-2 text-text-2">{{ __("You haven't registered for a tournament yet.") }}</p>
                @endif
            </section>
        @endguest

        {{-- Sport shortcuts --}}
        @if ($sports->isNotEmpty())
            <section>
                <x-site.section-header :title="__('Browse by sport')" />
                <div class="rail -mx-4 scroll-px-4 px-4 sm:mx-0 sm:grid sm:grid-cols-[repeat(var(--n),minmax(0,1fr))] sm:px-0" style="--n: {{ min(4, $sports->count()) }}">
                    @foreach ($sports as $sport)
                        <a href="{{ route('tournaments.index', ['sport' => $sport->slug]) }}" class="card card-link flex w-36 flex-col items-center gap-3 px-3 py-5 text-center sm:w-auto">
                            <span class="inline-flex size-14 items-center justify-center rounded-full border border-line-strong bg-surface-raised text-accent">
                                <x-site.icon :name="'sport-'.$sport->icon" class="size-7" />
                            </span>
                            <span class="t-headline">{{ $sport->localizedName() }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Registration open --}}
        @if (count($openNow))
            <section>
                <x-site.section-header :title="__('Registration open')" :subtitle="__('Places are going. Grab yours.')" :href="route('tournaments.index', ['open' => 1])" />
                <div class="rail -mx-4 scroll-px-4 px-4 sm:mx-0 sm:scroll-px-0 sm:px-0">
                    @foreach ($openNow as $t)
                        <x-site.tournament-card :t="$t" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Upcoming (for the player's sports when they chose some) --}}
        <section>
            <x-site.section-header :title="$hasSports ? __('Upcoming for you') : __('Upcoming tournaments')" :href="count($upcoming) ? route('tournaments.index', $hasSports ? ['scope' => 'for_me'] : []) : null" />
            @if (count($upcoming))
                <div class="rail -mx-4 scroll-px-4 px-4 sm:mx-0 sm:scroll-px-0 sm:px-0">
                    @foreach ($upcoming as $t)
                        <x-site.tournament-card :t="$t" />
                    @endforeach
                </div>
            @elseif (! count($openNow))
                <x-site.empty-state icon="calendar" :title="__('Nothing scheduled yet')" :body="$hasSports ? __('New tournaments for your sports will appear here.') : __('New tournaments will appear here as soon as they are announced.')" />
            @else
                <p class="t-callout text-text-2">{{ __('All upcoming tournaments are open for registration above.') }}</p>
            @endif
        </section>

        {{-- From the store: RIVALO's products and the shops' (hidden while the store is closed or empty) --}}
        @if (count($products))
            <section>
                <x-site.section-header :title="__('From the store')" :subtitle="__('Jerseys and gear from RIVALO and local shops. Pay in cash.')" :href="route('store.index')" />
                <ul class="rail -mx-4 scroll-px-4 px-4 sm:mx-0 sm:scroll-px-0 sm:px-0">
                    @foreach ($products as $p)
                        <li class="flex w-40 sm:w-52"><x-site.product-card :p="$p" class="w-full" /></li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Latest news --}}
        @if (count($latestNews))
            <section>
                <x-site.section-header :title="__('Latest news')" :href="url('/news')" />
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($latestNews as $article)
                        <x-site.news-card :a="$article" />
                    @endforeach
                </div>
            </section>
        @endif

        <p class="t-footnote flex items-start gap-2 pb-4 text-text-3 md:hidden">
            <x-site.icon name="shield" class="size-4 shrink-0" />
            {{ __('Points come only from approved RIVALO results. No betting, no wallets, no purchasable points.') }}
        </p>
    </div>
</x-site.layout>
