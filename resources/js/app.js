/**
 * Global front-end behaviour for every Skular page (bundled by Vite from
 * resources/js/app.js and loaded in the layouts). Alpine and Livewire are
 * provided by Livewire itself; this file only adds progressive enhancements:
 * sound effects, motion, the navigation progress bar, module player scrolling and a
 * toast when a learning request fails. Nothing here is required for a page to
 * work without JavaScript.
 */

// Mode ringan for weak devices (html[data-lite], window.skularLite), first so every module below can read it.
import './lite';

// Onboarding coach marks (Alpine "productTour"), see resources/js/product-tour.js.
import './product-tour';

// Cookie consent banner and consent-gated GA4, see resources/js/cookie-consent.js.
import './cookie-consent';

// First-party visible time per page for the admin behaviour page (revisi 2026-12-05).
import './behavior';

// Read-only Try Out theory PDF viewer (Alpine "tryoutPdfViewer"); pdf.js itself is loaded lazily.
import './pdf-viewer';
// In-page booklet viewer on the scholarship detail page (Alpine "bookletViewer"); pdf.js loads on first open.
import './booklet-viewer';

// Try Out Speaking recorder: live transcription in the browser (Alpine "tryoutSpeechRecorder").
import './speech-recorder';

// Kenali Diri: "Kata-katamu" meter (Alpine "journeyAnswer") and folded explanations, see resources/js/journey.js.
import './journey';

// "Curhat pakai suara": browser speech-to-text for answer boxes (Alpine "voiceDictation"), see resources/js/voice-dictation.js.
import './voice-dictation';

// Swipeable fan picker for ordered choices (profiling), see resources/js/wheel-picker.js.
import './wheel-picker';

// Live Mentor AI: which marked question/step is on screen (window.skularMentorFocus), see resources/js/mentor-focus.js.
import './mentor-focus';

// Floating Mentor/Laporkan buttons stay clear of bottom bars (revisi 2026-12-06).
import './float-dock';

// Click sounds synthesised with Web Audio (window.skularSfx, Alpine $sfx), see resources/js/sfx.js.
import './sfx';

// Calm ambient music, set in Pengaturan > Suara & musik (window.skularAmbient), see resources/js/ambient.js.
import './ambient';

// Small wins after every save, check or finished step (window.skularSmallWin, Livewire "small-win"), see resources/js/small-win.js.
import './small-win';

// Lightweight 3D-projected Canvas particle engine (window.skularParticles), see resources/js/particles.js.
import './particles';

// Real-time 60fps True-3D Stage Renderer for Full-Screen Celebration & Gacha (window.skularStage3D).
import './stage-3d';

// Full-screen game-like celebration after long tasks and purchases (window.skularCelebrate, Livewire "celebrate").
import './celebrate';

// Congrats pop on a result badge after the matching animation (window.skularCongrats).
import './congrats';

// Two-way scroll reveal, page transition and pointer effects (x-reveal, x-scrub, ...), see resources/js/motion.js.
import { prefersReducedMotion } from './motion';

// Revisi 2026-12-06: pointer-follow buttons, page leave, card peek, Pro padlock, thinking lines, notice board.
import './fx';

// Revisi 2026-12-05 (perf): looping decorations only play while on screen (.sk-offscreen pauses them).
import './anim-budget';

// Automatic page snapshot for Laporkan.
import './screen-capture';


/**
 * Page-navigation progress bar.
 *
 * Livewire Navigate swaps the page without a browser reload, so the browser's
 * own loading indicator never appears. A thin brand-coloured bar keeps every
 * navigation visible without covering the page or causing layout shift.
 *
 * The bar is purely decorative: `aria-hidden` keeps it out of the accessibility
 * tree, and every navigation keeps its normal focus behaviour.
 */
/**
 * Create the progress bar once and wire it to Livewire navigation events and
 * same-origin full-page link clicks.
 *
 * @returns {void}
 */
