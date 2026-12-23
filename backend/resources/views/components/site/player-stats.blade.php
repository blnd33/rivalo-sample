@props(['stats'])
{{-- Career totals (PlayerStatsService): points, completed tournaments, match wins. --}}
<dl {{ $attributes->merge(['class' => 'card grid grid-cols-3 rounded-[18px] py-3.5']) }}>
    @foreach ([['points', __('Points')], ['tournaments', __('Tournaments')], ['wins', __('Wins')]] as $i => [$key, $label])
        <div @class(['flex flex-col-reverse items-center gap-0.5 px-2 text-center', 'border-s-[0.5px] border-separator' => $i > 0])>
            <dt class="t-footnote text-text-2">{{ $label }}</dt>
            <dd class="text-[22px] leading-7 font-bold tabular-nums">{{ number_format($stats[$key]) }}</dd>
        </div>
    @endforeach
</dl>
