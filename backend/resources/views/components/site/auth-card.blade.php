@props(['title', 'subtitle' => null])
{{-- Sign-in, sign-up and account-link pages: a stage-light panel with the wordmark, and the form on a sheet
     that slides over it (phones) or sits beside it (wide screens). The art is drawn, not a photo. --}}
<div class="mx-auto w-full max-w-5xl md:px-12 md:py-14">
    <div class="md:grid md:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] md:overflow-hidden md:rounded-[32px] md:bg-card md:shadow-[0_30px_80px_var(--shadow-soft)]">
        <div class="dark-zone relative h-60 overflow-hidden bg-[#040814] sm:h-72 md:h-auto md:min-h-[600px]" aria-hidden="true">
            <div class="absolute inset-0 bg-[radial-gradient(55%_75%_at_22%_-5%,rgb(52_120_255/0.6),transparent_62%),radial-gradient(45%_60%_at_88%_0%,rgb(39_99_230/0.55),transparent_60%),radial-gradient(90%_60%_at_50%_115%,rgb(20_50_130/0.45),transparent_70%)]"></div>
            <svg class="absolute inset-0 size-full opacity-[0.22]" viewBox="0 0 400 300" preserveAspectRatio="xMidYMid slice" fill="none" stroke="#fff" stroke-width="1.2">
                <path d="M40 300 L170 120 H230 L360 300" />
                <path d="M200 120 V300" />
                <path d="M105 210 H295" />
                <path d="M0 300 L150 120 M400 300 L250 120" stroke-opacity=".35" />
                <path d="M90 0 L150 120 M310 0 L250 120" stroke="#3478FF" stroke-opacity=".7" stroke-width="18" stroke-linecap="round" filter="blur(10px)" />
            </svg>
            <div class="absolute inset-0 bg-gradient-to-b from-transparent via-transparent to-[#060A16]/70 md:to-[#060A16]/30"></div>
            <div class="absolute inset-x-6 bottom-12 md:bottom-12 md:start-10">
                <x-wordmark :height="40" />
                <p class="mt-3 text-[20px] font-semibold text-white/85">{{ __('Play. Win. Rise.') }}</p>
            </div>
        </div>
        <div class="relative -mt-8 min-h-[60vh] rounded-t-[32px] bg-card px-5 pb-12 pt-3 shadow-[0_-10px_30px_var(--shadow-soft)] sm:px-8 md:mt-0 md:min-h-0 md:rounded-none md:px-12 md:py-14 md:shadow-none [&_.field-input]:bg-card-raised [&_.field-input:hover]:bg-[var(--field-hover-in-card)] fade-up">
            <div class="mx-auto mb-5 h-[5px] w-9 rounded-full bg-ink/25 md:hidden" aria-hidden="true"></div>
            <div class="mx-auto max-w-md">
                <h1 class="t-title1">{{ $title }}</h1>
                @if ($subtitle)<p class="t-subhead mt-1.5 text-text-2">{{ $subtitle }}</p>@endif
                <div class="mt-6">{{ $slot }}</div>
            </div>
        </div>
    </div>
</div>
