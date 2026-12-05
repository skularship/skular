/**
 * Full-screen 3D celebration showcase (revisi 2026-12-11): a studio-grade 3D victory moment after a major milestone
 * (an experience, a step, profiling, a purchase, a new best score). Combines:
 *  - Real-time 60fps 3D stage canvas (window.skularStage3D): volumetric god-rays, orbiting 3D gyro-rings,
 *    depth-sorted faceted 3D crystals, twisting 3D metallic ribbons, and tilted 3D shockwaves.
 *  - Blender Cycles PBR 3D studio emblems (/images/3d/celebrate-*.webp) floating in a pointer-reactive 3D pedestal.
 *  - Sleek dark-glass 3D plinth with pointer tilt and elastic spring choreography.
 *
 * Preserves all wire:navigate sessionStorage carry-over, [data-celebrate-flash] hydration, `data-test` hooks,
 * `skular:celebrate-closed` event, and degrades cleanly under `prefers-reduced-motion: reduce`.
 */
import { prefersReducedMotion } from './motion';

/** sessionStorage key of a celebration that should survive the next wire:navigate. @type {string} */
const STORAGE_KEY = 'skular.celebrate';

/** How long a stored celebration may wait for the next page (ms). @type {number} */
const CARRY_MS = 6000;

/** Blender PBR 3D studio renders mapped by badge key. @type {Record<string, {src: string, theme: string}>} */
const BADGE_ASSETS = {
    trophy: { src: '/images/3d/celebrate-trophy.webp', theme: 'gold' },
    star: { src: '/images/3d/celebrate-star.webp', theme: 'gold' },
    gift: { src: '/images/3d/celebrate-gift.webp', theme: 'rare' },
    fire: { src: '/images/3d/celebrate-fire.webp', theme: 'epic' },
    sparkles: { src: '/images/3d/celebrate-sparkles.webp', theme: 'rare' },
};

/**
 * Build and show the full-screen 3D celebration overlay.
 *
 * @param {{title?: string, lines?: string[], badge?: string, cta?: string, eyebrow?: string}} data
 * @returns {void}
 */
