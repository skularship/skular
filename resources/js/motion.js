/**
 * Skular motion: subtle movement that responds to the mentee, ported from the
 * ESTAFET prototype to Alpine directives and plain functions. Everything is off
 * when the visitor prefers reduced motion, and only transform, opacity and
 * filter are animated.
 *
 * - `x-reveal`, `x-reveal:left="2"` (variants: up, left, right, scale, blur, clip; value = stagger step)
 *   and the older `data-reveal` attribute: two-way reveal, in when entering the
 *   viewport and out again when leaving it.
 * - `data-auto-reveal` on a page wrapper: reveals cards and sections inside it
 *   without marking each one; opt out with `data-no-reveal`.
 * - `x-scrub` (`x-scrub:pass`, `x-scrub:top`): writes the scroll progress 0..1 to `--p`.
 * - `x-tilt="4"`, `x-parallax="12"`, `x-magnet`: pointer-driven, desktop only.
 * - Page transition on `wire:navigate` for the element marked `data-page-root`.
 *
 * The reveal classes are only ever added here, never rendered by the server:
 * a Livewire morph resets the class attribute, which then simply shows the
 * element instead of leaving it hidden.
 */

/**
 * Whether the visitor asked the OS to reduce motion.
 *
 * @returns {boolean}
 */
export const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Whether the primary pointer cannot hover (touch screens).
 *
 * @returns {boolean}
 */
const isTouch = () => window.matchMedia('(hover: none)').matches;

/** Reveal variants in the order auto-reveal cycles through them. @type {string[]} */
const VARIANTS = ['up', 'scale', 'left', 'blur', 'right'];

/** Elements already armed once (a morph may strip their classes; do not re-hide them). @type {WeakSet<Element>} */
const armed = new WeakSet();

/** Elements auto-reveal measured and left alone (containers, too big/small). @type {WeakSet<Element>} */
const skipped = new WeakSet();

/** @type {IntersectionObserver|null} */
let revealObserver = null;

/** Phones and tablets reveal one way only (see observer()). */
const ONE_WAY = window.matchMedia('(width < 64rem)');

/**
 * Shared two-way observer.
 *
 * @returns {IntersectionObserver}
 */
function observer() {
    if (revealObserver !== null) {
        return revealObserver;
    }

    revealObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                const element = entry.target;

                if (entry.isIntersecting) {
                    element.classList.add('is-in');
                    element.classList.remove('is-above');
                    // QC mobile 2026-12-06: on phones a card stays once it has come in. Two-way reveal made cards
                    // blink out and back while flicking up and down, and kept the observer busy on every scroll.
                    if (ONE_WAY.matches) {
                        revealObserver?.unobserve(element);
                    }
                } else if (element.classList.contains('is-in') || element.classList.contains('is-above')) {
                    element.classList.remove('is-in');
                    element.classList.toggle('is-above', entry.boundingClientRect.top < 0);
                }
            });
        },
        { threshold: 0.08, rootMargin: '0px 0px -6% 0px' },
    );

    return revealObserver;
}

/**
 * Prepare an element for the two-way reveal.
 *
 * @param {Element} element
 * @param {string} variant
 * @param {number} [step] Stagger step (70ms each).
 * @returns {void}
 */
export function arm(element, variant = 'up', step = 0) {
    if (prefersReducedMotion() || !('IntersectionObserver' in window) || armed.has(element)) {
        return;
    }

    armed.add(element);
    element.classList.add('sk-reveal');
    element.dataset.rv = VARIANTS.includes(variant) || variant === 'clip' ? variant : 'up';
    element.style.setProperty('--reveal-delay', `${Math.max(0, step) * 70}ms`);

    // Anything already on screen shows at once instead of waiting for the observer.
    const rect = element.getBoundingClientRect();

    if (rect.top < window.innerHeight * 0.94 && rect.bottom > 0) {
        element.classList.add('is-in');
    }

    observer().observe(element);
}

/**
 * Arm every `[data-reveal]` element (landing page markup). The attribute value
 * may name a variant; `--sk-reveal-delay` set inline is kept.
 *
 * @returns {void}
 */
