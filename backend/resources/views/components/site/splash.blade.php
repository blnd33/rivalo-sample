{{--
    Opening screen ("Face-off"): the two halves of the R slide in from both sides and lock, then
    the name rises in. It shows once per visit (the first page opened in a tab), never on later
    page changes, leaves as soon as the page has loaded (after ~1.5 s, once the name is complete; at
    most 3 s), and a tap or any key skips it. With "reduce motion" on, the logo simply fades.

    The page is fully rendered underneath from the start, so search engines and link previews
    are not affected. The head script (in the layout) decides whether to show it, before the
    first paint, so there is no flash of the page first.
--}}
<div id="rv-splash" aria-hidden="true">
    <div class="rv-splash-flash"></div>
    <svg class="rv-splash-logo" viewBox="0 0 228 44" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <clipPath id="rv-splash-a"><polygon points="0,0 42,0 22,64 0,64"/></clipPath>
            <clipPath id="rv-splash-b"><polygon points="42,0 64,0 64,64 22,64"/></clipPath>
            <clipPath id="rv-splash-w"><rect x="0" y="0" width="232" height="44"/></clipPath>
        </defs>
        <g transform="scale(0.6875)" fill="none" stroke-width="10" stroke-linejoin="round">
            <g class="rv-splash-l"><path clip-path="url(#rv-splash-a)" d="M17 56 V10 H35 A12 12 0 0 1 35 34 H17 M31 34 L48 56" style="stroke:var(--rw-ink,#F2F5FF)"/></g>
            <g class="rv-splash-r"><path clip-path="url(#rv-splash-b)" d="M17 56 V10 H35 A12 12 0 0 1 35 34 H17 M31 34 L48 56" stroke="#3478FF"/></g>
        </g>
        <g transform="translate(58 6) scale(0.73)">
            <g clip-path="url(#rv-splash-w)" fill="none" style="stroke:var(--rw-ink,#F2F5FF)" stroke-width="8">
                <path class="rv-splash-c" style="--i:0" d="M4 48 V4 H18 A10 10 0 0 1 18 24 H4 M17 24 L32 48"/>
                <path class="rv-splash-c" style="--i:1" d="M46 -4 V48"/>
                <path class="rv-splash-c" style="--i:2" d="M62 -4 L78 44 L94 -4"/>
                <path class="rv-splash-c" style="--i:3" d="M110 48 L126 0 L142 48 M115 31 H137"/>
                <path class="rv-splash-c" style="--i:4" d="M157 -4 V40 H178"/>
                <circle class="rv-splash-c" style="--i:5" cx="208" cy="22" r="18"/>
            </g>
        </g>
    </svg>
</div>
<script>
(() => {
    const root = document.documentElement;
    if (!root.classList.contains('rv-splash')) return;
    const el = document.getElementById('rv-splash');
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const minShow = calm ? 500 : 1450; // the name is complete at ~1.25 s
    // Counted from here: this script runs once the styles have loaded, when the animation starts.
    const started = performance.now();
    let done = false;
    const hide = () => {
        if (done) return;
        done = true;
        root.classList.add('rv-splash-out');
        setTimeout(() => root.classList.remove('rv-splash', 'rv-splash-out'), calm ? 200 : 380);
    };
    const whenLoaded = () => setTimeout(hide, Math.max(0, minShow - (performance.now() - started)));
    if (document.readyState === 'complete') whenLoaded(); else addEventListener('load', whenLoaded, { once: true });
    setTimeout(hide, 3000);
    el.addEventListener('pointerdown', hide);
    addEventListener('keydown', hide, { once: true });
})();
</script>
