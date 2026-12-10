/**
 * Wheel picker (revisi 2026-12-10, Farhan): a small swipeable box for ordered choices (semester, kelas, tahun lulus,
 * provinsi). The chosen option sits in the middle; the ones before and after fan out above and below, smaller and
 * blurrier the further away they are. Swipe or drag up/down (touch, mouse), scroll the wheel, use the arrow keys, or
 * tap an option. A tiny "geser" hint shows on touch screens until the first swipe.
 *
 * Alpine: `x-data="skWheel(items)" x-modelable="value" x-model="answers.x"` where items is a list of
 * { v: string, l: string }. Every settled pick sends a bubbling `change` event (so forms save) and `wheel-settled`.
 * Transform/opacity/filter only; no blur and no easing under prefers-reduced-motion.
 */

/** Height of one row in px. */
const ROW = 44;

document.addEventListener('alpine:init', () => {
    window.Alpine.data('skWheel', (items = []) => ({
        items,
        value: '',
        pos: 0,
        dragging: false,
        moved: false,
        touch: window.matchMedia('(pointer: coarse)').matches,
        swiped: false,
        reduce: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        startY: 0,
        startPos: 0,
        lastY: 0,
        lastT: 0,
        speed: 0,
        wheelTimer: null,

        init() {
            this.pos = this.indexOf(this.value);
            this.$watch('value', (value) => {
                if (!this.dragging) {
                    this.pos = this.indexOf(value);
                }
            });
        },

        indexOf(value) {
            const index = this.items.findIndex((item) => String(item.v) === String(value ?? ''));

            return index < 0 ? 0 : index;
        },

        get index() {
            return Math.max(0, Math.min(this.items.length - 1, Math.round(this.pos)));
        },

        styleFor(i) {
            const d = i - this.pos;
            const a = Math.abs(d);

            if (a > 3.6) {
                return 'visibility:hidden';
            }

            const blur = this.reduce ? 0 : Math.min(3, Math.max(0, a - 0.5) * 1.1);

            // Rows further than one step away tuck closer together, so two neighbours fan out on each side.
            const y = Math.sign(d) * ROW * (a <= 1 ? a : 1 + (a - 1) * 0.68);

            return `transform: translate3d(0, ${y.toFixed(1)}px, 0) rotateX(${(-d * 24).toFixed(1)}deg) scale(${(1 - Math.min(a, 3) * 0.09).toFixed(3)});`
                + `opacity:${Math.max(0, 1 - a * 0.22).toFixed(2)};filter:${blur > 0.05 ? `blur(${blur.toFixed(2)}px)` : 'none'}`;
        },

        settle(index, user = true) {
            const target = Math.max(0, Math.min(this.items.length - 1, index));
            const changed = String(this.items[target]?.v ?? '') !== String(this.value ?? '');

            this.pos = target;
            this.value = this.items[target]?.v ?? '';

            if (changed) {
                window.skularSfx?.play?.('select');
            }

            // After the next tick, so x-model has already passed the value up to the form.
            const el = this.$el;
            this.$nextTick(() => {
                if (changed) {
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }

                if (user) {
                    el.dispatchEvent(new CustomEvent('wheel-settled', { bubbles: true, detail: { value: this.value } }));
                }
            });
        },

        move(step) {
            this.settle(this.index + step);
        },

        pick(i) {
            if (this.swiped && Date.now() - this.lastT < 120) {
                return;
            }

            this.settle(i);
        },

        grab(event) {
            if (event.button !== undefined && event.button !== 0) {
                return;
            }

            this.dragging = true;
            this.startY = event.clientY;
            this.startPos = this.pos;
            this.lastY = event.clientY;
            this.lastT = Date.now();
            this.speed = 0;
            this.moved = false;
            event.currentTarget.setPointerCapture?.(event.pointerId);
        },

        drag(event) {
            if (!this.dragging) {
                return;
            }

            const now = Date.now();
            const dy = event.clientY - this.startY;

            if (Math.abs(dy) > 4) {
                this.moved = true;
                this.swiped = true;
            }

            this.speed = (event.clientY - this.lastY) / Math.max(1, now - this.lastT);
            this.lastY = event.clientY;
            this.lastT = now;
            const raw = this.startPos - dy / ROW;
            // A little rubber band past both ends.
            const max = this.items.length - 1;
            this.pos = raw < 0 ? raw * 0.35 : raw > max ? max + (raw - max) * 0.35 : raw;
        },

        release() {
            if (!this.dragging) {
                return;
            }

            this.dragging = false;

            if (!this.moved) {
                return;
            }

            // A quick flick travels a few rows further.
            this.lastT = Date.now();
            this.settle(Math.round(this.pos - this.speed * 6));
        },

        scroll(event) {
            this.swiped = true;
            clearTimeout(this.wheelTimer);
            this.dragging = true;
            this.pos = Math.max(-0.4, Math.min(this.items.length - 0.6, this.pos + event.deltaY / 120));
            this.wheelTimer = setTimeout(() => {
                this.dragging = false;
                this.settle(Math.round(this.pos));
            }, 140);
        },
    }));
});
