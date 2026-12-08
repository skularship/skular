/**
 * QA crawler Skular (revisi 2026-12-07, Fase 0 perapihan V2).
 *
 * Masuk sebagai akun uji (`php artisan skular:qc-account` di staging), membuka setiap halaman mentee di HP (390px)
 * dan desktop (1366px), lalu mencatat: status HTTP, waktu muat, error console/JS, halaman melebar ke samping,
 * elemen yang bisa diklik saling tumpang tindih (termasuk bar/tombol melayang yang menutupi tombol lain), teks
 * terpotong, dan target sentuh yang terlalu kecil di HP. Hasil: qa-report/report.md + report.json + screenshot
 * halaman bermasalah. Tidak mengubah data apa pun selain sesi login akun uji.
 *
 * Pakai (Node 20+, Playwright sudah terpasang):
 *   QA_BASE=https://staging.skularship.com QA_TOKEN=... QA_EMAIL=qc.mentee@skular.test QA_PASSWORD=... \
 *     node tests/Qa/crawl.mjs
 * QA_TOKEN = nilai BOT_QA_TOKEN di .env staging (melewati proteksi bot, config/bots.php). Kosong untuk lokal.
 * QA_MAX (default 80) membatasi jumlah halaman yang ditemukan dari tautan.
 */
import { createRequire } from 'node:module';
import fs from 'node:fs';
import path from 'node:path';

// require() also finds a globally installed Playwright (NODE_PATH), ESM import does not.
const { chromium } = createRequire(import.meta.url)('playwright');

const BASE = (process.env.QA_BASE || 'http://localhost:8000').replace(/\/$/, '');
const TOKEN = process.env.QA_TOKEN || '';
const EMAIL = process.env.QA_EMAIL || '';
const PASSWORD = process.env.QA_PASSWORD || '';
const MAX = Number(process.env.QA_MAX || 80);
const OUT = path.resolve(process.env.QA_OUT || 'qa-report');

