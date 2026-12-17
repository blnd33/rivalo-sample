@props(['text', 'headingLevel' => 2])
{{-- Admin-written plain text (App\Support\PlainText): paragraphs, short headings and "•" bullets. Always escaped. --}}
<div {{ $attributes->class('space-y-5') }}>
    @foreach (\App\Support\PlainText::blocks($text) as $block)
        <div>
            @if ($block['heading'])
                <h{{ $headingLevel }} class="t-headline {{ count($block['lines']) ? 'mb-2' : '' }}">{{ $block['heading'] }}</h{{ $headingLevel }}>
            @endif
            @foreach ($block['lines'] as $line)
                @if ($line['bullet'])
                    <p class="flex gap-2 ps-2 leading-relaxed"><span class="text-accent" aria-hidden="true">•</span><span class="min-w-0 flex-1">{{ $line['text'] }}</span></p>
                @else
                    <p class="leading-relaxed text-text-2">{{ $line['text'] }}</p>
                @endif
            @endforeach
        </div>
    @endforeach
</div>
