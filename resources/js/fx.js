/**
 * Global effects of revisi 2026-12-06 (all transform/opacity, all off under prefers-reduced-motion):
 *
 * - Every button follows the pointer while it is over it (not just a hover state): `.sk-fx-follow` with the
 *   `translate`/`rotate` properties, so the existing press and hover transforms still compose. Opt out with
 *   `data-fx="none"`.
 * - Page in and out: the page root slides out on `livewire:navigate` (motion.js plays the entrance).
 * - `skPeek`: the scholarship card grows into a bigger card with more info when the pointer rests on its name or
 *   logo, and shrinks back when it leaves (teleported to <body>, so nothing clips it).
 * - `skUnlock`: the padlock on a Pro feature that just opened; a tap breaks it and shows "Congrats" once per feature.
 * - `skThinking`: rotating slang lines for long waits.
 * - `skBillboard`: the in-app notice board that slides through the notices on its own.
 */
import { prefersReducedMotion } from './motion';

/** Elements that follow the pointer. @type {string} */
const FOLLOW_SELECTOR = 'button, a.sk-btn-3d, .sk-btn-3d, [role="button"], [data-fx="follow"]';

/** Elements bigger than this (px) are cards, not buttons: they do not move. @type {{w: number, h: number}} */
const MAX_FOLLOW = { w: 420, h: 140 };

/** @type {HTMLElement|null} */
let followed = null;

/** @type {number} */
let followFrame = 0;

/**
 * Whether the device has a fine pointer (mouse/trackpad).
 *
 * @returns {boolean}
 */
const finePointer = () => window.matchMedia('(hover: hover) and (pointer: fine)').matches;

/**
 * Reset the follow offset of an element.
 *
 * @param {HTMLElement|null} element
 * @returns {void}
 */
const release = (element) => {
    if (element === null) {
        return;
    }

    element.style.setProperty('--fx-tx', '0px');
    element.style.setProperty('--fx-ty', '0px');
    element.style.setProperty('--fx-rot', '0deg');
};

/**
 * Pointer move handler: the hovered button leans toward the pointer.
 *
 * @param {PointerEvent} event
 * @returns {void}
 */
const onPointerMove = (event) => {
    if (event.pointerType !== 'mouse') {
        return;
    }

    const target = event.target instanceof Element ? event.target.closest(FOLLOW_SELECTOR) : null;
    const element = target instanceof HTMLElement && !target.matches(':disabled, [aria-disabled="true"]') && target.closest('[data-fx="none"]') === null
        ? target
        : null;

    if (element !== followed) {
        release(followed);
        followed = element;
    }

    if (element === null) {
        return;
    }

    const rect = element.getBoundingClientRect();

    if (rect.width > MAX_FOLLOW.w || rect.height > MAX_FOLLOW.h) {
        return;
    }

    element.classList.add('sk-fx-follow');

    if (followFrame !== 0) {
        return;
    }

    followFrame = window.requestAnimationFrame(() => {
        followFrame = 0;
        const x = (event.clientX - (rect.left + rect.width / 2)) / (rect.width / 2);
        const y = (event.clientY - (rect.top + rect.height / 2)) / (rect.height / 2);
        const reach = Math.min(7, Math.max(3, rect.width / 22));

        element.style.setProperty('--fx-tx', `${(x * reach).toFixed(2)}px`);
        element.style.setProperty('--fx-ty', `${(y * reach * 0.6).toFixed(2)}px`);
        element.style.setProperty('--fx-rot', `${(x * 1.6).toFixed(2)}deg`);
    });
};

/**
 * Turn the pointer-follow on (desktop pointers only).
 *
 * @returns {void}
 */
const initFollow = () => {
    if (prefersReducedMotion() || !finePointer()) {
        return;
    }

    document.addEventListener('pointermove', onPointerMove, { passive: true });
    document.addEventListener('pointerleave', () => {
        release(followed);
        followed = null;
    });
};

/**
 * Slide the page out before Livewire swaps it.
 *
 * @returns {void}
 */
const initPageLeave = () => {
    document.addEventListener('livewire:navigate', (event) => {
        if (prefersReducedMotion() || event.defaultPrevented) {
            return;
        }

        const root = document.querySelector('[data-page-root]');
        root?.classList.remove('sk-page-enter');
        root?.classList.add('sk-page-leave');
    });

    document.addEventListener('livewire:navigated', () => {
        document.querySelector('[data-page-root]')?.classList.remove('sk-page-leave');
    });

    // Back/forward cache: never keep a page stuck in its "leaving" state.
    window.addEventListener('pageshow', () => {
        document.querySelector('[data-page-root]')?.classList.remove('sk-page-leave');
    });
};

/** localStorage key of the Pro features whose padlock was already broken. @type {string} */
const UNLOCK_KEY = 'skular.unlocked';

/**
 * Read the broken padlocks.
 *
 * @returns {string[]}
 */
