@props(['user' => null, 'url' => null, 'name' => null, 'size' => 44])
@php
    $url ??= $user?->avatarUrl();
    $name ??= $user?->publicName() ?? '?';
    $initials = \App\Support\Initials::of($name);
@endphp
@if ($url)
    <img src="{{ $url }}" alt="" width="{{ $size }}" height="{{ $size }}" loading="lazy" decoding="async"
         {{ $attributes->class('shrink-0 rounded-full bg-fill object-cover') }} style="width:{{ $size }}px;height:{{ $size }}px">
@else
    <span aria-hidden="true" {{ $attributes->class('inline-flex shrink-0 items-center justify-center rounded-full bg-[linear-gradient(145deg,#3A4768,#1D2842)] light:bg-[linear-gradient(145deg,#DCE5F5,#C3D0E8)] font-bold text-text') }}
          style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ max(11, (int) round($size * 0.36)) }}px">{{ $initials }}</span>
@endif
