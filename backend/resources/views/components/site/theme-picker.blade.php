@php
    use App\Support\Theme;

    $current = Theme::current();
    $options = ['light' => ['sun', __('Light')], 'dark' => ['moon', __('Dark')], 'system' => ['device', __('System')]];
@endphp
{{-- Light / Dark / System. One form, one button per choice; works without JavaScript. --}}
<form method="POST" action="{{ route('theme') }}" {{ $attributes->class('segmented') }} aria-label="{{ __('Appearance') }}">
    @csrf
    @foreach ($options as $value => [$icon, $label])
        <button type="submit" name="theme" value="{{ $value }}" class="gap-1.5" @if ($current === $value) aria-current="true" @endif>
            <x-site.icon :name="$icon" class="size-4" />{{ $label }}
        </button>
    @endforeach
</form>
