@props(['category' => null, 'seed' => 0])
@php
    // Drawn artwork for a product without a photo, by category (never a fake photo).
    $id = 'pa'.substr(md5($category.'-'.$seed), 0, 8);
@endphp
<svg {{ $attributes->class('block size-full') }} viewBox="0 0 200 200" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <radialGradient id="{{ $id }}-g" cx="50%" cy="38%" r="70%">
            <stop offset="0" stop-color="#2763E6" stop-opacity=".45"/>
            <stop offset=".55" stop-color="#112B63" stop-opacity=".18"/>
            <stop offset="1" stop-color="#060A16" stop-opacity="0"/>
        </radialGradient>
    </defs>
    <rect width="200" height="200" fill="#0D1424"/>
    <rect width="200" height="200" fill="url(#{{ $id }}-g)"/>
    <ellipse cx="100" cy="168" rx="58" ry="7" fill="#060A16" opacity=".55"/>
    <g fill="none" stroke="#F5F5F7" stroke-width="3.5" stroke-linejoin="round" stroke-linecap="round">
        @switch($category)
            @case('jerseys')
                <path d="M74 46 L60 52 L40 72 L52 90 L64 82 V160 H136 V82 L148 90 L160 72 L140 52 L126 46 C122 56 112 62 100 62 C88 62 78 56 74 46 Z" fill="#111A2E"/>
                <path d="M86 50 C90 56 95 58 100 58 C105 58 110 56 114 50" stroke="#FF3B30"/>
                <text x="100" y="125" text-anchor="middle" font-family="Inter,system-ui,sans-serif" font-size="40" font-weight="800" fill="#FF3B30" stroke="none">10</text>
                @break
            @case('apparel')
                <path d="M78 48 L56 56 L38 80 L56 92 L66 84 V158 H134 V84 L144 92 L162 80 L144 56 L122 48 C118 58 110 62 100 62 C90 62 82 58 78 48 Z" fill="#111A2E"/>
                <path d="M66 84 L66 92 M134 84 L134 92" />
                <path d="M86 108 H114" stroke="#FF3B30" stroke-width="5"/>
                @break
            @case('accessories')
                <path d="M52 118 C52 82 72 62 100 62 C128 62 148 82 148 118 Z" fill="#111A2E"/>
                <path d="M52 118 C80 112 150 112 172 124 C160 134 120 132 52 126 Z" fill="#1D2842"/>
                <path d="M100 62 V118 M76 70 C84 88 86 104 86 118 M124 70 C116 88 114 104 114 118" opacity=".5"/>
                <circle cx="100" cy="60" r="4" fill="#FF3B30" stroke="none"/>
                @break
            @default
                <circle cx="100" cy="104" r="46" fill="#111A2E"/>
                <path d="M58 86 C80 96 120 96 142 86 M58 122 C80 112 120 112 142 122" stroke="#FF3B30"/>
        @endswitch
    </g>
</svg>
