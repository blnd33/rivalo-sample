@props(['title', 'href' => null, 'linkLabel' => null, 'subtitle' => null])
<div {{ $attributes->class('mb-4 flex items-end justify-between gap-4') }}>
    <div class="min-w-0">
        <h2 class="t-title2">{{ $title }}</h2>
        @if ($subtitle)<p class="t-subhead mt-1 text-text-2">{{ $subtitle }}</p>@endif
    </div>
    @if ($href)
        <a href="{{ $href }}" class="-mb-2.5 -me-2 inline-flex min-h-11 shrink-0 items-center gap-1 rounded-full px-2 text-[15px] font-semibold text-accent hover:underline">
            {{ $linkLabel ?? __('See all') }}<x-site.icon name="chevron-right" class="size-4 flip-rtl" />
        </a>
    @endif
</div>
