@php
    use App\Support\SiteFormat;

    $tz = $t['timezone'];
    $r = $m['result'];
    $names = array_map(fn ($s) => $s['name'] ?? ($m['status'] === 'bye' ? __('Bye') : __('To be decided')), $m['slots']);
    $round = $m['label'] ?? __('Round :round', ['round' => $m['round']]);
    $heading = implode(' · ', array_filter([$m['group'] ? __('Group :name', ['name' => $m['group']]) : null, $round]));
    $statusLabel = match (true) {
        ! $r && $m['pending_submission'] !== null => __('Result pending'),
        $m['status'] === 'completed' => __('Final'),
        $m['status'] === 'cancelled' => __('Cancelled'),
        $m['status'] === 'bye' => __('Bye'),
        $m['status'] === 'ready' => __('Ready to play'),
        default => __('Waiting for opponents'),
    };
    // Refreshes itself while the event is on and this match is still to be decided.
    $live = $t['status'] === 'in_progress' && ! in_array($m['status'], ['completed', 'cancelled', 'bye'], true);
    $statusTone = match ($m['status']) { 'completed' => 'success', 'ready' => 'accent', 'cancelled' => 'error', default => 'neutral' };
    $scores = $r['scores'] ?? null;
    $sets = $scores['sets'] ?? null;
    $title = $names[0].' – '.$names[1];
    $description = $r
        ? __(':a :score :b in :tournament.', ['a' => $names[0], 'b' => $names[1], 'score' => $r['score_line'], 'tournament' => $t['name']])
        : __(':heading in :tournament.', ['heading' => $heading, 'tournament' => $t['name']]);
