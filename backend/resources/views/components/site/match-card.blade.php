@props(['m', 'tz' => null])
@php
    use App\Support\SiteFormat;

    $result = $m['result'];
    $scores = $result['scores'] ?? null;
    // Score per side: one number, or one number per set.
    $sideScore = function (int $slot) use ($scores): array {
        if (! empty($scores['sets'])) {
            return array_map(fn ($set) => $set[$slot - 1], $scores['sets']);
        }

        return isset($scores['slot'.$slot]) ? [$scores['slot'.$slot]] : [];
    };
    $outcome = $result && $result['outcome'] !== 'normal' ? SiteFormat::outcome($result['outcome']) : null;
    $isBye = $m['status'] === 'bye';
@endphp
<article {{ $attributes->class(['card relative overflow-hidden', 'card-link' => ! $isBye, 'border-accent/60' => $m['my_slot']]) }}>
    @unless ($isBye)
        {{-- The whole card opens the match page. --}}
        <a href="{{ route('matches.show', $m['id']) }}" class="absolute inset-0 z-10"><span class="sr-only">{{ __('Match details') }}: {{ implode(' – ', array_map(fn ($s) => $s['name'] ?? __('To be decided'), $m['slots'])) }}</span></a>
    @endunless
    <ol>
        @foreach ($m['slots'] as $side)
            @php $winner = $side['is_winner']; $mine = $m['my_slot'] === $side['slot']; @endphp
            <li @class(['flex min-h-11 items-center gap-3 px-3 py-2', 'border-t border-separator' => $side['slot'] === 2, 'bg-accent/10' => $mine])>
                <span @class(['min-w-0 flex-1 truncate', 'font-bold text-text' => $winner, 'text-text-2' => $result && ! $winner && ! ($result['is_draw'] ?? false), 'italic text-text-3' => ! $side['name']])>
                    {{ $side['name'] ?? ($isBye ? __('Bye') : __('To be decided')) }}
                    @if ($mine)<span class="sr-only">({{ __('You') }})</span>@endif
                </span>
                @if ($winner)<x-site.icon name="check" class="size-4 shrink-0 text-success" /><span class="sr-only">{{ __('Winner') }}</span>@endif
                @foreach ($sideScore($side['slot']) as $score)
                    <span @class(['w-6 text-center tabular-nums', 'font-bold' => $winner])>{{ $score }}</span>
                @endforeach
            </li>
        @endforeach
    </ol>
    @if ($outcome || $m['scheduled_at'] || $m['location'] || ($m['pending_submission'] ?? null))
        <footer class="t-footnote flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-separator bg-surface-sunken px-3 py-2 text-text-2">
            @if ($outcome)<span class="font-semibold text-warning">{{ $outcome }}</span>@endif
            @if (! $result && $m['scheduled_at'])
                <span class="inline-flex items-center gap-1"><x-site.icon name="clock" class="size-3.5" />{{ SiteFormat::dateTime($m['scheduled_at'], $tz) }}</span>
            @endif
            @if (! $result && $m['location'])
                <span class="inline-flex items-center gap-1"><x-site.icon name="map-pin" class="size-3.5" />{{ $m['location'] }}</span>
            @endif
            @if ($m['pending_submission'] ?? null)
                <span>{{ $m['pending_submission']['by_my_side']
                    ? __('Result sent: :score. Waiting for the referee.', ['score' => $m['pending_submission']['score_line']])
                    : __('A result was sent: :score. A referee will review it.', ['score' => $m['pending_submission']['score_line']]) }}</span>
            @endif
        </footer>
    @endif
</article>
