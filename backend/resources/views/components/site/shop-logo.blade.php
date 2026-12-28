@props(['s', 'size' => 56])
{{-- A shop's round logo; RIVALO's own shop shows the brand mark, a shop without a logo its initials. --}}
@if ($s['logo_url'])
    <img src="{{ $s['logo_url'] }}" alt="" width="{{ $size }}" height="{{ $size }}" loading="lazy" decoding="async"
         {{ $attributes->class('shrink-0 rounded-full bg-card object-cover') }} style="width:{{ $size }}px;height:{{ $size }}px">
@elseif ($s['official'] ?? false)
    <span aria-hidden="true" {{ $attributes->class('inline-flex shrink-0 items-center justify-center rounded-full bg-[linear-gradient(145deg,#E0161E,#7A0C0C)] font-extrabold text-white') }}
          style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ (int) round($size * 0.46) }}px">R</span>
@else
    <x-site.avatar :name="$s['name']" :size="$size" {{ $attributes }} />
@endif
