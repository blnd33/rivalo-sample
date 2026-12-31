@php
    use App\Support\Locales;
    $current = app()->getLocale();
@endphp
{{-- Language and appearance: works without JavaScript (a form per choice inside <details>). --}}
<details data-menu class="relative">
    <summary class="inline-flex min-h-10 min-w-10 cursor-pointer list-none items-center justify-center gap-1.5 glass-btn rounded-full px-0 sm:px-3 text-[15px] font-semibold [&::-webkit-details-marker]:hidden" aria-label="{{ __('Language and appearance') }}: {{ Locales::NATIVE_NAMES[$current] }}">
        <x-site.icon name="globe" class="size-5" />
        <span class="hidden sm:inline">{{ ['en' => 'EN', 'ar' => 'ع', 'kmr' => 'KU'][$current] }}</span>
    </summary>
    <div class="menu-sheet border-[0.5px] border-[var(--glass-line)] bg-[var(--menu-bg)] absolute end-0 top-full z-50 mt-2 w-72 overflow-hidden rounded-[16px] p-1.5 shadow-2xl shadow-[var(--shadow-soft)]">
        <p class="t-eyebrow px-3 pb-1 pt-2 text-text-3">{{ __('Language') }}</p>
        @foreach (Locales::NATIVE_NAMES as $code => $name)
            <form method="POST" action="{{ route('language') }}">
                @csrf
                <input type="hidden" name="locale" value="{{ $code }}">
                <button type="submit" lang="{{ $code === 'kmr' ? 'ku' : $code }}" dir="{{ Locales::isRtl($code) ? 'rtl' : 'ltr' }}"
                        class="flex min-h-11 w-full items-center gap-3 rounded-[10px] px-3 text-start text-[16px] hover:bg-ink/10 {{ $code === $current ? 'font-semibold text-text' : 'text-text-2' }}"
                        @if ($code === $current) aria-current="true" @endif>
                    <span class="flex-1">{{ $name }}</span>
                    @if ($code === $current)<x-site.icon name="check" class="size-5 text-tint" />@endif
                </button>
            </form>
        @endforeach
        <p class="t-eyebrow mt-1 px-3 pb-1.5 pt-2 text-text-3">{{ __('Appearance') }}</p>
        <x-site.theme-picker class="mx-1.5 mb-1.5" />
        @if ($current !== 'en')
            <p class="t-footnote px-3 pb-2 pt-1 text-text-3">{{ $current === 'ar' ? __('Arabic translation is a draft pending native-speaker review.') : __('Kurdish (Kurmanji) translation is a draft pending native-speaker review.') }}</p>
        @endif
    </div>
</details>
