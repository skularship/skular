/**
 * Global effects of revisi 2026-12-06 (all transform/opacity, all off under prefers-reduced-motion):
 *
 * - Every button follows the pointer while it is over it (not just a hover state): `.sk-fx-follow` with the
 *   `translate`/`rotate` properties, so the existing press and hover transforms still compose. Opt out with
 *   `data-fx="none"`.
 * - Page in and out: the page root slides out on `livewire:navigate` (motion.js plays the entrance).
 * - `skPeek`: the scholarship card zooms out in place, following the pointer's distance to its name or
 *   logo, and shrinks back when it leaves (teleported to <body>, so nothing clips it). Touch: press and hold.
 * - `skHoldPreview`: press and hold a scholarship name (calendar) to see a small preview sheet; a tap still opens it.
 * - `skUnlock`: the padlock on a Pro feature that just opened; a tap breaks it and shows "Congrats" once per feature.
 * - `window.skularShatter(el)`: the Toko discount "pecah kaca" shards over any element (Pro padlock, payment).
 * - `skThinking`: rotating slang lines for long waits.
 * - `skSendFiles`: the "Mengirim berkas" counter and one send SFX per flying file in the matching animation.
 * - `skBillboard`: the in-app notice board that slides through the notices on its own.
 */
import { prefersReducedMotion } from './motion';

/** Touch press-and-hold before a preview opens (ms). @type {number} */
const HOLD_MS = 520;

/** Finger movement (px) that turns a hold into a scroll and cancels it. @type {number} */
const HOLD_SLOP = 10;

/** Elements that follow the pointer. @type {string} */
const FOLLOW_SELECTOR = 'button, a.sk-btn-3d, .sk-btn-3d, [role="button"], [data-fx="follow"]';

/** Elements bigger than this (px) are cards, not buttons: they do not move. @type {{w: number, h: number}} */
const MAX_FOLLOW = { w: 420, h: 140 };

/** @type {HTMLElement|null} */
let followed = null;

/** @type {number} */
let followFrame = 0;

