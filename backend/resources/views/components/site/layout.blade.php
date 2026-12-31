@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'imageAlt' => null,
    'type' => 'website',
    'canonical' => null,
    'noindex' => false,
    'back' => null,
    // Pages stored on the device (offline page) must not contain the signed-in player's details.
    'anonymous' => false,
])
@php
    use App\Support\Locales;

    $user = $anonymous ? null : auth()->user();
    $siteLocale ??= app()->getLocale();
    $siteDir ??= Locales::isRtl($siteLocale) ? 'rtl' : 'ltr';
    // Pages stored on the device follow the device's own light or dark setting.
    $theme = $anonymous ? 'system' : \App\Support\Theme::current();
    $fullTitle = $title ? $title.' · RIVALO' : 'RIVALO · '.__('Play. Win. Rise.');
    $description ??= __('Tournaments, results and rankings for football, padel, cue sports and e-sports.');
    $image ??= asset('images/og-default.png');
    $canonical ??= url()->current();
    $ogLocales = ['en' => 'en_US', 'ar' => 'ar_AR', 'kmr' => 'ku_TR'];

    // Tabs, as in the app: Home, Tournaments, Rankings, News, Profile. Routes from later phases
    // appear once they exist.
    $tabs = array_values(array_filter([
        ['route' => 'home', 'match' => 'home', 'icon' => 'home', 'label' => __('Home')],
        ['route' => 'tournaments.index', 'match' => 'tournaments.*', 'icon' => 'trophy', 'label' => __('Tournaments')],
        ['route' => 'rankings', 'match' => 'rankings', 'icon' => 'rankings', 'label' => __('Rankings')],
        ['route' => 'news.index', 'match' => 'news.*', 'icon' => 'news', 'label' => __('News')],
        // The store is a header link on wide screens; on phones the bag button reaches it.
        ['route' => 'store.index', 'match' => ['store.*', 'bag', 'checkout', 'orders.*'], 'icon' => 'bag', 'label' => __('Store'), 'wide_only' => true],
        ['route' => 'me', 'match' => 'me*', 'icon' => 'user', 'label' => __('Profile')],
    ], fn ($t) => Route::has($t['route']) && ($t['route'] !== 'store.index' || \App\Http\Controllers\Site\StoreController::open())));
    // Phones get five tabs: while the store is open it takes the News tab's place (news stays on Home).
    $storeTab = collect($tabs)->contains('route', 'store.index');
    $phoneTabs = array_values(array_filter($tabs, fn ($t) => $storeTab ? $t['route'] !== 'news.index' : ! ($t['wide_only'] ?? false)));
    $storeOpen = ! $anonymous && \App\Http\Controllers\Site\StoreController::open();
    $bagCount = $storeOpen && $user ? (int) \App\Models\CartItem::where('user_id', $user->id)->sum('quantity') : 0;
    $unread = $user ? \App\Models\UserNotification::where('user_id', $user->id)->whereNull('read_at')->count() : 0;
@endphp
<!DOCTYPE html>
<html lang="{{ $siteLocale === 'kmr' ? 'ku' : $siteLocale }}" dir="{{ $siteDir }}" data-theme="{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="{{ $theme === 'system' ? 'dark light' : $theme }}">
    @if ($theme === 'system')
        <meta name="theme-color" content="{{ \App\Support\Theme::BAR['dark'] }}" media="(prefers-color-scheme: dark)">
        <meta name="theme-color" content="{{ \App\Support\Theme::BAR['light'] }}" media="(prefers-color-scheme: light)">
    @else
        <meta name="theme-color" content="{{ \App\Support\Theme::BAR[$theme] }}">
    @endif
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 200) }}">
    @if ($noindex)
        <meta name="robots" content="noindex, nofollow">
    @else
        <link rel="canonical" href="{{ $canonical }}">
        @foreach (Locales::APP as $alt)
            <link rel="alternate" hreflang="{{ $alt === 'kmr' ? 'ku' : $alt }}" href="{{ $canonical }}?lang={{ $alt }}">
        @endforeach
        <link rel="alternate" hreflang="x-default" href="{{ $canonical }}">
    @endif

    {{-- Link previews (WhatsApp, Instagram, Telegram, X, Facebook). Only public, whitelisted data. --}}
    <meta property="og:site_name" content="RIVALO">
    <meta property="og:type" content="{{ $type }}">
    <meta property="og:title" content="{{ $title ?? 'RIVALO' }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 200) }}">
    <meta property="og:url" content="{{ $canonical }}{{ $siteLocale !== 'en' ? '?lang='.$siteLocale : '' }}">
    <meta property="og:image" content="{{ $image }}">
    <meta property="og:image:alt" content="{{ $imageAlt ?? $title ?? 'RIVALO' }}">
    <meta property="og:locale" content="{{ $ogLocales[$siteLocale] ?? 'en_US' }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title ?? 'RIVALO' }}">
    <meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 200) }}">
    <meta name="twitter:image" content="{{ $image }}">
    {{ $head ?? '' }}

    {{-- Installable app (PWA) --}}
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="RIVALO">

    {{-- Opening screen: once per visit (first page in a tab), decided before the first paint. --}}
    <script>try{if(!sessionStorage.getItem('rivalo.opened')){sessionStorage.setItem('rivalo.opened','1');document.documentElement.classList.add('rv-splash')}}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-bg font-sans text-text">
