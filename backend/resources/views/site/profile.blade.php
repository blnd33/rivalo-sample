@php
    use App\Support\SiteFormat;

    $name = $p['display_name'] ?: '@'.$p['username'];
    $self = $p['viewer']['is_self'] ?? false;
    $roles = ['captain' => __('Captain'), 'member' => __('Member'), 'substitute' => __('Substitute')];
    $hiddenNote = __('Hidden by this player\'s privacy settings.');
@endphp
<x-site.layout :title="$name"
    :description="__(':name on RIVALO: sports, teams and tournament results.', ['name' => $name])"
    :image="$p['avatar_url']" :image-alt="$name" type="profile">
    <x-slot:head><meta property="profile:username" content="{{ $p['username'] }}"></x-slot:head>
    <div class="page max-w-3xl py-6 sm:py-10">
        @if ($self)
            <x-site.alert tone="info" class="mb-6">{{ __('This is how other people see your profile.') }}</x-site.alert>
        @endif

        <header class="flex items-center gap-4">
            <x-site.avatar :url="$p['avatar_url']" :name="$p['username']" size="88" />
            <div class="min-w-0">
                <h1 class="t-title1 break-words">{{ $name }}</h1>
                @if ($p['display_name'])<p class="t-subhead text-text-2">{{ '@'.$p['username'] }}</p>@endif
                <p class="t-footnote mt-1 flex flex-wrap gap-x-3 text-text-3">
                    @if ($p['city'])<span class="inline-flex items-center gap-1"><x-site.icon name="map-pin" class="size-3.5" />{{ $p['city'] }}</span>@endif
                    @if ($p['member_since'])<span>{{ __('Member since :date', ['date' => SiteFormat::month($p['member_since'])]) }}</span>@endif
                </p>
            </div>
        </header>

        @unless ($self)
            <x-site.follow-button type="player" :target="$p['username']" :following="$follow['following']" :count="$follow['count']" class="mt-4" />
        @else
            <p class="t-footnote mt-3 text-text-2">{{ trans_choice(':count follower|:count followers', $follow['count'], ['count' => number_format($follow['count'])]) }}</p>
        @endunless
        @error('follow')<x-site.alert tone="error" class="mt-3">{{ $message }}</x-site.alert>@enderror

        @if ($p['stats'] !== null)
            <x-site.player-stats :stats="$p['stats']" class="mt-6" />
        @endif

        <div class="mt-4 flex flex-wrap gap-2">
            @if ($p['stats'] !== null)
                <a href="{{ route('profile.stats', $p['username']) }}" class="btn btn-secondary btn-compact">
                    <x-site.icon name="rankings" class="size-4" />{{ __('All stats') }}
                </a>
            @endif
            @if (auth()->check() && ! $self && auth()->user()->username)
                <a href="{{ route('profile.h2h', [auth()->user()->username, $p['username']]) }}" class="btn btn-secondary btn-compact">
                    <x-site.icon name="bracket" class="size-4" />{{ __('Head-to-head with you') }}
                </a>
            @endif
        </div>

        <section aria-labelledby="sports" class="mt-8">
            <h2 id="sports" class="t-title2 mb-3">{{ __('Sports') }}</h2>
            @if (count($p['disciplines']))
                <ul class="flex flex-wrap gap-2">
                    @foreach ($p['disciplines'] as $d)
                        <li class="pill pill-neutral">{{ ($d['sport_name'] ?? null) ? $d['sport_name'].' · '.$d['name'] : $d['name'] }}</li>
                    @endforeach
                </ul>
            @else
                <p class="t-subhead text-text-2">{{ __('No sports chosen yet.') }}</p>
            @endif
        </section>

        <section aria-labelledby="teams" class="mt-8">
            <h2 id="teams" class="t-title2 mb-3">{{ __('Teams') }}</h2>
            @if ($p['teams'] === null)
                <p class="t-subhead text-text-2">{{ $hiddenNote }}</p>
            @elseif (count($p['teams']))
                <ul class="card divide-y divide-separator">
                    @foreach ($p['teams'] as $team)
                        <li>
                            <a href="{{ route('teams.show', $team['slug']) }}" class="flex min-h-14 items-center gap-3 px-4 py-2 hover:bg-white/5">
                                <x-site.avatar :url="$team['logo_url']" :name="$team['name']" size="40" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-semibold">{{ $team['name'] }}</span>
                                    <span class="t-footnote block truncate text-text-3">{{ $team['sport'] }}</span>
                                </span>
                                <span class="pill pill-neutral">{{ $roles[$team['role']] ?? $team['role'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="t-subhead text-text-2">{{ __('Not in a team yet.') }}</p>
            @endif
        </section>

        <section aria-labelledby="badges" class="mt-8">
            <h2 id="badges" class="t-title2 mb-3">{{ __('Achievements') }}</h2>
            @if ($p['badges'] === null)
                <p class="t-subhead text-text-2">{{ $hiddenNote }}</p>
            @elseif (count($p['badges']) || ! empty($p['player_of_the_tournament']))
                @if (! empty($p['player_of_the_tournament']))
                    <ul class="mb-3 grid gap-3 sm:grid-cols-2" aria-label="{{ __('Player of the tournament') }}">
                        @foreach ($p['player_of_the_tournament'] as $award)
                            <li>
                                <a href="{{ route('tournaments.show', $award['slug']) }}#mvp" class="card card-link flex gap-3 bg-[radial-gradient(120%_120%_at_0%_0%,rgba(255,214,10,.16),transparent_60%)] p-4">
                                    <x-site.icon name="star" class="mt-0.5 size-6 shrink-0 text-gold" />
                                    <div class="min-w-0">
                                        <h3 class="t-headline">{{ __('Player of the tournament') }}</h3>
                                        <p class="t-subhead mt-0.5 truncate text-text-2">{{ $award['name'] }}</p>
                                        <p class="t-footnote mt-1 text-text-3">{{ trans_choice(':count vote|:count votes', $award['votes'], ['count' => $award['votes']]) }} · {{ SiteFormat::date($award['decided_at']) }}</p>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach ($p['badges'] as $b)
                        {{-- The player-of-the-tournament badge is shown by the cards above, one per tournament. --}}
                        @continue($b['key'] === \App\Services\MvpService::BADGE_KEY && ! empty($p['player_of_the_tournament']))
                        <li class="card flex gap-3 p-4">
                            <x-site.icon name="medal" class="mt-0.5 size-6 shrink-0 text-gold" />
                            <div class="min-w-0">
                                <h3 class="t-headline">{{ $b['name'] }}</h3>
                                @if ($b['description'])<p class="t-subhead mt-0.5 text-text-2">{{ $b['description'] }}</p>@endif
                                @if ($b['awarded_at'])<p class="t-footnote mt-1 text-text-3">{{ SiteFormat::date($b['awarded_at']) }}</p>@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="t-subhead text-text-2">{{ __('No achievements yet.') }}</p>
            @endif
        </section>

        <section aria-labelledby="matches" class="mt-8">
            <h2 id="matches" class="t-title2 mb-3">{{ __('Recent matches') }}</h2>
            @if ($p['recent_matches'] === null)
                <p class="t-subhead text-text-2">{{ $hiddenNote }}</p>
            @else
                <x-site.match-history :matches="$p['recent_matches']" :empty-text="__('No approved match results yet.')" />
            @endif
        </section>

        <section aria-labelledby="history" class="mt-8">
            <h2 id="history" class="t-title2 mb-3">{{ __('Tournament history') }}</h2>
            @if ($p['tournament_history'] === null)
                <p class="t-subhead text-text-2">{{ $hiddenNote }}</p>
            @elseif (count($p['tournament_history']))
                <ul class="card divide-y divide-separator">
                    @foreach ($p['tournament_history'] as $h)
                        <li>
                            <a href="{{ route('tournaments.show', $h['tournament_slug']) }}" class="flex min-h-14 items-center gap-3 px-4 py-2 hover:bg-white/5">
                                <x-site.icon name="trophy" class="size-5 shrink-0 text-text-2" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-semibold">{{ $h['tournament_name'] }}</span>
                                    <span class="t-footnote block truncate text-text-3">{{ $h['discipline'] }}@if ($h['ended_at']) · {{ SiteFormat::date($h['ended_at']) }}@endif</span>
                                </span>
                                <x-site.icon name="chevron-right" class="size-5 text-text-3 flip-rtl" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="t-subhead text-text-2">{{ __('No finished tournaments yet.') }}</p>
            @endif
        </section>
    </div>
</x-site.layout>
