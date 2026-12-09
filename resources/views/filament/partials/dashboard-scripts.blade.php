{{-- Alpine factories for the CEO dashboard widgets, loaded once in the panel head (AdminPanelProvider). Lazy widgets are
     rendered by a Livewire update, which does not run <script> tags inside them, so their factories must live here. --}}
<script>
    // Behaviour explorer: everything is in memory, clicks only switch views.
    window.skBehavior = window.skBehavior || function (d) {
        const DAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        const label = Object.fromEntries(d.pages.map((p) => [p.page, p.label]));
        return {
            d, DAYS, hourView: 'hour', hour: null, sort: 'views', page: null,
            num(v) { return v === null || v === undefined ? '–' : Number(v).toLocaleString('id-ID'); },
            time(s) { if (s === null || s === undefined) return '–'; return s >= 60 ? `${Math.floor(s / 60)} m ${s % 60} d` : `${s} d`; },
            name(p) { return label[p] || p; },
            maxHour() { return Math.max(1, ...d.hours); },
            maxHeat() { return Math.max(1, ...d.weekdays.flat()); },
            peak() { const m = Math.max(...d.hours); return m > 0 ? d.hours.indexOf(m) : null; },
            // "Betah" score: reading time x chance to go on (not leave), only for pages opened often enough.
            stay(p) { return p.avg_seconds === null || p.visits < Math.max(3, Math.round(d.visits * 0.01)) ? null : Math.round(p.avg_seconds * (1 - p.exit_pct / 100)); },
            sticky() { return d.pages.filter((p) => this.stay(p) !== null).sort((a, b) => this.stay(b) - this.stay(a)).slice(0, 3); },
            pages() {
                const ps = d.pages.filter((p) => this.sort === 'views' || (this.sort === 'stay' ? this.stay(p) !== null : p.visits >= 3));
                const by = { views: (a, b) => b.views - a.views, time: (a, b) => (b.avg_seconds ?? -1) - (a.avg_seconds ?? -1), exit: (a, b) => b.exit_pct - a.exit_pct, stay: (a, b) => this.stay(b) - this.stay(a) };
                return ps.slice().sort(by[this.sort]).slice(0, 12);
            },
            from() { return d.flows.filter((f) => f.to === this.page).sort((a, b) => b.count - a.count).slice(0, 6); },
            to() {
                const out = d.flows.filter((f) => f.from === this.page).map((f) => ({ page: f.to, count: f.count }));
                const exit = d.exits.find((e) => e.page === this.page);
                if (exit) out.push({ page: '__exit', count: exit.count });
                return out.sort((a, b) => b.count - a.count).slice(0, 6);
            },
            maxOf(list, key) { return Math.max(1, ...list.map((r) => r[key] || 0)); },
            heat(v) { const a = v / this.maxHeat(); return `background: rgba(109, 79, 216, ${v === 0 ? 0.05 : 0.15 + a * 0.85})`; },
            ret(v) { return v === null ? '' : `background: rgba(22, 163, 127, ${0.08 + Math.min(1, v / 60) * 0.8}); color: ${v >= 35 ? '#fff' : '#18181b'}`; },
        };
    };
</script>