const initNavigationProgress = () => {
    if (document.querySelector('.sk-page-progress') !== null) {
        return;
    }

    const bar = document.createElement('div');
    bar.className = 'sk-page-progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);

    let active = false;
    let progress = 0;
    let ticker = null;
    let safety = null;

    /** Apply the current progress (0..1) to the bar. @returns {void} */
    const paint = () => {
        bar.style.transform = `scaleX(${progress})`;
    };

    /** Complete and hide the bar. @returns {void} */
    const finish = () => {
        if (!active) {
            return;
        }

        active = false;
        window.clearInterval(ticker);
        window.clearTimeout(safety);
        ticker = null;
        safety = null;

        progress = 1;
        paint();
        bar.classList.add('is-done');

        window.setTimeout(() => {
            bar.classList.remove('is-active', 'is-done');
            progress = 0;
            paint();
        }, 260);
    };

    /** Start the bar and ease it towards 92% until the page is ready. @returns {void} */
    const start = () => {
        if (active) {
            return;
        }

        active = true;
        progress = 0.08;
        bar.classList.remove('is-done');
        bar.classList.add('is-active');
        paint();

        ticker = window.setInterval(() => {
            progress = Math.min(progress + (0.92 - progress) * 0.12, 0.92);
            paint();
        }, 180);

        // Never leave the bar stuck if an event is missed.
        safety = window.setTimeout(finish, 12000);
    };

    document.addEventListener('livewire:navigating', start);
    document.addEventListener('livewire:navigated', finish);
    window.addEventListener('pageshow', finish);

    // Full-page links (auth screens, external forms) get the same feedback.
    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const link = event.target.closest('a');

        if (link === null || link.hasAttribute('wire:navigate') || link.hasAttribute('download')) {
            return;
        }

        if ((link.getAttribute('target') ?? '_self') !== '_self') {
            return;
        }

        const href = link.getAttribute('href') ?? '';

        if (href === '' || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return;
        }

        if (new URL(link.href, window.location.href).origin !== window.location.origin) {
            return;
        }

        start();
    });
};

document.addEventListener('DOMContentLoaded', initNavigationProgress);
document.addEventListener('livewire:navigated', initNavigationProgress);

/**
 * Module player section transitions.
 *
 * Switching learning sections is an in-place Livewire update (`#[Url]` only
 * pushes the query string), so the browser keeps the scroll offset from the
 * previous section. The player dispatches `module-section-changed` after
 * Livewire has morphed the new section into the DOM; the app layout scrolls on
 * `window`, so restoring the top here works for desktop and mobile alike.
 */
/**
 * Scroll the window back to the top of the new learning section.
 *
 * @returns {void}
 */
const scrollLearningPlayerToTop = () => {
    window.requestAnimationFrame(() => {
        window.scrollTo({
            top: 0,
            left: 0,
            behavior: prefersReducedMotion() ? 'auto' : 'smooth',
        });
    });
};

/**
 * Keep the current module section visible in the horizontally scrolling step
 * list. On phones the five tabs are wider than the viewport, so moving to the
 * last section would otherwise hide the active tab off the right edge.
 *
 * @returns {void}
 */
const centerActiveModuleStep = () => {
    window.requestAnimationFrame(() => {
        document.querySelectorAll('[data-module-steps]').forEach((list) => {
            const active = list.querySelector('[aria-current="step"]');

            if (active === null || list.scrollWidth <= list.clientWidth) {
                return;
            }

            const listRect = list.getBoundingClientRect();
            const activeRect = active.getBoundingClientRect();
            const offset = (activeRect.left - listRect.left) - ((listRect.width - activeRect.width) / 2);

            list.scrollBy({
                left: offset,
                behavior: prefersReducedMotion() ? 'auto' : 'smooth',
            });
        });
    });
};

document.addEventListener('module-section-changed', () => {
    scrollLearningPlayerToTop();
    centerActiveModuleStep();
});

document.addEventListener('DOMContentLoaded', centerActiveModuleStep);
document.addEventListener('livewire:navigated', centerActiveModuleStep);

