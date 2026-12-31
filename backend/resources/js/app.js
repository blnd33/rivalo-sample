// RIVALO player website. Pages are server-rendered and work without JavaScript; this file only
// adds progressive enhancements: offline support (service worker), the "Add to Home Screen"
// hint, show/hide password, closing open menus, the featured slider, sharing and live pages.

// ---------------------------------------------------------------- Service worker (PWA)
if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {
            // The site works the same without it; nothing to tell the player.
        });
    });
}

// Signing out removes pages and data cached on this device (shared phones and computers).
document.addEventListener('submit', (event) => {
    if (event.target instanceof HTMLFormElement && event.target.hasAttribute('data-sign-out')) {
        navigator.serviceWorker?.controller?.postMessage({ type: 'sign-out' });
    }
});

// ---------------------------------------------------------------- Add to Home Screen hint
const INSTALL_DISMISSED = 'rivalo.installHintDismissed';
const hint = document.querySelector('[data-install-hint]');
const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
let deferredPrompt = null;

function showHint(mode) {
    if (!hint || isStandalone || localStorage.getItem(INSTALL_DISMISSED)) return;
    hint.querySelectorAll('[data-install-mode]').forEach((el) => {
        el.hidden = el.getAttribute('data-install-mode') !== mode;
    });
    hint.hidden = false;
}

// Android and desktop Chrome: the browser offers its own install prompt.
window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredPrompt = event;
    showHint('prompt');
});

// iPhone and iPad Safari: no prompt exists, so explain Share → Add to Home Screen.
const ua = navigator.userAgent;
const isIos = /iPhone|iPad|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
if (isIos && /Safari/.test(ua) && !/CriOS|FxiOS|EdgiOS/.test(ua)) {
    // Wait for a second page view so first-time visitors see the content first.
    const views = Number(sessionStorage.getItem('rivalo.views') || 0) + 1;
    sessionStorage.setItem('rivalo.views', String(views));
    if (views >= 2) showHint('ios');
}

hint?.querySelector('[data-install-accept]')?.addEventListener('click', async () => {
    if (!deferredPrompt) return;
    deferredPrompt.prompt();
    await deferredPrompt.userChoice.catch(() => null);
    deferredPrompt = null;
    hint.hidden = true;
});

hint?.querySelector('[data-install-dismiss]')?.addEventListener('click', () => {
    localStorage.setItem(INSTALL_DISMISSED, '1');
    hint.hidden = true;
});

// ---------------------------------------------------------------- Show / hide password
document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    if (!input) return;
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.querySelector('[data-label-show]').hidden = show;
        button.querySelector('[data-label-hide]').hidden = !show;
    });
});

// ---------------------------------------------------------------- Menus (<details>)
// Close an open menu when clicking elsewhere or pressing Escape.
document.addEventListener('click', (event) => {
    document.querySelectorAll('details[data-menu][open]').forEach((menu) => {
        if (!menu.contains(event.target)) menu.removeAttribute('open');
    });
});
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('details[data-menu][open]').forEach((menu) => {
        menu.removeAttribute('open');
        menu.querySelector('summary')?.focus();
    });
});

// ---------------------------------------------------------------- Offline banner
const offlineBanner = document.querySelector('[data-offline-banner]');
function updateOnline() {
    if (offlineBanner) offlineBanner.hidden = navigator.onLine;
}
window.addEventListener('online', updateOnline);
window.addEventListener('offline', updateOnline);
updateOnline();