const unlockedKeys = () => {
    try {
        const parsed = JSON.parse(window.localStorage.getItem(UNLOCK_KEY) ?? '[]');

        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
};

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    /**
     * Scholarship card preview that grows out of the card.
     *
     * @param {number} delay Wait (ms) before opening on hover.
     */
    Alpine.data('skPeek', (delay = 260) => ({
        open: false,
        state: 'closed',
        style: '',
        timer: null,
        closeTimer: null,
        held: false,

        enter() {
            window.clearTimeout(this.closeTimer);
            window.clearTimeout(this.timer);
            this.timer = window.setTimeout(() => this.show(), delay);
        },

        leave() {
            window.clearTimeout(this.timer);
            window.clearTimeout(this.closeTimer);
            this.closeTimer = window.setTimeout(() => this.hide(), 140);
        },

        press() {
            this.held = false;
            window.clearTimeout(this.timer);
            this.timer = window.setTimeout(() => {
                this.held = true;
                this.show();
            }, 420);
        },

        cancelPress() {
            window.clearTimeout(this.timer);
        },

        show() {
            const card = this.$root.closest('[data-peek-card]') ?? this.$root;
            const rect = card.getBoundingClientRect();
            const width = Math.min(Math.max(rect.width * 1.25, 340), window.innerWidth - 24);
            const left = Math.min(Math.max(12, rect.left + rect.width / 2 - width / 2), window.innerWidth - width - 12);
            const below = window.innerHeight - rect.top;
            const top = below < 440 ? Math.max(12, rect.bottom - 440) : Math.max(12, rect.top - 12);
            const originX = rect.left + rect.width / 2 - left;
            const originY = rect.top + 40 - top;

            this.style = `left:${left}px;top:${top}px;width:${width}px;--peek-from:${(rect.width / width).toFixed(3)};--peek-origin:${originX.toFixed(0)}px ${originY.toFixed(0)}px`;
            this.open = true;
            card.classList.add('sk-peek-source', 'is-peeking');
            this.$nextTick(() => window.requestAnimationFrame(() => {
                this.state = 'open';
            }));
        },

        hide() {
            if (!this.open) {
                return;
            }

            this.state = 'closed';
            const card = this.$root.closest('[data-peek-card]') ?? this.$root;
            card.classList.remove('is-peeking');
            window.setTimeout(() => {
                if (this.state === 'closed') {
                    this.open = false;
                }
            }, prefersReducedMotion() ? 0 : 320);
        },
    }));

    /**
     * Padlock of a Pro feature that is open for this account. The first tap breaks it, then "Congrats".
     *
     * @param {string} key Feature key (one celebration per feature and browser).
     * @param {string} title Feature name for the celebration.
     */
    Alpine.data('skUnlock', (key, title = '') => ({
        broken: unlockedKeys().includes(key),

        smash() {
            if (this.broken) {
                return;
            }

            this.$refs.lock?.classList.add('is-broken');
            window.skularSfx?.play?.('unlock');

            try {
                window.localStorage.setItem(UNLOCK_KEY, JSON.stringify([...unlockedKeys(), key].slice(-80)));
            } catch {
                // Private mode: the padlock simply breaks again next time.
            }

            window.setTimeout(() => {
                this.broken = true;
                window.skularCelebrate?.({
                    eyebrow: 'Fitur Pro kebuka',
                    title: 'CONGRATS! Gemboknya pecah!',
                    lines: [title !== '' ? `${title} sekarang punyamu.` : 'Fitur ini sekarang punyamu.', 'Gas pakai, jangan cuma dipajang.'],
                    badge: 'star',
                    cta: 'Gaskeun',
                });
            }, prefersReducedMotion() ? 0 : 650);
        },
    }));

    /**
     * Rotating slang lines while the system thinks.
     *
     * @param {string[]} lines
     * @param {number} every Milliseconds per line.
     */
    Alpine.data('skThinking', (lines = [], every = 2300) => ({
        line: '',
        order: [],
        index: 0,
        ticker: null,

        init() {
            // The first line stays first (it names the action), the rest are shuffled.
            const [first, ...rest] = lines;
            this.order = first === undefined ? [] : [first, ...rest.sort(() => Math.random() - 0.5)];
            this.line = this.order[0] ?? '';

            if (this.order.length < 2) {
                return;
            }

            this.ticker = window.setInterval(() => {
                this.index = (this.index + 1) % this.order.length;
                this.line = this.order[this.index];
                const element = this.$refs.line;

                if (element && !prefersReducedMotion()) {
                    element.classList.remove('is-swapping');
                    void element.offsetWidth;
                    element.classList.add('is-swapping');
                }
            }, every);
        },

        destroy() {
            window.clearInterval(this.ticker);
        },
    }));

    /**
     * In-app notice board: one notice at a time, sliding to the next by itself (pauses on hover).
     *
     * @param {number} count Number of slides.
     * @param {number} every Milliseconds per slide.
     */
    Alpine.data('skBillboard', (count = 1, every = 5200) => ({
        now: 0,
        paused: false,
        ticker: null,

        init() {
            if (count < 2) {
                return;
            }

            this.ticker = window.setInterval(() => {
                if (!this.paused && document.visibilityState === 'visible') {
                    this.go(this.now + 1);
                }
            }, every);
        },

        go(index) {
            this.now = (index + count) % count;
        },

        pos(index) {
            if (index === this.now) {
                return 'now';
            }

            return index === (this.now + 1) % count ? 'next' : 'prev';
        },

        destroy() {
            window.clearInterval(this.ticker);
        },
    }));
});

initFollow();
initPageLeave();
