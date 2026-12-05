/**
 * Animation budget (revisi 2026-12-05, perf): looping decorations (marquee, shine, floating emblem, gacha stage,
 * game previews, pulsing pills) keep their animations, but only play while they are on screen. Off screen they get
 * `.sk-offscreen`, which pauses every animation inside (app.css), so a long page such as Toko no longer runs dozens
 * of loops at once. New elements (Livewire morphs, wire:navigate) are picked up by a light MutationObserver that only
 * reacts to added elements.
 */

/** Containers whose looping animations are paused off screen. @type {string} */
const LOOP_SELECTOR = [
    '[data-anim-loop]',
    '.sk-marquee',
    '.sk-cta-shine',
    '.sk-float',
    '.sk-bob',
    '.sk-diamond--float',
    '.sk-diamond[data-gleam]',
    '.sk-gp',
    '.sk-gacha-stage',
    '.sk-gacha-btn',
    '.sk-match-pulse',
    '.sk-think-spin',
    '.animate-pulse',
    '.animate-spin',
].join(',');

/** @type {WeakSet<Element>} */
const watched = new WeakSet();

/** @type {IntersectionObserver|null} */
let loopObserver = null;

/** @type {number} */
let scanTimer = 0;

/**
 * Shared observer: toggles `.sk-offscreen` with a margin so loops are already running when they scroll in.
 *
 * @returns {IntersectionObserver}
 */
function observer() {
    loopObserver ??= new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                entry.target.classList.toggle('sk-offscreen', !entry.isIntersecting);
            });
        },
        { rootMargin: '120px 0px' },
    );

    return loopObserver;
}

/**
 * Watch every looping element under a root that is not watched yet.
 *
 * @param {ParentNode} root
 * @returns {void}
 */
function scan(root) {
    root.querySelectorAll(LOOP_SELECTOR).forEach((element) => {
        if (watched.has(element)) {
            return;
        }

        watched.add(element);
        observer().observe(element);
    });
}

/**
 * Start the budget once per page load.
 *
 * @returns {void}
 */
function init() {
    if (!('IntersectionObserver' in window) || !('MutationObserver' in window)) {
        return;
    }

    scan(document);

    new MutationObserver((records) => {
        if (!records.some((record) => Array.from(record.addedNodes).some((node) => node.nodeType === Node.ELEMENT_NODE))) {
            return;
        }

        window.clearTimeout(scanTimer);
        scanTimer = window.setTimeout(() => scan(document), 200);
    }).observe(document.body, { childList: true, subtree: true });

    document.addEventListener('livewire:navigated', () => scan(document));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
} else {
    init();
}