// ---------------------------------------------------------------- Featured slider
// Native horizontal scrolling with snap (swipe works without this). This adds page dots and a
// gentle auto-advance that pauses while the player interacts and is off with reduced motion.
document.querySelectorAll('[data-slider]').forEach((slider) => {
    const track = slider.querySelector('[data-slider-track]');
    const dots = [...slider.querySelectorAll('[data-slide-to]')];
    if (!track || dots.length < 2) return;

    const slides = [...track.children];
    const rtl = getComputedStyle(track).direction === 'rtl';
    let index = 0;
    let paused = false;

    const goTo = (i) => {
        index = (i + slides.length) % slides.length;
        const offset = slides[index].offsetLeft - track.offsetLeft;
        track.scrollTo({ left: rtl ? offset - (track.scrollWidth - track.clientWidth) : offset, behavior: 'smooth' });
    };

    // Keep the dots in step with manual swipes.
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.intersectionRatio > 0.6) {
                index = slides.indexOf(entry.target);
                dots.forEach((d, n) => d.setAttribute('aria-current', String(n === index)));
            }
        });
    }, { root: track, threshold: [0.6] });
    slides.forEach((s) => observer.observe(s));

    dots.forEach((dot) => dot.addEventListener('click', () => goTo(Number(dot.dataset.slideTo))));

    ['pointerenter', 'focusin', 'touchstart'].forEach((e) => slider.addEventListener(e, () => { paused = true; }, { passive: true }));
    ['pointerleave', 'focusout'].forEach((e) => slider.addEventListener(e, () => { paused = false; }));

    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        setInterval(() => {
            if (!paused && document.visibilityState === 'visible') goTo(index + 1);
        }, 6000);
    }
});

// ---------------------------------------------------------------- Venue screen sponsors
// Three sponsors at a time; the next group shows every 8 seconds.
const tvSponsors = [...document.querySelectorAll('[data-tv-sponsors] [data-tv-sponsor]')];
if (tvSponsors.length > 3) {
    let first = 0;
    setInterval(() => {
        first = (first + 3) % tvSponsors.length;
        tvSponsors.forEach((el, i) => { el.hidden = !((i - first + tvSponsors.length) % tvSponsors.length < 3); });
    }, 8000);
}

// ---------------------------------------------------------------- Score steppers
// Courtside scoring: big + and − buttons next to a number field (the field still works alone).
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-stepper] [data-step]');
    if (!button) return;
    const input = button.closest('[data-stepper]').querySelector('input[type="number"]');
    const next = Math.min(999, Math.max(0, (parseInt(input.value, 10) || 0) + Number(button.dataset.step)));
    input.value = String(next);
    input.dispatchEvent(new Event('change', { bubbles: true }));
    navigator.vibrate?.(10);
});

// ---------------------------------------------------------------- Share
// The phone's own share sheet (WhatsApp, Telegram…) where there is one; otherwise copy the link.
// The button stays hidden when JavaScript does not run.
document.querySelectorAll('[data-share]').forEach((button) => {
    button.hidden = false;
    button.addEventListener('click', async () => {
        const url = button.dataset.shareUrl || location.href;
        if (navigator.share) {
            try {
                await navigator.share({ title: button.dataset.shareTitle || document.title, url });
            } catch {
                // Closed without sharing.
            }
            return;
        }
        try {
            await navigator.clipboard.writeText(url);
        } catch {
            window.prompt('', url);
            return;
        }
        const label = button.querySelector('[data-share-label]');
        if (!label) return;
        const original = label.textContent;
        label.textContent = button.dataset.shareDone;
        setTimeout(() => { label.textContent = original; }, 2500);
    });
});

// ---------------------------------------------------------------- Share cards
// Draws a 1080×1350 picture (fits Instagram, WhatsApp and Facebook) of a result or a final
// place, then offers the phone's share sheet with the picture, or a download.
const CARD_FONT = '-apple-system, BlinkMacSystemFont, "SF Pro Display", "Segoe UI", Roboto, "Noto Sans Arabic", Tahoma, sans-serif';

function fitText(ctx, text, maxWidth, size, weight = 700) {
    let s = size;
    ctx.font = `${weight} ${s}px ${CARD_FONT}`;
    while (s > 28 && ctx.measureText(text).width > maxWidth) {
        s -= 4;
        ctx.font = `${weight} ${s}px ${CARD_FONT}`;
    }
    if (ctx.measureText(text).width <= maxWidth) return text;
    let cut = text;
    while (cut.length > 1 && ctx.measureText(`${cut}…`).width > maxWidth) cut = cut.slice(0, -1);
    return `${cut}…`;
}

