/**
 * Floating dock (revisi 2026-12-06): the Mentor and "Laporkan" buttons ([data-float-dock]) never cover anything fixed
 * or sticky at the bottom-right (checkout bar, CTA bar, toasts, a bar a page adds later). The lowest dock edge is
 * measured without its own lift, every bar near the bottom that overlaps the dock column pushes it up through
 * --sk-float-lift on <html>; the move itself is a CSS transform transition (app.css). Elements opt in with
 * data-float-obstacle or out with data-float-ignore. Nothing runs on pages without a dock.
 */
const DOCK = '[data-float-dock]';
const CANDIDATES = '[data-float-obstacle], [class*="fixed"], [class*="sticky"]';
const GAP = 10;

let frame = 0;
let lastLift = -1;

function translateY(el) {
    const transform = getComputedStyle(el).transform;
    if (!transform || transform === 'none') {
        return 0;
    }
    try {
        return new DOMMatrixReadOnly(transform).m42;
    } catch {
        return 0;
    }
}

/**
 * The box that really covers the page: a click-through holder (toast stack) counts only through what it shows.
 */
function boxOf(el, style) {
    if (style.pointerEvents !== 'none') {
        return el.getBoundingClientRect();
    }
    let box = null;
    [...el.children].forEach((child) => {
        const rect = child.getBoundingClientRect();
        if (rect.width === 0 || rect.height === 0) {
            return;
        }
        box = box === null
            ? { left: rect.left, top: rect.top, right: rect.right, bottom: rect.bottom }
            : { left: Math.min(box.left, rect.left), top: Math.min(box.top, rect.top), right: Math.max(box.right, rect.right), bottom: Math.max(box.bottom, rect.bottom) };
    });
    return box === null ? null : { ...box, width: box.right - box.left, height: box.bottom - box.top };
}

function measure() {
    frame = 0;
    const vh = window.innerHeight;
    const docks = [...document.querySelectorAll(DOCK)].filter((el) => el.getClientRects().length > 0);
    let lift = 0;

    if (docks.length > 0) {
        let left = Infinity;
        let right = -Infinity;
        let bottom = -Infinity;
        let top = Infinity;
        docks.forEach((el) => {
            const rect = el.getBoundingClientRect();
            const shift = translateY(el);
            left = Math.min(left, rect.left);
            right = Math.max(right, rect.right);
            bottom = Math.max(bottom, rect.bottom - shift);
            top = Math.min(top, rect.top - shift);
        });

        document.querySelectorAll(CANDIDATES).forEach((el) => {
            if (el.closest(DOCK) || el.closest('[data-float-ignore]')) {
                return;
            }
            const marked = el.hasAttribute('data-float-obstacle');
            const style = getComputedStyle(el);
            if (!marked && ((style.position !== 'fixed' && style.position !== 'sticky') || style.bottom === 'auto')) {
                return;
            }
            if (style.display === 'none' || style.visibility === 'hidden' || Number(style.opacity) === 0) {
                return;
            }
            const rect = boxOf(el, style);
            if (rect === null || rect.width === 0 || rect.height === 0 || rect.height > vh * 0.45 || rect.bottom < vh * 0.55) {
                return;
            }
            // Only bars under the dock column, and not ones fully below it (the phone bottom nav).
            if (rect.right < left - GAP || rect.left > right + GAP || rect.top >= bottom || rect.bottom <= top) {
                return;
            }
            lift = Math.max(lift, bottom - rect.top + GAP);
        });
    }

    lift = Math.round(Math.min(lift, vh * 0.5));
    if (lift !== lastLift) {
        lastLift = lift;
        document.documentElement.style.setProperty('--sk-float-lift', lift + 'px');
    }
}

function schedule() {
    if (!frame) {
        frame = requestAnimationFrame(measure);
    }
}

let mutationTimer = 0;
function scheduleSoon() {
    clearTimeout(mutationTimer);
    mutationTimer = setTimeout(schedule, 120);
}

window.addEventListener('scroll', schedule, { passive: true });
window.addEventListener('resize', schedule, { passive: true });
document.addEventListener('livewire:navigated', () => setTimeout(schedule, 60));
document.addEventListener('transitionend', scheduleSoon, true);
document.addEventListener('DOMContentLoaded', () => {
    schedule();
    new MutationObserver(scheduleSoon).observe(document.body, {
        subtree: true,
        childList: true,
        attributes: true,
        attributeFilter: ['class', 'style', 'hidden'],
    });
});

window.skularFloatDock = { refresh: schedule };
