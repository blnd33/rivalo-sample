@props(['icon' => null, 'seed' => 0])
@php
    // Generated sport artwork for tournaments and news without a photo. It is an illustration in
    // the brand palette (never a fake photo): a pitch, a padel court, a pool table or an arena.
    $id = 'sa'.substr(md5($icon.'-'.$seed), 0, 8);
    $tilt = [-6, -3, 0, 3, 6][abs((int) $seed) % 5];
@endphp
<svg {{ $attributes->class('block size-full') }} viewBox="0 0 400 225" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <radialGradient id="{{ $id }}-g" cx="{{ 50 + $tilt * 3 }}%" cy="0%" r="95%">
            <stop offset="0" stop-color="#BC0202" stop-opacity=".55"/>
            <stop offset=".5" stop-color="#830000" stop-opacity=".22"/>
            <stop offset="1" stop-color="#000" stop-opacity="0"/>
        </radialGradient>
        <linearGradient id="{{ $id }}-f" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#141414"/>
            <stop offset="1" stop-color="#050505"/>
        </linearGradient>
    </defs>
    <rect width="400" height="225" fill="#000"/>
    <g transform="rotate({{ $tilt }} 200 160)">
        @switch($icon)
            @case('football')
                <path d="M60 225 120 70h160l60 155z" fill="url(#{{ $id }}-f)" stroke="#404040" stroke-width="2"/>
                <path d="M90 147.5h220M200 70v155" stroke="#404040" stroke-width="2" fill="none"/>
                <ellipse cx="200" cy="147.5" rx="40" ry="14" fill="none" stroke="#FF0000" stroke-width="2.5"/>
                <path d="M165 70v14h70V70" fill="none" stroke="#404040" stroke-width="2"/>
                @break
            @case('padel')
                <path d="M70 225 130 60h140l60 165z" fill="url(#{{ $id }}-f)" stroke="#404040" stroke-width="2"/>
                <path d="M95 155h210" stroke="#F5F5F5" stroke-opacity=".7" stroke-width="3"/>
                <path d="M200 60v165M112 105h176M84 190h232" stroke="#404040" stroke-width="2" fill="none"/>
                <circle cx="252" cy="122" r="7" fill="#FF0000"/>
                @break
            @case('cue')
                <path d="M70 215 115 70h170l45 145z" fill="#0A0A0A" stroke="#830000" stroke-width="10" stroke-linejoin="round"/>
                @foreach ([[115, 70], [285, 70], [70, 215], [330, 215], [92, 142], [308, 142]] as [$x, $y])
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="7" fill="#000" stroke="#404040" stroke-width="1.5"/>
                @endforeach
                <circle cx="200" cy="120" r="9" fill="#F5F5F5"/>
                <circle cx="225" cy="150" r="9" fill="#FF0000"/>
                <circle cx="243" cy="162" r="9" fill="#141414" stroke="#F5F5F5" stroke-width="2"/>
                <path d="M150 200 195 126" stroke="#B8B8B8" stroke-width="3" stroke-linecap="round"/>
                @break
            @default
                @for ($i = 0; $i < 7; $i++)
                    <path d="M{{ 200 - (40 + $i * 45) }} 225 200 80 {{ 200 + 40 + $i * 45 }} 225" fill="none" stroke="#2B2B2B" stroke-width="1.5"/>
                @endfor
                @for ($i = 0; $i < 5; $i++)
                    <path d="M0 {{ 110 + $i * $i * 6 + $i * 10 }}h400" stroke="#2B2B2B" stroke-width="1.5"/>
                @endfor
                <path d="M170 120h60l10 22h-80z" fill="none" stroke="#FF0000" stroke-width="2.5"/>
        @endswitch
    </g>
    <rect width="400" height="225" fill="url(#{{ $id }}-g)"/>
</svg>
