@php
    $active = $seasons->firstWhere('status', \App\Enums\SeasonStatus::Active);
    $seasonKey = $season?->id === $active?->id ? null : ($season ? $season->id : 'all');
    $link = fn (array $change) => route('rankings', array_filter(array_merge([
        'sport' => $discipline?->sport->slug,
        'discipline' => $discipline?->slug,
        'season' => $seasonKey,
        'view' => $view === 'teams' ? 'teams' : null,
    ], $change)));
    // "Football 7v7" rather than "Football · Football 7v7" when the discipline already names the sport.
    $label = fn ($sport, $d) => str_contains(mb_strtolower($d->localizedName()), mb_strtolower($sport->localizedName())) ? $d->localizedName() : $sport->localizedName().' · '.$d->localizedName();
    $boardName = $discipline ? $label($discipline->sport, $discipline) : null;
    // A discipline's name inside its sport: "7v7" under Football, "Doubles" under Padel.
    $short = function ($sport, $d) {
        $name = $d->localizedName();
        $sportName = $sport->localizedName();
        $rest = mb_stripos($name, $sportName) === 0 ? trim(mb_substr($name, mb_strlen($sportName))) : '';

        return $rest !== '' ? mb_strtoupper(mb_substr($rest, 0, 1)).mb_substr($rest, 1) : $name;
    };
    $title = $boardName ? __('Rankings').' · '.$boardName : __('Rankings');
    $medal = [1 => 'text-gold bg-gold/15', 2 => 'text-silver bg-silver/15', 3 => 'text-bronze bg-bronze/15'];
