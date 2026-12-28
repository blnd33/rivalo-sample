@php
    $nameA = $a['display_name'] ?: '@'.$a['username'];
    $nameB = $b['display_name'] ?: '@'.$b['username'];
    $title = __(':a vs :b', ['a' => $nameA, 'b' => $nameB]);
@endphp
<x-site.layout :title="$title"
    :description="__('Head-to-head record between :a and :b from referee-approved results.', ['a' => $nameA, 'b' => $nameB])"
    :noindex="true">
    <div class="page relative isolate max-w-3xl py-6 sm:py-10">
        <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[420px] bg-[radial-gradient(120%_90%_at_50%_0%,var(--page-glow)_0%,var(--page-glow-2)_45%,transparent_100%)]" aria-hidden="true"></div>
        <p class="t-footnote text-center text-text-2">{{ __('Head-to-head') }}</p>
        <h1 class="sr-only">{{ $title }}</h1>

        <section class="mt-5 grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-3" aria-label="{{ __('Record') }}">
            @foreach ([[$a, $nameA, 'wins'], null, [$b, $nameB, 'losses']] as $side)
                @if ($side === null)
                    <div class="text-center">
                        @if ($h2h)
                            <p class="text-[44px] font-bold leading-none tabular-nums tracking-tight sm:text-[56px]" dir="ltr">{{ $h2h['wins'] }}<span class="mx-2 text-text-3">–</span>{{ $h2h['losses'] }}</p>
                            @if ($h2h['draws'])<p class="t-footnote mt-1 text-text-2">{{ trans_choice(':count draw|:count draws', $h2h['draws'], ['count' => $h2h['draws']]) }}</p>@endif
                        @else
                            <p class="text-[32px] font-bold text-text-3">vs</p>
                        @endif
                    </div>
                @else
                    @php [$p, $label] = $side; @endphp
                    <a href="{{ route('profile.show', $p['username']) }}" class="flex min-w-0 flex-col items-center gap-2 text-center hover:opacity-90">
                        <x-site.avatar :url="$p['avatar_url']" :name="$p['username']" size="72" />
                        <span class="t-headline line-clamp-2 w-full break-words">{{ $label }}</span>
                    </a>
                @endif
            @endforeach
        </section>

        <section aria-labelledby="h2h-matches" class="mt-10">
            <h2 id="h2h-matches" class="t-title2 mb-3">{{ __('Matches') }}</h2>
            @if ($h2h === null)
                <p class="t-subhead text-text-2">{{ __('One of these players keeps their results private.') }}</p>
            @else
                <x-site.match-history :matches="$h2h['matches']" :empty-text="__('These players haven’t met in an approved match yet.')" />
                @if (count($h2h['matches']))
                    <p class="t-footnote mt-3 text-text-3">{{ __('Scores are shown from :name’s side.', ['name' => $nameA]) }}</p>
                @endif
            @endif
        </section>
    </div>
</x-site.layout>
