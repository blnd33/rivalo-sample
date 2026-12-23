{{--
    RIVALO staff panels (admin and Seller Hub): Apple-style dark look, black and red, matching the
    player website. No Node build: these rules load after Filament's own stylesheet.
    Brand values mirror design-system/tokens.json (red #FF0000 accent, crimson #BC0202 buttons);
    the layered greys and tint are panel-only, like the website's site-only tokens.
--}}
<style>
    :root {
        --font-family: -apple-system, BlinkMacSystemFont, system-ui, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", "Noto Sans Arabic", sans-serif;
        --rv-card: #1C1C1E;
        --rv-raised: #2C2C2E;
        --rv-fill: rgb(118 118 128 / .24);
        --rv-fill-strong: rgb(118 118 128 / .36);
        --rv-sep: rgb(84 84 88 / .6);
        --rv-text-2: rgb(235 235 245 / .6);
        --rv-text-3: rgb(235 235 245 / .45);
        --rv-tint: #FF453A;
        --rv-tint-soft: #FF6961;
        /* Layered greys for Filament's dark mode (950 page, 900 cards, 800 raised). */
        --gray-950: #000000;
        --gray-900: #1C1C1E;
        --gray-800: #2C2C2E;
        --gray-700: #3A3A3C;
        --gray-600: #48484A;
        --gray-500: #8E8E93;
        --gray-400: #AEAEB2;
    }
    .dark body, .dark .fi-body, .dark .fi-layout { background-color: #000; }
    .dark .fi-body { -webkit-font-smoothing: antialiased; }

    /* Top bar: frosted glass with a hairline. */
    .dark .fi-topbar {
        background-color: rgb(14 14 16 / .72) !important;
        -webkit-backdrop-filter: blur(24px) saturate(180%); backdrop-filter: blur(24px) saturate(180%);
        box-shadow: inset 0 -.5px 0 rgb(255 255 255 / .1) !important;
    }
    .dark .fi-topbar-ctn { background: transparent; }

    /* Sidebar: soft red pill for the current page, quiet group labels. */
    @media (min-width: 64rem) {
        .dark .fi-sidebar { background-color: #0E0E10; box-shadow: inset -.5px 0 0 rgb(255 255 255 / .08); }
        [dir=rtl].dark .fi-sidebar, .dark [dir=rtl] .fi-sidebar { box-shadow: inset .5px 0 0 rgb(255 255 255 / .08); }
    }
    .dark .fi-sidebar:not(.fi-sidebar-open) { background-color: #0E0E10; }
    .fi-sidebar-item-btn { border-radius: 10px !important; min-height: 36px; }
    .dark .fi-sidebar-item-btn:hover { background-color: rgb(255 255 255 / .06) !important; }
    .dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn { background-color: rgb(255 69 58 / .16) !important; }
    .fi-sidebar-item.fi-active .fi-sidebar-item-label,
    .fi-sidebar-item.fi-active .fi-icon { color: var(--rv-tint-soft) !important; font-weight: 600; }
    .dark .fi-sidebar-item-label { color: rgb(255 255 255 / .86); }
    .dark .fi-sidebar-group-label { font-size: 12px; font-weight: 600; letter-spacing: 0; text-transform: none; color: var(--rv-text-3); }
    .dark .fi-sidebar .fi-sidebar-item-badge-ctn .fi-badge.fi-badge { background-color: #FF3B30 !important; color: #fff !important; box-shadow: none !important; border-radius: 999px; font-weight: 700; }

    /* Search and inputs: filled, borderless, rounded; red ring while typing. */
    .dark .fi-input-wrp {
        background-color: var(--rv-raised) !important; border-radius: 11px !important;
        box-shadow: none !important; --tw-ring-color: transparent !important;
    }
    .dark .fi-input-wrp:focus-within { box-shadow: 0 0 0 2px rgb(255 69 58 / .6) !important; }
    .dark .fi-input-wrp.fi-invalid, .dark .fi-fo-field:has(.fi-fo-field-wrp-error-message) .fi-input-wrp { box-shadow: 0 0 0 1.5px #FF626D !important; }
    .dark .fi-topbar .fi-input-wrp, .dark .fi-global-search .fi-input-wrp { background-color: var(--rv-fill) !important; border-radius: 10px !important; }
    .dark .fi-fo-field-label-content { color: rgb(235 235 245 / .75); font-weight: 500; }
    .dark .fi-checkbox-input { accent-color: var(--rv-tint); }

    /* Cards: sections, tables, stats, widgets, modals. */
    .dark .fi-section:not(.fi-section-not-contained),
    .dark .fi-ta-ctn,
    .dark .fi-wi-stats-overview-stat,
    .dark .fi-simple-main {
        background-color: var(--rv-card) !important; border-radius: 18px !important;
        box-shadow: 0 0 0 .5px rgb(255 255 255 / .06) !important;
    }
    .dark .fi-section-header-heading { font-size: 17px; font-weight: 700; letter-spacing: -.01em; }
    .dark .fi-section-header-description { color: var(--rv-text-2); }
    .dark .fi-section:not(.fi-section-not-contained) > .fi-section-content-ctn { border-color: var(--rv-sep) !important; }
    .dark .fi-section .fi-section .fi-section:not(.fi-section-not-contained),
    .dark .fi-section .fi-section:not(.fi-section-not-contained) { background-color: var(--rv-raised) !important; }
    .dark .fi-section .fi-section .fi-input-wrp { background-color: #3A3A3C !important; }
    .dark .fi-modal-window { background-color: var(--rv-card) !important; border-radius: 22px !important; box-shadow: 0 30px 80px rgb(0 0 0 / .6), 0 0 0 .5px rgb(255 255 255 / .1) !important; }
    .dark .fi-modal-window .fi-input-wrp { background-color: var(--rv-raised) !important; }
    .dark .fi-wi-stats-overview-stat-label { color: var(--rv-text-2); }
    .dark .fi-wi-stats-overview-stat-value { font-size: 34px; font-weight: 700; letter-spacing: -.02em; }

    /* Tables: quiet headers, hairline rows. */
    .dark .fi-ta-header-cell { background: transparent !important; color: var(--rv-text-3); font-size: 12px; font-weight: 600; }
    .dark .fi-ta-table > thead { background: transparent !important; }
    .dark .fi-ta-table > tbody > tr, .dark .fi-ta-table > thead > tr { border-color: var(--rv-sep) !important; }
    .dark .fi-ta-table, .dark .fi-ta-content { --tw-divide-opacity: 1; }
    .dark .fi-ta-content-ctn, .dark .fi-ta-header-toolbar, .dark .fi-pagination { border-color: var(--rv-sep) !important; }
    .dark .fi-ta-row:hover { background-color: rgb(255 255 255 / .03) !important; }
    .dark .fi-ta-image img { border-radius: 10px; }

    /* Page titles: large and bold. */
    .fi-header-heading { font-size: 32px !important; line-height: 1.15 !important; font-weight: 700 !important; letter-spacing: -.02em; }
    .dark .fi-breadcrumbs { color: var(--rv-text-2); }

    /* Buttons: pill shapes. Primary is the red gradient with a soft glow; grey is a fill. */
    .fi-btn { border-radius: 999px !important; font-weight: 600 !important; padding-inline: 1rem; min-height: 36px; }
    .fi-btn.fi-color-primary:not(.fi-outlined) {
        background: linear-gradient(180deg, #E0161E, #BC0202) !important; color: #FFFFFF !important;
        box-shadow: 0 6px 18px rgb(188 2 2 / .35), inset 0 1px 0 rgb(255 255 255 / .18) !important;
    }
    .fi-btn.fi-color-primary:not(.fi-outlined):hover { background: linear-gradient(180deg, #C80F16, #9E0202) !important; }
    .fi-btn.fi-color-primary:not(.fi-outlined) .fi-icon { color: #FFFFFF !important; }
    .dark .fi-btn:not(.fi-color):not(.fi-outlined),
    .dark .fi-btn.fi-color-gray:not(.fi-outlined) { background-color: var(--rv-fill) !important; color: #fff !important; box-shadow: none !important; }
    .dark .fi-btn:not(.fi-color):not(.fi-outlined):hover,
    .dark .fi-btn.fi-color-gray:not(.fi-outlined):hover { background-color: var(--rv-fill-strong) !important; }
    .dark .fi-btn:not(.fi-color) > .fi-icon { color: #fff; }
    /* Other coloured buttons (approve, correct, redo…) are tinted, so the one red button stands out. */
    .dark .fi-btn.fi-color:not(.fi-color-primary):not(.fi-color-gray):not(.fi-outlined) {
        background: color-mix(in oklab, var(--color-500) 18%, transparent) !important; color: var(--color-400) !important; box-shadow: none !important;
    }
    .dark .fi-btn.fi-color:not(.fi-color-primary):not(.fi-color-gray):not(.fi-outlined):hover { background: color-mix(in oklab, var(--color-500) 28%, transparent) !important; }
    .dark .fi-btn.fi-color:not(.fi-color-primary):not(.fi-color-gray):not(.fi-outlined) .fi-icon { color: var(--color-400) !important; }
    .dark .fi-btn.fi-outlined { box-shadow: none !important; background-color: color-mix(in oklab, var(--color-500, #8E8E93) 16%, transparent) !important; }
    .dark .fi-btn.fi-outlined:hover { background-color: color-mix(in oklab, var(--color-500, #8E8E93) 26%, transparent) !important; }
    .dark .fi-icon-btn { border-radius: 999px; }
    .dark .fi-topbar .fi-icon-btn, .dark .fi-topbar .fi-user-menu-trigger { background-color: rgb(255 255 255 / .08); border-radius: 999px; }

    /* Status pills: tinted capsules, no outline. */
    .fi-badge { border-radius: 999px !important; box-shadow: none !important; font-weight: 600 !important; padding-inline: .6rem !important; }
    .dark .fi-badge.fi-color { background-color: color-mix(in oklab, var(--color-400) 16%, transparent) !important; }
    .dark .fi-badge:not(.fi-color) { background-color: var(--rv-fill) !important; color: rgb(235 235 245 / .8) !important; }

    /* On/off switches go green when on. */
    .dark .fi-toggle { background-color: var(--rv-fill-strong) !important; }
    .fi-toggle.fi-toggle-on { background-color: #30D158 !important; }

    /* Tabs: a segmented control. */
    .dark .fi-tabs:not(.fi-contained) { background-color: var(--rv-fill); border-radius: 10px; padding: 2px; gap: 2px; box-shadow: none !important; width: fit-content; }
    .dark .fi-tabs-item { border-radius: 8px !important; }
    .dark .fi-tabs-item.fi-active { background-color: #636366 !important; box-shadow: 0 3px 8px rgb(0 0 0 / .3); }
    .dark .fi-tabs-item.fi-active .fi-tabs-item-label, .dark .fi-tabs-item.fi-active .fi-icon { color: #fff !important; }
    .dark .fi-tabs-item-label { color: #fff; }

    /* Menus: frosted. */
    .dark .fi-dropdown-panel {
        background-color: rgb(36 36 38 / .94) !important; border-radius: 14px !important;
        -webkit-backdrop-filter: blur(24px) saturate(180%); backdrop-filter: blur(24px) saturate(180%);
        box-shadow: 0 20px 50px rgb(0 0 0 / .55), 0 0 0 .5px rgb(255 255 255 / .12) !important;
    }
    .dark .fi-dropdown-list-item { border-radius: 8px; }

    /* Avatars: red gradient initials. */
    .fi-avatar { box-shadow: none; }

    /* Sign-in page: frosted card over a red stage-light backdrop. */
    .dark .fi-simple-layout {
        background-color: #0C0000;
        background-image:
            radial-gradient(45% 70% at 20% -5%, rgb(255 40 40 / .55), transparent 62%),
            radial-gradient(40% 60% at 85% 0%, rgb(188 2 2 / .5), transparent 60%),
            radial-gradient(80% 50% at 50% 115%, rgb(120 0 0 / .45), transparent 70%);
    }
    .dark .fi-simple-main {
        background-color: rgb(28 28 30 / .72) !important; border-radius: 28px !important;
        -webkit-backdrop-filter: blur(30px) saturate(180%); backdrop-filter: blur(30px) saturate(180%);
        box-shadow: 0 30px 80px rgb(0 0 0 / .6), 0 0 0 .5px rgb(255 255 255 / .14) !important;
    }
    .dark .fi-simple-main .fi-input-wrp { background-color: var(--rv-raised) !important; }
    .dark .fi-simple-header-heading { font-size: 24px; font-weight: 700; letter-spacing: -.01em; }
    .fi-simple-main .fi-btn.fi-color-primary { min-height: 48px; border-radius: 14px !important; font-size: 16px; }

    :focus-visible { outline-color: var(--rv-tint); }
    .dark a.fi-link, .dark .fi-link { color: var(--rv-tint); }

    /* "Needs your attention" tiles (resources/views/filament/widgets/needs-attention.blade.php). */
    .rv-tiles { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); list-style: none; margin: 0; padding: 0; }
    .rv-tile { display: flex; gap: .85rem; align-items: center; padding: .9rem 1rem; border-radius: 16px; background: var(--rv-raised); text-decoration: none; color: inherit; height: 100%; box-sizing: border-box; transition: background-color .15s; }
    a.rv-tile:hover { background: #3A3A3C; }
    .rv-tile-icon { flex: none; width: 2.5rem; height: 2.5rem; border-radius: 11px; display: inline-flex; align-items: center; justify-content: center; color: #fff; }
    .rv-tile-icon svg { width: 1.3rem; height: 1.3rem; }
    .rv-tile-text { display: flex; flex-direction: column; min-width: 0; flex: 1; gap: 2px; }
    .rv-tile-label { font-weight: 600; font-size: 14px; }
    .rv-tile-detail { font-size: 12px; color: var(--rv-text-2); overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .rv-tile-count { font-size: 26px; font-weight: 700; font-variant-numeric: tabular-nums; }

    /* Tournament cover thumbnails in the admin list. */
    .rv-cover-thumb { border-radius: 10px; object-fit: cover; box-shadow: 0 0 0 1px rgba(255,255,255,.08); }

    .rivalo-sample-badge {
        display: inline-flex; align-items: center; gap: .25rem; padding: .1rem .55rem; border-radius: 999px;
        font-size: .7rem; font-weight: 700; letter-spacing: .02em;
        color: #FFB340; background: rgb(255 159 10 / .16);
    }
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after { transition-duration: 1ms !important; animation-duration: 1ms !important; }
    }
</style>
