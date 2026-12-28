@props(['name', 'label' => null])
@php
    // RIVALO website icons: 24px grid, 1.75 stroke, round joins (same family as the app's icons).
    // Directional icons (chevrons, arrows) get the "flip-rtl" class so they mirror in Arabic.
    $c = fn (float $cx, float $cy, float $r) => "<circle cx=\"$cx\" cy=\"$cy\" r=\"$r\"/>";
    $p = fn (string $d) => "<path d=\"$d\"/>";
    $icons = [
        'home' => $p('M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z'),
        'trophy' => $p('M8 4h8v5a4 4 0 0 1-8 0zM8 6H5a3 3 0 0 0 3 4M16 6h3a3 3 0 0 1-3 4M12 13v4M8 21h8M9.5 17h5'),
        'rankings' => $p('M5 20v-6M12 20V5M19 20v-9M3 20h18'),
        'news' => $p('M4 5h13v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2zM17 9h3v10a2 2 0 0 1-2 2M8 9h5M8 13h5M8 17h3'),
        'user' => $c(12, 8, 4).$p('M4 21a8 8 0 0 1 16 0'),
        'users' => $c(9, 7.5, 3.5).$p('M2.5 20a6.5 6.5 0 0 1 13 0M16 4.2a3.5 3.5 0 0 1 0 6.6M17.5 13.6A6.5 6.5 0 0 1 21.5 20'),
        'globe' => $c(12, 12, 9).$p('M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18'),
        'bell' => $p('M6 16v-5a6 6 0 1 1 12 0v5l2 2H4zM10 21h4'),
        'chevron-right' => $p('M9 6l6 6-6 6'),
        'chevron-left' => $p('M15 6l-6 6 6 6'),
        'chevron-down' => $p('M6 9l6 6 6-6'),
        'arrow-right' => $p('M5 12h14M13 6l6 6-6 6'),
        'arrow-left' => $p('M19 12H5M11 6l-6 6 6 6'),
        'check' => $p('M5 12.5 10 17 19 7'),
        'check-circle' => $c(12, 12, 9).$p('M8 12.5l3 3 5-6'),
        'alert' => $c(12, 12, 9).$p('M12 7.5v5.5M12 16.5h.01'),
        'info' => $c(12, 12, 9).$p('M12 11v5.5M12 7.5h.01'),
        'wifi-off' => $p('M2 8.5a15 15 0 0 1 4.5-2.8M22 8.5A15 15 0 0 0 10.6 4.6M5 12.5a10 10 0 0 1 3.6-2.3M19 12.5a10 10 0 0 0-2.4-1.7M8.5 16a5 5 0 0 1 6.5-.4M12 20h.01M3 3l18 18'),
        'eye' => $p('M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z').$c(12, 12, 3),
        'eye-off' => $p('M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-2.7 3.6M6.6 6.6C3.7 8.4 2 12 2 12s3.5 7 10 7a9.6 9.6 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2M3 3l18 18'),
        'calendar' => $p('M4 6h16v15H4zM4 10h16M8 3v4M16 3v4'),
        'clock' => $c(12, 12, 9).$p('M12 7v5l3 2'),
        'sun' => $c(12, 12, 4).$p('M12 2.5v2M12 19.5v2M4.6 4.6 6 6M18 18l1.4 1.4M2.5 12h2M19.5 12h2M4.6 19.4 6 18M18 6l1.4-1.4'),
        'moon' => $p('M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z'),
        'device' => $p('M8 3h8a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2ZM11 18h2'),
        'map-pin' => $p('M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z').$c(12, 10, 2.5),
        'share' => $p('M12 3v12M7.5 7.5 12 3l4.5 4.5M5 13v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6'),
        'plus-square' => $p('M4 4h16v16H4zM12 8v8M8 12h8'),
        'plus' => $p('M12 5v14M5 12h14'),
        'x' => $p('M6 6l12 12M18 6 6 18'),
        'log-out' => $p('M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 17l-5-5 5-5M5 12h11'),
        'mail' => $p('M3 6h18v12H3zM3 7l9 6 9-6'),
        'shield' => $p('M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z'),
        'bag' => $p('M5 8h14l-1 13H6zM9 8V6a3 3 0 0 1 6 0v2'),
        'medal' => $p('M8 3h8l-2.5 6h-3zM12 13v3.5').$c(12, 15, 6),
        'flag' => $p('M5 21V4M5 4h11l-2 4 2 4H5'),
        'search' => $c(11, 11, 7).$p('M20 20l-4-4'),
        'star' => $p('M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z'),
        'whistle' => $c(9, 14, 5).$p('M13 11l8-4v4l-5 2M9 14h.01'),
        'sparkles' => $p('M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8zM19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z'),
        'list' => $p('M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01'),
        'bracket' => $p('M3 5h5v5h4M3 19h5v-5h4M12 7.5v9M12 12h5M17 9h4v6h-4'),
        'lock' => $p('M6 11h12v10H6zM8.5 11V8a3.5 3.5 0 0 1 7 0v3'),
        'external' => $p('M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5'),
        // Sports (Sport::icon values from the catalog)
        'sport-football' => $c(12, 12, 9).$p('M12 8.2l3.6 2.6-1.4 4.2H9.8l-1.4-4.2zM12 8.2V3M15.6 10.8l4.9-1.5M14.2 15l3 4.2M9.8 15l-3 4.2M8.4 10.8 3.5 9.3'),
        'sport-padel' => $p('M14.5 3.5a5.5 5.5 0 0 1 0 11c-1.3 0-2.6-.4-3.5-1.2L5.5 19 4 20.5 3.5 20l1.5-1.5 5.7-5.5A5.5 5.5 0 0 1 14.5 3.5z').$c(20, 18, 1.6),
        'sport-cue' => $c(12, 12, 8).$c(12, 12, 3.2).$p('M12 10.6v2.8'),
        'sport-controller' => $p('M7 8h10a4 4 0 0 1 4 4l.6 4.2a2.3 2.3 0 0 1-4.2 1.5L15.5 15h-7l-1.9 2.7a2.3 2.3 0 0 1-4.2-1.5L3 12a4 4 0 0 1 4-4zM8 10.5v3M6.5 12h3M15.5 11h.01M17.5 13h.01'),
    ];
    $flip = in_array($name, ['chevron-right', 'chevron-left', 'arrow-right', 'arrow-left'], true);
    $svg = $icons[$name] ?? $icons['info'];
@endphp
<svg {{ $attributes->class(['shrink-0', 'flip-rtl' => $flip])->merge(['width' => 24, 'height' => 24, 'stroke-width' => 1.75]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg" @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" focusable="false" @endif>{!! $svg !!}</svg>