// Halaman inti mentee (urut alur user). Tautan lain di halaman ini ditemukan otomatis.
const SEEDS = [
    '/', '/faq', '/premium', '/dashboard', '/scholarships', '/scholarships/saya', '/profiling', '/profil-diri', '/cv',
    '/kenali-diri', '/kenali-diri/peta-diri', '/pengaturan', '/vault', '/event', '/latihan', '/tryout', '/tes-iq',
    '/game', '/diamond', '/panduan', '/bantuan', '/pembayaran', '/settings/profile',
];
// Jangan pernah dibuka crawler: keluar akun, unduhan, aksi yang mengubah data, runner tes (memulai sesi).
const SKIP = [/\/logout/, /\/unduh/, /\/proof/, /\/kalender/, /\/sesi\//, /\/baru$/, /\/game\/arena/, /\/admin/, /\/berkas$/, /\.(pdf|zip|ics|png|jpg)$/];

// Revisi 2026-12-08: + hp-kecil (360px, the most common Android width), where most cut-off text was reported.
const VIEWPORTS = {
    'hp-kecil': { width: 360, height: 740, isMobile: true, hasTouch: true },
    hp: { width: 390, height: 844, isMobile: true, hasTouch: true },
    desktop: { width: 1366, height: 800 },
};

const issues = [];
const pages = [];

function note(page, viewport, kind, detail) {
    issues.push({ page, viewport, kind, detail });
}

async function login(context) {
    const page = await context.newPage();
    await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
    // Since 2026-12-07 the email form hides behind "Masuk pakai email" (Google first).
    const toggle = page.locator('[data-test="email-login-toggle"]');
    if (await toggle.isVisible().catch(() => false)) await toggle.click();
    await page.fill('input[name="email"]', EMAIL);
    await page.fill('input[name="password"]', PASSWORD);
    await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/login'), { timeout: 30000 }), page.click('[data-test="login-button"]')]);
    await page.close();
}

const CLICKABLE = 'a[href], button, input:not([type=hidden]), select, textarea, [role=button], [wire\\:click]';

/** Runs inside the page: layout problems a person would notice. */
function inspectLayout({ isPhone, CLICKABLE }) {
    const vw = document.documentElement.clientWidth;
    const visible = (el) => {
        const r = el.getBoundingClientRect();
        const s = getComputedStyle(el);
        return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && s.display !== 'none' && Number(s.opacity) > 0.05;
    };
    const label = (el) => {
        const text = (el.innerText || el.getAttribute('aria-label') || el.getAttribute('data-test') || el.tagName).trim().replace(/\s+/g, ' ');
        return `${el.tagName.toLowerCase()}${el.dataset.test ? `[data-test=${el.dataset.test}]` : ''} "${text.slice(0, 40)}"`;
    };
    const out = { overflow: [], overlaps: [], clipped: [], small: [] };

    // Only a page that really scrolls sideways counts; content inside its own scroller (carousel) is fine.
    const x = window.scrollX;
    window.scrollTo(60, window.scrollY);
    const scrollsSideways = window.scrollX > 0;
    window.scrollTo(x, window.scrollY);
    const inScroller = (el) => {
        for (let p = el.parentElement; p && p !== document.body; p = p.parentElement) {
            if (['auto', 'scroll', 'hidden', 'clip'].includes(getComputedStyle(p).overflowX)) return true;
        }
        return false;
    };

    if (scrollsSideways) {
        const wide = [...document.querySelectorAll('body *')].filter((el) => visible(el) && el.getBoundingClientRect().right > vw + 1 && getComputedStyle(el).position !== 'fixed' && !inScroller(el));
        out.overflow = wide.slice(0, 5).map((el) => `${label(el)} kanan=${Math.round(el.getBoundingClientRect().right)}px`);
    }

    // Revisi 2026-12-08: <main> uses overflow-x: clip, so content wider than the screen is silently cut instead of
    // scrolling sideways (the page check above never saw it). Content counts as cut when it leaves the screen and
    // no component clips or scrolls it on purpose; decoration (aria-hidden) and floating layers are ignored.
    const decorative = (el) => el.closest('[aria-hidden="true"], [data-float-dock], .sr-only') !== null;
    const handled = (el) => {
        for (let p = el.parentElement; p && p !== document.body; p = p.parentElement) {
            const st = getComputedStyle(p);
            if (['fixed', 'sticky'].includes(st.position)) return true;
            if (['auto', 'scroll'].includes(st.overflowX)) return true;
            if (p.matches('main, [data-page-root]')) return false;
            if (['hidden', 'clip'].includes(st.overflowX) && p.getBoundingClientRect().right <= vw + 1 && p.getBoundingClientRect().left >= -1) return true;
        }
        return false;
    };
    const cut = [...document.querySelectorAll('main *')].filter((el) => {
        if (!visible(el) || decorative(el) || getComputedStyle(el).position === 'fixed') return false;
        const r = el.getBoundingClientRect();
        return (r.right > vw + 2 || r.left < -2) && !handled(el);
    });
    // Only the outermost cut element per branch, so one wide card is one line.
    out.overflow.push(...cut.filter((el) => !cut.some((o) => o !== el && o.contains(el))).slice(0, 6)
        .map((el) => `${label(el)} keluar layar (kiri=${Math.round(el.getBoundingClientRect().left)}, kanan=${Math.round(el.getBoundingClientRect().right)}, layar=${vw})`));

    // Revisi 2026-12-08: text on top of text (two leaves of text whose boxes cross), not only covered buttons.
    // Layers that sit on top on purpose (floating bars, popovers such as the bell panel) are not in-flow text.
    const layered = (el) => {
        for (let p = el; p && p !== document.body; p = p.parentElement) {
            const st = getComputedStyle(p);
            if (['fixed', 'sticky'].includes(st.position) || (st.position === 'absolute' && Number(st.zIndex) >= 10)) return true;
        }
        return false;
    };
    const texts = [...document.querySelectorAll('main h1, main h2, main h3, main h4, main p, main li, main label, main a, main button, main span')]
        .filter((el) => visible(el) && !decorative(el) && el.innerText.trim() !== '' && ![...el.children].some((c) => c.innerText?.trim()) && !layered(el));
    const boxes = texts.map((el) => [el, el.getBoundingClientRect()]).filter(([, r]) => r.top < document.documentElement.scrollHeight);
    for (let i = 0; i < boxes.length && out.overlaps.length < 10; i++) {
        for (let j = i + 1; j < boxes.length; j++) {
            const [a, ra] = boxes[i];
            const [b, rb] = boxes[j];
            const w = Math.min(ra.right, rb.right) - Math.max(ra.left, rb.left);
            const h = Math.min(ra.bottom, rb.bottom) - Math.max(ra.top, rb.top);
            if (w > 6 && h > 6 && !a.contains(b) && !b.contains(a)) {
                out.overlaps.push(`teks ${label(a)} menimpa ${label(b)}`);
                break;
            }
        }
    }

    const clickable = [...document.querySelectorAll(CLICKABLE)].filter(visible);
    const floatingOf = (el) => {
        for (let p = el; p && p !== document.body; p = p.parentElement) {
            const pos = getComputedStyle(p).position;
            if (pos === 'fixed' || pos === 'sticky') return p;
        }
        return null;
    };

    // An open popover (bell panel, menus) covers the page on purpose.
    const popoverOf = (el) => {
        for (let p = el; p && p !== document.body; p = p.parentElement) {
            const st = getComputedStyle(p);
            if (st.position === 'absolute' && Number(st.zIndex) >= 10) return p;
        }
        return null;
    };

    // Revisi 2026-12-08: a control only counts as covered when a click on its centre really lands on something
    // else (elementFromPoint), not when two boxes merely intersect. Bars that float over scrolling content are
    // checked separately at the bottom of the page (inspectBottom), where content cannot scroll out from under them.
    for (const a of clickable) {
        const ra = a.getBoundingClientRect();
        const cx = ra.left + ra.width / 2;
        const cy = ra.top + ra.height / 2;
        if (cy < 0 || cy > window.innerHeight || cx < 0 || cx > vw) continue;
        const top = document.elementFromPoint(cx, cy);
        if (!top || a.contains(top) || top.contains(a) || floatingOf(top) || popoverOf(top)) continue;
        const blocker = top.closest(CLICKABLE) || top;
        // Cards stacked on purpose (same data-test, e.g. stack-peek) and 1px skip links are not bugs.
        // Visually hidden (sr-only uses clip-path) and peeking cards behind a stack are hidden on purpose.
        const sa = getComputedStyle(a);
        if ((a.dataset.test && blocker.dataset?.test === a.dataset.test) || /peek/.test(a.dataset.test || '') || ra.width <= 2 || ra.height <= 2 || sa.clipPath !== 'none' || sa.clip !== 'auto') continue;
        out.overlaps.push(`${label(a)} tertutup ${label(blocker)}`);
    }
    for (const a of clickable) {
        const ra = a.getBoundingClientRect();
        // WCAG 2.2 target size (24px); links inside a sentence (display inline) are exempt there too.
        if (isPhone && ra.bottom > 0 && ra.top < window.innerHeight && (ra.width < 24 || ra.height < 24) && a.tagName !== 'INPUT' && getComputedStyle(a).display !== 'inline' && !a.matches('.sr-only, [class*="sr-only"]')) out.small.push(`${label(a)} ${Math.round(ra.width)}x${Math.round(ra.height)}`);
    }

    for (const el of document.querySelectorAll('h1,h2,h3,h4,p,span,button,a,label,td,th')) {
        if (!visible(el) || el.children.length > 2) continue;
        const s = getComputedStyle(el);
        const r = el.getBoundingClientRect();
        // Screen-reader-only text, deliberate "..." truncation and textless decoration (game previews) are not bugs.
        if (!(el.innerText || '').trim() || r.width <= 2 || r.height <= 2 || s.clip !== 'auto' || el.matches('.sr-only, [class*="sr-only"]') || s.textOverflow === 'ellipsis' || el.closest('[class*="line-clamp"]')) continue;
        if (s.overflow === 'hidden' && (el.scrollWidth > el.clientWidth + 2 || el.scrollHeight > el.clientHeight + 4)) out.clipped.push(label(el));
    }

    out.overlaps = [...new Set(out.overlaps)].slice(0, 10);
    out.small = [...new Set(out.small)].slice(0, 10);
    out.clipped = [...new Set(out.clipped)].slice(0, 10);

    return out;
}

/** Runs inside the page scrolled to the bottom: floating bars that cover a control the mentee cannot scroll free. */
function inspectBottom(selector) {
    const out = [];
    const label = (el) => {
        const text = (el.innerText || el.getAttribute('aria-label') || el.getAttribute('data-test') || el.tagName).trim().replace(/\s+/g, ' ');
        return `${el.tagName.toLowerCase()}${el.dataset.test ? `[data-test=${el.dataset.test}]` : ''} "${text.slice(0, 40)}"`;
    };
    const floatingOf = (el) => {
        for (let p = el; p && p !== document.body; p = p.parentElement) {
            const pos = getComputedStyle(p).position;
            if (pos === 'fixed' || pos === 'sticky') return p;
        }
        return null;
    };
    for (const a of document.querySelectorAll(selector)) {
        const r = a.getBoundingClientRect();
        const s = getComputedStyle(a);
        if (r.width === 0 || r.height === 0 || s.visibility === 'hidden' || Number(s.opacity) < 0.05 || floatingOf(a)) continue;
        const cx = r.left + r.width / 2;
        const cy = r.top + r.height / 2;
        if (cy < 0 || cy > window.innerHeight) continue;
        const top = document.elementFromPoint(cx, cy);
        const bar = top && !a.contains(top) && !top.contains(a) ? floatingOf(top) : null;
        // Only bars at the bottom matter: content under a top header scrolls free by scrolling up.
        if (bar && bar.getBoundingClientRect().top > window.innerHeight / 2) out.push(`melayang ${label(bar)} menutupi ${label(a)}`);
    }

    return out;
}

async function check(context, viewportName, url) {
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', (e) => errors.push(`JS: ${e.message}`));
    page.on('console', (m) => m.type() === 'error' && errors.push(`console: ${m.text().slice(0, 160)}`));
    page.on('response', (r) => r.status() >= 500 && errors.push(`HTTP ${r.status()} ${r.url().replace(BASE, '')}`));

    const started = Date.now();
    let status = 0;
    try {
        const response = await page.goto(BASE + url, { waitUntil: 'networkidle', timeout: 45000 });
        status = response?.status() ?? 0;
    } catch (e) {
        errors.push(`gagal dimuat: ${String(e).slice(0, 120)}`);
    }
    const ms = Date.now() - started;
    await page.waitForTimeout(700);

    const finalPath = new URL(page.url()).pathname;
    const layout = status && status < 400 ? await page.evaluate(inspectLayout, { isPhone: viewportName !== 'desktop', CLICKABLE }).catch((e) => {
        note(url, viewportName, 'error', `crawler: ${String(e).slice(0, 120)}`);

        return null;
    }) : null;
    if (layout) {
        // Bars come back when the page hits the bottom (float-dock.js), so this is what a mentee sees there.
        await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight)).catch(() => {});
        await page.waitForTimeout(600);
        layout.overlaps.push(...(await page.evaluate(inspectBottom, CLICKABLE).catch((e) => [`crawler: ${String(e).slice(0, 120)}`])));
    }
    // Revisi 2026-12-08: open what is folded (lipatan, Daftar step dropdowns, details) and look again, since most
    // reported overlaps were inside opened panels.
    if (layout) {
        await page.evaluate(() => window.scrollTo(0, 0)).catch(() => {});
        const opened = await page.evaluate(() => {
            let n = 0;
            for (const el of document.querySelectorAll('main [aria-expanded="false"], main details:not([open]) > summary')) {
                if (n >= 15 || el.closest('nav, header, [data-float-dock]') || el.matches('[data-sfx="none"], [aria-haspopup]')) continue;
                el.click();
                n++;
            }
            return n;
        }).catch(() => 0);
        if (opened > 0) {
            await page.waitForTimeout(700);
            const again = await page.evaluate(inspectLayout, { isPhone: viewportName !== 'desktop', CLICKABLE }).catch(() => null);
            if (again) {
                const seen = new Set([...layout.overflow, ...layout.overlaps]);
                layout.overflow.push(...again.overflow.filter((d) => !seen.has(d)).map((d) => `(dibuka) ${d}`));
                layout.overlaps.push(...again.overlaps.filter((d) => !seen.has(d)).map((d) => `(dibuka) ${d}`));
            }
        }
    }
    const links = await page.$$eval('a[href]', (as) => as.map((a) => a.getAttribute('href'))).catch(() => []);

    pages.push({ url, finalPath, viewport: viewportName, status, ms });
    if (status >= 400) note(url, viewportName, 'status', `HTTP ${status}`);
    if (ms > 4000) note(url, viewportName, 'lambat', `${ms} ms sampai jaringan tenang`);
    errors.forEach((e) => note(url, viewportName, 'error', e));
    if (layout) {
        layout.overflow.forEach((d) => note(url, viewportName, 'melebar', d));
        layout.overlaps.forEach((d) => note(url, viewportName, 'tumpang-tindih', d));
        layout.clipped.forEach((d) => note(url, viewportName, 'terpotong', d));
        layout.small.forEach((d) => note(url, viewportName, 'target-kecil', d));
    }

    if (issues.some((i) => i.page === url && i.viewport === viewportName && i.kind !== 'target-kecil')) {
        const file = `${viewportName}-${url.replace(/[^a-z0-9]+/gi, '_').replace(/^_|_$/g, '') || 'home'}.png`;
        await page.screenshot({ path: path.join(OUT, file), fullPage: true }).catch(() => {});
    }

    await page.close();

    return links
        .filter((h) => h && (h.startsWith('/') || h.startsWith(BASE)))
        .map((h) => new URL(h, BASE))
        .filter((u) => u.origin === new URL(BASE).origin)
        .map((u) => u.pathname)
        .filter((p) => !SKIP.some((re) => re.test(p)));
}

