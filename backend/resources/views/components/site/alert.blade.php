@props(['tone' => 'info'])
@php
    $icon = ['success' => 'check-circle', 'error' => 'alert', 'warning' => 'alert', 'info' => 'info'][$tone] ?? 'info';
    $color = ['success' => 'text-success', 'error' => 'text-error', 'warning' => 'text-warning', 'info' => 'text-info'][$tone] ?? 'text-info';
@endphp
<div {{ $attributes->class('card flex items-start gap-3 rounded-[14px] px-4 py-3.5') }} role="{{ $tone === 'error' ? 'alert' : 'status' }}">
    <x-site.icon :name="$icon" class="mt-px size-5 {{ $color }}" />
    <div class="t-callout min-w-0 flex-1">{{ $slot }}</div>
</div>
