{{-- One on/off row. The form reads every checked box from on[]; an unchecked box means off. --}}
<label class="flex cursor-pointer items-center gap-4 px-5 py-4" for="sw-{{ $key }}">
    <span class="min-w-0 flex-1">
        <span class="block">{{ $label }}</span>
        @if ($sub)<span class="t-footnote block text-text-3">{{ $sub }}</span>@endif
    </span>
    <span class="switch">
        <input type="checkbox" role="switch" id="sw-{{ $key }}" name="on[]" value="{{ $key }}" @checked($on)>
        <span class="switch-track"></span>
        <span class="switch-thumb"></span>
    </span>
</label>
