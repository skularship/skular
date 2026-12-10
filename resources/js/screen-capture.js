/**
 * Automatic page snapshot for the Laporkan sheet (revisi 2026-12-07): renders the visible part of the page
 * from the DOM (no browser permission prompt), skipping the report dock itself. Returns a JPEG File or null.
 * The image stays in the browser until the mentee sends the report, and can be removed before sending.
 * Perbaikan 2026-12-09 (form Tanya / lapor terasa freeze): the render stops at the bottom of the screen, uses at
 * most 1.25x pixels, and images fully outside the screen are not downloaded or inlined.
 * Revisi 2026-12-10 (perf): the renderer (modern-screenshot) is only downloaded when a report is opened.
 */

const MAX_WIDTH = 1600;
const MAX_SCALE = 1.25;
const BLANK_IMAGE = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
const TIMEOUT_MS = 4000;

/**
 * Livewire/Alpine attributes (wire:navigate, x-on:click, @click) are not valid XML names, and one of them
 * breaks the whole SVG the page is rendered through, so they are dropped from the copy.
 */
function stripFrameworkAttributes(root) {
    const elements = root instanceof Element ? [root, ...root.querySelectorAll('*')] : [];
    elements.forEach((element) => {
        Array.from(element.attributes).forEach((attribute) => {
            if (! /^[A-Za-z_][\w.-]*$/.test(attribute.name)) {
                element.removeAttribute(attribute.name);
            }
        });
    });
}

/**
 * Addresses of <img> elements that are entirely outside the screen (and not also shown on it), so the snapshot
 * swaps them for a blank pixel instead of downloading and inlining every picture on a long page.
 */
function offscreenImages(height) {
    const outside = new Set();
    const inside = new Set();
    Array.from(document.images).forEach((image) => {
        const url = image.currentSrc || image.src;
        if (! url || url.startsWith('data:')) {
            return;
        }
        const box = image.getBoundingClientRect();
        (box.bottom < 0 || box.top > height ? outside : inside).add(url);
    });
    inside.forEach((url) => outside.delete(url));

    return outside;
}

window.skularCaptureScreen = async function captureScreen() {
    try {
        const width = window.innerWidth;
        const height = window.innerHeight;
        const scale = Math.min(window.devicePixelRatio || 1, MAX_SCALE, MAX_WIDTH / width);
        const offscreen = offscreenImages(height);
        const { domToCanvas } = await import('modern-screenshot');
        const render = domToCanvas(document.documentElement, {
            scale,
            // Nothing below the screen is drawn: the page layout stays the same, only the canvas is shorter.
            height: Math.min(document.documentElement.scrollHeight, Math.ceil(window.scrollY + height)),
            fetchFn: async (url) => (offscreen.has(url) ? BLANK_IMAGE : false),
            backgroundColor: getComputedStyle(document.body).backgroundColor || '#ffffff',
            filter: (node) => ! (node instanceof Element && node.closest('[data-float-dock], [data-no-capture]')),
            onCloneNode: stripFrameworkAttributes,
            fetch: { requestInit: { cache: 'force-cache' } },
            timeout: TIMEOUT_MS,
        });
        const full = await Promise.race([render, new Promise((resolve) => setTimeout(() => resolve(null), TIMEOUT_MS))]);
        if (! full) {
            return null;
        }
        // Keep only what the mentee was looking at.
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(width * scale);
        canvas.height = Math.round(height * scale);
        canvas.getContext('2d').drawImage(full, window.scrollX * scale, window.scrollY * scale, canvas.width, canvas.height, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.82));

        return blob ? new File([blob], 'layar.jpg', { type: 'image/jpeg' }) : null;
    } catch (e) {
        return null;
    }
};
