/**
 * Full-screen celebration (revisi 2026-12-05): a game-like "you got it!" moment after a long task (an experience,
 * a step, profiling, a purchase, a new best score). Livewire components dispatch `celebrate` with a title, a few
 * short lines and a badge (App\Livewire\Concerns\CelebratesSmallWins::celebrate()); front-end code calls
 * `window.skularCelebrate({ title, lines, badge, cta })`.
 *
 * Like small wins, a celebration that is followed by wire:navigate is kept in sessionStorage for a moment and shown
 * on the next page; a full page load reads a server-flashed celebration from [data-celebrate-flash]
 * (CelebratesSmallWins::celebrateNextPage()). Rays, burst, badge pop and confetti are transform/opacity animations in app.css
 * (.sk-celebrate*), all switched off by prefers-reduced-motion. The overlay never opens on first page load.
 */

/** sessionStorage key of a celebration that should survive the next wire:navigate. @type {string} */
const STORAGE_KEY = 'skular.celebrate';

/** How long a stored celebration may wait for the next page (ms). @type {number} */
const CARRY_MS = 6000;

/** Confetti colours: brand tokens only. @type {string[]} */
const BITS = ['--color-brand-gold', '--color-brand-orange', '--color-brand-teal', '--color-leaf', '--color-brand-amber', '--color-coral'];

/** Solid heroicon paths for the badge. @type {Record<string, string[]>} */
const ICONS = {
    trophy: ['M5.166 2.621v.858c-1.035.148-2.059.33-3.071.543a.75.75 0 0 0-.584.859 6.753 6.753 0 0 0 6.138 5.6 6.73 6.73 0 0 0 2.743 1.346A6.707 6.707 0 0 1 9.279 15H8.54c-1.036 0-1.875.84-1.875 1.875V19.5h-.75a2.25 2.25 0 0 0-2.25 2.25c0 .414.336.75.75.75h15a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-2.25-2.25h-.75v-2.625c0-1.036-.84-1.875-1.875-1.875h-.739a6.706 6.706 0 0 1-1.112-3.173 6.73 6.73 0 0 0 2.743-1.347 6.753 6.753 0 0 0 6.139-5.6.75.75 0 0 0-.585-.858 47.077 47.077 0 0 0-3.07-.543V2.62a.75.75 0 0 0-.658-.744 49.22 49.22 0 0 0-6.093-.377c-2.063 0-4.096.128-6.093.377a.75.75 0 0 0-.657.744Zm0 2.629c0 1.196.312 2.32.857 3.294A5.266 5.266 0 0 1 3.16 5.337a45.6 45.6 0 0 1 2.006-.343v.256Zm13.5 0v-.256c.674.1 1.343.214 2.006.343a5.265 5.265 0 0 1-2.863 3.207 6.72 6.72 0 0 0 .857-3.294Z'],
    star: ['M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z'],
    gift: ['M9.375 3a1.875 1.875 0 0 0 0 3.75h1.875v4.5H3.375A1.875 1.875 0 0 1 1.5 9.375v-.75c0-1.036.84-1.875 1.875-1.875h3.193A3.375 3.375 0 0 1 12 2.753a3.375 3.375 0 0 1 5.432 3.997h3.943c1.035 0 1.875.84 1.875 1.875v.75c0 1.036-.84 1.875-1.875 1.875H12.75v-4.5h1.875a1.875 1.875 0 1 0-1.875-1.875V6.75h-1.5V4.875C11.25 3.839 10.41 3 9.375 3ZM11.25 12.75H3v6.75a2.25 2.25 0 0 0 2.25 2.25h6v-9ZM12.75 12.75v9h6.75a2.25 2.25 0 0 0 2.25-2.25v-6.75h-9Z'],
    fire: ['M12.963 2.286a.75.75 0 0 0-1.071-.136 9.742 9.742 0 0 0-3.539 6.176 7.547 7.547 0 0 1-1.705-1.715.75.75 0 0 0-1.152-.082A9 9 0 1 0 15.68 4.534a7.46 7.46 0 0 1-2.717-2.248ZM15.75 14.25a3.75 3.75 0 1 1-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 0 1 1.925-3.546 3.75 3.75 0 0 1 3.255 3.718Z'],
    sparkles: ['M9 4.5a.75.75 0 0 1 .721.544l.813 2.846a3.75 3.75 0 0 0 2.576 2.576l2.846.813a.75.75 0 0 1 0 1.442l-2.846.813a3.75 3.75 0 0 0-2.576 2.576l-.813 2.846a.75.75 0 0 1-1.442 0l-.813-2.846a3.75 3.75 0 0 0-2.576-2.576l-2.846-.813a.75.75 0 0 1 0-1.442l2.846-.813A3.75 3.75 0 0 0 7.466 7.89l.813-2.846A.75.75 0 0 1 9 4.5ZM18 1.5a.75.75 0 0 1 .728.568l.258 1.036c.236.94.97 1.674 1.91 1.91l1.036.258a.75.75 0 0 1 0 1.456l-1.036.258c-.94.236-1.674.97-1.91 1.91l-.258 1.036a.75.75 0 0 1-1.456 0l-.258-1.036a2.625 2.625 0 0 0-1.91-1.91l-1.036-.258a.75.75 0 0 1 0-1.456l1.036-.258a2.625 2.625 0 0 0 1.91-1.91l.258-1.036A.75.75 0 0 1 18 1.5ZM16.5 15a.75.75 0 0 1 .712.513l.394 1.183c.15.447.5.799.948.948l1.183.395a.75.75 0 0 1 0 1.422l-1.183.395c-.447.15-.799.5-.948.948l-.395 1.183a.75.75 0 0 1-1.422 0l-.395-1.183a1.5 1.5 0 0 0-.948-.948l-1.183-.395a.75.75 0 0 1 0-1.422l1.183-.395c.447-.15.799-.5.948-.948l.395-1.183A.75.75 0 0 1 16.5 15Z'],
};