<x-site.splash />
{{-- Thin line at the top while the next page loads --}}
<div id="rv-progress" aria-hidden="true"></div>
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:start-3 focus:top-3 focus:z-[60] focus:rounded-md focus:bg-primary focus:px-4 focus:py-3 focus:font-bold focus:text-on-primary">{{ __('Skip to content') }}</a>

{{-- Header: wordmark, navigation on wide screens, language and account --}}
<header class="site-header frosted hairline-b sticky top-0 z-40 pt-[env(safe-area-inset-top)]" data-site-header>
    <div class="page relative flex h-14 items-center gap-3 md:h-16">
        @if ($back)
            <a href="{{ $back }}" class="glass-btn -ms-1 inline-flex size-10 shrink-0 items-center justify-center rounded-full md:hidden" aria-label="{{ __('Back') }}">
                <x-site.icon name="chevron-left" class="size-6 rtl:rotate-180" stroke-width="2.2" />
            </a>
        @endif
        <a href="{{ route('home') }}" class="nav-logo inline-flex min-h-11 items-center" aria-label="{{ __('RIVALO home') }}">
            <x-wordmark :height="20" aria-hidden="true" />
        </a>
        @if ($title)
            {{-- Small page title that replaces the logo on phones once the page scrolls --}}
            <span class="nav-title md:hidden" style="--nav-start: {{ $back ? '64px' : '16px' }}" aria-hidden="true">{{ $title }}</span>
        @endif

        <nav class="ms-6 hidden flex-1 items-center justify-center gap-1 md:flex" aria-label="{{ __('Main') }}">
            @foreach ($tabs as $tab)
                @continue($tab['route'] === 'me')
                @php $active = request()->routeIs($tab['match']); @endphp
                <a href="{{ route($tab['route']) }}" @if ($active) aria-current="page" @endif
                   class="inline-flex min-h-9 items-center rounded-full px-3.5 text-[15px] font-semibold transition-colors {{ $active ? 'bg-ink/12 text-text' : 'text-text-2 hover:bg-ink/6 hover:text-text' }}">
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="ms-auto flex items-center gap-1.5 md:ms-0">
            @if ($user)
                <a href="{{ route('inbox') }}" class="glass-btn relative inline-flex size-10 items-center justify-center rounded-full"
                   aria-label="{{ $unread ? trans_choice('{1} Inbox, 1 unread|[2,*] Inbox, :count unread', $unread, ['count' => $unread]) : __('Inbox') }}"
                   @if (request()->routeIs('inbox')) aria-current="page" @endif>
                    <x-site.icon name="bell" class="size-5" />
                    @if ($unread)
                        <span class="badge absolute -end-0.5 -top-0.5 ring-2 ring-bg" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>
                    @endif
                </a>
            @endif
            @if ($storeOpen)
                <a href="{{ $user ? route('bag') : route('store.index') }}" class="glass-btn relative inline-flex size-10 items-center justify-center rounded-full"
                   aria-label="{{ $bagCount ? trans_choice('{1} Bag, 1 item|[2,*] Bag, :count items', $bagCount, ['count' => $bagCount]) : ($user ? __('Bag') : __('Store')) }}"
                   @if (request()->routeIs('bag')) aria-current="page" @endif>
                    <x-site.icon name="bag" class="size-5" />
                    @if ($bagCount)
                        <span class="badge absolute -end-0.5 -top-0.5 ring-2 ring-bg" aria-hidden="true">{{ $bagCount > 99 ? '99+' : $bagCount }}</span>
                    @endif
                </a>
            @endif
            <x-site.language-menu />
            @if ($user)
                <a href="{{ route('me') }}" class="hidden items-center gap-2 rounded-full py-1 pe-3 ps-1 hover:bg-ink/8 md:inline-flex" @if (request()->routeIs('me*')) aria-current="page" @endif>
                    <x-site.avatar :user="$user" size="34" />
                    <span class="max-w-36 truncate text-[15px] font-semibold"><bdi>{{ '@'.$user->username }}</bdi></span>
                </a>
            @elseif (! $anonymous)
                <a href="{{ route('login') }}" class="btn btn-ghost btn-compact hidden min-h-10 sm:inline-flex">{{ __('Sign in') }}</a>
                <a href="{{ route('register') }}" class="btn btn-light btn-compact min-h-10 whitespace-nowrap px-4"><span class="sm:hidden">{{ __('Join') }}</span><span class="hidden sm:inline">{{ __('Create account') }}</span></a>
            @endif
        </div>
    </div>
</header>

{{-- Offline banner (shown by app.js when the connection drops) --}}
<div data-offline-banner hidden role="status" class="hairline-b bg-card">
    <div class="page flex items-center gap-2 py-2 text-[15px] text-text-2">
        <x-site.icon name="wifi-off" class="size-5 text-warning" />
        {{ __("You're offline. Some information may be out of date.") }}
    </div>
