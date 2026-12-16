@props(['tone' => 'neutral', 'icon' => null])
{{-- Status pill: color never carries meaning alone, so it always has text and an icon or dot. --}}
<span {{ $attributes->class(['pill', 'pill-'.$tone]) }}>
    @if ($icon)
        <x-site.icon :name="$icon" class="size-3.5" />
    @else
        <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
