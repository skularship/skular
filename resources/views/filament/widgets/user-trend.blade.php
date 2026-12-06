{{-- CEO dashboard "Grafik pengguna" (App\Filament\Widgets\UserTrend): four daily numbers as lines (all ticked by default), grouped per day/week/month, stepped scale when the lines differ a lot, click a point for that period vs the one before and, for one day, the pages, sources and active hours. Numbers and charts only. Scoped styles + Alpine; the chart is an SVG string because Alpine templates do not run inside <svg>. --}}
@php
    $metrics = array_values(array_filter([
        ['key' => 'signups', 'label' => 'Pendaftar', 'color' => '#2f6fde', 'agg' => 'sum'],
        ['key' => 'dau', 'label' => 'Pengguna aktif (DAU)', 'color' => '#16a37f', 'agg' => 'avg'],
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
    </style>

    <script>
        // Compare chart for the CEO dashboard: rows {date, signups, dau, purchases, visits}; DAU averages, the rest sum.
        window.skTrend = window.skTrend || function (rows, metrics) {
            const KEY = 'skular.admin.trend';
            const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const num = (v) => (v === null || v === undefined ? '–' : Number(v).toLocaleString('id-ID'));
            const short = (t) => (t >= 1e6 ? `${(t / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt` : t >= 1e3 ? `${(t / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 1 })} rb` : t.toLocaleString('id-ID'));
            const parse = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
            const fmt = (s) => { const d = parse(s); return `${d.getDate()} ${MONTHS[d.getMonth()]}`; };
            const monday = (s) => { const d = parse(s); d.setDate(d.getDate() - ((d.getDay() + 6) % 7)); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
            let saved = {};
            try { saved = JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) { /* private mode */ }
            const all = metrics.map((m) => m.key);
            return {
                rows, metrics, num, fmt, short,
                on: Array.isArray(saved.on) && saved.on.some((k) => all.includes(k)) ? saved.on.filter((k) => all.includes(k)) : all,
                group: ['day', 'week', 'month'].includes(saved.group) ? saved.group : 'day',
                scale: ['auto', 'linear'].includes(saved.scale) ? saved.scale : 'auto',
                sel: null, detail: null, loading: false, table: false,
                save() { try { localStorage.setItem(KEY, JSON.stringify({ on: this.on, group: this.group, scale: this.scale })); } catch (e) { /* private mode */ } },
                toggle(k) { this.on = this.on.includes(k) ? this.on.filter((x) => x !== k) : [...this.on, k]; this.save(); },
                setGroup(g) { this.group = g; this.sel = null; this.detail = null; this.save(); },
                setScale(s) { this.scale = s; this.save(); },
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
                total(k) { const m = this.metrics.find((x) => x.key === k); const xs = this.rows.map((r) => r[k]).filter((v) => v !== null); if (!xs.length) return null; const s = xs.reduce((a, c) => a + c, 0); return m.agg === 'avg' ? Math.round(s / xs.length) : s; },
                svg() {
                    const bs = this.buckets(); const ms = this.metrics.filter((m) => this.on.includes(m.key));
                    const W = 760, H = 260, L = 44, R = 132, T = 12, B = 24;
                    if (!ms.length || !bs.length) return `<text x="${W / 2}" y="${H / 2}" text-anchor="middle" font-size="13" fill="#a1a1aa">Pilih minimal satu pembanding</text>`;
                    const vals = ms.flatMap((m) => bs.map((b) => b.values[m.key])).filter((v) => v !== null);
                    const pos = vals.filter((v) => v > 0);
                    const max = Math.max(1, ...vals);
                    const log = this.scale === 'auto' && ms.length > 1 && pos.length && max / Math.max(1, Math.min(...pos)) > 30;
                    const top = log ? Math.ceil(Math.log10(max + 1)) : (() => { const p = 10 ** Math.floor(Math.log10(max)); const k = max / p; return (k <= 1 ? 1 : k <= 2 ? 2 : k <= 5 ? 5 : 10) * p; })();
                    const y = (v) => T + (H - T - B) * (1 - (log ? Math.log10(v + 1) / top : v / top));
                    const x = (i) => L + (bs.length === 1 ? 0.5 : i / (bs.length - 1)) * (W - L - R);
                    let out = '';
                    const ticks = log ? Array.from({ length: top + 1 }, (_, i) => (i === 0 ? 0 : 10 ** i)) : [0, top / 4, top / 2, (top * 3) / 4, top];
                    for (const t of ticks) out += `<line x1="${L}" x2="${W - R}" y1="${y(t)}" y2="${y(t)}" stroke="#f1f1f3"/><text x="${L - 6}" y="${y(t) + 4}" text-anchor="end" font-size="11" fill="#a1a1aa">${short(t)}</text>`;
                    const every = Math.max(1, Math.ceil(bs.length / 8));
                    bs.forEach((b, i) => { if (i % every === 0 || i === bs.length - 1) out += `<text x="${x(i)}" y="${H - 6}" text-anchor="middle" font-size="11" fill="#71717a">${b.label}</text>`; });
                    if (this.sel !== null && bs[this.sel]) out += `<rect x="${x(this.sel) - 9}" y="${T}" width="18" height="${H - T - B}" rx="6" fill="#eef2ff" stroke="#c7d2fe"/>`;
                    const ends = [];
                    for (const m of ms) {
                        const pts = bs.map((b, i) => [x(i), b.values[m.key] === null ? null : y(b.values[m.key])]).filter((p) => p[1] !== null);
                        if (!pts.length) continue;
                        out += `<path d="M${pts.map((p) => p.join(',')).join('L')}L${pts[pts.length - 1][0]},${H - B}L${pts[0][0]},${H - B}Z" fill="${m.color}" opacity=".07"/>`;
                        out += `<path d="M${pts.map((p) => p.join(',')).join('L')}" fill="none" stroke="${m.color}" stroke-width="2.2" stroke-linejoin="round"/>`;
                        if (bs.length <= 60) pts.forEach((p) => { out += `<circle cx="${p[0]}" cy="${p[1]}" r="2.8" fill="${m.color}"/>`; });
                        ends.push({ y: pts[pts.length - 1][1], x: pts[pts.length - 1][0], m });
                    }
                    ends.sort((a, b) => a.y - b.y);
                    let last = -99;
                    for (const e of ends) { const ly = Math.max(e.y + 4, last + 14); last = ly; out += `<text x="${e.x + 8}" y="${ly}" font-size="12" font-weight="700" fill="${e.m.color}">${e.m.label}</text>`; }
                    const w = (W - L - R) / Math.max(1, bs.length - 1);
                    bs.forEach((b, i) => { out += `<rect class="hit" data-i="${i}" x="${x(i) - w / 2}" y="${T}" width="${Math.max(w, 6)}" height="${H - T - B}" fill="transparent"><title>${b.title}</title></rect>`; });
                    return out;
                },
                pick(e) {
                    const i = e.target?.dataset?.i; if (i === undefined) return;
                    this.sel = +i; this.detail = null;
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
        <div class="skt" wire:key="user-trend-{{ $days }}" x-data="skTrend(@js($rows), @js($metrics))" data-test="user-trend">
            <div class="skt-head">
                <div class="skt-title">Grafik pengguna</div>
                <div class="skt-seg" role="group" aria-label="Rentang">
                    @foreach ([30 => '30 hari', 90 => '90 hari', 180 => '6 bulan', 365 => '1 tahun'] as $value => $label)
                        <button type="button" wire:click="setDays({{ $value }})" aria-pressed="{{ $days === $value ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <div class="skt-sum">
                <template x-for="m in metrics" :key="m.key">
                    <div class="skt-tile">
                        <span><i class="sw" :style="`background:${m.color}`"></i><span x-text="m.agg === 'avg' ? m.label + ' rata-rata/hari' : m.label"></span></span>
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
                <svg viewBox="0 0 760 260" role="img" aria-label="Grafik pengguna" x-html="svg()" x-on:click="pick($event)"></svg>
                <div class="skt-muted">Klik titik untuk bedah.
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

            <div class="skt-drill" x-show="current()" x-cloak data-test="trend-drill">
                <div class="skt-drill-head">
                    <span><button type="button" x-on:click="step(-1)" aria-label="Sebelumnya">‹</button> <span x-text="current()?.title"></span> <button type="button" x-on:click="step(1)" aria-label="Berikutnya">›</button></span>
                    <button type="button" x-on:click="sel = null; detail = null" aria-label="Tutup">✕</button>
                </div>
                <div class="skt-sum">
                    <template x-for="m in metrics" :key="m.key">
                        <div class="skt-tile">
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
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
