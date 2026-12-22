{{-- Result photos (private disk): thumbnails that open the full photo through a link that expires. --}}
@if ($photos->isNotEmpty())
    <div style="margin-top:.5rem">
        @isset($label)<div style="font-size:.75rem;opacity:.6;margin-bottom:.25rem">{{ $label }}</div>@endisset
        <div style="display:flex;flex-wrap:wrap;gap:.5rem">
            @foreach ($photos as $photo)
                @php $url = $photo->temporaryUrl(60); @endphp
                <a href="{{ $url }}" target="_blank" rel="noopener" title="{{ __('Open photo') }}"
                   style="display:block;width:96px;height:96px;border-radius:.5rem;overflow:hidden;border:1px solid rgba(255,255,255,.15)">
                    <img src="{{ $url }}" alt="{{ __('Result photo :n', ['n' => $loop->iteration]) }}" loading="lazy" style="width:100%;height:100%;object-fit:cover">
                </a>
            @endforeach
        </div>
    </div>
@endif