const browser = await chromium.launch();
fs.mkdirSync(OUT, { recursive: true });

for (const [name, viewport] of Object.entries(VIEWPORTS)) {
    const context = await browser.newContext({
        viewport: { width: viewport.width, height: viewport.height },
        isMobile: viewport.isMobile ?? false,
        hasTouch: viewport.hasTouch ?? false,
        deviceScaleFactor: 1,
        // Reveal animations (motion.js) are off, so nothing is caught halfway through sliding in.
        reducedMotion: 'reduce',
        extraHTTPHeaders: TOKEN ? { 'X-Skular-QA': TOKEN } : {},
    });
    if (EMAIL) await login(context);

    const queue = [...SEEDS];
    const seen = new Set();
    while (queue.length && seen.size < MAX) {
        const url = queue.shift();
        if (seen.has(url) || SKIP.some((re) => re.test(url))) continue;
        seen.add(url);
        const found = await check(context, name, url);
        // Only follow links found on the core pages (one level deep) so the run stays short.
        if (SEEDS.includes(url)) found.forEach((p) => !seen.has(p) && queue.push(p));
        process.stdout.write(`${name} ${url}\n`);
    }
    await context.close();
}
await browser.close();

const order = ['status', 'error', 'tumpang-tindih', 'melebar', 'terpotong', 'lambat', 'target-kecil'];
issues.sort((a, b) => order.indexOf(a.kind) - order.indexOf(b.kind) || a.page.localeCompare(b.page));
const counts = order.map((k) => `${k}: ${issues.filter((i) => i.kind === k).length}`).join(' | ');
const lines = [
    `# Laporan QA Skular (${new Date().toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' })} WIB)`,
    '',
    `Basis: ${BASE} | Halaman dicek: ${pages.length} | ${counts}`,
    '',
    '| Jenis | Halaman | Layar | Detail |',
    '|---|---|---|---|',
    ...issues.map((i) => `| ${i.kind} | ${i.page} | ${i.viewport} | ${i.detail.replace(/\|/g, '/')} |`),
    '',
    '## Halaman paling lambat',
    '',
    ...[...pages].sort((a, b) => b.ms - a.ms).slice(0, 10).map((p) => `- ${p.url} (${p.viewport}): ${p.ms} ms`),
];
fs.writeFileSync(path.join(OUT, 'report.md'), lines.join('\n'));
fs.writeFileSync(path.join(OUT, 'report.json'), JSON.stringify({ base: BASE, pages, issues }, null, 2));
console.log(`\nSelesai. ${counts}\nLaporan: ${path.join(OUT, 'report.md')}`);
