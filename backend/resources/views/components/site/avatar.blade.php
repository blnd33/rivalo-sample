@props(['user' => null, 'url' => null, 'name' => null, 'size' => 44])
@php
    $url ??= $user?->avatarUrl();
    $name ??= $user?->username ?? '?';
    // Letters and digits only, so "[SAMPLE] Pair" or "@ana" still give readable initials.
    // A leading tag such as "[SAMPLE]" is skipped; two words give their first letters ("Player 4" → "P4").
    $words = preg_split('/\s+/u', trim(preg_replace(['/^\[[^\]]*\]\s*/u', '/[^\p{L}\p{N}\s]/u'], '', (string) $name)), -1, PREG_SPLIT_NO_EMPTY);
    $initials = mb_strtoupper(count($words) > 1 ? mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1) : mb_substr($words[0] ?? '?', 0, 2));
@endphp
@if ($url)
    <img src="{{ $url }}" alt="" width="{{ $size }}" height="{{ $size }}" loading="lazy" decoding="async"
         {{ $attributes->class('shrink-0 rounded-full bg-fill object-cover') }} style="width:{{ $size }}px;height:{{ $size }}px">
@else
    <span aria-hidden="true" {{ $attributes->class('inline-flex shrink-0 items-center justify-center rounded-full bg-[linear-gradient(145deg,#48484A,#2C2C2E)] font-bold text-text') }}
          style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ max(11, (int) round($size * 0.36)) }}px">{{ $initials }}</span>
@endif
