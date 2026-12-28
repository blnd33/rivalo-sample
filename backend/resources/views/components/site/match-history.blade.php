@props(['matches', 'emptyText' => null])
{{-- Approved results from one player's side (MatchHistoryService rows): W / L / D, opponent, score. --}}
@php
    use App\Support\SiteFormat;
    $badge = [
        'win' => ['W', 'bg-[#30D158]/15 text-[var(--pill-success)]', __('Won')],
        'loss' => ['L', 'bg-[#FF453A]/15 text-[var(--pill-error)]', __('Lost')],
        'draw' => ['D', 'bg-ink/10 text-text-2', __('Draw')],
    ];
@endphp
@if (count($matches))
    <ul {{ $attributes->merge(['class' => 'card divide-y divide-separator']) }}>
        @foreach ($matches as $row)
            @php [$letter, $tone, $label] = $badge[$row['outcome']]; @endphp
            <li>
                <a href="{{ route('matches.show', $row['match_id']) }}" class="flex min-h-16 items-center gap-3 px-4 py-2.5 hover:bg-ink/5">
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full text-[15px] font-bold {{ $tone }}" title="{{ $label }}">
                        <span aria-hidden="true">{{ $letter }}</span><span class="sr-only">{{ $label }}</span>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-semibold">{{ __('vs :name', ['name' => $row['opponent'] ?? __('To be decided')]) }}</span>
                        <span class="t-footnote block truncate text-text-3">{{ $row['tournament']['name'] }}@if ($row['label']) · {{ $row['label'] }}@endif @if ($row['played_at']) · {{ SiteFormat::date($row['played_at']) }}@endif</span>
                    </span>
                    <span class="t-callout shrink-0 font-semibold tabular-nums" dir="ltr">{{ $row['score_line'] }}</span>
                    <x-site.icon name="chevron-right" class="size-5 shrink-0 text-text-3 flip-rtl" />
                </a>
            </li>
        @endforeach
    </ul>
@elseif ($emptyText)
    <p class="t-subhead text-text-2">{{ $emptyText }}</p>
@endif