/** Last pointer position seen by the follow effect. @type {{x: number, y: number}} */
let lastPointer = { x: 0, y: 0 };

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

    lastPointer = { x: event.clientX, y: event.clientY };

    if (followFrame !== 0) {
        return;
    }

    // Revisi 2026-12-05 (perf): layout is read once per frame inside the frame callback, not on every pointer event.
    followFrame = window.requestAnimationFrame(() => {
        followFrame = 0;
        const element = followed;

        if (element === null) {
            return;
        }

        const rect = element.getBoundingClientRect();

        if (rect.width > MAX_FOLLOW.w || rect.height > MAX_FOLLOW.h) {
            return;
        }

        element.classList.add('sk-fx-follow');
        const x = (lastPointer.x - (rect.left + rect.width / 2)) / (rect.width / 2);
        const y = (lastPointer.y - (rect.top + rect.height / 2)) / (rect.height / 2);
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

/** Shard outlines shared with the Toko discount card (premium/index). @type {Array<object>} */
const SHARDS = [
    { clip: 'polygon(0 0, 34% 0, 26% 48%, 0 42%)', sx: '-64px', sy: '-42px', sz: '60px', rx: '35deg', ry: '-45deg', rz: '-24deg', d: '0ms' },
    { clip: 'polygon(34% 0, 68% 0, 60% 44%, 26% 48%)', sx: '-6px', sy: '-58px', sz: '80px', rx: '48deg', ry: '18deg', rz: '14deg', d: '20ms' },
    { clip: 'polygon(68% 0, 100% 0, 100% 46%, 60% 44%)', sx: '68px', sy: '-40px', sz: '65px', rx: '30deg', ry: '52deg', rz: '28deg', d: '35ms' },
    { clip: 'polygon(0 42%, 26% 48%, 22% 100%, 0 100%)', sx: '-72px', sy: '46px', sz: '50px', rx: '-36deg', ry: '-40deg', rz: '-32deg', d: '15ms' },
    { clip: 'polygon(26% 48%, 60% 44%, 66% 100%, 22% 100%)', sx: '4px', sy: '60px', sz: '75px', rx: '-44deg', ry: '12deg', rz: '-10deg', d: '40ms' },
    { clip: 'polygon(60% 44%, 100% 46%, 100% 100%, 66% 100%)', sx: '76px', sy: '48px', sz: '58px', rx: '-32deg', ry: '44deg', rz: '26deg', d: '25ms' },
];

/**
 * Break an element like the Toko discount card (revisi 2026-12-10 malam, Farhan: reuse the voucher animation for
 * payments and Pro padlocks): six glassy shards fly off a fixed overlay at the element's place, with the shatter SFX
 * and a small particle burst. Nothing happens under reduced motion or on lite devices.
 *
 * @param {Element|null} element
 * @param {{ sfx?: boolean, radius?: string }} options
 * @returns {void}
 */
const shatter = (element, options = {}) => {
    if (! element || prefersReducedMotion() || document.documentElement.hasAttribute('data-lite')) {
        return;
    }

    const rect = element.getBoundingClientRect();

    if (rect.width === 0 || rect.height === 0) {
        return;
    }

    const stage = document.createElement('div');
    stage.className = 'sk-shatter-stage pointer-events-none';
    stage.setAttribute('aria-hidden', 'true');
    Object.assign(stage.style, { position: 'fixed', left: `${rect.left}px`, top: `${rect.top}px`, width: `${rect.width}px`, height: `${rect.height}px`, zIndex: '120' });

    const radius = options.radius ?? window.getComputedStyle(element).borderRadius;
    const flash = document.createElement('div');
    flash.className = 'sk-shatter-flash absolute inset-0 bg-white';
    flash.style.borderRadius = radius;
    stage.appendChild(flash);

    SHARDS.forEach((shard) => {
        const piece = document.createElement('span');
        piece.className = 'sk-shard absolute inset-0';
        piece.style.cssText = `clip-path:${shard.clip};--sx:${shard.sx};--sy:${shard.sy};--sz:${shard.sz};--srx:${shard.rx};--sry:${shard.ry};--srz:${shard.rz};animation-delay:${shard.d};border-radius:${radius}`;
        stage.appendChild(piece);
    });

    document.body.appendChild(stage);

    if (options.sfx !== false) {
        window.skularSfx?.play?.('shatter');
    }

    window.skularParticles?.burst?.({
        x: rect.left + rect.width / 2,
        y: rect.top + rect.height / 2,
        count: 18,
        speed: 360,
        life: 1.2,
        colors: ['--color-brand-amber', '--color-brand-teal-light', '#fff'],
        shapes: ['diamond', 'rect'],
    });

    window.setTimeout(() => stage.remove(), 900);
};

window.skularShatter = shatter;

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    /**
     * Scholarship card preview (revisi 2026-12-08, calmer in revisi 2026-12-05): the card itself zooms out in place
     * into a bigger twin with more info. It opens only after the pointer rests on the name or logo for a moment
     * (hover intent, so passing over a card does nothing), grows slowly and smoothly, stays open while the pointer is
     * on the card or on the preview (so its "Lihat detail" link can be clicked), and closes softly a moment after the
     * pointer has left both. Phones open it with a long press and close it with a tap outside.
     * Transform/opacity only (app.css .sk-peek); reduced motion only fades.
     */
    Alpine.data('skPeek', () => ({
        open: false,
        held: false,
        style: '',
        uid: `peek-${Math.random().toString(36).slice(2, 9)}`,
        startX: 0,
        startY: 0,
        anchor: null,
        timer: null,
        intent: null,
        closing: null,
        frame: 0,
        progress: 0,
        onMove: null,
        onScroll: null,

        enter(event) {
            if (event.pointerType === 'touch' || this.held) {
                return;
            }

            const target = event.currentTarget;

            if (this.open) {
                window.clearTimeout(this.closing);

                return;
            }

            // Hover intent: the pointer has to rest on the name/logo before the preview opens.
            window.clearTimeout(this.intent);
            this.intent = window.setTimeout(() => {
                this.anchor = target;
                this.show();
            }, 450);
            target.addEventListener('pointerleave', () => window.clearTimeout(this.intent), { once: true });
        },

        press(event) {
            // Revisi 2026-12-10 (Farhan: "di mobile preview tidak bekerja"): press-and-hold works on touch again.
            // QC 2026-12-06 saw a resting finger while scrolling pop cards open, so the hold is longer on touch and
            // any finger movement past HOLD_SLOP (a scroll) cancels it.
            const target = event.currentTarget;
            const point = event.touches?.[0] ?? event;
            this.startX = point.clientX ?? 0;
            this.startY = point.clientY ?? 0;
            this.held = false;
            window.clearTimeout(this.timer);
            this.timer = window.setTimeout(() => {
                this.held = true;
                this.anchor = target;
                navigator.vibrate?.(12);
                window.skularSfx?.play?.('select');
                this.show();
            }, finePointer() ? 450 : HOLD_MS);
        },

        movePress(event) {
            const point = event.touches?.[0] ?? event;

            if (Math.hypot((point.clientX ?? 0) - this.startX, (point.clientY ?? 0) - this.startY) > HOLD_SLOP) {
                window.clearTimeout(this.timer);
            }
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

            this.style = `left:${left}px;top:${top}px;width:${width}px;--peek-from:${(rect.width / width).toFixed(3)};--peek-origin:${originX.toFixed(0)}px ${originY.toFixed(0)}px`;
            this.open = true;
            card.classList.add('sk-peek-source');

            // Start from the card's size, then let the CSS transition grow it slowly on the next frames.
            this.apply(0);
            window.requestAnimationFrame(() => window.requestAnimationFrame(() => this.apply(1)));

            this.onMove = (event) => this.track(event);
            this.onScroll = () => this.hide();
            window.addEventListener('pointermove', this.onMove, { passive: true });
            window.addEventListener('scroll', this.onScroll, { passive: true, once: true });
        },

        track(event) {
            if (!this.open || this.held) {
                return;
            }

            const inside = (element, margin) => {
                if (!element) {
                    return false;
                }

                const box = element.getBoundingClientRect();

                return event.clientX >= box.left - margin && event.clientX <= box.right + margin
                    && event.clientY >= box.top - margin && event.clientY <= box.bottom + margin;
            };

            if (inside(this.card(), 12) || inside(this.overlay(), 12)) {
                window.clearTimeout(this.closing);
                this.closing = null;

                return;
            }

            // Left both: close softly after a short grace, unless the pointer comes back.
            if (this.closing === null) {
                this.closing = window.setTimeout(() => {
                    this.closing = null;
                    this.hide();
                }, 280);
            }
        },

        apply(progress) {
            this.progress = progress;
            window.cancelAnimationFrame(this.frame);
            this.frame = window.requestAnimationFrame(() => {
                const overlay = this.overlay();
                overlay?.style.setProperty('--p', progress.toFixed(3));
                overlay?.style.setProperty('--pe', progress.toFixed(3));
                overlay?.classList.toggle('is-live', progress >= 0.5);
                this.card().style.opacity = progress >= 0.5 ? '0' : '';
            });
        },

        hide() {
            if (!this.open) {
                return;
            }

            window.clearTimeout(this.closing);
            this.closing = null;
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
            }, prefersReducedMotion() ? 0 : 420);
        },
    }));

    /**
     * Press-and-hold preview for scholarship names (revisi 2026-12-10, kalender beasiswa). Put it on a wrapper; each
     * name carries data-hold-id. A hold (touch or mouse) loads the preview from Livewire ($wire.preview(id)) and
     * shows a sheet; moving the finger cancels the hold, and the click that ends a hold does not navigate.
     */
    Alpine.data('skHoldPreview', (extra = {}) => ({
        ...extra,
        open: false,
        loading: false,
        item: null,
        timer: null,
        startX: 0,
        startY: 0,
        held: false,
        openedAt: 0,

        start(event) {
            const target = event.target instanceof Element ? event.target.closest('[data-hold-id]') : null;

            if (target === null || (event.pointerType === 'mouse' && event.button !== 0)) {
                return;
            }

            this.held = false;
            this.startX = event.clientX;
            this.startY = event.clientY;
            window.clearTimeout(this.timer);
            this.timer = window.setTimeout(() => this.fire(Number(target.dataset.holdId)), event.pointerType === 'mouse' ? 450 : HOLD_MS);
        },

        move(event) {
            if (Math.hypot(event.clientX - this.startX, event.clientY - this.startY) > HOLD_SLOP) {
                window.clearTimeout(this.timer);
            }
        },

        end() {
            window.clearTimeout(this.timer);
        },

        click(event) {
            if (this.held) {
                event.preventDefault();
                event.stopPropagation();
                this.held = false;
            }
        },

        async fire(id) {
            this.held = true;
            navigator.vibrate?.(12);
            window.skularSfx?.play?.('select');
            this.item = null;
            this.loading = true;
            this.open = true;
            this.openedAt = Date.now();

            try {
                this.item = await this.$wire.preview(id);
            } finally {
                this.loading = false;
            }
        },

        close() {
            this.open = false;
        },

        /** Backdrop tap: ignore the click that the lifted finger fires right after the sheet opened. */
        dismiss() {
            if (Date.now() - this.openedAt > 450) {
                this.close();
            }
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
            shatter(this.$refs.lock, { sfx: false, radius: '9999px' });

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
    /**
     * Matching animation: while it is on screen, every flying chip is a file being sent, with its own SFX
     * (revisi 2026-12-10, Farhan: "kayak beneran sending beberapa berkas"). Timing mirrors the CSS
     * (`.sk-match-chip` 2.2s loop, 0.42s apart).
     *
     * @param {number} files Number of flying chips.
     */
    Alpine.data('skSendFiles', (files = 0) => ({
        files,
        sent: 0,
        timers: [],
        observer: null,

        init() {
            this.observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => (entry.isIntersecting ? this.begin() : this.stop()));
            });
            this.observer.observe(this.$el);
        },

        begin() {
            this.stop();
            this.sent = 0;

            if (this.files < 1) {
                return;
            }

            for (let index = 0; index < this.files; index++) {
                this.timers.push(window.setTimeout(() => this.ship(), index * 420 + 120));
            }

            // After the first round the chips keep looping: keep one whoosh per chip, without recounting.
            this.timers.push(window.setTimeout(() => {
                this.timers.push(window.setInterval(() => window.skularSfx?.play?.('send'), Math.max(300, 2200 / this.files)));
            }, 2200 + 120));
        },

        ship() {
            this.sent = Math.min(this.files, this.sent + 1);
            window.skularSfx?.play?.('send');
        },

        stop() {
            this.timers.forEach((timer) => {
                window.clearTimeout(timer);
                window.clearInterval(timer);
            });
            this.timers = [];
        },

        destroy() {
            this.stop();
            this.observer?.disconnect();
        },
    }));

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
