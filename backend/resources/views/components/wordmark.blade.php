@props(['height' => 28, 'tagline' => false, 'mark' => false])
@php
    // Clip ids must be unique on the page (the logo shows in the header and the footer).
    $uid = 'rv'.substr(md5(uniqid('', true)), 0, 8);
@endphp
{{--
    RIVALO logo: the Split R (one letter, two sides: a rival in every match) and the name.
    Off-white (navy on light pages, via --rw-ink) and Arena Blue. :mark="true" shows the R alone (square).
--}}
<span {{ $attributes->merge(['class' => 'rivalo-wordmark']) }} style="display:inline-flex;flex-direction:column;align-items:flex-start;gap:4px;line-height:1">
    <svg role="img" aria-label="RIVALO" viewBox="{{ $mark ? '0 0 44 44' : '0 0 228 44' }}" height="{{ $height }}" style="display:block;overflow:visible" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <clipPath id="{{ $uid }}-a"><polygon points="0,0 42,0 22,64 0,64"/></clipPath>
            <clipPath id="{{ $uid }}-b"><polygon points="42,0 64,0 64,64 22,64"/></clipPath>
            <clipPath id="{{ $uid }}-w"><rect x="0" y="0" width="232" height="44"/></clipPath>
        </defs>
        <g transform="scale(0.6875)" fill="none" stroke-width="10" stroke-linejoin="round">
            <path clip-path="url(#{{ $uid }}-a)" d="M17 56 V10 H35 A12 12 0 0 1 35 34 H17 M31 34 L48 56" style="stroke:var(--rw-ink,#F2F5FF)"/>
            <path clip-path="url(#{{ $uid }}-b)" d="M17 56 V10 H35 A12 12 0 0 1 35 34 H17 M31 34 L48 56" stroke="#3478FF"/>
        </g>
        @unless ($mark)
            <g transform="translate(58 6) scale(0.73)">
                <g clip-path="url(#{{ $uid }}-w)" fill="none" style="stroke:var(--rw-ink,#F2F5FF)" stroke-width="8" stroke-linejoin="miter" stroke-linecap="butt">
                    <path d="M4 48 V4 H18 A10 10 0 0 1 18 24 H4 M17 24 L32 48"/>
                    <path d="M46 -4 V48"/>
                    <path d="M62 -4 L78 44 L94 -4"/>
                    <path d="M110 48 L126 0 L142 48 M115 31 H137"/>
                    <path d="M157 -4 V40 H178"/>
                    <circle cx="208" cy="22" r="18"/>
                </g>
            </g>
        @endunless
    </svg>
    @if ($tagline)
        <span style="font-size:11px;letter-spacing:.18em;text-transform:uppercase;color:var(--color-text-2,#A9B4CC);font-weight:700">Play. Win. Rise.</span>
    @endif
</span>
