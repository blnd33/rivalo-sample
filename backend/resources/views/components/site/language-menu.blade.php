@php
    use App\Support\Locales;
    $current = app()->getLocale();
@endphp
{{-- Language switch: works without JavaScript (a form per language inside <details>). --}}
<details data-menu class="relative">
    <summary class="inline-flex min-h-10 cursor-pointer list-none items-center gap-1.5 rounded-full bg-white/8 px-3 text-[15px] font-semibold text-text hover:bg-white/14 [&::-webkit-details-marker]:hidden" aria-label="{{ __('Language') }}: {{ Locales::NATIVE_NAMES[$current] }}">
        <x-site.icon name="globe" class="size-5" />
        <span class="hidden sm:inline">{{ ['en' => 'EN', 'ar' => 'ع', 'kmr' => 'KU'][$current] }}</span>
    </summary>
    <div class="glass bg-[rgb(36_36_38/0.94)] absolute end-0 top-full z-50 mt-2 w-60 overflow-hidden rounded-[16px] p-1.5 shadow-2xl shadow-black">
        <p class="t-eyebrow px-3 pb-1 pt-2 text-text-3">{{ __('Language') }}</p>
        @foreach (Locales::NATIVE_NAMES as $code => $name)
            <form method="POST" action="{{ route('language') }}">
                @csrf
                <input type="hidden" name="locale" value="{{ $code }}">
                <button type="submit" lang="{{ $code === 'kmr' ? 'ku' : $code }}" dir="{{ Locales::isRtl($code) ? 'rtl' : 'ltr' }}"
                        class="flex min-h-11 w-full items-center gap-3 rounded-[10px] px-3 text-start text-[16px] hover:bg-white/10 {{ $code === $current ? 'font-semibold text-text' : 'text-text-2' }}"
                        @if ($code === $current) aria-current="true" @endif>
                    <span class="flex-1">{{ $name }}</span>
                    @if ($code === $current)<x-site.icon name="check" class="size-5 text-tint" />@endif
                </button>
            </form>
        @endforeach
        @if ($current !== 'en')
            <p class="t-footnote px-3 pb-2 pt-1 text-text-3">{{ $current === 'ar' ? __('Arabic translation is a draft pending native-speaker review.') : __('Kurdish (Kurmanji) translation is a draft pending native-speaker review.') }}</p>
        @endif
    </div>
</details>
