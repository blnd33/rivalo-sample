{{-- One match in the courtside list. $r from RefereeController::row, $state ready|waiting|done. --}}
@php $tag = $state === 'done' ? 'div' : 'a'; @endphp
<{{ $tag }} @if ($tag === 'a') href="{{ route('referee.match', $r['id']) }}" @endif class="list-row min-h-[68px]">
    <div class="min-w-0 flex-1">
        <p class="t-footnote truncate text-text-3">
            {{ $r['label'] }}@if ($r['court']) · {{ $r['court'] }}@endif @if ($r['time']) · {{ $r['time'] }}@endif
        </p>
        <p class="truncate font-semibold">{{ $r['names'][0] }}</p>
        <p class="truncate font-semibold"><span class="font-normal text-text-3">{{ __('vs') }}</span> {{ $r['names'][1] }}</p>
    </div>
    @if ($state === 'waiting')
        <span class="pill pill-warning shrink-0 tabular-nums">{{ $r['pending'] }}</span>
    @elseif ($state === 'done')
        <span class="pill pill-success shrink-0 tabular-nums">{{ $r['score'] }}</span>
    @else
        <span class="btn btn-primary btn-compact shrink-0">{{ __('Score') }}</span>
    @endif
</{{ $tag }}>