@endphp
<x-site.layout :title="$title"
    :description="__('Leaderboards for every discipline. Points come only from approved RIVALO tournament results.')"
    :canonical="$chosen ? $link([]) : route('rankings')">
    <div class="page py-6 sm:py-10">
        <header class="mb-6">
            <h1 class="t-large-title">{{ __('Rankings') }}</h1>
            <p class="t-subhead mt-2 text-text-2">{{ __('Points come only from approved RIVALO tournament results. They can\'t be bought, and outside results don\'t count.') }}</p>
        </header>

        @if ($sports->isEmpty())
            <x-site.empty-state icon="rankings" :title="__('No points yet')" :body="__('Points appear once referees approve results in ranking tournaments.')" />
        @else
            {{-- First the sport, then every type of that sport. --}}
            @php
                $sportColors = ['football' => 'from-[#34A853] to-[#174A1B]', 'padel' => 'from-[#2F8CFF] to-[#0D4A8C]', 'cue' => 'from-[#E0161E] to-[#6E0F0F]', 'controller' => 'from-[#9B4DFF] to-[#3E0F57]'];
                $currentSport = $discipline?->sport;
            @endphp
            <nav aria-label="{{ __('Sport') }}" class="mb-5 grid grid-cols-4 gap-2 sm:flex sm:gap-3">
                @foreach ($sports as $s)
                    @php $on = $currentSport?->is($s); @endphp
                    <a href="{{ $link(['sport' => $s->slug, 'discipline' => null]) }}" @if ($on) aria-current="page" @endif
                       class="group flex flex-col items-center gap-2 rounded-[18px] px-1 py-3 text-center transition-colors sm:w-28 {{ $on ? 'bg-white/10' : 'hover:bg-white/5' }}">
                        <span class="inline-flex size-14 items-center justify-center rounded-full bg-gradient-to-br {{ $sportColors[$s->icon] ?? 'from-[#3A4768] to-[#111A2E]' }} text-white transition-transform group-active:scale-95 {{ $on ? 'ring-2 ring-white ring-offset-2 ring-offset-[#060A16]' : 'opacity-70 group-hover:opacity-100' }}">
                            <x-site.icon :name="'sport-'.$s->icon" class="size-7" />
                        </span>
                        <span class="text-[13px] font-semibold leading-tight {{ $on ? 'text-text' : 'text-text-2' }}">{{ $s->localizedName() }}</span>
                    </a>
                @endforeach
            </nav>

            @if ($currentSport && $currentSport->disciplines->count() > 1)
                <nav aria-label="{{ __('Disciplines') }}" class="mb-4 flex flex-wrap gap-2">
                    @foreach ($currentSport->disciplines as $d)
                        <a href="{{ $link(['sport' => $currentSport->slug, 'discipline' => $d->slug]) }}" class="chip" @if ($discipline?->is($d)) aria-current="page" @endif>{{ $short($currentSport, $d) }}</a>
                    @endforeach
                </nav>
            @endif

            @if ($seasons->isNotEmpty())
                <nav aria-label="{{ __('Season') }}" class="mb-8 flex flex-wrap items-center gap-x-4 gap-y-1">
                    @foreach ($seasons as $s)
                        <a href="{{ $link(['season' => $s->is($active) ? null : $s->id]) }}" class="t-subhead min-h-9 inline-flex items-center font-semibold {{ $season?->is($s) ? 'text-text underline decoration-tint decoration-2 underline-offset-8' : 'text-text-2 hover:text-text' }}" @if ($season?->is($s)) aria-current="page" @endif>
                            {{ $s->is($active) ? __('This season') : $s->name }}
                        </a>
                    @endforeach
                    <a href="{{ $link(['season' => 'all']) }}" class="t-subhead min-h-9 inline-flex items-center font-semibold {{ ! $season ? 'text-text underline decoration-tint decoration-2 underline-offset-8' : 'text-text-2 hover:text-text' }}" @if (! $season) aria-current="page" @endif>{{ __('All time') }}</a>
                </nav>
            @endif

            @if ($hasTeams)
                <nav aria-label="{{ __('Leaderboard') }}" class="segmented mb-6 max-w-xs">
                    <a href="{{ $link(['view' => null]) }}" @if ($view === 'players') aria-current="page" @endif>{{ __('Players') }}</a>
                    <a href="{{ $link(['view' => 'teams']) }}" @if ($view === 'teams') aria-current="page" @endif>{{ __('Teams') }}</a>
                </nav>
            @endif

            @if ($view === 'teams')
            <section aria-labelledby="board">
                <h2 id="board" class="t-title2 mb-1">{{ $boardName }} · {{ __('Teams') }}@if ($season)<span class="text-text-2"> · {{ $season->name }}</span>@endif</h2>
                <p class="t-footnote mb-3 text-text-3">{{ __('Team records from approved results, ordered by wins, then titles. Team points are not awarded yet.') }}</p>
                @if (count($teamRows))
                    <div class="card overflow-x-auto">
                        <table class="w-full text-[15px]">
                            <caption class="sr-only">{{ $boardName }} · {{ __('Teams') }}</caption>
                            <thead class="t-footnote text-text-3">
                                <tr class="border-b border-separator">
                                    <th scope="col" class="w-10 px-2 py-2 text-start font-semibold sm:w-12 sm:px-3">#</th>
                                    <th scope="col" class="px-2 py-2 text-start font-semibold">{{ __('Team') }}</th>
                                    <th scope="col" class="hidden w-24 px-2 py-2 text-center font-semibold sm:table-cell">{{ __('Tournaments') }}</th>
                                    <th scope="col" class="w-7 px-0.5 py-2 text-center font-semibold sm:w-10 sm:px-1"><abbr title="{{ __('Won') }}">{{ __('W') }}</abbr></th>
                                    <th scope="col" class="w-7 px-0.5 py-2 text-center font-semibold sm:w-10 sm:px-1"><abbr title="{{ __('Drawn') }}">{{ __('D') }}</abbr></th>
                                    <th scope="col" class="w-7 px-0.5 py-2 text-center font-semibold sm:w-10 sm:px-1"><abbr title="{{ __('Lost') }}">{{ __('L') }}</abbr></th>
                                    <th scope="col" class="w-12 px-2 py-2 text-end font-semibold sm:w-16 sm:px-3"><span class="sr-only sm:not-sr-only">{{ __('Titles') }}</span><x-site.icon name="trophy" class="ms-auto size-4 sm:hidden" aria-hidden="true" /></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($teamRows as $r)
                                    <tr @class(['border-b border-separator last:border-0', 'bg-accent/10' => $r['is_mine']])>
                                        <td class="px-2 py-2 sm:px-3">
                                            <span class="inline-flex size-8 items-center justify-center rounded-full text-[14px] font-bold {{ $medal[$r['rank']] ?? 'text-text-3' }}">{{ $r['rank'] }}</span>
                                        </td>
                                        <td class="max-w-0 px-2 py-2">
                                            <a href="{{ route('teams.show', $r['slug']) }}" class="flex min-h-11 items-center gap-2 hover:underline sm:gap-3">
                                                <x-site.avatar :url="$r['logo_url']" :name="$r['name']" size="36" />
                                                <span class="min-w-0">
                                                    <span class="block truncate font-semibold">{{ $r['name'] }}</span>
                                                    @if ($r['is_mine'])<span class="t-footnote block text-text-3">{{ __('Your team') }}</span>@endif
                                                </span>
                                            </a>
                                        </td>
                                        <td class="hidden px-2 py-2 text-center tabular-nums text-text-2 sm:table-cell">{{ $r['tournaments'] }}</td>
                                        <td class="px-0.5 py-2 text-center sm:px-1 font-bold tabular-nums">{{ $r['won'] }}</td>
                                        <td class="px-0.5 py-2 text-center sm:px-1 tabular-nums text-text-2">{{ $r['drawn'] }}</td>
                                        <td class="px-0.5 py-2 text-center sm:px-1 tabular-nums text-text-2">{{ $r['lost'] }}</td>
                                        <td class="px-2 py-2 text-end tabular-nums sm:px-3">@if ($r['titles'])<span class="inline-flex items-center gap-1 font-semibold text-gold"><x-site.icon name="trophy" class="size-4" />{{ $r['titles'] }}</span>@else<span class="text-text-3">0</span>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-site.empty-state icon="rankings" :title="__('No team results yet')" :body="__('Team records appear once referees approve results in team tournaments.')" />
                @endif
            </section>
            @else
            <section aria-labelledby="board">
                <h2 id="board" class="t-title2 mb-3">{{ $boardName }}@if ($season)<span class="text-text-2"> · {{ $season->name }}</span>@endif</h2>

                @if (! $hasRules)
                    <x-site.alert tone="info" class="mb-4">{{ __('No points table is published for this discipline yet. No points have been awarded.') }}</x-site.alert>
                @endif

                @if (count($rows))
                    <div class="card overflow-x-auto">
                        <table class="w-full text-[15px]">
                            <caption class="sr-only">{{ $boardName }}</caption>
                            <thead class="t-footnote text-text-3">
                                <tr class="border-b border-separator">
                                    <th scope="col" class="w-12 px-3 py-2 text-start font-semibold">#</th>
                                    <th scope="col" class="px-2 py-2 text-start font-semibold">{{ __('Player') }}</th>
                                    <th scope="col" class="hidden w-24 px-2 py-2 text-center font-semibold sm:table-cell">{{ __('Tournaments') }}</th>
                                    <th scope="col" class="w-16 px-2 py-2 text-center font-semibold">{{ __('Wins') }}</th>
                                    <th scope="col" class="w-16 px-3 py-2 text-end font-semibold"><abbr title="{{ __('Points') }}">{{ __('Pts') }}</abbr></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $r)
                                    <tr @class(['border-b border-separator last:border-0', 'bg-accent/10' => $r['is_me']])>
                                        <td class="px-3 py-2">
                                            <span class="inline-flex size-8 items-center justify-center rounded-full text-[14px] font-bold {{ $medal[$r['rank']] ?? 'text-text-3' }}">{{ $r['rank'] }}</span>
                                        </td>
                                        <td class="max-w-0 px-2 py-2">
                                            <a href="{{ route('profile.show', $r['username']) }}" class="flex min-h-11 items-center gap-3 hover:underline">
                                                <x-site.avatar :url="$r['avatar_url']" :name="$r['name']" size="36" />
                                                <span class="min-w-0">
                                                    <span class="block truncate font-semibold">{{ $r['name'] }}</span>
                                                    <span class="t-footnote block truncate text-text-3">{{ '@'.$r['username'] }}@if ($r['is_me']) · {{ __('You') }}@endif</span>
                                                </span>
                                            </a>
                                        </td>
                                        <td class="hidden px-2 py-2 text-center tabular-nums text-text-2 sm:table-cell">{{ $r['tournaments'] }}</td>
                                        <td class="px-2 py-2 text-center tabular-nums text-text-2">{{ $r['wins'] }}</td>
                                        <td class="px-3 py-2 text-end font-bold tabular-nums">{{ $r['points'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-site.empty-state icon="rankings" :title="__('No points yet')" :body="__('Points appear once referees approve results in ranking tournaments.')" />
                @endif
            </section>
            @endif
        @endif

        <section aria-labelledby="how" class="mt-12">
            <h2 id="how" class="t-title2 mb-4">{{ __('How rankings work') }}</h2>
            <ul class="grid gap-3 md:grid-cols-3">
                @foreach ([
                    ['check-circle', 'text-success', __('Verified results only'), __('Points come only from results approved by a referee.')],
                    ['list', 'text-info', __('Every point explained'), __('Your points history shows which match each point came from.')],
                    ['calendar', 'text-gold', __('Per discipline and season'), __('Each discipline gets its own leaderboard for the season.')],
                ] as [$icon, $color, $head, $body])
                    <li class="card flex gap-3 p-4">
                        <x-site.icon :name="$icon" class="mt-0.5 size-6 shrink-0 {{ $color }}" />
                        <div>
                            <h3 class="t-headline">{{ $head }}</h3>
                            <p class="t-subhead mt-1 text-text-2">{{ $body }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-site.layout>