/**
 * Build and show the overlay.
 *
 * @param {{title?: string, lines?: string[], badge?: string, cta?: string, eyebrow?: string}} data
 * @returns {void}
 */
function render(data) {
    document.querySelectorAll('.sk-celebrate').forEach((element) => element.remove());

    const overlay = document.createElement('div');
    overlay.className = 'sk-celebrate';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-label', data.title ?? '');
    overlay.dataset.test = 'celebrate';

    const rays = document.createElement('div');
    rays.className = 'sk-celebrate__rays';
    const burst = document.createElement('div');
    burst.className = 'sk-celebrate__burst';
    overlay.append(rays, burst);

    for (let i = 0; i < 36; i += 1) {
        const bit = document.createElement('span');
        bit.className = 'sk-celebrate__bit';
        bit.style.left = `${(i * 37) % 100}%`;
        bit.style.setProperty('--d', `${(i % 9) * 0.09}s`);
        bit.style.setProperty('--x', `${((i * 53) % 160) - 80}px`);
        bit.style.setProperty('--r', `${(i * 97) % 720}deg`);
        bit.style.backgroundColor = `var(${BITS[i % BITS.length]})`;
        overlay.appendChild(bit);
    }

    const card = document.createElement('div');
    card.className = 'sk-celebrate__card';

    const badge = document.createElement('div');
    badge.className = 'sk-celebrate__badge sk-grad-sunrise';
    const paths = ICONS[data.badge ?? 'trophy'] ?? ICONS.trophy;
    badge.innerHTML = `<svg viewBox="0 0 24 24" fill="currentColor" width="64" height="64" aria-hidden="true">${paths.map((d) => `<path fill-rule="evenodd" clip-rule="evenodd" d="${d}"/>`).join('')}</svg>`;

    const eyebrow = document.createElement('p');
    eyebrow.className = 'sk-celebrate__eyebrow sk-celebrate__line';
    eyebrow.style.setProperty('--i', '0');
    eyebrow.textContent = data.eyebrow ?? 'Pencapaian baru!';

    const title = document.createElement('h2');
    title.className = 'sk-celebrate__title sk-celebrate__line';
    title.style.setProperty('--i', '1');
    title.textContent = data.title ?? '';

    card.append(badge, eyebrow, title);

    (Array.isArray(data.lines) ? data.lines : []).slice(0, 3).forEach((line, index) => {
        const text = document.createElement('p');
        text.className = 'sk-celebrate__text sk-celebrate__line';
        text.style.setProperty('--i', String(index + 2));
        text.textContent = line;
        card.appendChild(text);
    });

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'sk-btn-3d sk-btn--primary sk-celebrate__cta sk-celebrate__line';
    button.style.setProperty('--i', '5');
    button.dataset.sfx = 'next';
    button.dataset.test = 'celebrate-close';
    button.textContent = data.cta ?? 'Gas lanjut!';
    card.appendChild(button);

    overlay.appendChild(card);
    document.body.appendChild(overlay);

    const close = () => {
        overlay.classList.add('is-leaving');
        // Revisi 2026-12-07: a finished step; the Pro nudge listens for this (livewire/notifications/pro-nudge).
        window.dispatchEvent(new CustomEvent('skular:celebrate-closed', { detail: { badge: data.badge ?? null } }));
        document.removeEventListener('keydown', onKey);
        window.setTimeout(() => overlay.remove(), 260);
    };
    const onKey = (event) => {
        if (event.key === 'Escape') {
            close();
        }
    };

    button.addEventListener('click', close);
    overlay.addEventListener('click', (event) => {
        if (event.target === overlay) {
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
