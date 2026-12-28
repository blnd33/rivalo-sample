@php
    use App\Support\Locales;
    use App\Support\SiteFormat;

    $tz = $t['timezone'];
    $locale = app()->getLocale();
    $name = fn ($m, $i) => $m['slots'][$i]['name'] ?? __('To be decided');
    $time = fn (?string $iso) => $iso ? SiteFormat::parse($iso, $tz)?->format('H:i') : null;
    $medal = [1 => '#FFD60A', 2 => '#D1D1D6', 3 => '#FF9F0A'];
@endphp
<!DOCTYPE html>
{{-- Venue TV screen: full screen, no menus, sized to the screen (vw units), refreshes itself. --}}
<html lang="{{ $locale === 'kmr' ? 'ku' : $locale }}" dir="{{ Locales::isRtl($locale) ? 'rtl' : 'ltr' }}" class="bg-[#060A16]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#060A16">
    {{-- Fallback for TV browsers without JavaScript: reload every two minutes. --}}
    <noscript><meta http-equiv="refresh" content="120"></noscript>
    <title>{{ __('Venue screen') }} · {{ $t['name'] }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh overflow-hidden bg-[#060A16] font-sans text-white" data-tv>
<div class="pointer-events-none fixed inset-0 bg-[radial-gradient(90%_60%_at_50%_-10%,#173C8C_0%,#08142F_45%,transparent_80%)]" aria-hidden="true"></div>
<main class="relative flex h-dvh flex-col gap-[1.6vw] px-[2.6vw] py-[2vw]">
    <header class="flex items-center gap-[2vw]">
        <p class="text-[2.2vw] font-extrabold tracking-tight text-[#5B8FFF]">RIVALO</p>
        <div class="min-w-0 flex-1">
            <h1 class="truncate text-[2.4vw] font-bold leading-tight">{{ $t['name'] }}</h1>
            <p class="truncate text-[1.15vw] text-white/60">{{ collect([$t['sport']['name'] ?? null, $t['venue_name'] ?? null])->filter()->join(' · ') }}</p>
        </div>
        <div class="text-end">
            <p class="text-[2.6vw] font-bold tabular-nums leading-none" data-tv-clock data-tz="{{ $tz }}" dir="ltr">{{ now($tz)->format('H:i') }}</p>
            <x-site.live-status :interval="15" class="mt-[0.4vw] !text-[1vw]" />
        </div>
    </header>

    {{-- The newest message from the staff, for three hours after it was sent. --}}
    <div data-live-region="tv-updates">
        @php
            $update = collect($t['updates'] ?? [])->first(fn ($u) => \Illuminate\Support\Carbon::parse($u['sent_at'])->gt(now()->subHours(3)));
        @endphp
        @if ($update)
            <section class="flex items-center gap-[1.4vw] rounded-[1.4vw] bg-[#2763E6] px-[1.6vw] py-[1vw] text-white shadow-[0_0_3vw_rgba(52,120,255,.35)]" aria-label="{{ __('Updates from the venue') }}" role="status">
                <span class="shrink-0 rounded-full bg-black/25 px-[1vw] py-[0.3vw] text-[1vw] font-bold uppercase tracking-wider">{{ __('Update') }} · <span dir="ltr">{{ $time($update['sent_at']) }}</span></span>
                <p class="min-w-0 flex-1 text-[1.7vw] font-bold leading-tight">{{ $update['body'] }}</p>
            </section>
        @endif
    </div>

    <div class="grid min-h-0 flex-1 grid-cols-[1.05fr_1fr_1fr] gap-[1.6vw]" data-live-region="tv">
        {{-- Next matches --}}
        <section class="flex min-h-0 flex-col rounded-[1.6vw] bg-[#111A2E]/90 p-[1.4vw]" aria-labelledby="tv-next">
            <h2 id="tv-next" class="mb-[1vw] text-[1.3vw] font-semibold uppercase tracking-wider text-white/55">{{ __('Next matches') }}</h2>
            @forelse ($next as $m)
                <article class="mb-[0.8vw] flex items-center gap-[1vw] rounded-[1vw] bg-white/[0.06] px-[1vw] py-[0.8vw] {{ $m['status'] === 'ready' ? 'ring-2 ring-[#3478FF]/60' : '' }}">
                    <div class="w-[5.6vw] shrink-0 text-center">
                        <p class="text-[1.5vw] font-bold tabular-nums leading-tight" dir="ltr">{{ $time($m['scheduled_at']) ?? '—' }}</p>
                        <p class="truncate text-[0.95vw] text-white/55">{{ $m['location'] ?: ($m['label'] ?? __('Round :round', ['round' => $m['round']])) }}</p>
                    </div>
                    <div class="min-w-0 flex-1 text-[1.35vw] font-semibold leading-snug">
                        <p class="truncate">{{ $name($m, 0) }}</p>
                        <p class="truncate text-white/70">{{ $name($m, 1) }}</p>
                    </div>
                    @if ($m['status'] === 'ready')
                        <span class="shrink-0 rounded-full bg-[#2763E6] px-[0.8vw] py-[0.25vw] text-[0.9vw] font-bold uppercase">{{ __('Ready') }}</span>
                    @endif
                </article>
            @empty
                <p class="text-[1.3vw] text-white/55">{{ __('No matches waiting.') }}</p>
            @endforelse
        </section>

        {{-- Latest results --}}
        <section class="flex min-h-0 flex-col rounded-[1.6vw] bg-[#111A2E]/90 p-[1.4vw]" aria-labelledby="tv-results">
            <h2 id="tv-results" class="mb-[1vw] text-[1.3vw] font-semibold uppercase tracking-wider text-white/55">{{ __('Latest results') }}</h2>
            @forelse ($results as $m)
                <article class="mb-[0.8vw] rounded-[1vw] bg-white/[0.06] px-[1vw] py-[0.8vw]">
                    <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-[1vw] text-[1.35vw] leading-snug">
                        @foreach ([0, 1] as $i)
                            <p @class(['truncate', 'font-bold text-white' => $m['slots'][$i]['is_winner'], 'text-white/65' => ! $m['slots'][$i]['is_winner']])>{{ $name($m, $i) }}</p>
                            @if ($i === 0)
                                <p class="row-span-2 text-[1.9vw] font-bold tabular-nums" dir="ltr">{{ $m['result']['score_line'] }}</p>
                            @endif
                        @endforeach
                    </div>
                </article>
            @empty
                <p class="text-[1.3vw] text-white/55">{{ __('Results appear here once a referee approves them.') }}</p>
            @endforelse
        </section>

        {{-- Table, bracket round, or final standings --}}
        <section class="flex min-h-0 flex-col rounded-[1.6vw] bg-[#111A2E]/90 p-[1.4vw]" aria-labelledby="tv-table">
            @if (count($placements))
                <h2 id="tv-table" class="mb-[1vw] text-[1.3vw] font-semibold uppercase tracking-wider text-white/55">{{ __('Final standings') }}</h2>
                @foreach ($placements as $p)
                    <div class="mb-[0.6vw] flex items-center gap-[1vw] text-[1.4vw]">
                        <span class="inline-flex size-[2.6vw] shrink-0 items-center justify-center rounded-full bg-white/10 font-bold" style="color: {{ $medal[$p['place']] ?? '#fff' }}">{{ $p['place'] }}</span>
                        <span class="truncate font-semibold">{{ $p['name'] }}</span>
                    </div>
                @endforeach
            @elseif ($stage && ($stage['standings'] || count($stage['groups'])))
                <h2 id="tv-table" class="mb-[1vw] text-[1.3vw] font-semibold uppercase tracking-wider text-white/55">{{ $stage['name'] }}</h2>
                @foreach ($stage['standings'] ? [['name' => null, 'standings' => $stage['standings']]] : array_slice($stage['groups'], 0, 2) as $table)
                    @if ($table['name'])<h3 class="mb-[0.4vw] mt-[0.4vw] text-[1.1vw] font-semibold text-white/70">{{ __('Group :name', ['name' => $table['name']]) }}</h3>@endif
                    <table class="mb-[0.8vw] w-full text-[1.3vw]">
                        <thead class="text-[0.95vw] text-white/50">
                            <tr><th class="w-[2.6vw] text-start font-semibold">#</th><th class="text-start font-semibold">{{ __('Entrant') }}</th><th class="w-[3vw] text-center font-semibold">{{ __('P') }}</th><th class="w-[3vw] text-center font-semibold">{{ __('W') }}</th><th class="w-[4vw] text-end font-semibold">{{ __('Pts') }}</th></tr>
                        </thead>
                        <tbody>
                            @foreach (array_slice($table['standings'], 0, $stage['standings'] ? 10 : 5) as $row)
                                <tr class="border-t border-white/10">
                                    <td class="py-[0.45vw] text-white/60 tabular-nums">{{ $row['rank'] }}</td>
                                    <td class="max-w-0 truncate py-[0.45vw] font-semibold">{{ $row['name'] }}</td>
                                    <td class="text-center tabular-nums text-white/75">{{ $row['played'] }}</td>
                                    <td class="text-center tabular-nums text-white/75">{{ $row['won'] }}</td>
                                    <td class="text-end font-bold tabular-nums">{{ $row['points'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endforeach
            @elseif ($round)
                <h2 id="tv-table" class="mb-[1vw] text-[1.3vw] font-semibold uppercase tracking-wider text-white/55">{{ $round['label'] ?? __('Round :round', ['round' => $round['round']]) }}</h2>
                @foreach (array_slice($round['matches'], 0, 8) as $m)
                    <div class="mb-[0.6vw] grid grid-cols-[minmax(0,1fr)_auto] gap-x-[1vw] rounded-[0.9vw] bg-white/[0.06] px-[1vw] py-[0.6vw] text-[1.2vw]">
                        @foreach ([0, 1] as $i)
                            <p @class(['truncate', 'font-bold' => $m['slots'][$i]['is_winner'], 'text-white/70' => ! $m['slots'][$i]['is_winner']])>{{ $name($m, $i) }}</p>
                            <p class="text-end tabular-nums text-white/80" dir="ltr">{{ $m['result']['scores']['sets'][0][$i] ?? ($m['result']['scores']['slot'.($i + 1)] ?? '') }}</p>
                        @endforeach
                    </div>
                @endforeach
            @else
                <h2 id="tv-table" class="mb-[1vw] text-[1.3vw] font-semibold uppercase tracking-wider text-white/55">{{ __('Fixtures') }}</h2>
                <p class="text-[1.3vw] text-white/55">{{ __('Fixtures appear here after the draw.') }}</p>
            @endif
        </section>
    </div>

    <footer class="flex items-center justify-between gap-[2vw] text-[0.95vw] text-white/45">
        <p class="w-[20vw] shrink-0 leading-snug">{{ __('Only results approved by a referee are shown.') }}</p>
        @if (! empty($t['sponsors']))
            {{-- Sponsors who agreed to be shown; three at a time, rotating (resources/js/app.js). --}}
            <div class="flex min-w-0 flex-1 items-center justify-center gap-[1.4vw]" data-tv-sponsors aria-label="{{ __('Supported by') }}">
                <span class="shrink-0 text-[0.85vw] uppercase tracking-wider">{{ __('Supported by') }}</span>
                @foreach ($t['sponsors'] as $s)
                    <span class="flex h-[2.8vw] min-w-0 max-w-[14vw] shrink items-center gap-[0.6vw] rounded-[0.8vw] bg-white px-[0.9vw] text-[1vw] font-bold text-black" data-tv-sponsor @if ($loop->index >= 3) hidden @endif>
                        @if ($s['logo_url'])<img src="{{ $s['logo_url'] }}" alt="" class="h-[2vw] w-auto max-w-[6vw] shrink-0 object-contain">@endif
                        <span class="truncate">{{ $s['name'] }}</span>
                    </span>
                @endforeach
            </div>
        @endif
        <p class="w-[20vw] shrink-0 truncate text-end" dir="ltr">{{ preg_replace('#^https?://#', '', route('tournaments.fixtures', $t['slug'])) }}</p>
    </footer>
</main>
</body>
</html>
