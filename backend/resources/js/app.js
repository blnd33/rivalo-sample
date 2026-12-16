// RIVALO player website. Pages are server-rendered and work without JavaScript; this file only
// adds progressive enhancements: offline support (service worker), the "Add to Home Screen"
// hint, show/hide password and closing open menus.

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
