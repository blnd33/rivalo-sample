@props(['sponsors'])
{{-- A small "Supported by" row of sponsor logos (only sponsors who agreed to be shown). --}}
@if (! empty($sponsors))
    <div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-4 gap-y-2']) }}>
        <span class="t-footnote text-text-3">{{ __('Supported by') }}</span>
        @foreach ($sponsors as $s)
            @php $tag = $s['website_url'] ? 'a' : 'span'; @endphp
            <{{ $tag }} @if ($s['website_url']) href="{{ $s['website_url'] }}" target="_blank" rel="sponsored noopener noreferrer" @endif
                class="inline-flex h-9 items-center gap-2 rounded-full bg-fill px-3 text-[14px] font-semibold hover:opacity-80" title="{{ $s['name'] }}">
                @if ($s['logo_url'])<img src="{{ $s['logo_url'] }}" alt="" loading="lazy" class="h-6 w-auto max-w-[72px] object-contain">@endif
                <span>{{ $s['name'] }}</span>
            </{{ $tag }}>
        @endforeach
    </div>
@endif
