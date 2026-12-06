{{-- Admin "Ringkasan" (App\Filament\Widgets\WeeklyInsight): range calendar (presets + two months, Alpine), one sentence, three totals side by side, four KPI tiles for the range (click one to open its trend; closed by default), and the mentee path with the biggest drop highlighted. Scoped styles because the panel has no custom Tailwind theme; sizes in rem so the admin "Ukuran tampilan" scales them. --}}
@php
    $fmt = fn (array $kpi, int $value): string => $kpi['key'] === 'revenue' ? \App\Support\Rupiah::format($value) : number_format($value, 0, ',', '.');
    $num = fn (int $value): string => number_format($value, 0, ',', '.');
    $max = $focused !== null ? max(1, ...array_column($focused['trend'], 'value')) : 1;
    $first = $path['steps'][0]['count'] ?? 0;
    $as_of = $to === $today ? 'hari ini' : 'per '.\Carbon\CarbonImmutable::parse($to)->locale('id')->translatedFormat('j M Y');
@endphp
<x-filament-widgets::widget>
    <style>
        .ski { display: grid; gap: 1.25rem; }
        .ski-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; }
        .ski-eyebrow { font-size: .8rem; color: #71717a; font-weight: 600; }
        .ski-title { margin-top: .3rem; font-size: 1.2rem; line-height: 1.45; font-weight: 700; color: #18181b; max-width: 60rem; text-wrap: balance; }
        .ski-label { font-size: .75rem; font-weight: 600; color: #71717a; margin-bottom: .5rem; }
        .ski-row { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); }
        .ski-total { border-radius: 1rem; padding: 1.1rem 1.25rem; background: #fff; border: 1px solid #e4e4e7; }
        .ski-total-val { margin-top: .15rem; font-size: 2rem; font-weight: 800; font-variant-numeric: tabular-nums; color: #18181b; letter-spacing: -.02em; }
        .ski-kpi { text-align: left; border-radius: .9rem; padding: .8rem 1rem; background: #fafafa; border: 1px solid transparent; cursor: pointer; transition: border-color .15s, background .15s; }
        .ski-kpi:hover { border-color: #e4e4e7; background: #fff; }
        .ski-kpi[aria-pressed="true"] { border-color: #f2994a; background: #fff; }
        .ski-kpi-label { font-size: .8rem; font-weight: 600; color: #52525b; }
        .ski-kpi-val { margin-top: .1rem; font-size: 1.35rem; font-weight: 800; font-variant-numeric: tabular-nums; color: #18181b; }
        .ski-sub { margin-top: .1rem; font-size: .75rem; color: #71717a; }
        .ski-up { color: #15803d; font-weight: 700; }
        .ski-down { color: #b91c1c; font-weight: 700; }
        .ski-chart { border-radius: 1rem; padding: 1rem 1.25rem; background: #fff; border: 1px solid #e4e4e7; }
        .ski-chart-head { display: flex; justify-content: space-between; gap: 1rem; align-items: baseline; }
        .ski-close { font-size: .75rem; color: #71717a; background: none; border: 0; cursor: pointer; }
        .ski-bars { display: flex; align-items: flex-end; gap: .4rem; height: 9rem; padding-top: 1.25rem; }
        .ski-bar-col { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; gap: .25rem; min-width: 0; }
        .ski-bar { width: 100%; max-width: 2.75rem; border-radius: .35rem .35rem .1rem .1rem; background: #fae79b; }
        .ski-bar-col.is-now .ski-bar { background: #f2994a; }
        .ski-bar-val { font-size: .68rem; font-weight: 700; color: #3f3f46; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .ski-bar-lbl { font-size: .68rem; color: #71717a; white-space: nowrap; }
        .ski-steps { display: grid; gap: .4rem; }
        .ski-step { display: grid; grid-template-columns: minmax(10rem, 16rem) 1fr 15rem; gap: .75rem; align-items: center; padding: .5rem .75rem; border-radius: .7rem; }
        .ski-step.is-stuck { background: #fef2f2; }
        .ski-step-name { font-weight: 600; font-size: .875rem; color: #18181b; }
        .ski-step-hint { font-size: .72rem; color: #71717a; }
        .ski-track { height: .55rem; border-radius: 9999px; background: #f4f4f5; overflow: hidden; }
        .ski-fill { height: 100%; border-radius: 9999px; background: #a9d7df; }
        .ski-step.is-stuck .ski-fill { background: #dc2626; }
        .ski-num { text-align: right; font-variant-numeric: tabular-nums; font-size: .875rem; white-space: nowrap; }
        .ski-num small { display: block; font-size: .72rem; color: #71717a; }
        .ski-step.is-stuck .ski-num small { color: #b91c1c; font-weight: 700; }
        .ski-note { font-size: .75rem; color: #71717a; }
        /* Range calendar */
        .skr { position: relative; }
        .skr-btn { display: inline-flex; gap: .5rem; align-items: center; font-size: .85rem; font-weight: 600; color: #27272a; background: #f4f4f5; border: 0; border-radius: 9999px; padding: .5rem .9rem; cursor: pointer; }
        .skr-btn:hover { background: #e4e4e7; }
        .skr-btn small { font-weight: 500; color: #71717a; }
        .skr-pop { position: absolute; right: 0; top: calc(100% + .5rem); z-index: 30; display: flex; background: #fff; border: 1px solid #e4e4e7; border-radius: 1rem; box-shadow: 0 18px 50px rgba(0,0,0,.14); overflow: hidden; max-width: calc(100vw - 2rem); }
        .skr-presets { display: grid; align-content: start; gap: .1rem; padding: .75rem; border-right: 1px solid #f4f4f5; min-width: 10rem; }
        .skr-presets button { text-align: left; font-size: .82rem; padding: .45rem .7rem; border-radius: .6rem; border: 0; background: none; cursor: pointer; color: #3f3f46; white-space: nowrap; }
        .skr-presets button:hover { background: #f4f4f5; }
        .skr-presets button.on { background: #fcf3cf; color: #864826; font-weight: 700; }
        .skr-main { padding: .9rem 1rem; }
        .skr-months { display: flex; gap: 1.5rem; }
        .skr-month { width: 15.5rem; }
        .skr-mhead { display: flex; justify-content: space-between; align-items: center; font-weight: 700; font-size: .9rem; margin-bottom: .5rem; color: #18181b; }
        .skr-nav { border: 0; background: none; cursor: pointer; font-size: 1.1rem; color: #52525b; width: 2rem; height: 2rem; border-radius: 9999px; }
        .skr-nav:hover { background: #f4f4f5; } .skr-nav:disabled { opacity: .25; cursor: default; background: none; }
        .skr-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px 0; }
        .skr-dow { font-size: .68rem; color: #a1a1aa; text-align: center; padding-bottom: .25rem; }
        .skr-day { height: 2.1rem; border: 0; background: none; font-size: .8rem; font-variant-numeric: tabular-nums; cursor: pointer; color: #27272a; }
        .skr-day:hover:not(:disabled) { background: #f4f4f5; border-radius: .5rem; }
        .skr-day:disabled { color: #d4d4d8; cursor: default; }
        .skr-day.in { background: #fdfaef; }
        .skr-day.edge { background: #f2994a; color: #fff; font-weight: 700; border-radius: .5rem; }
        .skr-day.today { text-decoration: underline; text-underline-offset: 3px; }
        .skr-foot { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-top: .75rem; padding-top: .75rem; border-top: 1px solid #f4f4f5; font-size: .8rem; color: #52525b; }
        .skr-foot button { font-size: .82rem; font-weight: 600; border-radius: .6rem; padding: .45rem .9rem; cursor: pointer; border: 1px solid #e4e4e7; background: #fff; }
        .skr-foot button.primary { background: #f2994a; border-color: #f2994a; color: #fff; }
        @media (max-width: 760px) {
            .ski-step { grid-template-columns: 1fr auto; } .ski-track { grid-column: 1 / -1; }
            .skr-pop { position: fixed; left: 1rem; right: 1rem; top: 5rem; flex-direction: column; }
            .skr-presets { grid-template-columns: repeat(2, 1fr); border-right: 0; border-bottom: 1px solid #f4f4f5; }
            .skr-month + .skr-month { display: none; } .skr-month { width: 100%; }
        }
    </style>

    <script>
        // Range calendar for the admin summary: presets apply at once; on the months, click the first then the last day.
        window.skAdminRange = window.skAdminRange || function (o) {
            const pad = (n) => String(n).padStart(2, '0');
            const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
            const parse = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
            const add = (s, n) => { const d = parse(s); d.setDate(d.getDate() + n); return iso(d); };
            const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const t = parse(o.today);
            const presets = [
                ['Hari ini', o.today, o.today],
                ['7 hari terakhir', add(o.today, -6), o.today],
                ['30 hari terakhir', add(o.today, -29), o.today],
                ['90 hari terakhir', add(o.today, -89), o.today],
                ['Bulan ini', iso(new Date(t.getFullYear(), t.getMonth(), 1)), o.today],
                ['Bulan lalu', iso(new Date(t.getFullYear(), t.getMonth() - 1, 1)), iso(new Date(t.getFullYear(), t.getMonth(), 0))],
                ['Tahun ini', iso(new Date(t.getFullYear(), 0, 1)), o.today],
            ];
            return {
                open: false, start: o.start, end: o.end, draftStart: o.start, draftEnd: o.end, pick: null, hover: null, view: '', presets,
                fmt(s) { const d = parse(s); return `${d.getDate()} ${SHORT[d.getMonth()]} ${d.getFullYear()}`; },
                label(a, b) {
                    if (a === b) return this.fmt(a);
                    const x = parse(a);
                    return `${x.getFullYear() === parse(b).getFullYear() ? `${x.getDate()} ${SHORT[x.getMonth()]}` : this.fmt(a)} – ${this.fmt(b)}`;
                },
                days(a, b) { return Math.round((parse(b) - parse(a)) / 864e5) + 1; },
                toggle() {
                    this.open = !this.open;
                    if (!this.open) return;
                    this.draftStart = this.start; this.draftEnd = this.end; this.pick = null;
                    const e = parse(this.end); this.view = iso(new Date(e.getFullYear(), e.getMonth() - 1, 1));
                },
                shift(n) { const v = parse(this.view); this.view = iso(new Date(v.getFullYear(), v.getMonth() + n, 1)); },
                canNext() { const v = parse(this.view); return iso(new Date(v.getFullYear(), v.getMonth() + 2, 1)) <= o.today; },
                canPrev() { return this.view > o.min; },
                months() {
                    const v = parse(this.view);
                    return [0, 1].map((k) => {
                        const first = new Date(v.getFullYear(), v.getMonth() + k, 1);
                        const count = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate();
                        const cells = Array.from({ length: (first.getDay() + 6) % 7 }, (_, i) => ({ key: `b${k}${i}`, day: null }));
                        for (let d = 1; d <= count; d++) { const s = iso(new Date(first.getFullYear(), first.getMonth(), d)); cells.push({ key: s, day: s, n: d }); }
                        return { key: iso(first), title: `${MONTHS[first.getMonth()]} ${first.getFullYear()}`, cells };
                    });
                },
                bounds() {
                    if (!this.pick) return [this.draftStart, this.draftEnd];
                    const h = this.hover || this.pick; return h < this.pick ? [h, this.pick] : [this.pick, h];
                },
                cls(s) {
                    const [a, b] = this.bounds();
                    return { edge: s === a || s === b, in: s > a && s < b, today: s === o.today };
                },
                off(s) { return s > o.today || s < o.min; },
                choose(s) {
                    if (this.off(s)) return;
                    if (!this.pick) { this.pick = s; this.draftStart = s; this.draftEnd = s; return; }
                    [this.draftStart, this.draftEnd] = s < this.pick ? [s, this.pick] : [this.pick, s]; this.pick = null;
                },
                isPreset(p) { return p[1] === this.start && p[2] === this.end; },
                usePreset(p) { this.draftStart = p[1]; this.draftEnd = p[2]; this.apply(); },
                apply() {
                    this.start = this.draftStart; this.end = this.draftEnd; this.open = false; this.pick = null;
                    this.$wire.setRange(this.start, this.end);
                },
            };
        };
    </script>

    <div class="ski" data-test="weekly-insight">
        <section class="ski-head">
            <div>
                <div class="ski-eyebrow">{{ $greeting }}</div>
                <div class="ski-title" data-test="weekly-insight-headline">{{ $headline }}</div>
            </div>

            <div class="skr" x-data="skAdminRange({ start: @js($from), end: @js($to), today: @js($today), min: '2024-01-01' })" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false" wire:ignore data-test="range-picker">
                <button type="button" class="skr-btn" x-on:click="toggle()" aria-haspopup="dialog" x-bind:aria-expanded="open">
                    <span aria-hidden="true">📅</span>
                    <span x-text="label(start, end)">{{ $from }} – {{ $to }}</span>
                    <small x-text="`${days(start, end)} hari`"></small>
                    <span aria-hidden="true">▾</span>
                </button>

                <div class="skr-pop" x-show="open" x-cloak x-transition.opacity role="dialog" aria-label="Pilih rentang tanggal">
                    <div class="skr-presets">
                        <template x-for="p in presets" :key="p[0]">
                            <button type="button" x-on:click="usePreset(p)" x-bind:class="{ on: isPreset(p) }" x-text="p[0]"></button>
                        </template>
                    </div>
                    <div class="skr-main">
                        <div class="skr-months">
                            <template x-for="(m, i) in months()" :key="m.key">
                                <div class="skr-month">
                                    <div class="skr-mhead">
                                        <button type="button" class="skr-nav" x-on:click="shift(-1)" x-bind:style="i === 0 ? '' : 'visibility:hidden'" x-bind:disabled="!canPrev()" aria-label="Bulan sebelumnya">‹</button>
                                        <span x-text="m.title"></span>
                                        <button type="button" class="skr-nav" x-on:click="shift(1)" x-bind:style="i === 1 ? '' : 'visibility:hidden'" x-bind:disabled="!canNext()" aria-label="Bulan berikutnya">›</button>
                                    </div>
                                    <div class="skr-grid">
                                        <template x-for="d in ['Sen','Sel','Rab','Kam','Jum','Sab','Min']" :key="d"><span class="skr-dow" x-text="d"></span></template>
                                        <template x-for="c in m.cells" :key="c.key">
                                            <button type="button" class="skr-day" x-bind:disabled="!c.day || off(c.day)" x-bind:class="c.day ? cls(c.day) : {}" x-on:click="c.day && choose(c.day)" x-on:mouseenter="hover = c.day" x-text="c.n || ''"></button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <div class="skr-foot">
                            <span x-text="pick ? 'Pilih tanggal akhir' : `${label(draftStart, draftEnd)} · ${days(draftStart, draftEnd)} hari`"></span>
                            <span style="display: flex; gap: .5rem;">
                                <button type="button" x-on:click="open = false">Batal</button>
                                <button type="button" class="primary" x-on:click="apply()" x-bind:disabled="!!pick">Terapkan</button>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section aria-label="Total">
            <div class="ski-label">Total, {{ $as_of }}</div>
            <div class="ski-row" data-test="totals">
                <div class="ski-total" data-test="total-users">
                    <div class="ski-kpi-label">Total pengguna</div>
                    <div class="ski-total-val">{{ $num($totals['users']) }}</div>
                    <div class="ski-sub">akun mentee terdaftar</div>
                </div>
                @if ($totals['buyers'] !== null)
                    <div class="ski-total" data-test="total-buyers">
                        <div class="ski-kpi-label">Total pembeli</div>
                        <div class="ski-total-val">{{ $num($totals['buyers']) }}</div>
                        <div class="ski-sub">mentee yang pernah bayar</div>
                    </div>
                @endif
                <div class="ski-total" data-test="total-wau">
                    <div class="ski-kpi-label">Pengguna aktif mingguan</div>
                    <div class="ski-total-val">{{ $num($totals['wau']) }}</div>
                    <div class="ski-sub">membuka Skular dalam 7 hari</div>
                </div>
            </div>
        </section>

        <section aria-label="Angka di rentang ini">
            <div class="ski-label">Di rentang ini, dibanding {{ $before }} · klik untuk grafik</div>
            <div class="ski-row">
                @foreach ($kpis as $kpi)
                    <button type="button" class="ski-kpi" wire:click="focusOn('{{ $kpi['key'] }}')" aria-pressed="{{ $focused !== null && $kpi['key'] === $focused['key'] ? 'true' : 'false' }}" data-test="kpi-{{ $kpi['key'] }}">
                        <div class="ski-kpi-label">{{ $kpi['label'] }}</div>
                        <div class="ski-kpi-val">{{ $fmt($kpi, $kpi['value']) }}</div>
                        <div class="ski-sub">
                            @if ($kpi['change'] === null)
                                sebelumnya {{ $fmt($kpi, $kpi['previous']) }}
                            @else
                                <span class="{{ $kpi['change'] >= 0 ? 'ski-up' : 'ski-down' }}">{{ $kpi['change'] >= 0 ? '▲' : '▼' }} {{ abs($kpi['change']) }}%</span>
                                dari {{ $fmt($kpi, $kpi['previous']) }}
                            @endif
                        </div>
                    </button>
                @endforeach
            </div>
        </section>

        @if ($focused !== null)
            <section class="ski-chart" data-test="kpi-trend">
                <div class="ski-chart-head">
                    <div>
                        <div class="ski-kpi-label">{{ $focused['label'] }}</div>
                        <div class="ski-sub">{{ $focused['hint'] }}</div>
                    </div>
                    <button type="button" class="ski-close" wire:click="focusOn('{{ $focused['key'] }}')">Tutup grafik ✕</button>
                </div>
                <div class="ski-bars" role="img" aria-label="Grafik {{ $focused['label'] }}">
                    @foreach ($focused['trend'] as $point)
                        <div class="ski-bar-col {{ $loop->last ? 'is-now' : '' }}" title="{{ $point['label'] }}: {{ $fmt($focused, $point['value']) }}">
                            <span class="ski-bar-val">{{ $fmt($focused, $point['value']) }}</span>
                            <span class="ski-bar" style="height: {{ max(3, (int) round($point['value'] / $max * 100)) }}%"></span>
                            <span class="ski-bar-lbl">{{ $point['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <x-filament::section heading="Perjalanan mentee sekarang" description="Mentee yang daftar di rentang ini, sampai langkah mana. Baris merah = paling banyak berhenti." compact>
            <div class="ski-steps" data-test="mentee-path">
                @foreach ($path['steps'] as $step)
                    @php
                        $width = $first > 0 ? min(100, (int) round($step['count'] / $first * 100)) : 0;
                        $stuck = $step['key'] === $path['bottleneck'];
                    @endphp
                    <div class="ski-step {{ $stuck ? 'is-stuck' : '' }}" @if ($stuck) data-test="path-bottleneck" @endif>
                        <div>
                            <div class="ski-step-name">{{ $loop->iteration }}. {{ $step['label'] }}</div>
                            <div class="ski-step-hint">{{ $step['hint'] }}</div>
                        </div>
                        <div class="ski-track"><div class="ski-fill" style="width: {{ $width }}%"></div></div>
                        <div class="ski-num">
                            <strong>{{ $num($step['count']) }}</strong> mentee
                            @if ($step['of_previous'] !== null)
                                <small>{{ $stuck ? 'Titik macet: ' : '' }}{{ $step['of_previous'] }}% lanjut</small>
                            @elseif ($step['of_first'] !== null)
                                <small>{{ $step['of_first'] }}% dari yang daftar</small>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($behavior_url)
                <p class="ski-note" style="margin-top: .75rem;">Sumber trafik, halaman teratas, dan retensi: <a href="{{ $behavior_url }}" style="color: #277c93; font-weight: 600;">Perilaku Pengguna</a>.</p>
            @endif
        </x-filament::section>
    </div>
</x-filament-widgets::widget>