function drawCard(card) {
    const W = 1080;
    const H = 1350;
    const canvas = document.createElement('canvas');
    canvas.width = W;
    canvas.height = H;
    const ctx = canvas.getContext('2d');
    const rtl = document.documentElement.dir === 'rtl';
    ctx.direction = rtl ? 'rtl' : 'ltr';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'alphabetic';

    // Background: navy with a blue glow from the top.
    ctx.fillStyle = '#060A16';
    ctx.fillRect(0, 0, W, H);
    let g = ctx.createRadialGradient(W / 2, -120, 40, W / 2, -120, 1100);
    g.addColorStop(0, '#1D4DB8');
    g.addColorStop(0.45, '#0A1A3D');
    g.addColorStop(1, 'rgba(6,10,22,0)');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, W, H);
    g = ctx.createRadialGradient(W, H + 200, 20, W, H + 200, 800);
    g.addColorStop(0, 'rgba(52,120,255,0.22)');
    g.addColorStop(1, 'rgba(6,10,22,0)');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, W, H);

    // Wordmark.
    ctx.fillStyle = '#5B8FFF';
    ctx.font = `800 54px ${CARD_FONT}`;
    ctx.fillText('RIVALO', W / 2, 130);
    ctx.fillStyle = 'rgba(255,255,255,0.6)';
    ctx.fillText(fitText(ctx, card.tournament || '', W - 160, 40, 600), W / 2, 205);

    // Rounded panel.
    const panel = { x: 70, y: 280, w: W - 140, h: 820, r: 56 };
    ctx.beginPath();
    ctx.roundRect(panel.x, panel.y, panel.w, panel.h, panel.r);
    ctx.fillStyle = 'rgba(17,26,46,0.92)';
    ctx.fill();
    ctx.strokeStyle = 'rgba(255,255,255,0.08)';
    ctx.lineWidth = 2;
    ctx.stroke();

    const t = card.texts || {};
    if (card.kind === 'place') {
        const medal = { 1: '#FFD60A', 2: '#D1D1D6', 3: '#FF9F0A' }[card.place] || '#5B8FFF';
        ctx.beginPath();
        ctx.arc(W / 2, 520, 150, 0, Math.PI * 2);
        ctx.fillStyle = `${medal}26`;
        ctx.fill();
        ctx.lineWidth = 10;
        ctx.strokeStyle = medal;
        ctx.stroke();
        ctx.fillStyle = medal;
        ctx.font = `800 170px ${CARD_FONT}`;
        ctx.fillText(String(card.place), W / 2, 580);
        ctx.fillStyle = '#fff';
        ctx.fillText(fitText(ctx, card.place_label || '', panel.w - 120, 76, 800), W / 2, 790);
        ctx.fillStyle = 'rgba(255,255,255,0.75)';
        ctx.fillText(fitText(ctx, card.name || '', panel.w - 120, 56, 600), W / 2, 880);
        if (card.stage) {
            ctx.fillStyle = 'rgba(255,255,255,0.45)';
            ctx.fillText(fitText(ctx, card.stage, panel.w - 120, 36, 500), W / 2, 960);
        }
    } else {
        ctx.fillStyle = 'rgba(255,255,255,0.5)';
        ctx.fillText(fitText(ctx, card.stage || t.final || '', panel.w - 120, 38, 600), W / 2, 370);
        const rows = [[card.a, 1], [card.b, 2]];
        rows.forEach(([name, slot], i) => {
            const y = 520 + i * 220;
            const won = card.winner === slot;
            if (won) {
                ctx.beginPath();
                ctx.roundRect(panel.x + 40, y - 105, panel.w - 80, 160, 36);
                ctx.fillStyle = 'rgba(52,120,255,0.18)';
                ctx.fill();
            }
            ctx.fillStyle = won ? '#fff' : 'rgba(255,255,255,0.72)';
            ctx.fillText(fitText(ctx, name || '', panel.w - 160, 64, won ? 800 : 600), W / 2, y);
            if (won) {
                ctx.fillStyle = '#8DB7FF';
                ctx.font = `700 30px ${CARD_FONT}`;
                ctx.fillText((t.winner || '').toUpperCase(), W / 2, y + 42);
            }
        });
        ctx.fillStyle = '#fff';
        ctx.direction = 'ltr';
        ctx.fillText(fitText(ctx, card.score || '', panel.w - 120, 110, 800), W / 2, 1010);
        ctx.direction = rtl ? 'rtl' : 'ltr';
        if (card.winner === null && card.is_draw) {
            ctx.fillStyle = 'rgba(255,255,255,0.6)';
            ctx.font = `600 36px ${CARD_FONT}`;
            ctx.fillText(t.draw || '', W / 2, 1065);
        }
    }

    // Footer: link without the scheme.
    ctx.fillStyle = 'rgba(255,255,255,0.55)';
    ctx.font = `600 34px ${CARD_FONT}`;
    ctx.direction = 'ltr';
    ctx.fillText(fitText(ctx, (card.url || location.host).replace(/^https?:\/\//, ''), W - 140, 34, 600), W / 2, 1230);
    return canvas;
}

document.querySelectorAll('[data-share-card]').forEach((button) => {
    if (!HTMLCanvasElement.prototype.toBlob || !CanvasRenderingContext2D.prototype.roundRect) return;
    button.hidden = false;
    button.addEventListener('click', async () => {
        const card = JSON.parse(button.dataset.shareCard);
        const t = card.texts || {};
        if (document.fonts?.ready) await document.fonts.ready;
        const blob = await new Promise((resolve) => drawCard(card).toBlob(resolve, 'image/png'));
        if (!blob) return;
        const file = new File([blob], `${t.filename || 'rivalo'}.png`, { type: 'image/png' });
        const url = URL.createObjectURL(blob);

        const dialog = document.createElement('dialog');
        dialog.className = 'share-card-dialog';
        dialog.setAttribute('aria-label', t.title || '');
        dialog.innerHTML = `
            <img alt="" class="share-card-image">
            <div class="share-card-actions">
                <button type="button" class="btn btn-primary" data-act="share" hidden></button>
                <a class="btn btn-secondary" data-act="download"></a>
                <button type="button" class="btn btn-ghost" data-act="close"></button>
            </div>`;
        dialog.querySelector('img').src = url;
        const shareButton = dialog.querySelector('[data-act="share"]');
        const download = dialog.querySelector('[data-act="download"]');
        const close = dialog.querySelector('[data-act="close"]');
        shareButton.textContent = t.share || 'Share';
        download.textContent = t.download || 'Download';
        close.textContent = t.close || 'Close';
        download.href = url;
        download.download = file.name;
        if (navigator.canShare?.({ files: [file] })) {
            shareButton.hidden = false;
            shareButton.addEventListener('click', async () => {
                try {
                    await navigator.share({ files: [file], title: card.tournament, url: card.url });
                } catch {
                    // Closed without sharing.
                }
            });
        }
        const done = () => {
            dialog.close();
            dialog.remove();
            URL.revokeObjectURL(url);
            button.focus();
        };
        close.addEventListener('click', done);
        dialog.addEventListener('cancel', (e) => { e.preventDefault(); done(); });
        dialog.addEventListener('click', (e) => { if (e.target === dialog) done(); });
        document.body.append(dialog);
        dialog.showModal();
    });
});

// ---------------------------------------------------------------- Live
// During an event, fixtures and match pages fetch themselves again every few seconds and swap in
// the parts marked [data-live-region]. Only while the tab is visible and online; never while
// the player is using something inside a region; stops when the page is no longer live.
const live = document.querySelector('[data-live]');
if (live && 'DOMParser' in window) {
    live.hidden = false;
    const every = Math.max(10, Number(live.dataset.liveInterval) || 20) * 1000;
    const time = live.querySelector('[data-live-time]');
    const clock = new Intl.DateTimeFormat(document.documentElement.lang || undefined, { hour: '2-digit', minute: '2-digit' });
    let busy = false;
    let timer = null;

    const refresh = async () => {
        if (busy || document.visibilityState !== 'visible' || !navigator.onLine) return;
        busy = true;
        try {
            const response = await fetch(location.href, { cache: 'no-store', credentials: 'same-origin', headers: { Accept: 'text/html' } });
            if (!response.ok) return;
            const fresh = new DOMParser().parseFromString(await response.text(), 'text/html');
            document.querySelectorAll('[data-live-region]').forEach((region) => {
                const next = fresh.querySelector(`[data-live-region="${region.dataset.liveRegion}"]`);
                if (!next || next.innerHTML === region.innerHTML || region.contains(document.activeElement)) return;
                // Keep sideways scroll positions (the bracket) where the player left them.
                const scrolls = [...region.querySelectorAll('.rail')].map((el) => el.scrollLeft);
                region.innerHTML = next.innerHTML;
                region.querySelectorAll('.rail').forEach((el, i) => { el.scrollLeft = scrolls[i] ?? 0; });
            });
            if (time) time.textContent = live.dataset.liveTemplate.replace(':time', clock.format(new Date()));
            if (!fresh.querySelector('[data-live]')) {
                clearInterval(timer);
                live.hidden = true;
            }
        } catch {
            // Offline or a server hiccup: try again next time.
        } finally {
            busy = false;
        }
    };

    timer = setInterval(refresh, every);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') refresh();
    });
}

