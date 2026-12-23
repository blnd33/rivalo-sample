@props(['card', 'label' => null])
{{--
    "Share card" button: the browser draws a picture of a result or a final place in RIVALO's
    black and red (resources/js/app.js, "Share cards") and offers the phone's share sheet or a
    download. Only public facts already on the page go into the picture. Hidden without JavaScript.
    $card: kind (match|place), tournament, url, and for a match: a, b, score, winner (1|2|null),
    stage; for a place: place, name.
--}}
@php
    $texts = [
        'share' => __('Share'),
        'download' => __('Download'),
        'close' => __('Close'),
        'final' => __('Final'),
        'draw' => __('Draw'),
        'winner' => __('Winner'),
        'title' => __('Share card'),
        'filename' => 'rivalo-'.($card['kind'] ?? 'card'),
    ];
@endphp
<button type="button" hidden data-share-card='@json($card + ['texts' => $texts])'
    {{ $attributes->merge(['class' => 'btn btn-secondary btn-compact']) }}>
    <x-site.icon name="share" class="size-4" />{{ $label ?? __('Share card') }}
</button>