</div>

@if ($user && ! $user->hasVerifiedEmail() && ! request()->routeIs('verification.notice'))
    <div class="hairline-b bg-card">
        <div class="page flex flex-wrap items-center gap-x-3 gap-y-1 py-2.5">
            <x-site.icon name="mail" class="size-5 text-warning" />
            <p class="text-[15px]"><strong class="font-semibold">{{ __('Verify your email') }}.</strong> <span class="text-text-2">{{ __('Needed to join teams and register for tournaments.') }}</span></p>
            <a href="{{ route('verification.notice') }}" class="ms-auto inline-flex min-h-11 items-center text-[15px] font-semibold text-tint underline">{{ __('Verify now') }}</a>
        </div>
    </div>
@endif

<main id="main" tabindex="-1" class="pb-[calc(72px+env(safe-area-inset-bottom)+28px)] outline-none md:pb-20">
    @if (session('status') && ! $anonymous)
        <div class="page pt-4">
            <x-site.alert tone="success">{{ session('status') }}</x-site.alert>
        </div>
    @endif
    {{ $slot }}
</main>

<footer class="hidden hairline-t bg-surface-sunken md:block">
    <div class="page flex flex-wrap items-center gap-x-6 gap-y-3 py-8 text-[15px] text-text-2">
        <x-wordmark :height="16" aria-hidden="true" />
        <span>{{ __('Play. Win. Rise.') }}</span>
        <a href="{{ route('venues.index') }}" class="hover:text-text hover:underline">{{ __('Venues') }}</a>
        @if (! $anonymous && \App\Services\SellerService::marketplaceOpen())
            <a href="{{ route('sell') }}" class="hover:text-text hover:underline">{{ __('Sell on RIVALO') }}</a>
        @endif
        <nav class="ms-auto flex flex-wrap gap-x-5 gap-y-2" aria-label="{{ __('Legal') }}">
            @foreach (['terms' => __('Terms of use'), 'privacy' => __('Privacy policy'), 'community-guidelines' => __('Community guidelines')] as $slug => $label)
                @if (Route::has('legal.show'))
                    <a href="{{ route('legal.show', $slug) }}" class="hover:text-text hover:underline">{{ $label }}</a>
                @endif
            @endforeach
        </nav>
        <span class="w-full text-[13px] text-text-3">© {{ now()->year }} RIVALO · {{ __('Points come only from approved RIVALO results. No betting, no wallets, no purchasable points.') }}</span>
    </div>
</footer>

{{-- "Add to Home Screen" hint (app.js decides when to show it) --}}
<div data-install-hint hidden class="fixed inset-x-3 bottom-[calc(72px+env(safe-area-inset-bottom)+12px)] z-40 md:inset-x-auto md:bottom-6 md:end-6 md:w-96">
    <div class="glass flex items-start gap-3 rounded-[22px] p-4 shadow-2xl shadow-[var(--shadow-soft)]">
        <img src="/icons/icon-192.png" alt="" width="44" height="44" class="rounded-[10px]">
        <div class="min-w-0 flex-1">
            <p class="t-headline">{{ __('Get the RIVALO app') }}</p>
            <p data-install-mode="prompt" class="t-subhead mt-0.5 text-text-2">{{ __('Add RIVALO to your Home Screen. It opens like an app, no download from a store needed.') }}</p>
            <p data-install-mode="ios" hidden class="t-subhead mt-0.5 text-text-2">
                {{ __('Tap') }} <x-site.icon name="share" class="inline size-4 align-[-2px]" :label="__('Share')" /> {{ __('then “Add to Home Screen”.') }}
            </p>
            <button type="button" data-install-accept data-install-mode="prompt" class="btn btn-primary btn-compact mt-3">{{ __('Add to Home Screen') }}</button>
        </div>
        <button type="button" data-install-dismiss class="-me-2 -mt-2 inline-flex size-11 items-center justify-center rounded-full text-text-2 hover:bg-ink/5" aria-label="{{ __('Not now') }}">
            <x-site.icon name="x" class="size-5" />
        </button>
    </div>
</div>

{{-- Floating glass tab bar on phones; it shrinks while scrolling down (app.js). A page can add
     its main action beside it (Register, Add to bag) with <x-slot:action>; tablets show only that. --}}
<nav class="dock{{ isset($action) && $action->isNotEmpty() ? ' is-min' : '' }}" data-dock aria-label="{{ __('Main') }}">
    <ul class="dock-tabs glass-bar">
        @foreach ($phoneTabs as $tab)
            @php $active = request()->routeIs($tab['match']); @endphp
            <li>
                <a href="{{ route($tab['route']) }}" @if ($active) aria-current="page" @endif class="dock-tab">
                    <x-site.icon :name="$tab['icon']" class="size-[24px] shrink-0" :stroke-width="$active ? 2.1 : 1.7" />
                    <span>{{ $tab['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
    @if (isset($action) && $action->isNotEmpty())
        {{ $action }}
    @endif
</nav>
</body>
</html>