// ---------------------------------------------------------------- Venue TV screen
// Keeps the clock current and asks the browser to keep the screen on.
if (document.body.hasAttribute('data-tv')) {
    const clockEl = document.querySelector('[data-tv-clock]');
    const tick = () => {
        if (!clockEl) return;
        try {
            clockEl.textContent = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', timeZone: clockEl.dataset.tz || undefined }).format(new Date());
        } catch {
            clockEl.textContent = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit' }).format(new Date());
        }
    };
    setInterval(tick, 15000);
    const keepAwake = () => navigator.wakeLock?.request('screen').catch(() => {});
    keepAwake();
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') keepAwake();
    });
}

// ---------------------------------------------------------------- Store
// Bag: change a quantity and it saves (the Update button stays for keyboards without JavaScript).
document.querySelectorAll('[data-autosubmit]').forEach((form) => {
    form.querySelector('[data-autosubmit-button]')?.classList.add('sr-only');
    form.querySelectorAll('select').forEach((select) => select.addEventListener('change', () => form.requestSubmit()));
});

// Checkout: show only the fields for pickup or delivery, and keep the total in step. The total
// the player saw is sent along, so the order is refused if a price changed meanwhile.
document.querySelectorAll('[data-checkout]').forEach((form) => {
    const subtotal = Number(form.dataset.subtotal);
    const currency = form.dataset.currency;
    const format = (minor) => `${new Intl.NumberFormat('en-US').format(minor)} ${currency}`;
    const update = () => {
        const chosen = form.querySelector('input[name="fulfillment"]:checked');
        const mode = chosen?.value;
        form.querySelectorAll('[data-when]').forEach((el) => { el.hidden = el.dataset.when !== mode; });
        let fee = 0;
        let known = true;
        if (mode === 'delivery') {
            const zone = form.querySelector('[data-zone]');
            const raw = zone ? zone.selectedOptions[0]?.dataset.fee : chosen.dataset.fee;
            known = raw !== undefined && raw !== '';
            fee = known ? Number(raw) : 0;
        }
        const feeLabel = form.querySelector('[data-fee-label]');
        if (feeLabel) feeLabel.textContent = !mode || !known ? '—' : (fee > 0 ? format(fee) : (feeLabel.dataset.freeText || feeLabel.textContent));
        const totalLabel = form.querySelector('[data-total-label]');
        if (totalLabel) totalLabel.textContent = format(subtotal + fee);
        const expected = form.querySelector('[data-expected-total]');
        if (expected) expected.value = mode && known ? String(subtotal + fee) : '';
    };
    form.addEventListener('change', update);
    update();
});