@endphp
<x-site.layout :title="$title.' · '.$t['name']" :description="$description" :image="$t['cover_url']" :image-alt="$t['name']"
    :noindex="$t['is_sample_data']">
    <div class="page relative isolate max-w-3xl py-4 sm:py-10">
        <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[460px] bg-[radial-gradient(120%_90%_at_50%_0%,var(--page-glow)_0%,var(--page-glow-2)_45%,transparent_100%)]" aria-hidden="true"></div>
        <a href="{{ route('tournaments.fixtures', $t['slug']) }}" class="-ms-2 inline-flex min-h-11 max-w-full items-center gap-0.5 rounded-full px-2 text-[17px] text-tint hover:opacity-80">
            <x-site.icon name="chevron-left" class="size-5 shrink-0 flip-rtl" stroke-width="2.2" /><span class="truncate">{{ $t['name'] }}</span>
        </a>

        <header class="mt-2 text-center">
            <p class="t-footnote text-text-2">{{ __('Match') }}</p>
            <h1 class="t-headline mt-0.5">{{ $heading }}</h1>
        </header>

        @if ($live)
            <div class="mt-3 flex justify-center"><x-site.live-status /></div>
        @endif

        <div data-live-region="match">
        {{-- Scoreboard --}}
        <section aria-label="{{ __('Score') }}" class="mt-6">
            <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-start gap-3">
                @foreach ([1, 2] as $slot)
                    @php $side = $m['slots'][$slot - 1]; $mine = $m['my_slot'] === $slot; @endphp
                    <div @class(['flex min-w-0 flex-col items-center gap-2.5 text-center', 'order-3' => $slot === 2])>
                        <span @class(['rounded-full', 'shadow-[0_0_0_3px_var(--color-bg),0_0_0_5px_rgb(52_120_255/0.65)]' => $mine])>
                            <x-site.avatar :name="$side['name'] ?? '?'" size="76" :class="$mine ? '!bg-[linear-gradient(145deg,#3478FF,#1D4DB8)] !text-white' : ''" />
                        </span>
                        <p @class(['t-subhead break-words font-semibold', 'text-text-3 italic' => ! $side['name'], 'text-text-2' => $r && ! $side['is_winner'] && ! ($r['is_draw'] ?? false)])>
                            {{ $names[$slot - 1] }}
                        </p>
                        @if ($side['is_winner'])<p class="t-footnote -mt-1.5 inline-flex items-center gap-1 font-semibold text-success"><x-site.icon name="check" class="size-4" />{{ __('Winner') }}</p>@endif
                        @if ($mine)<p class="t-footnote -mt-1.5 font-semibold text-tint">{{ __('You') }}</p>@endif
                    </div>
                    @if ($slot === 1)
                        <div class="order-2 flex min-h-[76px] flex-col items-center justify-center">
                            @if ($r && ! $sets && isset($scores['slot1'], $scores['slot2']))
                                <p class="text-[56px] font-bold leading-none tracking-[-0.02em] tabular-nums sm:text-[72px]" dir="ltr">{{ $scores['slot1'] }}<span class="px-2 text-text-3">–</span>{{ $scores['slot2'] }}</p>
                            @elseif ($r)
                                <p class="t-title2 tabular-nums" dir="ltr">{{ $r['score_line'] }}</p>
                            @else
                                <p class="text-[28px] font-bold text-text-3">{{ __('vs') }}</p>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>

            @if ($sets)
                <div class="card mx-auto mt-6 w-fit max-w-full overflow-x-auto rounded-[14px] px-2 py-1">
                    <table class="text-[15px] tabular-nums">
                        <caption class="sr-only">{{ __('Sets') }}</caption>
                        <thead class="t-footnote text-text-3">
                            <tr>
                                <th scope="col" class="px-3 py-1.5 text-start font-semibold"><span class="sr-only">{{ __('Side') }}</span></th>
                                @foreach ($sets as $i => $set)<th scope="col" class="w-12 px-2 py-1.5 text-center font-semibold">{{ __('Set :n', ['n' => $i + 1]) }}</th>@endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ([1, 2] as $slot)
                                <tr class="border-t border-separator">
                                    <th scope="row" class="max-w-40 truncate px-3 py-2 text-start font-medium">{{ $names[$slot - 1] }}</th>
                                    @foreach ($sets as $set)<td class="px-2 py-2 text-center">{{ $set[$slot - 1] }}</td>@endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="mt-6 flex justify-center">
                <x-site.pill :tone="$statusTone" :icon="$m['status'] === 'completed' ? 'flag' : 'clock'" class="min-h-8 px-3.5 text-[15px]">{{ $statusLabel }}</x-site.pill>
            </div>
        </section>

        @if ($r && $r['outcome'] !== 'normal')
            <x-site.alert tone="info" class="mt-4">{{ SiteFormat::outcome($r['outcome']) }}</x-site.alert>
        @endif
        @if ($r)
            <x-site.alert tone="success" class="mt-4">{{ __('Approved by a referee.') }}</x-site.alert>
            @if ($m['status'] === 'completed')
                <div class="mt-4 flex justify-center">
                    <x-site.share-card :label="__('Share result')" :card="[
                        'kind' => 'match',
                        'tournament' => $t['name'],
                        'stage' => $heading,
                        'a' => $names[0],
                        'b' => $names[1],
                        'score' => $r['score_line'],
                        'winner' => $r['is_draw'] ? null : ($m['slots'][0]['is_winner'] ? 1 : ($m['slots'][1]['is_winner'] ? 2 : null)),
                        'is_draw' => (bool) $r['is_draw'],
                        'url' => route('matches.show', $m['id']),
                    ]" />
                </div>
            @endif
        @elseif ($m['pending_submission'])
            <x-site.alert tone="warning" class="mt-4">{{ $m['pending_submission']['by_my_side']
                ? __('Result sent: :score. Waiting for the referee.', ['score' => $m['pending_submission']['score_line']])
                : __('A result was sent: :score. A referee will review it.', ['score' => $m['pending_submission']['score_line']]) }}</x-site.alert>
        @endif
        @if ($m['open_dispute'])
            <x-site.alert tone="warning" class="mt-4">{{ __('Your dispute is being reviewed by a referee.') }}</x-site.alert>
        @endif
        </div>

        @include('site.matches.partials.result-forms')

        @if ($m['scheduled_at'] || $m['location'])
            <dl class="group-list mt-6">
                @if ($m['scheduled_at'])
                    <div class="list-row">
                        <span class="icon-tile tile-red"><x-site.icon name="calendar" /></span>
                        <dt class="text-text">{{ __('Starts') }}</dt>
                        <dd class="ms-auto font-semibold"><time datetime="{{ $m['scheduled_at'] }}">{{ SiteFormat::dateTime($m['scheduled_at'], $tz) }}</time></dd>
                    </div>
                @endif
                @if ($m['location'])
                    <div class="list-row">
                        <span class="icon-tile tile-blue"><x-site.icon name="map-pin" /></span>
                        <dt class="text-text">{{ __('Venue') }}</dt>
                        <dd class="ms-auto text-end font-semibold">{{ $m['location'] }}</dd>
                    </div>
                @endif
            </dl>
        @endif

        <a href="{{ route('tournaments.fixtures', $t['slug']) }}" class="btn btn-secondary btn-block mt-8">
            <x-site.icon name="bracket" class="size-5" />{{ __('All fixtures') }}
        </a>
    </div>
</x-site.layout>
