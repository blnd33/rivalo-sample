@php
    $tz = $t['timezone'];
    $stages = $fixtures['stages'];
    $points = $fixtures['points'];
    $medal = [1 => 'text-gold bg-gold/15', 2 => 'text-silver bg-silver/15', 3 => 'text-bronze bg-bronze/15'];
    $live = $t['status'] === 'in_progress';
@endphp
<x-site.layout :title="__('Fixtures').' · '.$t['name']"
    :description="__('Fixtures, results and standings for :name.', ['name' => $t['name']])"
    :image="$t['cover_url']" :image-alt="$t['name']">
    <div class="page py-6 sm:py-8">
        <x-site.tournament-header :t="$t" active="fixtures" :compact="true" />
        @if ($live)
            <x-site.live-status class="mt-4" />
        @endif

        <div data-live-region="fixtures">
            <x-site.event-updates :t="$t" class="mt-6" />

        @if ($fixtures['placements_final'] && count($fixtures['placements']))
            <section aria-labelledby="final" class="mt-8">
                <h2 id="final" class="t-title2 mb-3">{{ __('Final standings') }}</h2>
                <ol class="card divide-y divide-separator">
                    @foreach ($fixtures['placements'] as $p)
                        <li @class(['flex min-h-12 items-center gap-3 px-4 py-2', 'bg-accent/10' => $p['is_mine']])>
                            <span class="inline-flex size-8 items-center justify-center rounded-full text-[15px] font-bold {{ $medal[$p['place']] ?? 'bg-fill text-text-2' }}">{{ $p['place'] }}</span>
                            <span class="truncate font-semibold">{{ $p['name'] }}</span>
                            @if ($p['place'] <= 3)<x-site.icon name="medal" class="ms-auto size-5 {{ explode(' ', $medal[$p['place']])[0] }}" />@endif
                            @if ($p['is_mine'])
                                <x-site.share-card class="shrink-0 {{ $p['place'] > 3 ? 'ms-auto' : '' }}" :label="__('Share')" :card="[
                                    'kind' => 'place',
                                    'tournament' => $t['name'],
                                    'place' => $p['place'],
                                    'place_label' => match ($p['place']) { 1 => __('Champions'), 2 => __('Runners-up'), 3 => __('Third place'), default => __('Place :place', ['place' => $p['place']]) },
                                    'name' => $p['name'],
                                    'url' => route('tournaments.show', $t['slug']),
                                ]" />
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        @forelse ($stages as $stage)
            <section aria-labelledby="stage-{{ $stage['id'] }}" class="mt-10">
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <h2 id="stage-{{ $stage['id'] }}" class="t-title2">{{ $stage['name'] }}</h2>
                    @if ($stage['status'] === 'completed')
                        <x-site.pill tone="neutral" icon="flag">{{ __('Completed') }}</x-site.pill>
                    @endif
                </div>

                @if ($stage['standings'])
                    <x-site.standings-table :rows="$stage['standings']" :caption="$stage['name']" class="mb-6" />
                @endif

                @foreach ($stage['groups'] as $group)
                    <div class="mb-8">
                        <h3 class="t-title3 mb-3">{{ __('Group :name', ['name' => $group['name']]) }}</h3>
                        <x-site.standings-table :rows="$group['standings']" :advance="$stage['advance_per_group']" :caption="__('Group :name', ['name' => $group['name']])" />
                        @if (count($group['matches']))
                            <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($group['matches'] as $m)
                                    <li><x-site.match-card :m="$m" :tz="$tz" /></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach

                @if (count($stage['rounds']))
                    @if (in_array($stage['type'], ['single_elimination', 'knockout'], true))
                        {{-- Bracket: one column per round, scrolls sideways on small screens. --}}
                        <div class="rail -mx-4 flex scroll-px-4 gap-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:scroll-px-0 sm:px-0" role="list" aria-label="{{ __('Bracket') }}">
                            @foreach ($stage['rounds'] as $round)
                                <section role="listitem" class="flex w-64 shrink-0 flex-col" aria-label="{{ $round['label'] ?? __('Round :round', ['round' => $round['round']]) }}">
                                    <h3 class="t-footnote mb-3 font-semibold uppercase tracking-wide text-text-3">{{ $round['label'] ?? __('Round :round', ['round' => $round['round']]) }}</h3>
                                    <ul class="flex flex-1 flex-col justify-around gap-3">
                                        @foreach ($round['matches'] as $m)
                                            <li><x-site.match-card :m="$m" :tz="$tz" /></li>
                                        @endforeach
                                    </ul>
                                </section>
                            @endforeach
                        </div>
                    @else
                        <div class="space-y-6">
                            @foreach ($stage['rounds'] as $round)
                                <div>
                                    <h3 class="t-headline mb-3">{{ $round['label'] ?? __('Round :round', ['round' => $round['round']]) }}</h3>
                                    <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach ($round['matches'] as $m)
                                            <li><x-site.match-card :m="$m" :tz="$tz" /></li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endif
            </section>
        @empty
            <x-site.empty-state icon="bracket" class="mt-8" :title="__('No fixtures yet')" :body="__('Fixtures appear here after the draw.')">
                <a href="{{ route('tournaments.show', $t['slug']) }}" class="btn btn-secondary">{{ __('Back to tournament') }}</a>
            </x-site.empty-state>
        @endforelse
        </div>

        <p class="t-footnote mt-10 flex gap-2 text-text-3">
            <x-site.icon name="shield" class="mt-0.5 size-4 shrink-0" />
            @if (! $points['ranking_eligible'])
                {{ __('No ranking points are awarded in this tournament.') }}
            @elseif ($points['rule_set'])
                {{ __('Ranking points: :table', ['table' => $points['rule_set']['name']]) }}
            @else
                {{ __('Counts toward rankings once points rules are published') }}
            @endif
            · {{ __('Only results approved by a referee are shown.') }}
        </p>
    </div>
</x-site.layout>
