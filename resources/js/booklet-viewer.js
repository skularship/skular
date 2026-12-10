/**
 * In-page booklet viewer (Alpine "bookletViewer", permintaan Farhan 2026-12-09: "tampilkan booklet-nya di dalam
 * website kita langsung secara efisien tanpa user pindah halaman").
 *
 * The scholarship detail page lists the official booklets and PDFs; tapping one opens this sheet on the same page.
 * The PDF comes from Skular's own copy (route scholarships.file, same origin, so no CORS and no iframe: Android Chrome
 * cannot show a PDF inside an iframe). pdf.js is imported only when a booklet is first opened, and pages are drawn
 * only as they scroll into view, so a 60-page booklet stays light on a phone. Official booklets are public documents:
 * unlike the Try Out theory viewer there is no mask, watermark or copy block.
 */

/** Smallest and largest zoom factor. @type {[number, number]} */
const ZOOM_RANGE = [0.6, 2.4];

/**
 * Load pdf.js and its worker once.
 *
 * @returns {Promise<object>} The pdf.js module.
 */
const loadPdfjs = async () => {
    const pdfjs = await import('pdfjs-dist');
    // Bundled by Vite as a plain .js worker, so no server needs a MIME type for .mjs.
    const { default: PdfWorker } = await import('pdfjs-dist/build/pdf.worker.min.mjs?worker');
    pdfjs.GlobalWorkerOptions.workerPort ??= new PdfWorker();

    return pdfjs;
};

/**
 * Alpine component of the booklet sheet.
 *
 * @returns {object} Alpine component.
 */
const bookletViewer = () => {
    // pdf.js objects use private class fields, which break inside Alpine's reactive proxies, so they live here.
    let pdf = null;
    let observer = null;
    let token = 0;
    const rendered = new Map();

    return {
        shown: false,
        status: 'idle',
        title: '',
        source: '',
        download: '',
        pages: 0,
        current: 1,
        zoom: 1,

        init() {
            this.onKey = (event) => {
                if (this.shown && event.key === 'Escape') {
                    this.close();
                }
            };
            window.addEventListener('keydown', this.onKey);
        },

        destroy() {
            window.removeEventListener('keydown', this.onKey);
            this.reset();
        },

        /**
         * Open a booklet in the sheet.
         *
         * @param {string} url Same-origin PDF address (Skular's copy).
         * @param {string} title Shown in the sheet header.
         * @param {string|null} source The official address, offered when the PDF cannot be shown.
         * @returns {Promise<void>}
         */
        async open(url, title, source) {
            const mine = ++token;

            this.reset();
            this.title = title;
            this.source = source || '';
            this.download = url;
            this.status = 'loading';
            this.shown = true;
            document.documentElement.style.overflow = 'hidden';

            try {
                const pdfjs = await loadPdfjs();
                const response = await fetch(url, { credentials: 'same-origin' });

                if (! response.ok) {
                    throw new Error(String(response.status));
                }

                const data = new Uint8Array(await response.arrayBuffer());
                const document_ = await pdfjs.getDocument({ data, isEvalSupported: false, enableXfa: false }).promise;

                if (mine !== token) {
                    document_.loadingTask.destroy();

                    return;
                }

                pdf = document_;
                this.pages = pdf.numPages;
                this.status = 'ready';

                await this.$nextTick();
                this.observePages();
            } catch (exception) {
                if (mine === token) {
                    this.status = 'error';
                }
            }
        },

        /**
         * Close the sheet and free the document.
         *
         * @returns {void}
         */
        close() {
            token++;
            this.shown = false;
            document.documentElement.style.overflow = '';
            this.reset();
        },

        /**
         * Forget the current document and its rendered pages.
         *
         * @returns {void}
         */
        reset() {
            observer?.disconnect();
            observer = null;
            // pdf.js 6 frees a document through its loading task (the document itself has no destroy()).
            pdf?.loadingTask?.destroy();
            pdf = null;
            rendered.clear();
            this.pages = 0;
            this.current = 1;
            this.zoom = 1;
        },

        /**
         * Render pages lazily as they come into view, and track the current page.
         *
         * @returns {void}
         */
        observePages() {
            observer?.disconnect();
            observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    const number = Number(entry.target.dataset.page);

                    if (entry.isIntersecting) {
                        this.renderPage(number);
                    }
                });
            }, { root: this.$refs.scroller, rootMargin: '600px 0px', threshold: 0 });

            this.$refs.scroller.querySelectorAll('[data-page]').forEach((element) => observer.observe(element));
            this.$refs.scroller.onscroll = () => this.updateCurrent();
            this.updateCurrent();
        },

        /**
         * The page counter follows the page that crosses the middle of the sheet.
         *
         * @returns {void}
         */
        updateCurrent() {
            const scroller = this.$refs.scroller;

            if (! scroller) {
                return;
            }

            const middle = scroller.getBoundingClientRect().top + scroller.clientHeight / 2;
            let current = 1;

            scroller.querySelectorAll('[data-page]').forEach((element) => {
                if (element.getBoundingClientRect().top <= middle) {
                    current = Number(element.dataset.page);
                }
            });

            this.current = current;
        },

        /**
         * Draw one page (once per zoom level).
         *
         * @param {number} number 1-based page number.
         * @returns {Promise<void>}
         */
        async renderPage(number) {
            if (! pdf || rendered.get(number) === this.zoom) {
                return;
            }

            rendered.set(number, this.zoom);

            let page;

            try {
                page = await pdf.getPage(number);
            } catch (exception) {
                rendered.delete(number);

                return;
            }

            const holder = this.$refs.scroller?.querySelector(`[data-page="${number}"]`);

            if (! holder) {
                return;
            }

            const width = Math.min(holder.clientWidth || 800, 1000);
            const base = page.getViewport({ scale: 1 });
            const ratio = Math.min(window.devicePixelRatio || 1, 2);
            const viewport = page.getViewport({ scale: (width / base.width) * this.zoom * ratio });

            const canvas = document.createElement('canvas');
            canvas.width = Math.floor(viewport.width);
            canvas.height = Math.floor(viewport.height);
            canvas.style.width = `${Math.floor(viewport.width / ratio)}px`;
            canvas.style.height = `${Math.floor(viewport.height / ratio)}px`;
            canvas.className = 'mx-auto block rounded-lg bg-white shadow-sm';

            await page.render({ canvas, viewport }).promise;

            holder.replaceChildren(canvas);
            holder.style.minHeight = '';
            this.updateCurrent();
        },

        /**
         * Change the zoom and redraw the visible pages.
         *
         * @param {number} delta Zoom step (positive or negative).
         * @returns {void}
         */
        setZoom(delta) {
            const next = Math.round(Math.min(ZOOM_RANGE[1], Math.max(ZOOM_RANGE[0], this.zoom + delta)) * 10) / 10;

            if (next === this.zoom) {
                return;
            }

            this.zoom = next;
            this.observePages();
        },

        /**
         * Scroll to a page.
         *
         * @param {number} number 1-based page number.
         * @returns {void}
         */
        goTo(number) {
            const target = Math.min(this.pages, Math.max(1, number));
            this.$refs.scroller?.querySelector(`[data-page="${target}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
    };
};

document.addEventListener('alpine:init', () => {
    window.Alpine.data('bookletViewer', bookletViewer);
});
