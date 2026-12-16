@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'autocomplete' => null,
    'required' => false,
])
@php
    $id = $attributes->get('id', 'f-'.$name);
    $error = $errors->first($name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error' : ''));
    $isPassword = $type === 'password';
@endphp
<div {{ $attributes->only('class')->class('field') }}>
    <label for="{{ $id }}" class="field-label">{{ $label }}</label>
    <div class="relative">
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
               @if (! $isPassword) value="{{ old($name, $value) }}" @endif
               @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
               @if ($required) required @endif
               @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
               @if ($error) aria-invalid="true" @endif
               {{ $attributes->except(['class', 'id'])->class(['field-input', 'pe-14' => $isPassword]) }}>
        @if ($isPassword)
            {{-- Shown by app.js; without JavaScript the password simply stays hidden. --}}
            <button type="button" hidden data-password-toggle aria-controls="{{ $id }}" aria-pressed="false"
                    class="absolute inset-y-0 end-0 inline-flex w-12 items-center justify-center rounded-e-[12px] text-text-2 hover:text-text">
                <span data-label-show><x-site.icon name="eye" class="size-5" :label="__('Show password')" /></span>
                <span data-label-hide hidden><x-site.icon name="eye-off" class="size-5" :label="__('Hide password')" /></span>
            </button>
        @endif
    </div>
    @if ($hint)<p id="{{ $id }}-hint" class="field-hint">{{ $hint }}</p>@endif
    @if ($error)
        <p id="{{ $id }}-error" class="field-error"><x-site.icon name="alert" class="mt-px size-4" />{{ $error }}</p>
    @endif
</div>
