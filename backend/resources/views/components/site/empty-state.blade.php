@props(['icon' => 'info', 'title', 'body' => null])
<div {{ $attributes->class('card flex flex-col items-center px-6 py-10 text-center') }}>
    <span class="mb-4 inline-flex size-14 items-center justify-center rounded-full border border-line-strong bg-surface-raised text-text-2">
        <x-site.icon :name="$icon" class="size-7" />
    </span>
    <h2 class="t-title3">{{ $title }}</h2>
    @if ($body)<p class="t-subhead mt-2 max-w-md text-text-2">{{ $body }}</p>@endif
    @if (trim($slot))<div class="mt-5 flex flex-wrap justify-center gap-3">{{ $slot }}</div>@endif
</div>