function initDataReveal() {
    document.querySelectorAll('[data-reveal]').forEach((element) => {
        const delay = Number.parseInt(element.style.getPropertyValue('--sk-reveal-delay'), 10) || 0;
        arm(element, element.dataset.reveal || 'up', Math.round(delay / 70));
    });
}

/** Elements auto-reveal looks at. @type {string} */
const AUTO_CANDIDATES = [
    'section',
    'article',
    '.sk-card',
    '[data-reveal-auto]',
].join(',');

/**
 * Arm the leaf cards and sections inside a page wrapper.
 *
 * @param {Element} root
 * @returns {void}
 */
function scanAutoReveal(root) {
    if (prefersReducedMotion()) {
        return;
    }

    const viewport = window.innerHeight;
    const candidates = Array.from(root.querySelectorAll(AUTO_CANDIDATES)).filter((element) => {
        if (armed.has(element) || skipped.has(element)) {
            return false;
        }

        if (element.closest('[data-no-reveal], .fixed, .sticky, [role="dialog"], .sk-rise, .sk-pop')) {
            skipped.add(element);

            return false;
        }

        const rect = element.getBoundingClientRect();
        const fits = rect.height > 24 && rect.height < viewport * 1.15 && rect.width > 60;

        // Revisi 2026-12-05 (perf): an element measured once with a real size is never measured again, so later
        // scans (after Livewire updates) only read layout for new elements. Hidden ones (0 height) are retried.
        if (!fits && rect.height > 0) {
            skipped.add(element);
        }

        return fits;
    });

    // The deepest matches win, so cards inside a grid can come in one after another.
    const leaves = candidates.filter((element) => !candidates.some((other) => other !== element && element.contains(other)));
    const leafSet = new Set(leaves);

    leaves.forEach((element, index) => {
        const siblings = element.parentElement ? Array.from(element.parentElement.children).filter((child) => leafSet.has(child)) : [];
        const order = Math.max(0, siblings.indexOf(element));
        const variant = siblings.length > 2 ? (index % 2 ? 'scale' : 'up') : VARIANTS[index % VARIANTS.length];
        arm(element, variant, order % 5);
    });
}

/** @type {MutationObserver|null} */
let autoRevealMutations = null;

/** @type {number} */
let autoRevealTimer = 0;

/**
 * Start auto-reveal for the current page's `[data-auto-reveal]` wrapper.
 *
 * @returns {void}
 */
function initAutoReveal() {
    autoRevealMutations?.disconnect();

    const root = document.querySelector('[data-auto-reveal]');

    if (root === null || prefersReducedMotion() || !('IntersectionObserver' in window)) {
        return;
    }

    window.setTimeout(() => window.requestAnimationFrame(() => scanAutoReveal(root)), 80);

    autoRevealMutations = new MutationObserver((records) => {
        // Revisi 2026-12-05 (perf): text-only changes (x-text on a slider, a ticking timer) never add cards, so they
        // do not trigger a scan with layout reads.
        if (!records.some((record) => Array.from(record.addedNodes).some((node) => node.nodeType === Node.ELEMENT_NODE))) {
            return;
        }

        window.clearTimeout(autoRevealTimer);
        autoRevealTimer = window.setTimeout(() => scanAutoReveal(root), 160);
    });
    autoRevealMutations.observe(root, { childList: true, subtree: true });
}

/** Elements driven by x-scrub. @type {Set<HTMLElement>} */
const scrubbed = new Set();

/** @type {number} */
let scrubFrame = 0;

/**
 * Write `--p` for every scrubbed element.
 *
 * @returns {void}
 */
function updateScrub() {
    scrubFrame = 0;
    const viewport = window.innerHeight;

    scrubbed.forEach((element) => {
        const rect = element.getBoundingClientRect();
        const mode = element.dataset.scrubMode;
        let progress;

        if (mode === 'pass') {
            progress = (viewport - rect.top) / (viewport + rect.height);
        } else if (mode === 'top') {
            progress = -rect.top / Math.max(1, rect.height);
        } else {
            progress = -rect.top / Math.max(1, rect.height - viewport);
        }

        progress = Math.min(1, Math.max(0, progress));

        if (Math.abs((element._skProgress ?? -1) - progress) > 0.001) {
            element._skProgress = progress;
            element.style.setProperty('--p', progress.toFixed(4));
            element.dispatchEvent(new CustomEvent('scrub', { detail: { progress } }));
        }
    });
}