function render(data) {
    document.querySelectorAll('.sk-celebrate').forEach((element) => {
        element._skCleanup?.();
        element.remove();
    });

    const badgeKey = BADGE_ASSETS[data.badge ?? 'trophy'] ? (data.badge ?? 'trophy') : 'trophy';
    const asset = BADGE_ASSETS[badgeKey];

    const overlay = document.createElement('div');
    overlay.className = 'sk-celebrate';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-label', data.title ?? '');
    overlay.dataset.test = 'celebrate';
    overlay.dataset.theme = asset.theme;

    // Mount real-time 60fps 3D stage canvas behind everything.
    const stage3d = window.skularStage3D?.mount?.(overlay, {
        mode: 'celebrate',
        theme: asset.theme,
    });

    // Fallback subtle ambient vignette for reduced-motion users (when 3D canvas is off).
    const backdrop = document.createElement('div');
    backdrop.className = 'sk-celebrate__backdrop';
    backdrop.setAttribute('aria-hidden', 'true');
    overlay.appendChild(backdrop);

    // 3D Floating Hero Showcase Wrapper (pointer-reactive tilt!)
    const scene = document.createElement('div');
    scene.className = 'sk-celebrate__scene';

    const card = document.createElement('div');
    card.className = 'sk-celebrate__card';

    // 3D Floating Blender PBR Emblem + Ambient Halo Pedestal
    const emblemWrap = document.createElement('div');
    emblemWrap.className = 'sk-celebrate__emblem';

    const halo = document.createElement('span');
    halo.className = 'sk-celebrate__emblem-glow';
    halo.setAttribute('aria-hidden', 'true');

    const img = document.createElement('img');
    img.src = asset.src;
    img.alt = '';
    img.width = 220;
    img.height = 220;
    img.decoding = 'async';
    img.className = 'sk-celebrate__emblem-img';

    emblemWrap.append(halo, img);

    // Sleek Dark-Glass 3D Info Plinth
    const panel = document.createElement('div');
    panel.className = 'sk-celebrate__panel';

    const eyebrow = document.createElement('p');
    eyebrow.className = 'sk-celebrate__eyebrow sk-celebrate__line';
    eyebrow.style.setProperty('--i', '0');
    eyebrow.textContent = data.eyebrow ?? 'Pencapaian baru!';

    const title = document.createElement('h2');
    title.className = 'sk-celebrate__title sk-celebrate__line';
    title.style.setProperty('--i', '1');
    title.textContent = data.title ?? '';

    panel.append(eyebrow, title);

    (Array.isArray(data.lines) ? data.lines : []).slice(0, 3).forEach((line, index) => {
        const text = document.createElement('p');
        text.className = 'sk-celebrate__text sk-celebrate__line';
        text.style.setProperty('--i', String(index + 2));
        text.textContent = line;
        panel.appendChild(text);
    });

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'sk-btn-3d sk-btn--primary sk-cta-shine sk-celebrate__cta sk-celebrate__line';
    button.style.setProperty('--i', '5');
    button.dataset.sfx = 'next';
    button.dataset.test = 'celebrate-close';
    button.textContent = data.cta ?? 'Gas lanjut!';
    panel.appendChild(button);

    card.append(emblemWrap, panel);
    scene.appendChild(card);
    overlay.appendChild(scene);
    document.body.appendChild(overlay);

    // Interactive 3D Pointer Tilt on the showcase card + 3D emblem parallax depth!
    let tiltRaf = 0;
    let curRx = 0, curRy = 0, tgtRx = 0, tgtRy = 0;
    const onPointerMove = (e) => {
        const nx = (e.clientX / Math.max(1, window.innerWidth) - 0.5) * 2;
        const ny = (e.clientY / Math.max(1, window.innerHeight) - 0.5) * 2;
        tgtRy = nx * 9;
        tgtRx = -ny * 7;
    };
    const animateTilt = () => {
        curRx += (tgtRx - curRx) * 0.1;
        curRy += (tgtRy - curRy) * 0.1;
        card.style.transform = `rotateX(${curRx.toFixed(2)}deg) rotateY(${curRy.toFixed(2)}deg)`;
        tiltRaf = window.requestAnimationFrame(animateTilt);
    };
    if (!prefersReducedMotion()) {
        window.addEventListener('pointermove', onPointerMove, { passive: true });
        tiltRaf = window.requestAnimationFrame(animateTilt);
    }

    const cleanup = () => {
        window.cancelAnimationFrame(tiltRaf);
        window.removeEventListener('pointermove', onPointerMove);
        document.removeEventListener('keydown', onKey);
        stage3d?.destroy?.();
    };
    overlay._skCleanup = cleanup;

    let closing = false;
    const close = () => {
        if (closing) return;
        closing = true;
        overlay.classList.add('is-leaving');
        // Revisi 2026-12-07: a finished step; the Pro nudge listens for this (livewire/notifications/pro-nudge).
        window.dispatchEvent(new CustomEvent('skular:celebrate-closed', { detail: { badge: data.badge ?? null } }));
        window.setTimeout(() => {
            cleanup();
            overlay.remove();
        }, 280);
    };
    const onKey = (event) => {
        if (event.key === 'Escape') {
            close();
        }
    };

    button.addEventListener('click', close);
    overlay.addEventListener('click', (event) => {
        if (event.target === overlay || event.target === scene) {
            close();
        }
    });
    document.addEventListener('keydown', onKey);
    window.requestAnimationFrame(() => button.focus({ preventScroll: true }));

    window.skularSfx?.play?.('unlock');
    window.setTimeout(() => window.skularSfx?.play?.('success'), 420);
}

/**
 * Celebrate now and keep it for the next wire:navigate page.
 *
 * @param {{title?: string, lines?: string[], badge?: string, cta?: string, eyebrow?: string}} data
 * @returns {void}
 */
export function celebrate(data) {
    if (!data || typeof data.title !== 'string' || data.title.trim() === '') {
        return;
    }

    try {
        window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify({ ...data, at: Date.now() }));
    } catch {
        // Private mode: it still shows on this page.
    }

    render(data);
}

window.skularCelebrate = celebrate;

window.addEventListener('celebrate', (event) => {
    celebrate(event.detail ?? {});
});

document.addEventListener('livewire:navigated', () => {
    const flashed = document.querySelector('[data-celebrate-flash]');

    if (flashed) {
        try {
            const data = JSON.parse(flashed.getAttribute('data-celebrate-flash') ?? 'null');
            flashed.remove();

            if (data && document.querySelector('.sk-celebrate') === null) {
                render(data);

                return;
            }
        } catch {
            flashed.remove();
        }
    }

    let stored = null;

    try {
        stored = JSON.parse(window.sessionStorage.getItem(STORAGE_KEY) ?? 'null');
        window.sessionStorage.removeItem(STORAGE_KEY);
    } catch {
        stored = null;
    }

    if (stored && Date.now() - Number(stored.at) < CARRY_MS && document.querySelector('.sk-celebrate') === null) {
        render(stored);
    }
});