/**
 * Show one friendly toast when a Livewire request fails (revisi QC 2026-12-05). Livewire would otherwise open a
 * full-screen modal with the raw error page (e.g. "upstream request failed" from the gateway), which looks broken
 * to mentees. The module player keeps its own message; elsewhere a generic one is used. Throttled so a failing
 * poll does not stack toasts.
 *
 * @param {number} status
 * @returns {void}
 */
let lastRequestErrorAt = 0;
const showRequestError = (status) => {
    if (Date.now() - lastRequestErrorAt < 8000) {
        return;
    }

    lastRequestErrorAt = Date.now();
    const player = document.querySelector('[data-learning-player]');
    let text = player?.dataset.requestErrorMessage || 'Koneksi lagi lambat. Coba lagi sebentar ya.';

    if (status === 429) {
        text = 'Pelan-pelan dulu ya, coba lagi sebentar.';
    } else if (status === 403) {
        text = 'Aksi ini belum terbuka untuk akunmu.';
    } else if (status === 404) {
        text = 'Halaman ini sudah berubah. Muat ulang ya.';
    }

    window.dispatchEvent(new CustomEvent('toast', { detail: { variant: 'warning', text } }));
};

/**
 * Register the global Livewire request interceptor. 419 (session expired) keeps Livewire's own reload prompt.
 *
 * @returns {void}
 */
const initRequestFeedback = () => {
    window.Livewire.interceptRequest(({ onError, onFailure }) => {
        onError(({ response, preventDefault }) => {
            if (response.status === 419) {
                return;
            }

            preventDefault();
            rememberFailedRequest(response.status);
            showRequestError(response.status);
        });
        onFailure(() => {
            rememberFailedRequest(0);
            showRequestError(0);
        });
    });
};

if (typeof window.Livewire === 'undefined') {
    document.addEventListener('livewire:init', initRequestFeedback, { once: true });
} else {
    initRequestFeedback();
}

// Last browser errors for the "Laporkan" button (revisi 2026-12-05): kept in memory only, sent only when the mentee
// sends a report (App\Livewire\Support\QuickReport).
window.skularErrors = [];
// Revisi 2026-12-07: the last failed server requests (status + page + time), also sent only with a report.
window.skularFailedRequests = [];
function rememberFailedRequest(status) {
    const when = new Date().toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour12: false });
    window.skularFailedRequests.push(`${status === 0 ? 'koneksi putus' : `HTTP ${status}`} di ${window.location.pathname} (${when} WIB)`);
    window.skularFailedRequests = window.skularFailedRequests.slice(-5);
}
const rememberError = (message) => {
    window.skularErrors.push(String(message).slice(0, 200));
    window.skularErrors = window.skularErrors.slice(-5);
};
window.addEventListener('error', (event) => rememberError(event.message || 'error'));
window.addEventListener('unhandledrejection', (event) => rememberError(event.reason?.message || event.reason || 'promise'));

/*
 * No accidental zoom (Farhan 2026-12-06): iOS Safari ignores user-scalable=no, so a pinch is stopped here too.
 * Double-tap zoom is off through touch-action: manipulation (app.css).
 */
['gesturestart', 'gesturechange'].forEach((name) => {
    document.addEventListener(name, (event) => event.preventDefault(), { passive: false });
});

/**
 * Leaving a game leaves full screen (revisi 2026-12-10, Farhan): full screen and the landscape lock belong to the
 * game pages only ([data-game-root]). "Keluar", the back button, or any wire:navigate away from a game used to keep
 * the browser in full screen, so the next page opened edge to edge without browser bars.
 *
 * @returns {void}
 */
const leaveGameFullscreen = () => {
    if (document.querySelector('[data-game-root]') !== null) {
        return;
    }

    delete document.documentElement.dataset.forceLandscape;
    delete document.documentElement.dataset.gameMenu;

    try {
        window.screen?.orientation?.unlock?.();
    } catch (error) {
        // Orientation unlock is optional (iOS has none).
    }

    if (document.fullscreenElement) {
        document.exitFullscreen?.().catch(() => {});
    }
};

document.addEventListener('livewire:navigated', leaveGameFullscreen);
window.addEventListener('pageshow', leaveGameFullscreen);