// After "Order on WhatsApp": open WhatsApp once for this order (not again when coming back).
document.querySelectorAll('[data-whatsapp-auto]').forEach((el) => {
    const key = `rivalo.whatsappSent.${el.dataset.order}`;
    if (sessionStorage.getItem(key)) return;
    sessionStorage.setItem(key, '1');
    setTimeout(() => { window.location.href = el.dataset.whatsappAuto; }, 900);
});

// Sideways chip rows: bring the selected chip into view (it can sit past the screen edge on phones).
document.querySelectorAll('.rail [aria-current="page"]').forEach((chip) => {
    const rail = chip.closest('.rail');
    if (rail.scrollWidth > rail.clientWidth) {
        const c = chip.getBoundingClientRect();
        const r = rail.getBoundingClientRect();
        rail.scrollLeft += getComputedStyle(rail).direction === 'rtl' ? c.right - r.right + 16 : c.left - r.left - 16;
    }
});

// ---------------------------------------------------------------- Page-change line
// A thin blue line at the top while the next page loads. Shown only if loading takes longer
// than a moment, so quick page changes stay clean. The opening screen shows only on the first
// page of a visit (components/site/splash.blade.php).
const progress = document.getElementById('rv-progress');
let progressTimer = null;

function startProgress() {
    if (!progress) return;
    clearTimeout(progressTimer);
    progressTimer = setTimeout(() => progress.classList.add('is-loading'), 150);
}