/**
 * Throttle scroll handling to one frame.
 *
 * @returns {void}
 */
function onScrubScroll() {
    if (!scrubFrame) {
        scrubFrame = window.requestAnimationFrame(updateScrub);
    }
}

/** Layers driven by x-parallax. @type {Set<HTMLElement>} */
const parallaxLayers = new Set();

/** @type {number} */
let parallaxFrame = 0;

/**
 * Move every parallax layer with the pointer.
 *
 * @param {MouseEvent} event
 * @returns {void}
 */
function onParallaxMove(event) {
    const x = event.clientX / window.innerWidth - 0.5;
    const y = event.clientY / window.innerHeight - 0.5;

    if (parallaxFrame) {
        return;
    }

    parallaxFrame = window.requestAnimationFrame(() => {
        parallaxLayers.forEach((element) => {
            const depth = element._skDepth;
            element.style.translate = `${(x * depth).toFixed(1)}px ${(y * depth).toFixed(1)}px`;
        });
        parallaxFrame = 0;
    });
}

/**
 * Play the page entrance on the page root after a Livewire navigation.
 *
 * @returns {void}
 */
function playPageEnter() {
    const root = document.querySelector('[data-page-root]');

    if (root === null || prefersReducedMotion()) {
        return;
    }

    root.classList.remove('sk-page-enter');
    // Force a reflow so the animation restarts.
    void root.offsetWidth;
    root.classList.add('sk-page-enter');
    root.addEventListener('animationend', () => root.classList.remove('sk-page-enter'), { once: true });
}

/** Revisi 2026-12-06: every page, the first one included, plays its entrance. */

document.addEventListener('DOMContentLoaded', () => {
    initDataReveal();
    initAutoReveal();
});

