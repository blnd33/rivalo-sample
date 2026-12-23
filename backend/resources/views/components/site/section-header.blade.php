@props(['title', 'href' => null, 'linkLabel' => null, 'subtitle' => null])
<div {{ $attributes->class('mb-3 flex items-end justify-between gap-4') }}>
    <div class="min-w-0">
        <h2 class="t-title2">{{ $title }}</h2>
        @if ($subtitle)<p class="t-subhead mt-1 text-text-2">{{ $subtitle }}</p>@endif
    </div>
    @if ($href)
        <a href="{{ $href }}" class="-mb-2.5 -me-2 inline-flex min-h-11 shrink-0 items-center gap-0.5 rounded-full px-2 text-[17px] text-tint hover:opacity-80">
            {{ $linkLabel ?? __('See all') }}<x-site.icon name="chevron-right" class="size-4 flip-rtl" stroke-width="2.2" />
        </a>
    @endif
</div>
