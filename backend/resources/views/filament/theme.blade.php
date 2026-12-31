{{--
    RIVALO staff panels (admin and Seller Hub): Apple-style look (dark by default, light and system in the user menu), navy and Arena Blue, matching the
    player website. No Node build: these rules load after Filament's own stylesheet.
    Brand values mirror design-system/tokens.json (Arena Blue: #3478FF accent, #2763E6 buttons, navy surfaces);
    the layered greys and tint are panel-only, like the website's site-only tokens.
--}}
<style>
    :root {
        --font-family: -apple-system, BlinkMacSystemFont, system-ui, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", "Noto Sans Arabic", sans-serif;
        --rv-card: #111A2E;
        --rv-raised: #1D2842;
        --rv-fill: rgb(120 136 180 / .22);
        --rv-fill-strong: rgb(120 136 180 / .34);
        --rv-sep: rgb(70 88 128 / .55);
        --rv-text-2: rgb(232 238 255 / .62);
        --rv-text-3: rgb(232 238 255 / .48);
        --rv-tint: #5B8FFF;
        --rv-tint-soft: #8DB7FF;
        --rv-soft: rgba(255,255,255,.04);
        --rv-line: rgba(255,255,255,.08);
        --rv-line-strong: rgba(255,255,255,.12);
        --rv-hover: #2A3656;
        --rv-danger: #FF626D;
        --rv-warning: #FFBF47;
        --rv-success: #35D07F;
        --rv-info: #4DA3FF;
        /* Layered greys for Filament's dark mode (950 page, 900 cards, 800 raised). */
        --gray-950: #060A16;
        --gray-900: #111A2E;
        --gray-800: #1D2842;
        --gray-700: #2A3656;
        --gray-600: #3A4768;
        --gray-500: #8390AB;
        --gray-400: #A9B4CC;
    }
    /* Light mode (picked in the user menu, or System on a light device): Filament's light look with the
       RIVALO blue and the navy-tinted greys; these are the panel values that change with it. */
    html:not(.dark) {
        --rv-card: #FFFFFF;
        --rv-raised: #EEF2F9;
        --rv-fill: rgb(100 116 150 / .12);
        --rv-fill-strong: rgb(100 116 150 / .2);
        --rv-sep: rgb(60 72 100 / .16);
        --rv-text-2: #4A5672;
        --rv-text-3: #5F6B85;
        --rv-tint: #1F5AD6;
        --rv-tint-soft: #1D4DB8;
        --rv-soft: rgba(15,23,42,.03);
        --rv-line: rgba(15,23,42,.08);
        --rv-line-strong: rgba(15,23,42,.12);
        --rv-hover: #E3E9F3;
        --rv-danger: #C42531;
        --rv-warning: #8A5300;
        --rv-success: #187A3F;
        --rv-info: #1559B8;
        --rw-ink: #0B1222;
    }
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn { background-color: rgb(39 99 230 / .1) !important; }
    html:not(.dark) .fi-simple-layout {
        background-color: #EEF2F9;
        background-image: radial-gradient(45% 70% at 20% -5%, rgb(52 120 255 / .22), transparent 62%), radial-gradient(40% 60% at 85% 0%, rgb(39 99 230 / .16), transparent 60%);
    }
    .dark body, .dark .fi-body, .dark .fi-layout { background-color: #060A16; }
    .dark .fi-body { -webkit-font-smoothing: antialiased; }

    /* Top bar: frosted glass with a hairline. */
    .dark .fi-topbar {
        background-color: rgb(8 13 28 / .74) !important;
        -webkit-backdrop-filter: blur(24px) saturate(180%); backdrop-filter: blur(24px) saturate(180%);
        box-shadow: inset 0 -.5px 0 rgb(255 255 255 / .1) !important;
    }
    .dark .fi-topbar-ctn { background: transparent; }

    /* Sidebar: soft red pill for the current page, quiet group labels. */
    @media (min-width: 64rem) {
        .dark .fi-sidebar { background-color: #09101F; box-shadow: inset -.5px 0 0 rgb(255 255 255 / .08); }
        [dir=rtl].dark .fi-sidebar, .dark [dir=rtl] .fi-sidebar { box-shadow: inset .5px 0 0 rgb(255 255 255 / .08); }
    }
    .dark .fi-sidebar:not(.fi-sidebar-open) { background-color: #09101F; }
    .fi-sidebar-item-btn { border-radius: 10px !important; min-height: 36px; }
    .dark .fi-sidebar-item-btn:hover { background-color: rgb(255 255 255 / .06) !important; }
    .dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn { background-color: rgb(52 120 255 / .18) !important; }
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
    .dark .fi-input-wrp:focus-within { box-shadow: 0 0 0 2px rgb(91 143 255 / .6) !important; }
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
    .dark .fi-section .fi-section .fi-input-wrp { background-color: #2A3656 !important; }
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
        background: linear-gradient(180deg, #2E6CF0, #2560DD) !important; color: #FFFFFF !important;
        box-shadow: 0 6px 18px rgb(39 99 230 / .35), inset 0 1px 0 rgb(255 255 255 / .18) !important;
    }
    .fi-btn.fi-color-primary:not(.fi-outlined):hover { background: linear-gradient(180deg, #245CD8, #1D4DB8) !important; }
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
    .dark .fi-tabs-item.fi-active { background-color: #3A4768 !important; box-shadow: 0 3px 8px rgb(0 0 0 / .3); }
    .dark .fi-tabs-item.fi-active .fi-tabs-item-label, .dark .fi-tabs-item.fi-active .fi-icon { color: #fff !important; }
    .dark .fi-tabs-item-label { color: #fff; }

    /* Menus: frosted. */
    .dark .fi-dropdown-panel {
        background-color: rgb(22 32 56 / .95) !important; border-radius: 14px !important;
        -webkit-backdrop-filter: blur(24px) saturate(180%); backdrop-filter: blur(24px) saturate(180%);
        box-shadow: 0 20px 50px rgb(0 0 0 / .55), 0 0 0 .5px rgb(255 255 255 / .12) !important;
    }
    .dark .fi-dropdown-list-item { border-radius: 8px; }

    /* Avatars: red gradient initials. */
    .fi-avatar { box-shadow: none; }

    /* Sign-in page: frosted card over a red stage-light backdrop. */
    .dark .fi-simple-layout {
        background-color: #040814;
        background-image:
            radial-gradient(45% 70% at 20% -5%, rgb(52 120 255 / .5), transparent 62%),
            radial-gradient(40% 60% at 85% 0%, rgb(39 99 230 / .45), transparent 60%),
            radial-gradient(80% 50% at 50% 115%, rgb(20 50 130 / .45), transparent 70%);
    }
    .dark .fi-simple-main {
        background-color: rgb(17 26 46 / .74) !important; border-radius: 28px !important;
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
    a.rv-tile:hover { background: var(--rv-hover); }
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

    /* ---- Mac-style chrome (glass redesign): a see-through sidebar with a solid blue selection,
       a frosted top bar in both themes, round glass buttons, rounded sheets and menus. ---- */
    @media (min-width: 64rem) {
        .dark .fi-sidebar {
            background: linear-gradient(180deg, rgb(28 40 72 / .72), rgb(12 19 36 / .82)) !important;
            -webkit-backdrop-filter: blur(30px) saturate(180%); backdrop-filter: blur(30px) saturate(180%);
        }
        html:not(.dark) .fi-sidebar {
            background: linear-gradient(180deg, rgb(228 235 247 / .9), rgb(218 227 242 / .9)) !important;
            -webkit-backdrop-filter: blur(30px) saturate(180%); backdrop-filter: blur(30px) saturate(180%);
            box-shadow: inset -.5px 0 0 rgb(11 18 34 / .1);
        }
    }
    .fi-sidebar-item-btn { border-radius: 8px !important; min-height: 32px; }
    .fi-sidebar-item-label { font-size: 14px; }
    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
    .dark .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
        background-color: #2F6BEB !important; box-shadow: inset 0 1px 0 rgb(255 255 255 / .18);
    }
    .fi-sidebar-item.fi-active .fi-sidebar-item-label,
    .fi-sidebar-item.fi-active .fi-icon { color: #fff !important; }
    html:not(.dark) .fi-sidebar-item-btn:hover { background-color: rgb(11 18 34 / .06) !important; }
    html:not(.dark) .fi-sidebar-group-label { font-size: 12px; font-weight: 600; letter-spacing: 0; text-transform: none; color: #5F6B85; }

    html:not(.dark) .fi-topbar {
        background-color: rgb(242 245 250 / .78) !important;
        -webkit-backdrop-filter: blur(24px) saturate(180%); backdrop-filter: blur(24px) saturate(180%);
        box-shadow: inset 0 -.5px 0 rgb(11 18 34 / .1) !important;
    }
    html:not(.dark) .fi-topbar-ctn { background: transparent; }
    .fi-topbar .fi-icon-btn, .fi-topbar .fi-user-menu-trigger { border-radius: 999px; }
    .dark .fi-topbar .fi-icon-btn, .dark .fi-topbar .fi-user-menu-trigger {
        background-color: rgb(255 255 255 / .08); box-shadow: inset 0 1px 0 rgb(255 255 255 / .12), 0 0 0 .5px rgb(255 255 255 / .1);
    }
    html:not(.dark) .fi-topbar .fi-icon-btn, html:not(.dark) .fi-topbar .fi-user-menu-trigger {
        background-color: rgb(255 255 255 / .7); box-shadow: inset 0 1px 0 #fff, 0 0 0 .5px rgb(11 18 34 / .1), 0 2px 8px rgb(20 40 90 / .08);
    }
    html:not(.dark) .fi-topbar .fi-input-wrp, html:not(.dark) .fi-global-search .fi-input-wrp {
        background-color: rgb(11 18 34 / .06) !important; border-radius: 10px !important; box-shadow: none !important;
    }

    /* Dialogs and slide-overs: rounded like a sheet; menus rounded and frosted in light too. */
    .fi-modal-window { border-radius: 22px !important; }
    .fi-modal-slide-over-window { border-radius: 22px 0 0 22px !important; }
    html:not(.dark) .fi-dropdown-panel {
        background-color: rgb(255 255 255 / .92) !important; border-radius: 14px !important;
        -webkit-backdrop-filter: blur(24px) saturate(180%); backdrop-filter: blur(24px) saturate(180%);
        box-shadow: 0 20px 50px rgb(20 40 90 / .18), 0 0 0 .5px rgb(11 18 34 / .08) !important;
    }
    html:not(.dark) .fi-dropdown-list-item { border-radius: 8px; }
    html:not(.dark) .fi-section:not(.fi-section-not-contained), html:not(.dark) .fi-ta-ctn { border-radius: 16px !important; box-shadow: 0 0 0 .5px rgb(11 18 34 / .08), 0 1px 3px rgb(20 40 90 / .05) !important; }
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after { transition-duration: 1ms !important; animation-duration: 1ms !important; }
    }
</style>
