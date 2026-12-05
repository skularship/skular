/**
 * Congrats pop (revisi 2026-12-08): after the "cek kecocokan" animation the result badge (.sk-congrats-target) bounces
 * with a golden ring and a few brand-coloured sparks, plus the success sound. Call `window.skularCongrats(element)`.
 * Transform/opacity only (app.css .sk-congrats-*); under prefers-reduced-motion only the sound plays.
 */

/** Spark colours: brand tokens only. @type {string[]} */
const SPARKS = ['--color-brand-gold', '--color-brand-orange', '--color-brand-teal', '--color-leaf', '--color-coral'];

/**
 * Pop one element.
 *
 * @param {HTMLElement|null} element
 * @returns {void}
 */
export function congrats(element) {
    if (!(element instanceof HTMLElement)) {
        return;
    }

    window.skularSfx?.play?.('success');

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    element.classList.remove('is-congrats');
    void element.offsetWidth;
    element.classList.add('is-congrats');

    const ring = document.createElement('span');
    ring.className = 'sk-congrats-ring';
    ring.setAttribute('aria-hidden', 'true');
    element.appendChild(ring);

    for (let i = 0; i < 10; i += 1) {
        const spark = document.createElement('span');
        const angle = (i / 10) * Math.PI * 2;
        spark.className = 'sk-congrats-spark';
        spark.setAttribute('aria-hidden', 'true');
        spark.style.setProperty('--x', `${Math.round(Math.cos(angle) * 46)}px`);
        spark.style.setProperty('--y', `${Math.round(Math.sin(angle) * 30)}px`);
        spark.style.backgroundColor = `var(${SPARKS[i % SPARKS.length]})`;
        element.appendChild(spark);
    }

    window.setTimeout(() => {
        element.classList.remove('is-congrats');
        element.querySelectorAll('.sk-congrats-ring, .sk-congrats-spark').forEach((node) => node.remove());
    }, 1000);
}

window.skularCongrats = congrats;
