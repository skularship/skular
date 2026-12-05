/**
 * Behaviour tracking (revisi 2026-12-05): measures the visible time of the current page view and sends it to
 * /perilaku/durasi with navigator.sendBeacon when the tab is hidden, the page is left, or wire:navigate moves on.
 * No cookie, no third party; the token comes from partials/behavior.
 */
let view = null;
let visibleMs = 0;
let since = null;

/**
 * Pick up the token of the page now shown.
 *
 * @returns {void}
 */
const start = () => {
    const el = document.querySelector('[data-skular-view]');
    view = el ? { token: el.dataset.skularView, csrf: el.dataset.skularViewCsrf, url: el.dataset.skularViewUrl } : null;
    visibleMs = 0;
    since = document.visibilityState === 'visible' ? Date.now() : null;
};

/**
 * Stop counting while the tab is hidden.
 *
 * @returns {void}
 */
const pause = () => {
    if (since !== null) {
        visibleMs += Date.now() - since;
        since = null;
    }
};

/**
 * Send the visible seconds so far (the server keeps the largest value).
 *
 * @returns {void}
 */
const flush = () => {
    if (view === null || typeof navigator.sendBeacon !== 'function') {
        return;
    }

    pause();
    const data = new FormData();
    data.append('_token', view.csrf);
    data.append('token', view.token);
    data.append('seconds', String(Math.round(visibleMs / 1000)));
    navigator.sendBeacon(view.url, data);
};

document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'hidden') {
        flush();
    } else if (since === null) {
        since = Date.now();
    }
});
window.addEventListener('pagehide', flush);
document.addEventListener('livewire:navigating', flush);
document.addEventListener('livewire:navigated', start);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start, { once: true });
} else {
    start();
}
