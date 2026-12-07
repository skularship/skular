/**
 * Automatic page snapshot for the Laporkan sheet (revisi 2026-12-07): renders the visible part of the page
 * from the DOM (no browser permission prompt), skipping the report dock itself. Returns a JPEG File or null.
 * The image stays in the browser until the mentee sends the report, and can be removed before sending.
 */
import { domToCanvas } from 'modern-screenshot';

const MAX_WIDTH = 1600;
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

window.skularCaptureScreen = async function captureScreen() {
    try {
        const width = window.innerWidth;
        const height = window.innerHeight;
        const scale = Math.min(window.devicePixelRatio || 1, MAX_WIDTH / width);
        const render = domToCanvas(document.documentElement, {
            scale,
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
