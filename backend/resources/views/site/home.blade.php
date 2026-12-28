@php use App\Support\SiteFormat; @endphp
<x-site.layout :description="__('Join local tournaments in football, padel, cue sports and e-sports. Points come only from approved results.')">
    <div class="page space-y-10 pt-5 md:space-y-14 md:pt-8">

        {{-- Welcome (signed out) or the player's next step (signed in) --}}
        @guest
            <section class="dark-zone relative -mx-4 -mt-5 overflow-hidden bg-[#040814] px-5 pb-10 pt-14 sm:mx-0 sm:mt-0 sm:rounded-[32px] sm:px-10 md:px-14 md:py-20 fade-up">
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(55%_80%_at_15%_-10%,rgb(52_120_255/0.55),transparent_62%),radial-gradient(45%_70%_at_95%_0%,rgb(39_99_230/0.5),transparent_60%),radial-gradient(90%_60%_at_50%_120%,rgb(20_50_130/0.4),transparent_70%)]" aria-hidden="true"></div>
                <svg class="pointer-events-none absolute inset-0 size-full opacity-[0.16]" viewBox="0 0 400 300" preserveAspectRatio="xMidYMid slice" fill="none" stroke="#fff" stroke-width="1.2" aria-hidden="true">
                    <path d="M40 300 L170 120 H230 L360 300" /><path d="M200 120 V300" /><path d="M105 210 H295" />
                </svg>
                <div class="relative max-w-2xl">
                    <p class="text-[15px] font-semibold text-[#8DB7FF]">{{ __('Play. Win. Rise.') }}</p>
                    <h1 class="mt-2 text-[40px] font-bold leading-[1.05] tracking-[-0.025em] md:text-[60px]">{{ __('Your game. Your rival.') }}</h1>
                    <p class="t-callout mt-4 max-w-xl text-white/75">{{ __('Join local tournaments in football, padel, cue sports and e-sports. Points come only from approved results.') }}</p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="{{ route('register') }}" class="btn btn-primary btn-pill">{{ __('Create account') }}</a>
                        <a href="{{ route('login') }}" class="btn btn-secondary btn-pill">{{ __('Sign in') }}</a>
                    </div>
                </div>
            </section>
        @else
            <section class="fade-up">
                <p class="t-footnote font-semibold text-text-2">{{ now($user->timezone ?? config('app.timezone'))->translatedFormat('l j F') }}</p>
                <h1 class="t-large-title mt-0.5 md:text-[44px] md:leading-[1.05]">{{ __('Hi, :name', ['name' => $user->display_name ?: '@'.$user->username]) }}</h1>

                @if ($next)
                    @php
                        $t = $next['tournament'];
                        $status = SiteFormat::tournamentStatus($t['status']);
                        $countdown = SiteFormat::countdown($t);
                    @endphp
                    <h2 class="sr-only">{{ __('Your next tournament') }}</h2>
                    <div class="dark-zone group relative mt-5 overflow-hidden rounded-[24px] bg-surface-sunken shadow-[0_18px_40px_var(--shadow-soft)]">
                        <div class="aspect-[4/3] sm:aspect-[21/9]">
                            @if ($t['cover_url'])
                                <img src="{{ $t['cover_url'] }}" alt="" class="size-full object-cover transition-transform duration-700 group-hover:scale-[1.02]">
                            @else
                                <x-site.sport-art :icon="$t['sport']['icon']" :seed="$t['id']" class="absolute inset-0" />
                            @endif
                        </div>
                        <a href="{{ route('tournaments.show', $t['slug']) }}" class="absolute inset-0" tabindex="-1" aria-hidden="true"></a>
                        <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(180deg,rgb(0_0_0/0.2)_0%,rgb(0_0_0/0)_30%,rgb(0_0_0/0.88)_100%)] sm:bg-[linear-gradient(90deg,rgb(0_0_0/0.88)_0%,rgb(0_0_0/0.45)_55%,rgb(0_0_0/0)_100%)]"></div>
                        <div class="pointer-events-none absolute start-4 top-4 flex flex-wrap gap-2">
                            @if ($countdown)
                                <span class="glass inline-flex min-h-7 items-center gap-1.5 rounded-full px-3 text-[13px] font-semibold"><x-site.icon name="clock" class="size-3.5" />{{ $countdown }}</span>
                            @endif
                            @if ($next['registration_status'] === 'waitlisted')
                                <x-site.pill tone="warning" icon="clock" class="backdrop-blur">{{ __('Waitlist #:position', ['position' => $next['waitlist_position']]) }}</x-site.pill>
                            @else
                                <x-site.pill tone="success" icon="check" class="backdrop-blur">{{ __('Reserved') }}</x-site.pill>
                            @endif
                        </div>
                        <div class="pointer-events-none absolute inset-x-0 bottom-0 flex flex-wrap items-end gap-3 p-4 sm:max-w-xl sm:p-8">
                            <div class="min-w-0 flex-1">
                                <p class="text-[13px] font-semibold text-[#8DB7FF]">{{ __('Your next tournament') }} · {{ SiteFormat::dateTime($t['starts_at'], $t['timezone']) ?? __('To be announced') }}</p>
                                <a href="{{ route('tournaments.show', $t['slug']) }}" class="pointer-events-auto mt-1 block text-[24px] font-bold leading-tight tracking-[-0.01em] hover:underline sm:text-[36px]">{{ $t['name'] }}</a>
                                <p class="t-subhead mt-1 text-white/75">{{ $t['discipline']['name'] }}@if ($t['venue_name']) · {{ $t['venue_name'] }}@endif</p>
                            </div>
                            @if (($next['entry_id'] ?? null) && $next['registration_status'] === 'reserved')
                                <a href="{{ route('me.ticket', $next['entry_id']) }}" class="btn btn-light btn-compact pointer-events-auto min-h-10"><x-site.icon name="check-circle" class="size-4" />{{ __('Check-in code') }}</a>
                            @endif
                        </div>
                    </div>
                @elseif (! $hasSports)
                    <div class="card mt-5 flex flex-col gap-4 rounded-[20px] p-5 sm:flex-row sm:items-center">
                        <span class="icon-tile tile-red size-12 rounded-[12px]"><x-site.icon name="trophy" class="!size-6" /></span>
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

        {{-- Sport shortcuts: round coloured buttons --}}
        @if ($sports->isNotEmpty())
            @php
                $sportColors = ['football' => 'from-[#34A853] to-[#174A1B]', 'padel' => 'from-[#2F8CFF] to-[#0D4A8C]', 'cue' => 'from-[#E0161E] to-[#6E0F0F]', 'controller' => 'from-[#9B4DFF] to-[#3E0F57]'];
            @endphp
            <section aria-labelledby="sports-title">
                <h2 id="sports-title" class="sr-only">{{ __('Browse by sport') }}</h2>
                <div class="rail -mx-4 scroll-px-4 justify-between gap-2 px-4 sm:mx-0 sm:justify-start sm:gap-8 sm:px-0">
                    @foreach ($sports as $sport)
                        <a href="{{ route('tournaments.index', ['sport' => $sport->slug]) }}" class="group flex w-[76px] flex-col items-center gap-2 text-center sm:w-24">
                            <span class="inline-flex size-16 items-center justify-center rounded-full bg-gradient-to-br {{ $sportColors[$sport->icon] ?? 'from-[#5F6D8C] to-[#2A3656]' }} text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.2)] transition-transform group-hover:scale-105 group-active:scale-95 sm:size-20">
                                <x-site.icon :name="'sport-'.$sport->icon" class="size-8 sm:size-9" />
                            </span>
                            <span class="text-[13px] font-medium leading-tight">{{ $sport->localizedName() }}</span>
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
