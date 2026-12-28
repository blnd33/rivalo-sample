@php
    use App\Support\SiteFormat;

    $name = $p['display_name'] ?: '@'.$p['username'];
    $title = __(':name’s stats', ['name' => $name]);
@endphp
<x-site.layout :title="$title"
    :description="__('Win rate, winning streaks, best finish and biggest win for :name, from referee-approved results.', ['name' => $name])"
    :image="$p['avatar_url']" :image-alt="$name">
    <div class="page relative isolate max-w-3xl py-6 sm:py-10">
        <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[380px] bg-[radial-gradient(120%_90%_at_50%_0%,var(--page-glow)_0%,var(--page-glow-2)_45%,transparent_100%)]" aria-hidden="true"></div>

        <a href="{{ route('profile.show', $p['username']) }}" class="flex items-center gap-3 hover:opacity-90">
            <x-site.avatar :url="$p['avatar_url']" :name="$p['username']" size="56" />
            <span class="min-w-0">
                <span class="t-footnote block text-text-2">{{ __('Stats') }}</span>
                <h1 class="t-title1 truncate">{{ $name }}</h1>
            </span>
        </a>

        @if ($stats === null)
            <x-site.empty-state icon="lock" class="mt-8" :title="__('These stats are private')"
                :body="__('Hidden by this player\'s privacy settings.')" />
        @elseif ($stats['played'] === 0)
            <x-site.empty-state icon="rankings" class="mt-8" :title="__('No approved matches yet')"
                :body="__('Stats appear after this player’s first result is approved by a referee.')" />
        @else
            {{-- Headline numbers --}}
            <dl class="card mt-6 grid grid-cols-2 rounded-[18px] sm:grid-cols-4">
                @foreach ([
                    [__('Win rate'), $stats['win_rate'].'%'],
                    [__('Matches'), number_format($stats['played'])],
                    [__('Winning streak'), $stats['current_streak']],
                    [__('Longest streak'), $stats['longest_streak']],
                ] as $i => [$label, $value])
                    <div @class(['flex flex-col-reverse items-center gap-0.5 px-2 py-4 text-center',
                        'border-s-[0.5px] border-separator' => $i % 2 === 1,
                        'sm:border-s-[0.5px]' => $i === 2,
                        'border-t-[0.5px] border-separator sm:border-t-0' => $i >= 2])>
                        <dt class="t-footnote text-text-2">{{ $label }}</dt>
                        <dd class="text-[26px] leading-8 font-bold tabular-nums">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="t-footnote mt-2 text-text-3">
                {{ __(':wins won · :losses lost', ['wins' => $stats['wins'], 'losses' => $stats['losses']]) }}@if ($stats['draws']) · {{ trans_choice(':count draw|:count draws', $stats['draws'], ['count' => $stats['draws']]) }}@endif
            </p>

            {{-- Highlights --}}
            <div class="mt-6 grid gap-3 sm:grid-cols-2">
                <div class="card p-4">
                    <p class="t-footnote flex items-center gap-1.5 text-text-2"><x-site.icon name="trophy" class="size-4 text-gold" />{{ __('Best finish') }}</p>
                    @if ($stats['best_finish'])
                        <p class="t-title3 mt-1">{{ SiteFormat::finish($stats['best_finish']['place']) }}</p>
                        <a href="{{ route('tournaments.show', $stats['best_finish']['tournament']['slug']) }}" class="t-subhead mt-0.5 block truncate text-text-2 hover:text-text">{{ $stats['best_finish']['tournament']['name'] }}</a>
                        <p class="t-footnote mt-2 text-text-3">
                            {{ trans_choice(':count title|:count titles', $stats['titles'], ['count' => $stats['titles']]) }} · {{ trans_choice(':count podium|:count podiums', $stats['podiums'], ['count' => $stats['podiums']]) }}
                        </p>
                    @else
                        <p class="t-subhead mt-1 text-text-2">{{ __('No final places yet.') }}</p>
                    @endif
                </div>
                <div class="card p-4">
                    <p class="t-footnote flex items-center gap-1.5 text-text-2"><x-site.icon name="sparkles" class="size-4 text-tint" />{{ __('Biggest win') }}</p>
                    @if ($stats['biggest_win'])
                        @php $bw = $stats['biggest_win']; @endphp
                        <a href="{{ route('matches.show', $bw['match_id']) }}" class="block hover:opacity-90">
                            <p class="t-title3 mt-1 tabular-nums" dir="ltr">{{ $bw['score_line'] }}</p>
                            <p class="t-subhead mt-0.5 truncate text-text-2">{{ __('vs :name', ['name' => $bw['opponent']]) }}</p>
                            <p class="t-footnote mt-2 truncate text-text-3">{{ $bw['tournament']['name'] }}@if ($bw['played_at']) · {{ SiteFormat::date($bw['played_at']) }}@endif</p>
                        </a>
                    @else
                        <p class="t-subhead mt-1 text-text-2">{{ __('No scored wins yet.') }}</p>
                    @endif
                </div>
            </div>

            {{-- Per sport --}}
            <section aria-labelledby="per-sport" class="mt-8">
                <h2 id="per-sport" class="t-title2 mb-3">{{ __('By sport') }}</h2>
                <ul class="card divide-y divide-separator">
                    @foreach ($stats['by_sport'] as $sport)
                        <li class="px-4 py-3">
                            <div class="flex items-baseline justify-between gap-3">
                                <span class="t-headline truncate">{{ $sport['sport'] }}</span>
                                <span class="t-headline tabular-nums">{{ $sport['win_rate'] }}%</span>
                            </div>
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-ink/10" role="img"
                                aria-label="{{ __('Win rate: :rate%', ['rate' => $sport['win_rate']]) }}">
                                <div class="h-full rounded-full bg-tint" style="width: {{ $sport['win_rate'] }}%"></div>
                            </div>
                            <p class="t-footnote mt-1.5 text-text-3">
                                {{ trans_choice(':count match|:count matches', $sport['played'], ['count' => $sport['played']]) }} · {{ __(':wins won · :losses lost', ['wins' => $sport['wins'], 'losses' => $sport['losses']]) }}@if ($sport['draws']) · {{ trans_choice(':count draw|:count draws', $sport['draws'], ['count' => $sport['draws']]) }}@endif
                            </p>
                        </li>
                    @endforeach
                </ul>
            </section>
            <p class="t-footnote mt-4 text-text-3">{{ __('Counted from results approved by a referee. Byes are not counted; a walkover counts as a win.') }}</p>
        @endif
    </div>
</x-site.layout>
