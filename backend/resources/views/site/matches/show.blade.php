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
    $statusTone = match ($m['status']) { 'completed' => 'success', 'ready' => 'accent', 'cancelled' => 'error', default => 'neutral' };
    $scores = $r['scores'] ?? null;
    $sets = $scores['sets'] ?? null;
    $title = $names[0].' – '.$names[1];
    $description = $r
        ? __(':a :score :b in :tournament.', ['a' => $names[0], 'b' => $names[1], 'score' => $r['score_line'], 'tournament' => $t['name']])
        : __(':heading in :tournament.', ['heading' => $heading, 'tournament' => $t['name']]);
@endphp
<x-site.layout :title="$title.' · '.$t['name']" :description="$description" :image="$t['cover_url']" :image-alt="$t['name']"
    :back="route('tournaments.fixtures', $t['slug'])" :noindex="$t['is_sample_data']">
    <div class="page max-w-3xl py-6 sm:py-10">
        <a href="{{ route('tournaments.fixtures', $t['slug']) }}" class="t-subhead -ms-2 mb-3 inline-flex min-h-11 items-center gap-1 rounded-full px-2 font-semibold text-text-2 hover:text-text">
            <x-site.icon name="chevron-left" class="size-4 flip-rtl" />{{ $t['name'] }}
        </a>

        <header class="text-center">
            <p class="t-subhead text-text-2">{{ __('Match') }}</p>
            <h1 class="t-title2 mt-1">{{ $heading }}</h1>
        </header>

        {{-- Scoreboard --}}
        <section aria-label="{{ __('Score') }}" class="card mt-6 p-5 sm:p-8">
            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-4">
                @foreach ([1, 2] as $slot)
                    @php $side = $m['slots'][$slot - 1]; $mine = $m['my_slot'] === $slot; @endphp
                    <div @class(['min-w-0 text-center', 'order-3' => $slot === 2])>
                        <p @class(['t-headline break-words', 'text-text-3 italic' => ! $side['name'], 'text-text-2' => $r && ! $side['is_winner'] && ! ($r['is_draw'] ?? false)])>
                            {{ $names[$slot - 1] }}
                        </p>
                        @if ($side['is_winner'])<p class="t-footnote mt-1 inline-flex items-center gap-1 font-semibold text-success"><x-site.icon name="check" class="size-4" />{{ __('Winner') }}</p>@endif
                        @if ($mine)<p class="t-footnote mt-1 font-semibold text-accent">{{ __('You') }}</p>@endif
                    </div>
                    @if ($slot === 1)
                        <div class="order-2 text-center">
                            @if ($r && ! $sets && isset($scores['slot1'], $scores['slot2']))
                                <p class="text-[40px] font-bold leading-none tabular-nums sm:text-[56px]" dir="ltr">{{ $scores['slot1'] }}<span class="mx-2 text-text-3">–</span>{{ $scores['slot2'] }}</p>
                            @elseif ($r)
                                <p class="t-title3 tabular-nums" dir="ltr">{{ $r['score_line'] }}</p>
                            @else
                                <p class="t-title3 text-text-3">{{ __('vs') }}</p>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>

            @if ($sets)
                <table class="mx-auto mt-6 text-[15px] tabular-nums">
                    <caption class="sr-only">{{ __('Sets') }}</caption>
                    <thead class="t-footnote text-text-3">
                        <tr>
                            <th scope="col" class="px-3 py-1 text-start font-semibold"><span class="sr-only">{{ __('Side') }}</span></th>
                            @foreach ($sets as $i => $set)<th scope="col" class="w-10 px-2 py-1 text-center font-semibold">{{ __('Set :n', ['n' => $i + 1]) }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ([1, 2] as $slot)
                            <tr class="border-t border-line">
                                <th scope="row" class="max-w-40 truncate px-3 py-1.5 text-start font-medium">{{ $names[$slot - 1] }}</th>
                                @foreach ($sets as $set)<td class="px-2 py-1.5 text-center">{{ $set[$slot - 1] }}</td>@endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <div class="mt-6 flex justify-center">
                <x-site.pill :tone="$statusTone" :icon="$m['status'] === 'completed' ? 'flag' : 'clock'">{{ $statusLabel }}</x-site.pill>
            </div>
        </section>

        @if ($r && $r['outcome'] !== 'normal')
            <x-site.alert tone="info" class="mt-4">{{ SiteFormat::outcome($r['outcome']) }}</x-site.alert>
        @endif
        @if ($r)
            <x-site.alert tone="success" class="mt-4">{{ __('Approved by a referee.') }}</x-site.alert>
        @elseif ($m['pending_submission'])
            <x-site.alert tone="warning" class="mt-4">{{ $m['pending_submission']['by_my_side']
                ? __('Result sent: :score. Waiting for the referee.', ['score' => $m['pending_submission']['score_line']])
                : __('A result was sent: :score. A referee will review it.', ['score' => $m['pending_submission']['score_line']]) }}</x-site.alert>
        @endif
        @if ($m['open_dispute'])
            <x-site.alert tone="warning" class="mt-4">{{ __('Your dispute is being reviewed by a referee.') }}</x-site.alert>
        @endif

        @include('site.matches.partials.result-forms')

        @if ($m['scheduled_at'] || $m['location'])
            <dl class="card mt-4 divide-y divide-line">
                @if ($m['scheduled_at'])
                    <div class="flex items-center gap-3 px-4 py-3">
                        <x-site.icon name="calendar" class="size-5 text-text-2" />
                        <dt class="t-subhead text-text-2">{{ __('Starts') }}</dt>
                        <dd class="ms-auto font-semibold"><time datetime="{{ $m['scheduled_at'] }}">{{ SiteFormat::dateTime($m['scheduled_at'], $tz) }}</time></dd>
                    </div>
                @endif
                @if ($m['location'])
                    <div class="flex items-center gap-3 px-4 py-3">
                        <x-site.icon name="map-pin" class="size-5 text-text-2" />
                        <dt class="t-subhead text-text-2">{{ __('Venue') }}</dt>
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
