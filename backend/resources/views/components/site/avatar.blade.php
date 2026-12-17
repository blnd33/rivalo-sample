@props(['user' => null, 'url' => null, 'name' => null, 'size' => 44])
@php
    $url ??= $user?->avatarUrl();
    $name ??= $user?->username ?? '?';
    // Letters and digits only, so "[SAMPLE] Pair" or "@ana" still give readable initials.
    $initials = mb_strtoupper(mb_substr(preg_replace('/[^\p{L}\p{N}]/u', '', (string) $name) ?: '?', 0, 2));
@endphp
@if ($url)
    <img src="{{ $url }}" alt="" width="{{ $size }}" height="{{ $size }}" loading="lazy" decoding="async"
         {{ $attributes->class('shrink-0 rounded-full bg-surface-raised object-cover') }} style="width:{{ $size }}px;height:{{ $size }}px">
@else
    <span aria-hidden="true" {{ $attributes->class('inline-flex shrink-0 items-center justify-center rounded-full border border-line-strong bg-surface-raised font-bold text-text-2') }}
          style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ max(11, (int) round($size * 0.36)) }}px">{{ $initials }}</span>
@endif