document.addEventListener('livewire:navigated', () => {
    initDataReveal();
    initAutoReveal();
    playPageEnter();
});

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    Alpine.directive('reveal', (element, { value, expression }) => {
        arm(element, value || 'up', Number(expression) || 0);
    });

    Alpine.directive('scrub', (element, { value }, { cleanup }) => {
        element.dataset.scrubMode = value || 'pin';

        if (scrubbed.size === 0) {
            window.addEventListener('scroll', onScrubScroll, { passive: true });
            window.addEventListener('resize', onScrubScroll, { passive: true });
        }

        scrubbed.add(element);

        if (prefersReducedMotion()) {
            element.style.setProperty('--p', '1');
        } else {
            onScrubScroll();
        }

        cleanup(() => {
            scrubbed.delete(element);

            if (scrubbed.size === 0) {
                window.removeEventListener('scroll', onScrubScroll);
                window.removeEventListener('resize', onScrubScroll);
            }
        });
    });

    Alpine.directive('tilt', (element, { value, expression }, { cleanup }) => {
        if (prefersReducedMotion() || isTouch()) {
            return;
        }

        const max = Math.min(Math.max(Number(expression) || 7, 2), 14);
        const isHolo = value === 'holo';
        element.classList.add('sk-tilt');

        if (isHolo) {
            element.classList.add('sk-tilt--holo');
        }

        let targetX = 0;
        let targetY = 0;
        let currentX = 0;
        let currentY = 0;
        let hovering = false;
        let frame = 0;

        const render = () => {
            currentX += (targetX - currentX) * 0.16;
            currentY += (targetY - currentY) * 0.16;

            element.style.setProperty('--rx', `${(-currentY * max).toFixed(2)}deg`);
            element.style.setProperty('--ry', `${(currentX * max).toFixed(2)}deg`);
            element.style.setProperty('--mx', `${((currentX + 0.5) * 100).toFixed(1)}%`);
            element.style.setProperty('--my', `${((currentY + 0.5) * 100).toFixed(1)}%`);

            const settled = !hovering && Math.abs(currentX) < 0.002 && Math.abs(currentY) < 0.002;

            if (settled) {
                currentX = 0;
                currentY = 0;
                element.style.setProperty('--rx', '0deg');
                element.style.setProperty('--ry', '0deg');
                element.style.setProperty('--glare', '0');
                frame = 0;

                return;
            }

            frame = window.requestAnimationFrame(render);
        };

        const ensureFrame = () => {
            if (frame === 0) {
                frame = window.requestAnimationFrame(render);
            }
        };

        // Revisi 2026-12-05 (perf): the box is measured once per hover, not on every pointer move (each read after
        // the tilt's own style writes forced a layout).
        /** @type {DOMRect|null} */
        let rect = null;

        const move = (event) => {
            rect ??= element.getBoundingClientRect();

            if (rect.width === 0 || rect.height === 0) {
                return;
            }

            targetX = Math.max(-0.5, Math.min(0.5, (event.clientX - rect.left) / rect.width - 0.5));
            targetY = Math.max(-0.5, Math.min(0.5, (event.clientY - rect.top) / rect.height - 0.5));

            if (!hovering) {
                hovering = true;
                element.style.setProperty('--glare', isHolo ? '0.95' : '0.6');
            }

            ensureFrame();
        };

        const leave = () => {
            rect = null;
            hovering = false;
            targetX = 0;
            targetY = 0;
            element.style.setProperty('--glare', '0');
            ensureFrame();
        };

        element.addEventListener('pointermove', move, { passive: true });
        element.addEventListener('pointerleave', leave);
        cleanup(() => {
            if (frame !== 0) {
                window.cancelAnimationFrame(frame);
            }

            element.removeEventListener('pointermove', move);
            element.removeEventListener('pointerleave', leave);
        });
    });

    Alpine.directive('parallax', (element, { expression }, { cleanup }) => {
        if (prefersReducedMotion() || isTouch()) {
            return;
        }

        element._skDepth = Number(expression) || 12;
        element.style.transition = 'translate 0.55s cubic-bezier(0.2, 0.7, 0.2, 1)';
        element.style.willChange = 'translate';

        if (parallaxLayers.size === 0) {
            window.addEventListener('mousemove', onParallaxMove, { passive: true });
        }

        parallaxLayers.add(element);
        cleanup(() => {
            parallaxLayers.delete(element);

            if (parallaxLayers.size === 0) {
                window.removeEventListener('mousemove', onParallaxMove);
            }
        });
    });

    Alpine.directive('magnet', (element, _directive, { cleanup }) => {
        if (prefersReducedMotion() || isTouch()) {
            return;
        }

        // Prevent fx.js global button follow from fighting over `translate`.
        element.dataset.fx = 'none';

        const move = (event) => {
            const rect = element.getBoundingClientRect();
            const x = event.clientX - (rect.left + rect.width / 2);
            const y = event.clientY - (rect.top + rect.height / 2);
            element.style.translate = `${(x * 0.14).toFixed(1)}px ${(y * 0.2).toFixed(1)}px`;
        };
        const leave = () => {
            element.style.translate = '0 0';
        };

        element.style.transition = 'translate 0.32s cubic-bezier(0.22, 1.4, 0.36, 1)';
        element.addEventListener('mousemove', move);
        element.addEventListener('mouseleave', leave);
        cleanup(() => {
            element.removeEventListener('mousemove', move);
            element.removeEventListener('mouseleave', leave);
        });
    });

    /**
     * Animated number (`x-data="skularCountUp(42)"`): counts from 0 when it
     * enters the viewport. Text content stays the real value without JS.
     */
    Alpine.data('skularCountUp', (target = 0, duration = 900) => ({
        init() {
            if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
                return;
            }

            const end = Number(target) || 0;
            const element = this.$el;
            const once = new IntersectionObserver((entries) => {
                if (!entries.some((entry) => entry.isIntersecting)) {
                    return;
                }

                once.disconnect();
                const started = performance.now();
                const tick = (now) => {
                    const t = Math.min(1, (now - started) / duration);
                    element.textContent = String(Math.round(end * (1 - Math.pow(1 - t, 3))));

                    if (t < 1) {
                        window.requestAnimationFrame(tick);
                    }
                };
                window.requestAnimationFrame(tick);
            });
            once.observe(element);
        },
    }));
});
