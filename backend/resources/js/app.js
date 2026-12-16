// RIVALO player website. Pages are server-rendered and work without JavaScript; this file only
// adds progressive enhancements: offline support (service worker), the "Add to Home Screen"
// hint, show/hide password, closing open menus, the featured slider and sharing.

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

// ---------------------------------------------------------------- Store
// Bag: change a quantity and it saves (the Update button stays for keyboards without JavaScript).
document.querySelectorAll('[data-autosubmit]').forEach((form) => {
    form.querySelector('[data-autosubmit-button]')?.classList.add('sr-only');
    form.querySelector('select')?.addEventListener('change', () => form.requestSubmit());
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
