/**
 * Small wins (revisi 2026-12-04 malam): a short celebratory pill after every save, check or finished step, so each
 * bit of progress feels rewarded. Livewire components call `$this->dispatch('small-win', text: '...')`
 * (App\Livewire\Concerns\CelebratesSmallWins); front-end code can call `window.skularSmallWin('...')`.
 *
 * Many saves redirect with wire:navigate right away, which swaps the page body, so the last win is kept in
 * sessionStorage for a moment and shown again after the navigation. Only transform/opacity are animated
 * (app.css .sk-win), and with reduced motion the pill simply appears and disappears. Nothing shows on first load.
 */

/** sessionStorage key of a win that should survive the next wire:navigate. @type {string} */
const STORAGE_KEY = 'skular.smallWin';

/** How long a stored win may wait for the next page (ms). @type {number} */
const CARRY_MS = 1500;

/** Spark colours: brand tokens only. @type {string[]} */
const SPARKS = ['--color-brand-gold', '--color-brand-orange', '--color-brand-teal', '--color-leaf', '--color-brand-amber', '--color-coral'];

/** @type {number} */
let hideTimer = 0;

/**
 * Render the pill.
 *
 * @param {string} text
 * @returns {void}
 */
function render(text) {
    document.querySelectorAll('.sk-win').forEach((element) => element.remove());
    window.clearTimeout(hideTimer);

    const pill = document.createElement('div');
    pill.className = 'sk-win';
    pill.setAttribute('role', 'status');
    pill.setAttribute('aria-live', 'polite');
    pill.dataset.test = 'small-win';

    const icon = document.createElement('span');
    icon.className = 'sk-win__icon sk-grad-leaf';
    icon.innerHTML = '<svg viewBox="0 0 20 20" fill="currentColor" width="16" height="16" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>';

    SPARKS.forEach((token, index) => {
        const spark = document.createElement('span');
        spark.className = 'sk-win__spark';
        spark.style.setProperty('--a', `${index * 60}deg`);
        spark.style.backgroundColor = `var(${token})`;
        icon.appendChild(spark);
    });

    const label = document.createElement('span');
    label.textContent = text;

    pill.append(icon, label);
    document.body.appendChild(pill);

    hideTimer = window.setTimeout(() => {
        pill.classList.add('is-leaving');
        window.setTimeout(() => pill.remove(), 320);
    }, 2200);
}

/**
 * Show a small win now and keep it for the next wire:navigate page.
 *
 * @param {string} text
 * @returns {void}
 */
export function smallWin(text) {
    if (typeof text !== 'string' || text.trim() === '') {
        return;
    }

    try {
        window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify({ text, at: Date.now() }));
    } catch {
        // Private mode: the win still shows on this page.
    }

    render(text);
}

window.skularSmallWin = smallWin;

window.addEventListener('small-win', (event) => {
    smallWin(event.detail?.text ?? '');
});

document.addEventListener('livewire:navigated', () => {
    let stored = null;

    try {
        stored = JSON.parse(window.sessionStorage.getItem(STORAGE_KEY) ?? 'null');
        window.sessionStorage.removeItem(STORAGE_KEY);
    } catch {
        stored = null;
    }

    if (stored && typeof stored.text === 'string' && Date.now() - Number(stored.at) < CARRY_MS) {
        render(stored.text);
    }
});
