{{-- CEO dashboard "Grafik pengguna" (App\Filament\Widgets\UserTrend): four daily numbers as lines (all ticked by default), grouped per day/week/month, stepped scale when the lines differ a lot. Revisi 2026-12-10 (Farhan): a click on a Pendaftar / Pengguna aktif / Pembelian point (or its tile) opens a pop-up for that day per hour + who (linked to the mentee track), a click on Kunjungan opens the pages/sources/hours panel, press-and-drag selects a range, and unticked metrics also hide their tile. Scoped styles + Alpine; the chart is an SVG string because Alpine templates do not run inside <svg>. --}}
@php
    $metrics = array_values(array_filter([
        ['key' => 'signups', 'label' => 'Pendaftar', 'color' => '#2f6fde', 'agg' => 'sum'],
        ['key' => 'dau', 'label' => 'Pengguna aktif (unik)', 'color' => '#16a37f', 'agg' => 'avg'],
        $with_money ? ['key' => 'purchases', 'label' => 'Pembelian', 'color' => '#ea6a2c', 'agg' => 'sum'] : null,
        ['key' => 'visits', 'label' => 'Kunjungan website', 'color' => '#6d4fd8', 'agg' => 'sum'],
    ]));
@endphp
<x-filament-widgets::widget>
    <style>
        .skt { display: grid; gap: .9rem; }
        .skt-head { display: flex; justify-content: space-between; align-items: center; gap: .75rem; flex-wrap: wrap; }
        .skt-title { font-weight: 700; font-size: 1.05rem; color: #18181b; }
        .skt-row { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; }
        .skt-lbl { font-size: .78rem; color: #71717a; min-width: 5.5rem; }
        .skt-chip { display: inline-flex; align-items: center; gap: .4rem; font-size: .8rem; font-weight: 600; padding: .35rem .75rem; border-radius: 9999px; border: 1px solid #e4e4e7; background: #fff; color: #52525b; cursor: pointer; }
        .skt-chip[aria-pressed="true"] { background: #18181b; border-color: #18181b; color: #fff; }
        .skt-chip i { width: .6rem; height: .6rem; border-radius: .2rem; display: inline-block; }
        .skt-seg { display: inline-flex; padding: 2px; border-radius: 9999px; background: #f4f4f5; }
        .skt-seg button { font-size: .78rem; padding: .3rem .75rem; border: 0; border-radius: 9999px; background: none; color: #52525b; cursor: pointer; }
        .skt-seg button[aria-pressed="true"] { background: #fff; color: #18181b; font-weight: 700; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
        .skt-sum { display: grid; gap: .6rem; grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); }
        .skt-tile { border: 1px solid #e4e4e7; border-radius: .8rem; padding: .6rem .8rem; background: #fff; }
        .skt-tile b { display: block; font-size: 1.35rem; font-weight: 800; color: #18181b; font-variant-numeric: tabular-nums; }
        .skt-tile span { font-size: .75rem; color: #71717a; }
        .skt-tile .sw { display: inline-block; width: .55rem; height: .55rem; border-radius: .2rem; margin-right: .3rem; }
        .skt-up { color: #15803d; font-weight: 700; } .skt-down { color: #b91c1c; font-weight: 700; }
        .skt-chart svg { width: 100%; height: auto; display: block; overflow: visible; }
        .skt-chart .hit { cursor: pointer; }
        .skt-drill { border: 1px solid #e4e4e7; border-radius: .9rem; padding: .9rem 1rem; background: #fafafa; display: grid; gap: .8rem; }
        .skt-drill-head { display: flex; justify-content: space-between; align-items: center; font-weight: 700; color: #18181b; }
        .skt-drill-head button { border: 0; background: none; cursor: pointer; font-size: 1rem; color: #52525b; width: 2rem; height: 2rem; border-radius: 9999px; }
        .skt-drill-head button:hover { background: #f4f4f5; }
        .skt-cols { display: grid; gap: .8rem; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); }
        .skt-box { background: #fff; border: 1px solid #e4e4e7; border-radius: .8rem; padding: .7rem .8rem; }
        .skt-box h4 { font-size: .78rem; font-weight: 700; color: #52525b; margin: 0 0 .5rem; }
        .skt-bar { display: grid; grid-template-columns: minmax(6rem, 10rem) 1fr auto; gap: .5rem; align-items: center; font-size: .78rem; padding: .15rem 0; }
        .skt-bar .t { height: .5rem; border-radius: 9999px; background: #f4f4f5; overflow: hidden; }
        .skt-bar .t i { display: block; height: 100%; border-radius: 9999px; background: #6d4fd8; }
        .skt-bar .n { font-variant-numeric: tabular-nums; color: #3f3f46; white-space: nowrap; }
        .skt-bar .l { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #27272a; }
        .skt-hours { display: flex; align-items: flex-end; gap: 2px; height: 5rem; }
        .skt-hours div { flex: 1; background: #c7bdf3; border-radius: .2rem .2rem 0 0; min-height: 2px; }
        .skt-hours div.top { background: #6d4fd8; }
        .skt-hours-lbl { display: flex; justify-content: space-between; font-size: .68rem; color: #a1a1aa; margin-top: .2rem; }
        .skt-table { width: 100%; border-collapse: collapse; font-size: .8rem; font-variant-numeric: tabular-nums; }
        .skt-table th, .skt-table td { padding: .35rem .5rem; border-bottom: 1px solid #f4f4f5; text-align: right; }
        .skt-table th:first-child, .skt-table td:first-child { text-align: left; }
        .skt-table tr { cursor: pointer; } .skt-table tr:hover td { background: #fafafa; }
        .skt-muted { font-size: .78rem; color: #a1a1aa; }
        .skt-tile.click { cursor: pointer; transition: border-color .15s, box-shadow .15s; }
        .skt-tile.click:hover { border-color: #a5b4fc; box-shadow: 0 2px 8px -4px rgba(47,111,222,.4); }
        .skt-tile .go { float: right; font-size: .7rem; color: #2f6fde; }
        .skt-chart svg { touch-action: none; user-select: none; }
        .skt-range { border: 1px solid #c7d2fe; background: #f5f7ff; border-radius: .9rem; padding: .8rem 1rem; display: grid; gap: .6rem; }
        .skt-pop-bg { position: fixed; inset: 0; z-index: 60; background: rgba(24,24,27,.35); display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .skt-pop { width: 100%; max-width: 36rem; max-height: 88vh; overflow: auto; background: #fff; border-radius: 1.1rem; padding: 1.1rem 1.2rem; box-shadow: 0 24px 60px -20px rgba(0,0,0,.35); display: grid; gap: .8rem; }
        .skt-pop-head { display: flex; justify-content: space-between; align-items: center; gap: .5rem; }
        .skt-pop-head b { font-size: 1rem; color: #18181b; }
        .skt-pop-head button { border: 0; background: #f4f4f5; border-radius: 9999px; width: 2rem; height: 2rem; cursor: pointer; color: #3f3f46; }
        .skt-pop-big { font-size: 2rem; font-weight: 800; color: #18181b; line-height: 1; font-variant-numeric: tabular-nums; }
        .skt-users { display: grid; gap: .1rem; }
        .skt-user { display: grid; grid-template-columns: 3rem 1fr; gap: .5rem; padding: .45rem .3rem; border-radius: .6rem; text-decoration: none; color: inherit; font-size: .82rem; }
        .skt-user:hover { background: #f5f7ff; }
        .skt-user .t { color: #71717a; font-variant-numeric: tabular-nums; }
        .skt-user b { color: #18181b; font-weight: 700; } .skt-user small { display: block; color: #71717a; font-size: .74rem; }
    </style>

    <script>
        // Compare chart for the CEO dashboard: rows {date, signups, dau, purchases, visits}; DAU averages, the rest sum.
        // Revisi 2026-12-10: per-metric point pop-ups, press-and-drag ranges, tiles follow the ticked metrics.
        window.skTrend2 = window.skTrend2 || function (rows, metrics, activeUnique) {
            const KEY = 'skular.admin.trend';
            const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const DRILL = { signups: 'signups', dau: 'active', purchases: 'purchases' };
            const num = (v) => (v === null || v === undefined ? '–' : Number(v).toLocaleString('id-ID'));
            const short = (t) => (t >= 1e6 ? `${(t / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt` : t >= 1e3 ? `${(t / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 1 })} rb` : t.toLocaleString('id-ID'));
            const parse = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
            const fmt = (s) => { const d = parse(s); return `${d.getDate()} ${MONTHS[d.getMonth()]}`; };
            const monday = (s) => { const d = parse(s); d.setDate(d.getDate() - ((d.getDay() + 6) % 7)); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
            let saved = {};
            try { saved = JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) { /* private mode */ }
            const all = metrics.map((m) => m.key);
            // Not reactive on purpose: written while the SVG string is built.
            let pts = {}; let geom = null;
            return {
                rows, metrics, num, fmt, short, activeUnique,
                on: Array.isArray(saved.on) && saved.on.some((k) => all.includes(k)) ? saved.on.filter((k) => all.includes(k)) : all,
                group: ['day', 'week', 'month'].includes(saved.group) ? saved.group : 'day',
                scale: ['auto', 'linear'].includes(saved.scale) ? saved.scale : 'auto',
                sel: null, detail: null, loading: false, table: false,
                drag: null, range: null, rangeUnique: null, pop: null,
                save() { try { localStorage.setItem(KEY, JSON.stringify({ on: this.on, group: this.group, scale: this.scale })); } catch (e) { /* private mode */ } },
                toggle(k) { this.on = this.on.includes(k) ? this.on.filter((x) => x !== k) : [...this.on, k]; this.save(); },
                setGroup(g) { this.group = g; this.sel = null; this.detail = null; this.range = null; this.save(); },
                setScale(s) { this.scale = s; this.save(); },
                canDrill(k) { return k in DRILL; },
                buckets() {
                    const out = []; const by = {};
                    for (const r of this.rows) {
                        const k = this.group === 'day' ? r.date : this.group === 'week' ? monday(r.date) : r.date.slice(0, 7);
                        if (!by[k]) { by[k] = { key: k, start: r.date, end: r.date, rows: [] }; out.push(by[k]); }
                        by[k].end = r.date; by[k].rows.push(r);
                    }
                    for (const b of out) {
                        b.values = {};
                        for (const m of this.metrics) {
                            const xs = b.rows.map((r) => r[m.key]).filter((v) => v !== null && v !== undefined);
                            b.values[m.key] = xs.length ? (m.agg === 'avg' ? Math.round(xs.reduce((a, c) => a + c, 0) / xs.length) : xs.reduce((a, c) => a + c, 0)) : null;
                        }
                        b.label = this.group === 'month' ? `${MONTHS[+b.key.slice(5, 7) - 1]} ${b.key.slice(2, 4)}` : fmt(b.start);
                        b.title = this.group === 'day' ? fmt(b.start) + ' ' + b.start.slice(0, 4) : this.group === 'week' ? `${fmt(b.start)} – ${fmt(b.end)}` : `${MONTHS[+b.key.slice(5, 7) - 1]} ${b.key.slice(0, 4)}`;
                    }
                    return out;
                },
                total(k) {
                    if (k === 'dau') return this.activeUnique;
                    const xs = this.rows.map((r) => r[k]).filter((v) => v !== null); if (!xs.length) return null;
                    return xs.reduce((a, c) => a + c, 0);
                },
                tileLabel(m) { return m.key === 'dau' ? 'Pengguna aktif (unik)' : m.label; },
                svg() {
                    const bs = this.buckets(); const ms = this.metrics.filter((m) => this.on.includes(m.key));
                    const W = 760, H = 260, L = 44, R = 132, T = 12, B = 24;
                    pts = {}; geom = null;
                    if (!ms.length || !bs.length) return `<text x="${W / 2}" y="${H / 2}" text-anchor="middle" font-size="13" fill="#a1a1aa">Pilih minimal satu pembanding</text>`;
                    const vals = ms.flatMap((m) => bs.map((b) => b.values[m.key])).filter((v) => v !== null);
                    const pos = vals.filter((v) => v > 0);
                    const max = Math.max(1, ...vals);
                    const log = this.scale === 'auto' && ms.length > 1 && pos.length && max / Math.max(1, Math.min(...pos)) > 30;
                    const top = log ? Math.ceil(Math.log10(max + 1)) : (() => { const p = 10 ** Math.floor(Math.log10(max)); const k = max / p; return (k <= 1 ? 1 : k <= 2 ? 2 : k <= 5 ? 5 : 10) * p; })();
                    const y = (v) => T + (H - T - B) * (1 - (log ? Math.log10(v + 1) / top : v / top));
                    const x = (i) => L + (bs.length === 1 ? 0.5 : i / (bs.length - 1)) * (W - L - R);
                    const w = (W - L - R) / Math.max(1, bs.length - 1);
                    geom = { L, R, W, n: bs.length, w };
                    let out = '';
                    const ticks = log ? Array.from({ length: top + 1 }, (_, i) => (i === 0 ? 0 : 10 ** i)) : [0, top / 4, top / 2, (top * 3) / 4, top];
                    for (const t of ticks) out += `<line x1="${L}" x2="${W - R}" y1="${y(t)}" y2="${y(t)}" stroke="#f1f1f3"/><text x="${L - 6}" y="${y(t) + 4}" text-anchor="end" font-size="11" fill="#a1a1aa">${short(t)}</text>`;
                    const every = Math.max(1, Math.ceil(bs.length / 8));
                    bs.forEach((b, i) => { if (i % every === 0 || i === bs.length - 1) out += `<text x="${x(i)}" y="${H - 6}" text-anchor="middle" font-size="11" fill="#71717a">${b.label}</text>`; });
                    const span = this.drag ?? this.range;
                    if (span) { const a = Math.min(span.a, span.b), z = Math.max(span.a, span.b); out += `<rect x="${x(a) - Math.max(w, 6) / 2}" y="${T}" width="${x(z) - x(a) + Math.max(w, 6)}" height="${H - T - B}" rx="6" fill="#e0e7ff" opacity=".7" stroke="#a5b4fc"/>`; }
                    else if (this.sel !== null && bs[this.sel]) out += `<rect x="${x(this.sel) - 9}" y="${T}" width="18" height="${H - T - B}" rx="6" fill="#eef2ff" stroke="#c7d2fe"/>`;
                    const ends = [];
                    for (const m of ms) {
                        pts[m.key] = bs.map((b, i) => (b.values[m.key] === null ? null : [x(i), y(b.values[m.key])]));
                        const line = pts[m.key].filter((p) => p !== null);
                        if (!line.length) continue;
                        out += `<path d="M${line.map((p) => p.join(',')).join('L')}L${line[line.length - 1][0]},${H - B}L${line[0][0]},${H - B}Z" fill="${m.color}" opacity=".07"/>`;
                        out += `<path d="M${line.map((p) => p.join(',')).join('L')}" fill="none" stroke="${m.color}" stroke-width="2.2" stroke-linejoin="round"/>`;
                        if (bs.length <= 60) line.forEach((p) => { out += `<circle cx="${p[0]}" cy="${p[1]}" r="3.2" fill="${m.color}"/>`; });
                        ends.push({ y: line[line.length - 1][1], x: line[line.length - 1][0], m });
                    }
                    ends.sort((a, b) => a.y - b.y);
                    let last = -99;
                    for (const e of ends) { const ly = Math.max(e.y + 4, last + 14); last = ly; out += `<text x="${e.x + 8}" y="${ly}" font-size="12" font-weight="700" fill="${e.m.color}">${e.m.label}</text>`; }
                    bs.forEach((b, i) => { out += `<rect class="hit" x="${x(i) - Math.max(w, 6) / 2}" y="${T}" width="${Math.max(w, 6)}" height="${H - T - B}" fill="transparent"><title>${b.title}</title></rect>`; });
                    return out;
                },
                // Pointer position in viewBox units.
                at(e) {
                    const svg = this.$refs.chart; const p = svg.createSVGPoint(); p.x = e.clientX; p.y = e.clientY;
                    const q = p.matrixTransform(svg.getScreenCTM().inverse());
                    if (!geom) return null;
                    const i = geom.n === 1 ? 0 : Math.round((q.x - geom.L) / ((geom.W - geom.L - geom.R) / (geom.n - 1)));
                    return { i: Math.max(0, Math.min(geom.n - 1, i)), y: q.y };
                },
                down(e) { const p = this.at(e); if (!p) return; this.drag = { a: p.i, b: p.i, y: p.y }; e.currentTarget.setPointerCapture?.(e.pointerId); },
                move(e) { if (!this.drag) return; const p = this.at(e); if (p && p.i !== this.drag.b) this.drag = { ...this.drag, b: p.i }; },
                up() {
                    const d = this.drag; this.drag = null; if (!d) return;
                    if (d.a !== d.b) { this.selectRange(Math.min(d.a, d.b), Math.max(d.a, d.b)); return; }
                    this.clickPoint(d.a, d.y);
                },
                // The ticked metric whose point is closest to where the chart was clicked.
                nearest(i, y) {
                    let best = null;
                    for (const k of this.on) { const p = (pts[k] || [])[i]; if (!p) continue; const dist = Math.abs(p[1] - y); if (!best || dist < best.dist) best = { k, dist }; }
                    return best?.k ?? null;
                },
                clickPoint(i, y) {
                    const k = this.nearest(i, y); const b = this.buckets()[i];
                    if (this.group === 'day' && k && this.canDrill(k)) { this.openPop(k, b.start); return; }
                    this.pick({ target: { dataset: { i } } });
                },
                selectRange(a, z) {
                    this.range = { a, b: z }; this.sel = null; this.detail = null; this.rangeUnique = null;
                    const bs = this.buckets();
                    this.$wire.rangeActive(bs[a].start, bs[z].end).then((v) => { this.rangeUnique = v; });
                },
                rangeInfo() {
                    if (!this.range) return null;
                    const bs = this.buckets(); const a = this.range.a, z = this.range.b;
                    const from = bs[a].start, to = bs[z].end;
                    const inRange = this.rows.filter((r) => r.date >= from && r.date <= to);
                    const n = inRange.length;
                    const idx = this.rows.findIndex((r) => r.date === from);
                    const before = idx - n >= 0 ? this.rows.slice(idx - n, idx) : null;
                    const sum = (list, k) => (list.some((r) => r[k] !== null) ? list.reduce((s, r) => s + (r[k] ?? 0), 0) : null);
                    const vals = {}; const prev = {};
                    for (const m of this.metrics) { vals[m.key] = m.key === 'dau' ? this.rangeUnique : sum(inRange, m.key); prev[m.key] = before && m.key !== 'dau' ? sum(before, m.key) : null; }
                    return { title: `${fmt(from)} – ${fmt(to)} ${to.slice(0, 4)}`, days: n, vals, prev };
                },
                delta(cur, prev) { if (cur === null || prev === null || !prev) return null; return Math.round((cur - prev) / prev * 100); },
                pct(a, b) { if (a === null || !b) return '–'; return (a / b * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + '%'; },
                openTile(k) {
                    const last = this.rows[this.rows.length - 1]; if (!last) return;
                    if (this.canDrill(k)) { this.openPop(k, last.date); return; }
                    this.group = 'day'; this.pick({ target: { dataset: { i: this.rows.length - 1 } } });
                },
                openPop(k, date) {
                    const m = this.metrics.find((x) => x.key === k);
                    this.pop = { key: k, label: m.key === 'dau' ? 'Pengguna aktif (unik)' : m.label, color: m.color, date, data: null, loading: true };
                    this.$wire.metricDay(DRILL[k], date).then((d) => { if (this.pop && this.pop.date === date && this.pop.key === k) { this.pop = { ...this.pop, data: d, loading: false }; } }).catch(() => { if (this.pop) this.pop = { ...this.pop, loading: false }; });
                },
                popStep(n) {
                    if (!this.pop) return; const i = this.rows.findIndex((r) => r.date === this.pop.date) + n;
                    if (i < 0 || i >= this.rows.length) return; this.openPop(this.pop.key, this.rows[i].date);
                },
                popTitle() { return this.pop ? `${this.pop.label} · ${fmt(this.pop.date)} ${this.pop.date.slice(0, 4)}` : ''; },
                popPeak() { const h = this.pop?.data?.hours ?? []; const m = Math.max(0, ...h); return m > 0 ? `Paling ramai jam ${String(h.indexOf(m)).padStart(2, '0')}.00 (${m})` : ''; },
                pick(e) {
                    const i = e.target?.dataset?.i; if (i === undefined) return;
                    this.sel = +i; this.detail = null; this.range = null;
                    const b = this.buckets()[this.sel];
                    if (this.group === 'day') { this.loading = true; this.$wire.dayDetail(b.start).then((d) => { this.detail = d; this.loading = false; }).catch(() => { this.loading = false; }); }
                },
                step(n) { const bs = this.buckets(); if (this.sel === null) return; const i = this.sel + n; if (i < 0 || i >= bs.length) return; this.pick({ target: { dataset: { i } } }); },
                current() { return this.sel === null ? null : this.buckets()[this.sel]; },
                previous() { return this.sel === null || this.sel === 0 ? null : this.buckets()[this.sel - 1]; },
                change(k) { const c = this.current(), p = this.previous(); if (!c || !p || c.values[k] === null || !p.values[k]) return null; return Math.round((c.values[k] - p.values[k]) / p.values[k] * 100); },
                rate(a, b) { const c = this.current(); if (!c || !c.values[b] || c.values[a] === null) return '–'; return (c.values[a] / c.values[b] * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + '%'; },
                maxOf(list, key) { return Math.max(1, ...list.map((r) => r[key] || 0)); },
                time(s) { if (s === null || s === undefined) return '–'; return s >= 60 ? `${Math.floor(s / 60)} m ${s % 60} d` : `${s} d`; },
            };
        };
    </script>

    <x-filament::section>
        <div class="skt" wire:key="user-trend-{{ $days }}" x-data="skTrend2(@js($rows), @js($metrics), @js($active_unique))" x-on:keydown.escape.window="pop = null" data-test="user-trend">
            <div class="skt-head">
                <div class="skt-title">Grafik pengguna</div>
                <div class="skt-seg" role="group" aria-label="Rentang">
                    @foreach ([30 => '30 hari', 90 => '90 hari', 180 => '6 bulan', 365 => '1 tahun'] as $value => $label)
                        <button type="button" wire:click="setDays({{ $value }})" aria-pressed="{{ $days === $value ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            {{-- Tiles follow the ticked metrics; a click opens today's detail. --}}
            <div class="skt-sum" data-test="trend-tiles">
                <template x-for="m in metrics" :key="m.key">
                    <div class="skt-tile click" x-show="on.includes(m.key)" x-on:click="openTile(m.key)" role="button" tabindex="0" x-on:keydown.enter="openTile(m.key)" :data-test="'trend-tile-' + m.key">
                        <span class="go">detail ›</span>
                        <span><i class="sw" :style="`background:${m.color}`"></i><span x-text="tileLabel(m)"></span></span>
                        <b x-text="num(total(m.key))"></b>
                    </div>
                </template>
            </div>

            <div class="skt-row">
                <span class="skt-lbl">Pembanding</span>
                <template x-for="m in metrics" :key="m.key">
                    <button type="button" class="skt-chip" x-on:click="toggle(m.key)" x-bind:aria-pressed="on.includes(m.key)"><i :style="`background:${m.color}`"></i><span x-text="m.label"></span></button>
                </template>
            </div>
            <div class="skt-row">
                <span class="skt-lbl">Kelompok</span>
                <div class="skt-seg">
                    <template x-for="g in [['day','Harian'],['week','Mingguan'],['month','Bulanan']]" :key="g[0]">
                        <button type="button" x-on:click="setGroup(g[0])" x-bind:aria-pressed="group === g[0]" x-text="g[1]"></button>
                    </template>
                </div>
                <span class="skt-lbl" style="min-width:auto;margin-left:.5rem">Skala</span>
                <div class="skt-seg">
                    <template x-for="s in [['auto','Otomatis'],['linear','Biasa']]" :key="s[0]">
                        <button type="button" x-on:click="setScale(s[0])" x-bind:aria-pressed="scale === s[0]" x-text="s[1]"></button>
                    </template>
                </div>
            </div>

            <div class="skt-chart">
                <svg x-ref="chart" viewBox="0 0 760 260" role="img" aria-label="Grafik pengguna" x-html="svg()" x-on:pointerdown="down($event)" x-on:pointermove="move($event)" x-on:pointerup="up()" x-on:pointercancel="drag = null"></svg>
                <div class="skt-muted">Klik titik untuk detail, tekan lalu geser untuk pilih rentang.
                    <button type="button" x-on:click="table = !table" style="border:0;background:none;color:#2f6fde;cursor:pointer;font-size:.78rem" x-text="table ? '▾ Tutup tabel' : '▸ Lihat sebagai tabel'"></button>
                </div>
            </div>

            <div x-show="table" x-cloak style="overflow:auto;max-height:22rem">
                <table class="skt-table">
                    <thead><tr><th>Periode</th><template x-for="m in metrics" :key="m.key"><th x-text="m.label"></th></template></tr></thead>
                    <tbody>
                        <template x-for="(b, i) in buckets().slice().reverse()" :key="b.key">
                            <tr x-on:click="pick({ target: { dataset: { i: buckets().length - 1 - i } } })"><td x-text="b.title"></td><template x-for="m in metrics" :key="m.key"><td x-text="num(b.values[m.key])"></td></template></tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Dragged range: totals vs the same number of days before. --}}
            <div class="skt-range" x-show="range" x-cloak data-test="trend-range">
                <div class="skt-drill-head">
                    <span x-text="rangeInfo() ? rangeInfo().title + ' · ' + rangeInfo().days + ' hari' : ''"></span>
                    <button type="button" x-on:click="range = null" aria-label="Hapus pilihan">✕</button>
                </div>
                <div class="skt-sum">
                    <template x-for="m in metrics" :key="m.key">
                        <div class="skt-tile" x-show="on.includes(m.key)">
                            <span><i class="sw" :style="`background:${m.color}`"></i><span x-text="tileLabel(m)"></span></span>
                            <b x-text="num(rangeInfo()?.vals[m.key])"></b>
                            <template x-if="delta(rangeInfo()?.vals[m.key] ?? null, rangeInfo()?.prev[m.key] ?? null) !== null">
                                <span x-bind:class="delta(rangeInfo().vals[m.key], rangeInfo().prev[m.key]) >= 0 ? 'skt-up' : 'skt-down'" x-text="(delta(rangeInfo().vals[m.key], rangeInfo().prev[m.key]) >= 0 ? '▲ ' : '▼ ') + Math.abs(delta(rangeInfo().vals[m.key], rangeInfo().prev[m.key])) + '% vs sebelumnya'"></span>
                            </template>
                        </div>
                    </template>
                    <div class="skt-tile"><span>Kunjungan → daftar</span><b x-text="pct(rangeInfo()?.vals.signups ?? null, rangeInfo()?.vals.visits)"></b></div>
                    @if ($with_money)
                        <div class="skt-tile"><span>Daftar → beli</span><b x-text="pct(rangeInfo()?.vals.purchases ?? null, rangeInfo()?.vals.signups)"></b></div>
                    @endif
                </div>
            </div>

            <div class="skt-drill" x-show="current()" x-cloak data-test="trend-drill">
                <div class="skt-drill-head">
                    <span><button type="button" x-on:click="step(-1)" aria-label="Sebelumnya">‹</button> <span x-text="current()?.title"></span> <button type="button" x-on:click="step(1)" aria-label="Berikutnya">›</button></span>
                    <button type="button" x-on:click="sel = null; detail = null" aria-label="Tutup">✕</button>
                </div>
                <div class="skt-sum">
                    <template x-for="m in metrics" :key="m.key">
                        <div class="skt-tile" x-show="on.includes(m.key)">
                            <span><i class="sw" :style="`background:${m.color}`"></i><span x-text="m.label"></span></span>
                            <b x-text="num(current()?.values[m.key])"></b>
                            <span x-show="change(m.key) !== null" x-bind:class="change(m.key) >= 0 ? 'skt-up' : 'skt-down'" x-text="(change(m.key) >= 0 ? '▲ ' : '▼ ') + Math.abs(change(m.key) ?? 0) + '%'"></span>
                            <span x-show="change(m.key) === null">–</span>
                        </div>
                    </template>
                    <div class="skt-tile"><span>Kunjungan → daftar</span><b x-text="rate('signups', 'visits')"></b></div>
                    @if ($with_money)
                        <div class="skt-tile"><span>Daftar → beli</span><b x-text="rate('purchases', 'signups')"></b></div>
                    @endif
                </div>

                <div x-show="group === 'day'">
                    <div class="skt-muted" x-show="loading">Memuat…</div>
                    <div class="skt-cols" x-show="detail">
                        <div class="skt-box">
                            <h4>Halaman dibuka · lama · keluar</h4>
                            <template x-for="p in detail?.pages ?? []" :key="p.page">
                                <div class="skt-bar"><span class="l" x-text="p.label" :title="p.page"></span><span class="t"><i :style="`width:${p.views / maxOf(detail.pages, 'views') * 100}%`"></i></span><span class="n" x-text="`${num(p.views)} · ${time(p.avg_seconds)} · ${p.exit_pct}%`"></span></div>
                            </template>
                            <div class="skt-muted" x-show="!(detail?.pages ?? []).length">0 kunjungan</div>
                        </div>
                        <div class="skt-box">
                            <h4>Sumber kunjungan</h4>
                            <template x-for="s in detail?.sources ?? []" :key="s.source">
                                <div class="skt-bar"><span class="l" x-text="s.source"></span><span class="t"><i :style="`width:${s.visits / maxOf(detail.sources, 'visits') * 100}%;background:#2f6fde`"></i></span><span class="n" x-text="num(s.visits)"></span></div>
                            </template>
                            <h4 style="margin-top:.8rem">Jam aktif</h4>
                            <div class="skt-hours">
                                <template x-for="(v, h) in detail?.hours ?? []" :key="h">
                                    <div :class="{ top: v === Math.max(...detail.hours) && v > 0 }" :style="`height:${v / Math.max(1, ...detail.hours) * 100}%`" :title="`${String(h).padStart(2, '0')}.00: ${v} kunjungan`"></div>
                                </template>
                            </div>
                            <div class="skt-hours-lbl"><span>00</span><span>06</span><span>12</span><span>18</span><span>23</span></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Pop-up of one metric on one day: per hour and who (Farhan 2026-12-10). --}}
            <template x-teleport="body">
                <div class="skt-pop-bg" x-show="pop" x-cloak x-on:click.self="pop = null" data-test="trend-pop">
                    <div class="skt-pop" role="dialog" aria-modal="true" x-bind:aria-label="popTitle()">
                        <div class="skt-pop-head">
                            <span style="display:flex;align-items:center;gap:.35rem">
                                <button type="button" x-on:click="popStep(-1)" aria-label="Hari sebelumnya">‹</button>
                                <b x-text="popTitle()"></b>
                                <button type="button" x-on:click="popStep(1)" aria-label="Hari berikutnya">›</button>
                            </span>
                            <button type="button" x-on:click="pop = null" aria-label="Tutup">✕</button>
                        </div>
                        <div class="skt-muted" x-show="pop?.loading">Memuat…</div>
                        <template x-if="pop && pop.data">
                            <div style="display:grid;gap:.8rem">
                                <div style="display:flex;align-items:baseline;gap:.6rem;flex-wrap:wrap">
                                    <span class="skt-pop-big" x-text="num(pop.data.total)"></span>
                                    <span class="skt-muted" x-text="popPeak()"></span>
                                </div>
                                <div>
                                    <div class="skt-hours">
                                        <template x-for="(v, h) in pop.data.hours" :key="h">
                                            <div :style="`height:${v / Math.max(1, ...pop.data.hours) * 100}%;background:${pop.color}`" :title="`${String(h).padStart(2, '0')}.00: ${v}`"></div>
                                        </template>
                                    </div>
                                    <div class="skt-hours-lbl"><span>00</span><span>06</span><span>12</span><span>18</span><span>23</span></div>
                                </div>
                                <div class="skt-users">
                                    <template x-for="u in pop.data.users" :key="u.id + '-' + u.at">
                                        <a class="skt-user" :href="u.url" target="_blank" rel="noopener">
                                            <span class="t" x-text="u.at"></span>
                                            <span><b x-text="u.name"></b><small x-text="u.email + ' · ' + u.note"></small></span>
                                        </a>
                                    </template>
                                    <div class="skt-muted" x-show="!pop.data.users.length">Tidak ada di hari ini.</div>
                                    <div class="skt-muted" x-show="pop.data.total > pop.data.users.length" x-text="'Menampilkan ' + pop.data.users.length + ' pertama.'"></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
