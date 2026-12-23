@props(['rows', 'advance' => null, 'caption' => null])
{{-- League table: played, won, drawn, lost, points. The top `advance` rows go through. --}}
<div {{ $attributes->class('card overflow-x-auto') }}>
    <table class="w-full text-[15px]">
        @if ($caption)<caption class="sr-only">{{ $caption }}</caption>@endif
        <thead class="t-footnote text-text-3">
            <tr class="border-b border-separator">
                <th scope="col" class="w-10 px-3 py-2 text-start font-semibold">#</th>
                <th scope="col" class="px-2 py-2 text-start font-semibold">{{ __('Entrant') }}</th>
                <th scope="col" class="w-9 px-1 py-2 text-center font-semibold"><abbr title="{{ __('Played') }}">{{ __('P') }}</abbr></th>
                <th scope="col" class="w-9 px-1 py-2 text-center font-semibold"><abbr title="{{ __('Won') }}">{{ __('W') }}</abbr></th>
                <th scope="col" class="hidden w-9 px-1 py-2 text-center font-semibold sm:table-cell"><abbr title="{{ __('Drawn') }}">{{ __('D') }}</abbr></th>
                <th scope="col" class="hidden w-9 px-1 py-2 text-center font-semibold sm:table-cell"><abbr title="{{ __('Lost') }}">{{ __('L') }}</abbr></th>
                <th scope="col" class="w-12 px-3 py-2 text-end font-semibold"><abbr title="{{ __('Points') }}">{{ __('Pts') }}</abbr></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $i => $r)
                @php $through = $advance && $i < $advance; @endphp
                <tr @class(['border-b border-separator last:border-0', 'bg-accent/10' => $r['is_mine']])>
                    <td class="px-3 py-2.5">
                        <span @class(['inline-flex size-6 items-center justify-center rounded-full text-[13px] font-bold', 'bg-success/15 text-success' => $through, 'text-text-3' => ! $through])>{{ $i + 1 }}</span>
                        @if ($through)<span class="sr-only">{{ __('Goes through') }}</span>@endif
                    </td>
                    <td class="max-w-0 truncate px-2 py-2.5 font-medium">{{ $r['name'] }}@if ($r['is_mine'])<span class="sr-only"> ({{ __('You') }})</span>@endif</td>
                    <td class="px-1 py-2.5 text-center tabular-nums text-text-2">{{ $r['played'] }}</td>
                    <td class="px-1 py-2.5 text-center tabular-nums text-text-2">{{ $r['won'] }}</td>
                    <td class="hidden px-1 py-2.5 text-center tabular-nums text-text-2 sm:table-cell">{{ $r['drawn'] }}</td>
                    <td class="hidden px-1 py-2.5 text-center tabular-nums text-text-2 sm:table-cell">{{ $r['lost'] }}</td>
                    <td class="px-3 py-2.5 text-end font-bold tabular-nums">{{ $r['points'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@if ($advance)
    <p class="t-footnote mt-2 flex items-center gap-2 text-text-3"><span class="size-2.5 rounded-full bg-success" aria-hidden="true"></span>{{ __('Top :count go through', ['count' => $advance]) }}</p>
@endif