function stopProgress() {
    clearTimeout(progressTimer);
    progress?.classList.remove('is-loading');
}

document.addEventListener('click', (event) => {
    const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if ((link.target && link.target !== '_self') || link.hasAttribute('download')) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || !/^https?:$/.test(url.protocol)) return;
    if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
    if (/\.(ics|xlsx|csv|pdf|png|jpe?g)$/i.test(url.pathname)) return;
    startProgress();
});

document.addEventListener('submit', (event) => {
    // Runs after the page's own submit handlers, so forms that stay on the page are skipped.
    setTimeout(() => {
        if (!event.defaultPrevented && event.target instanceof HTMLFormElement && (event.target.method || 'get').toLowerCase() !== 'dialog') startProgress();
    }, 0);
});

// Coming back with the Back button shows the stored page: the line must not stay on it.
window.addEventListener('pageshow', stopProgress);

// ---------------------------------------------------------------- Glass header and tab bar
// The header is clear at the top of the page and frosted once it scrolls; on phones a small
// page title replaces the logo. The floating tab bar shrinks to one button while scrolling down
// and comes back when scrolling up (as on iPhone). Pages with a main action (Register, Add to
// bag) start with it shrunk; tapping the small button opens it again.
const siteHeader = document.querySelector('[data-site-header]');
const dock = document.querySelector('[data-dock]');
const heroEl = document.querySelector('[data-hero]');
let lastY = window.scrollY;
let ticking = false;

function onScroll() {
    const y = window.scrollY;
    siteHeader?.classList.toggle('is-scrolled', y > 6);
    siteHeader?.classList.toggle('show-title', y > 72);
    // Over a photo that runs under the header (phones), the header uses the dark colors.
    if (siteHeader && heroEl) {
        const over = window.innerWidth < 640 && heroEl.getBoundingClientRect().bottom > siteHeader.offsetHeight;
        siteHeader.classList.toggle('dark-zone', over);
        siteHeader.classList.toggle('over-hero', over && y < 6);
    }
    if (dock && dock.querySelector('.dock-tabs')?.offsetParent !== null) {
        const hasAction = !!dock.querySelector('.dock-action');
        const atBottom = window.innerHeight + y >= document.documentElement.scrollHeight - 4;
        if (y > lastY + 6 && y > 90) dock.classList.add('is-min');
        // Scrolling up opens it again; with a page action it stays small until tapped.
        else if (!hasAction && (y < lastY - 6 || y < 40 || atBottom)) dock.classList.remove('is-min');
    }
    lastY = y;
    ticking = false;
}
window.addEventListener('resize', () => requestAnimationFrame(onScroll));
window.addEventListener('scroll', () => {
    if (!ticking) { ticking = true; requestAnimationFrame(onScroll); }
}, { passive: true });
onScroll();

dock?.querySelector('.dock-tabs')?.addEventListener('click', (event) => {
    if (!dock.classList.contains('is-min')) return;
    event.preventDefault();
    dock.classList.remove('is-min');
}, true);
