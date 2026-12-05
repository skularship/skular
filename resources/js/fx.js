/**
 * Global effects of revisi 2026-12-06 (all transform/opacity, all off under prefers-reduced-motion):
 *
 * - Every button follows the pointer while it is over it (not just a hover state): `.sk-fx-follow` with the
 *   `translate`/`rotate` properties, so the existing press and hover transforms still compose. Opt out with
 *   `data-fx="none"`.
 * - Page in and out: the page root slides out on `livewire:navigate` (motion.js plays the entrance).
 * - `skPeek`: the scholarship card zooms out in place, following the pointer's distance to its name or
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
     * Scholarship card preview (revisi 2026-12-08): the card itself zooms out in place into a bigger twin with more
     * info, driven by the pointer. Close to the name or logo it is fully open; moving away fades and shrinks it
     * smoothly, in proportion to how far the pointer is toward the edge of the normal-size card in that direction;
     * once the pointer leaves the normal-size card it is back to normal. Phones open it with a long press.
     * Transform/opacity only (app.css .sk-peek); reduced motion only fades.
     */
    Alpine.data('skPeek', () => ({
        open: false,
        held: false,
        style: '',
        uid: `peek-${Math.random().toString(36).slice(2, 9)}`,
        anchor: null,
        rect: null,
        timer: null,
        frame: 0,
        progress: 0,
        onMove: null,
        onScroll: null,

        enter(event) {
            if (event.pointerType === 'touch' || this.held) {
                return;
            }

            this.anchor = event.currentTarget;

            if (!this.open) {
                this.show();
            }

            this.track(event);
        },

        press(event) {
            const target = event.currentTarget;
            this.held = false;
            window.clearTimeout(this.timer);
            this.timer = window.setTimeout(() => {
                this.held = true;
                this.anchor = target;
                this.show();
                this.apply(1);
            }, 420);
        },

        cancelPress() {
            window.clearTimeout(this.timer);
        },

        card() {
            return this.$root.closest('[data-peek-card]') ?? this.$root;
        },

        overlay() {
            return document.querySelector(`[data-peek-id="${this.uid}"]`);
        },

        show() {
            const card = this.card();
            const rect = card.getBoundingClientRect();
            const anchor = (this.anchor ?? card).getBoundingClientRect();
            const width = Math.min(Math.max(rect.width * 1.25, 340), window.innerWidth - 24);
            const left = Math.min(Math.max(12, rect.left + rect.width / 2 - width / 2), window.innerWidth - width - 12);
            const top = window.innerHeight - rect.top < 440 ? Math.max(12, rect.bottom - 440) : Math.max(12, rect.top - 12);
            const originX = anchor.left + anchor.width / 2 - left;
            const originY = anchor.top + anchor.height / 2 - top;

            this.rect = rect;
            this.style = `left:${left}px;top:${top}px;width:${width}px;--peek-from:${(rect.width / width).toFixed(3)};--peek-origin:${originX.toFixed(0)}px ${originY.toFixed(0)}px`;
            this.open = true;
            card.classList.add('sk-peek-source');

            this.onMove = (event) => this.track(event);
            this.onScroll = () => this.hide();
            window.addEventListener('pointermove', this.onMove, { passive: true });
            window.addEventListener('scroll', this.onScroll, { passive: true, once: true });
        },

        track(event) {
            if (!this.open || this.held || !this.rect || !this.anchor) {
                return;
            }

            const card = this.rect;
            const x = event.clientX;
            const y = event.clientY;

            // Outside the normal-size card: back to normal.
            if (x < card.left || x > card.right || y < card.top || y > card.bottom) {
                this.hide();

                return;
            }

            const anchor = this.anchor.getBoundingClientRect();
            const ax = anchor.left + anchor.width / 2;
            const ay = anchor.top + anchor.height / 2;
            const dx = x - ax;
            const dy = y - ay;
            const distance = Math.hypot(dx, dy);

            if (distance === 0) {
                this.apply(1);

                return;
            }

            // Along the ray from the name/logo centre through the pointer: where it leaves the name/logo box and
            // where it leaves the normal-size card. Inside the name/logo = fully open, at the card edge = closed.
            const ux = dx / distance;
            const uy = dy / distance;
            const exit = (box) => Math.min(
                ux > 0 ? (box.right - ax) / ux : ux < 0 ? (box.left - ax) / ux : Infinity,
                uy > 0 ? (box.bottom - ay) / uy : uy < 0 ? (box.top - ay) / uy : Infinity,
            );
            const inner = exit(anchor);
            const edge = Math.max(inner + 1, exit(card));
            const nx = Math.max(-0.5, Math.min(0.5, (x - card.left) / Math.max(1, card.width) - 0.5));
            const ny = Math.max(-0.5, Math.min(0.5, (y - card.top) / Math.max(1, card.height) - 0.5));

            this.apply(Math.min(1, Math.max(0, (edge - distance) / (edge - inner))), nx, ny);
        },

        apply(progress, nx = 0, ny = 0) {
            this.progress = progress;
            window.cancelAnimationFrame(this.frame);
            this.frame = window.requestAnimationFrame(() => {
                const eased = 1 - (1 - progress) ** 3;
                const overlay = this.overlay();
                overlay?.style.setProperty('--p', progress.toFixed(3));
                overlay?.style.setProperty('--pe', eased.toFixed(3));
                overlay?.style.setProperty('--peek-rx', `${(-ny * 8 * eased).toFixed(2)}deg`);
                overlay?.style.setProperty('--peek-ry', `${(nx * 8 * eased).toFixed(2)}deg`);
                overlay?.style.setProperty('--mx', `${((nx + 0.5) * 100).toFixed(1)}%`);
                overlay?.style.setProperty('--my', `${((ny + 0.5) * 100).toFixed(1)}%`);
                overlay?.classList.toggle('is-live', progress >= 0.5);
                this.card().style.opacity = String(Math.max(0, 1 - progress * 1.4).toFixed(3));
            });
        },

        hide() {
            if (!this.open) {
                return;
            }

            window.removeEventListener('pointermove', this.onMove);
            window.removeEventListener('scroll', this.onScroll);
            this.held = false;
            this.apply(0);
            window.setTimeout(() => {
                if (this.progress === 0) {
                    this.open = false;
                    const card = this.card();
                    card.classList.remove('sk-peek-source');
                    card.style.opacity = '';
                }
            }, prefersReducedMotion() ? 0 : 200);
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
    Alpine.data('skBillboard', (count = 1, every = 5200, memory = '') => ({
        now: 0,
        paused: false,
        ticker: null,
        starter: null,

        init() {
            if (count < 2) {
                return;
            }

            // Revisi 2026-12-05: a board with a memory key carries on where it was after a page change
            // (sessionStorage: the slide and when it was shown), without replaying the slide-in.
            let first_delay = every;
            const saved = this.recall();

            if (saved !== null) {
                const elapsed = Math.max(0, Date.now() - saved.at);
                this.$el.setAttribute('data-still', '');
                this.now = (saved.now + Math.floor(elapsed / every)) % count;
                first_delay = every - (elapsed % every);
                window.requestAnimationFrame(() => window.requestAnimationFrame(() => this.$el.removeAttribute('data-still')));
            }

            this.starter = window.setTimeout(() => {
                this.tick();
                this.ticker = window.setInterval(() => this.tick(), every);
            }, first_delay);
        },

        tick() {
            if (!this.paused && document.visibilityState === 'visible') {
                this.go(this.now + 1);
            }
        },

        recall() {
            if (memory === '') {
                return null;
            }

            try {
                const saved = JSON.parse(window.sessionStorage.getItem(`skular.board.${memory}`) ?? 'null');

                return saved && Number.isInteger(saved.now) && Number.isFinite(saved.at) ? saved : null;
            } catch {
                return null;
            }
        },

        go(index) {
            this.now = (index + count) % count;

            if (memory !== '') {
                try {
                    window.sessionStorage.setItem(`skular.board.${memory}`, JSON.stringify({ now: this.now, at: Date.now() }));
                } catch {
                    // Private mode without storage: the board simply starts over on the next page.
                }
            }
        },

        pos(index) {
            if (index === this.now) {
                return 'now';
            }

            return index === (this.now + 1) % count ? 'next' : 'prev';
        },

        destroy() {
            window.clearTimeout(this.starter);
            window.clearInterval(this.ticker);
        },
    }));
});

initFollow();
initPageLeave();
