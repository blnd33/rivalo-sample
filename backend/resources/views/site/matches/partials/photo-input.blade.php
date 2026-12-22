<div class="field">
    <label for="{{ $id }}" class="field-label">{{ __('Photos') }} <span class="font-normal text-text-3">({{ __('optional') }})</span></label>
    <input id="{{ $id }}" name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp" aria-describedby="{{ $id }}-hint"
           class="field-input file:me-3 file:rounded-full file:border-0 file:bg-surface-raised file:px-3 file:py-1.5 file:font-semibold file:text-text">
    <p id="{{ $id }}-hint" class="field-hint">{{ $hint }}</p>
    @foreach (collect($errors->get('photos'))->merge(collect($errors->get('photos.*'))->flatten())->unique() as $message)
        <p class="field-error"><x-site.icon name="alert" class="mt-px size-4" />{{ $message }}</p>
    @endforeach
</div>
