@props(['s', 'mark' => true])
@php
    // Only real product photos go in a collage; a shop without photos shows its own logo instead.
    $photos = array_values(array_filter(array_column($s['previews'] ?? [], 'url')));
@endphp
{{-- A shop's wide cover: its own photo, else a collage of its product photos, else its logo on brand colour. --}}
<div {{ $attributes->class('relative overflow-hidden bg-[#111]') }}>
    @if ($s['cover_url'])
        <img src="{{ $s['cover_url'] }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover">
    @elseif (! ($s['official'] ?? false) && count($photos))
        <div class="absolute inset-0 grid gap-px bg-black" style="grid-template-columns:repeat({{ count($photos) }},minmax(0,1fr))">
            @foreach ($photos as $url)
                <img src="{{ $url }}" alt="" loading="lazy" decoding="async" class="size-full object-cover">
            @endforeach
        </div>
    @else
        <div class="absolute inset-0 bg-[radial-gradient(120%_130%_at_15%_0%,#C8141B_0%,#5A0B0B_42%,#0A0A0A_100%)]"></div>
        <div class="absolute inset-0 bg-[radial-gradient(rgb(255_255_255/0.07)_1px,transparent_1px)] [background-size:14px_14px]"></div>
        <div @class(['absolute inset-0 flex items-center justify-center', 'hidden' => ! $mark])>
            @if ($s['official'] ?? false)
                <x-wordmark :height="34" aria-hidden="true" />
            @elseif ($s['logo_url'])
                <img src="{{ $s['logo_url'] }}" alt="" loading="lazy" decoding="async" class="h-3/5 max-h-40 rounded-full object-cover opacity-95 shadow-[0_20px_60px_rgb(0_0_0/0.6)]" style="aspect-ratio:1">
            @else
                <span class="text-[clamp(28px,6vw,56px)] font-extrabold tracking-[-0.02em] text-white/90">{{ $s['name'] }}</span>
            @endif
        </div>
    @endif
    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-black/70 to-transparent"></div>
</div>
