/**
 * Mode ringan (revisi 2026-12-10, Farhan: "website sangat ringan & efisien, tanpa menghilangkan animasi yang paling
 * penting"). Weak devices (at most 4 CPU cores or 4 GB memory, or Data Saver on) get html[data-lite]: CSS drops live
 * blur and pauses looping decorations (app.css), the full-screen 3D stage is skipped (celebrate.js keeps its 2D
 * confetti) and particle bursts are smaller. Small wins, celebrations and page transitions stay.
 *
 * @returns {boolean} Whether the device runs in light mode.
 */
export function isLite() {
    try {
        const memory = navigator.deviceMemory || 8;
        const cores = navigator.hardwareConcurrency || 8;
        const saver = navigator.connection?.saveData === true;

        return saver || memory <= 4 || cores <= 4;
    } catch (error) {
        return false;
    }
}

export const LITE = isLite();

if (LITE) {
    document.documentElement.dataset.lite = '1';
}

window.skularLite = LITE;
