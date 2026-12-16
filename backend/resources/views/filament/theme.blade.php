{{--
    RIVALO admin theme overrides (no Node build required). Values mirror design-system/tokens.json.
    Red #FF0000 is the accent (active item, focus). Filled primary buttons are crimson #BC0202 with white text (6.7:1).
--}}
<style>
    :root {
        --font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif;
    }
    .dark .fi-body,
    .dark .fi-layout { background-color: #000000; }
    .dark .fi-sidebar,
    .dark .fi-topbar > nav,
    .dark .fi-topbar { background-color: #000000; border-color: #2B2B2B; }
    .dark .fi-section,
    .dark .fi-ta-ctn,
    .dark .fi-wi-stats-overview-stat,
    .dark .fi-modal-window { background-color: #141414; }
    /* Solid primary buttons: crimson with white text (6.7:1), maroon when hovered (10.7:1), in both modes. */
    .fi-btn.fi-color-primary:not(.fi-outlined) { background-color: #BC0202 !important; color: #FFFFFF !important; }
    .fi-btn.fi-color-primary:not(.fi-outlined):hover { background-color: #830000 !important; }
    .fi-btn.fi-color-primary:not(.fi-outlined) .fi-icon { color: #FFFFFF !important; }
    .fi-sidebar-item.fi-active .fi-sidebar-item-label,
    .fi-sidebar-item.fi-active .fi-icon { color: #FF0000; }
    :focus-visible { outline-color: #FF0000; }
    .rivalo-sample-badge {
        display: inline-flex; align-items: center; gap: .25rem; padding: .1rem .5rem; border-radius: 999px;
        font-size: .7rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase;
        color: #FFBF47; border: 1px solid rgba(255, 191, 71, .45); background: rgba(255, 191, 71, .08);
    }
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after { transition-duration: 1ms !important; animation-duration: 1ms !important; }
    }
</style>
