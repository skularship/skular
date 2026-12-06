{{-- CEO dashboard "Perilaku & retensi" (App\Filament\Widgets\MenteeBehavior): tiles, active hours (per hour or hour x day), pages ranked three ways with a click-through to where mentees came from and went next, sources and weekly retention. Numbers and charts only; folded until opened. --}}
@php
    $n = fn (int|float $value): string => number_format($value, is_float($value) ? 1 : 0, ',', '.');
    $heading = 'Perilaku & retensi · '.$n($data['visits']).' kunjungan · '.$n($data['dau_avg']).' DAU/hari';
@endphp
<x-filament-widgets::widget>
    <style>
        .skb { display: grid; gap: .9rem; }
        .skb-tiles { display: grid; gap: .6rem; grid-template-columns: repeat(auto-fit, minmax(8.5rem, 1fr)); }
        .skb-tile { border: 1px solid #e4e4e7; border-radius: .8rem; padding: .6rem .8rem; background: #fff; }
        .skb-tile b { display: block; font-size: 1.35rem; font-weight: 800; color: #18181b; font-variant-numeric: tabular-nums; }
        .skb-tile span { font-size: .75rem; color: #71717a; }
        .skb-box { border: 1px solid #e4e4e7; border-radius: .9rem; padding: .8rem .9rem; background: #fff; }
        .skb-box-head { display: flex; justify-content: space-between; align-items: center; gap: .5rem; flex-wrap: wrap; margin-bottom: .6rem; }
        .skb-box-head h4 { font-size: .85rem; font-weight: 700; color: #18181b; margin: 0; }
        .skb-seg { display: inline-flex; padding: 2px; border-radius: 9999px; background: #f4f4f5; }
        .skb-seg button { font-size: .75rem; padding: .25rem .65rem; border: 0; border-radius: 9999px; background: none; color: #52525b; cursor: pointer; }
        .skb-seg button[aria-pressed="true"] { background: #fff; color: #18181b; font-weight: 700; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
        .skb-hours { display: flex; align-items: flex-end; gap: 3px; height: 7rem; }
        .skb-hours button { flex: 1; border: 0; padding: 0; background: #c7bdf3; border-radius: .25rem .25rem 0 0; min-height: 2px; cursor: pointer; }
        .skb-hours button.top { background: #6d4fd8; }
        .skb-hours button.on { outline: 2px solid #18181b; }
        .skb-axis { display: flex; justify-content: space-between; font-size: .68rem; color: #a1a1aa; margin-top: .2rem; }
        .skb-heat { display: grid; grid-template-columns: 2.2rem repeat(24, 1fr); gap: 2px; font-size: .65rem; color: #a1a1aa; }
        .skb-heat i { display: block; height: 1.1rem; border-radius: .2rem; }
        .skb-cols { display: grid; gap: .8rem; grid-template-columns: repeat(auto-fit, minmax(18rem, 1fr)); }
        .skb-table { width: 100%; border-collapse: collapse; font-size: .8rem; font-variant-numeric: tabular-nums; }
        .skb-table th { font-size: .72rem; color: #71717a; font-weight: 600; }
        .skb-table th, .skb-table td { padding: .35rem .4rem; border-bottom: 1px solid #f4f4f5; text-align: right; white-space: nowrap; }
        .skb-table th:first-child, .skb-table td:first-child { text-align: left; white-space: normal; }
        .skb-table tbody tr { cursor: pointer; } .skb-table tbody tr:hover td { background: #fafafa; } .skb-table tbody tr.on td { background: #eef2ff; }
        .skb-bar { display: grid; grid-template-columns: minmax(6rem, 11rem) 1fr auto; gap: .5rem; align-items: center; font-size: .78rem; padding: .15rem 0; }
        .skb-bar .t { height: .5rem; border-radius: 9999px; background: #f4f4f5; overflow: hidden; }
        .skb-bar .t i { display: block; height: 100%; border-radius: 9999px; }
        .skb-bar .n { font-variant-numeric: tabular-nums; color: #3f3f46; }
        .skb-bar .l { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #27272a; }
        .skb-ret td { text-align: center; font-size: .75rem; padding: .3rem; border-radius: .25rem; }
        .skb-muted { font-size: .75rem; color: #a1a1aa; }
        .skb-stick { display: grid; gap: .2rem; text-align: left; cursor: pointer; border-color: #a7f3d0; background: #f0fdf9; }
        .skb-stick > b { font-size: 1.05rem; font-weight: 800; color: #18181b; }
        .skb-stick-n { display: flex; flex-wrap: wrap; gap: .3rem 1.2rem; font-size: .78rem; color: #52525b; }
        .skb-stick-n b { color: #18181b; font-variant-numeric: tabular-nums; }
    </style>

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

    <x-filament::section :heading="$heading" collapsible collapsed data-test="mentee-behavior">
        <div class="skb" wire:key="behavior-{{ $data['days'] }}" x-data="skBehavior(@js($data))">
            <div class="skb-seg" role="group" aria-label="Rentang" style="justify-self:start">
                @foreach ([7 => '7 hari', 30 => '30 hari', 90 => '90 hari'] as $value => $label)
                    <button type="button" wire:click="setDays({{ $value }})" aria-pressed="{{ $data['days'] === $value ? 'true' : 'false' }}">{{ $label }}</button>
                @endforeach
            </div>

            <div class="skb-tiles">
                <div class="skb-tile"><span>Kunjungan</span><b>{{ $n($data['visits']) }}</b></div>
                <div class="skb-tile"><span>DAU rata-rata</span><b>{{ $n($data['dau_avg']) }}</b></div>
                <div class="skb-tile"><span>Halaman / kunjungan</span><b>{{ $n($data['pages_per_visit']) }}</b></div>
                <div class="skb-tile"><span>Menit / kunjungan</span><b>{{ $n($data['minutes_per_visit']) }}</b></div>
                <div class="skb-tile"><span>Dari HP</span><b>{{ $data['mobile_pct'] }}%</b></div>
            </div>

            <template x-if="sticky().length">
                <button type="button" class="skb-box skb-stick" data-test="sticky-page" x-on:click="page = sticky()[0].page; sort = 'stay'">
                    <span class="skb-muted">★ Paling bikin betah</span>
                    <b x-text="sticky()[0].label"></b>
                    <span class="skb-stick-n"><span>Lama baca <b x-text="time(sticky()[0].avg_seconds)"></b></span><span>Keluar di sini <b x-text="sticky()[0].exit_pct + '%'"></b></span><span>Dibuka <b x-text="num(sticky()[0].views) + '×'"></b></span></span>
                    <span class="skb-muted" x-show="sticky().length > 1" x-text="'Berikutnya: ' + sticky().slice(1).map((p) => p.label).join(' · ')"></span>
                </button>
            </template>

            <div class="skb-box" data-test="active-hours">
                <div class="skb-box-head">
                    <h4>Jam aktif (WIB) <span class="skb-muted" x-show="peak() !== null" x-text="`· puncak ${String(peak()).padStart(2, '0')}.00`"></span></h4>
                    <div class="skb-seg">
                        <button type="button" x-on:click="hourView = 'hour'" x-bind:aria-pressed="hourView === 'hour'">Per jam</button>
                        <button type="button" x-on:click="hourView = 'week'" x-bind:aria-pressed="hourView === 'week'">Jam × hari</button>
                    </div>
                </div>
                <div x-show="hourView === 'hour'">
                    <div class="skb-hours">
                        <template x-for="(v, h) in d.hours" :key="h">
                            <button type="button" x-on:click="hour = hour === h ? null : h" :class="{ top: h === peak(), on: hour === h }" :style="`height:${v / maxHour() * 100}%`" :title="`${String(h).padStart(2, '0')}.00: ${v} kunjungan`"></button>
                        </template>
                    </div>
                    <div class="skb-axis"><span>00</span><span>06</span><span>12</span><span>18</span><span>23</span></div>
                    <div x-show="hour !== null" x-cloak style="margin-top:.5rem">
                        <div class="skb-muted" x-text="hour === null ? '' : `${String(hour).padStart(2, '0')}.00–${String(hour).padStart(2, '0')}.59: ${num(d.hours[hour])} kunjungan · ${Math.round(d.hours[hour] / Math.max(1, d.visits) * 100)}%`"></div>
                        <template x-for="(row, i) in d.weekdays" :key="i">
                            <div class="skb-bar"><span class="l" x-text="DAYS[i]"></span><span class="t"><i :style="`width:${hour === null ? 0 : row[hour] / Math.max(1, ...d.weekdays.map((r) => r[hour])) * 100}%;background:#6d4fd8`"></i></span><span class="n" x-text="hour === null ? '' : num(row[hour])"></span></div>
                        </template>
                    </div>
                </div>
                <div x-show="hourView === 'week'" x-cloak>
                    <div class="skb-heat">
                        <span></span><template x-for="h in 24" :key="h"><span x-text="(h - 1) % 6 === 0 ? String(h - 1).padStart(2, '0') : ''"></span></template>
                        <template x-for="(row, i) in d.weekdays" :key="i">
                            <div style="display:contents"><span x-text="DAYS[i]"></span><template x-for="(v, h) in row" :key="h"><i :style="heat(v) + ';cursor:pointer'" x-on:click="hour = h; hourView = 'hour'" :title="`${DAYS[i]} ${String(h).padStart(2, '0')}.00: ${v} kunjungan`"></i></template></div>
                        </template>
                    </div>
                </div>
            </div>

            <div class="skb-cols">
                <div class="skb-box">
                    <div class="skb-box-head">
                        <h4>Halaman</h4>
                        <div class="skb-seg">
                            <button type="button" x-on:click="sort = 'views'" x-bind:aria-pressed="sort === 'views'">Sering dibuka</button>
                            <button type="button" x-on:click="sort = 'stay'" x-bind:aria-pressed="sort === 'stay'">Paling betah</button>
                            <button type="button" x-on:click="sort = 'time'" x-bind:aria-pressed="sort === 'time'">Paling lama</button>
                            <button type="button" x-on:click="sort = 'exit'" x-bind:aria-pressed="sort === 'exit'">Paling ditinggal</button>
                        </div>
                    </div>
                    <table class="skb-table">
                        <thead><tr><th>Halaman</th><th>Dibuka</th><th>Lama</th><th>Keluar</th></tr></thead>
                        <tbody>
                            <template x-for="p in pages()" :key="p.page">
                                <tr x-on:click="page = page === p.page ? null : p.page" :class="{ on: page === p.page }"><td x-text="p.label" :title="p.page"></td><td x-text="num(p.views)"></td><td x-text="time(p.avg_seconds)"></td><td x-text="p.exit_pct + '%'"></td></tr>
                            </template>
                        </tbody>
                    </table>
                    <div class="skb-muted" x-show="!d.pages.length">0 kunjungan</div>
                </div>

                <div class="skb-box" x-show="page" x-cloak>
                    <div class="skb-box-head"><h4 x-text="name(page)"></h4><button type="button" x-on:click="page = null" style="border:0;background:none;cursor:pointer">✕</button></div>
                    <div class="skb-muted" style="margin-bottom:.3rem">Datang dari</div>
                    <template x-for="f in from()" :key="f.from">
                        <div class="skb-bar"><span class="l" x-text="name(f.from)"></span><span class="t"><i :style="`width:${f.count / maxOf(from(), 'count') * 100}%;background:#2f6fde`"></i></span><span class="n" x-text="num(f.count)"></span></div>
                    </template>
                    <div class="skb-muted" x-show="!from().length">Halaman pertama kunjungan</div>
                    <div class="skb-muted" style="margin:.6rem 0 .3rem">Lanjut ke</div>
                    <template x-for="f in to()" :key="f.page">
                        <div class="skb-bar"><span class="l" x-text="f.page === '__exit' ? 'Keluar dari Skular' : name(f.page)"></span><span class="t"><i :style="`width:${f.count / maxOf(to(), 'count') * 100}%;background:${f.page === '__exit' ? '#dc2626' : '#16a37f'}`"></i></span><span class="n" x-text="num(f.count)"></span></div>
                    </template>
                </div>

                <div class="skb-box" x-show="!page">
                    <div class="skb-box-head"><h4>Sumber kunjungan</h4></div>
                    <template x-for="s in d.sources" :key="s.source">
                        <div class="skb-bar"><span class="l" x-text="s.source"></span><span class="t"><i :style="`width:${s.visits / maxOf(d.sources, 'visits') * 100}%;background:#2f6fde`"></i></span><span class="n" x-text="num(s.visits) + ' · ' + Math.round(s.visits / Math.max(1, d.visits) * 100) + '%'"></span></div>
                    </template>
                </div>
            </div>

            <div class="skb-box" data-test="retention">
                <div class="skb-box-head"><h4>Retensi mingguan (% yang kembali)</h4></div>
                <div style="overflow:auto">
                    <table class="skb-table skb-ret">
                        <thead><tr><th>Minggu daftar</th><th>Daftar</th>@for ($week = 0; $week < 8; $week++)<th>M{{ $week }}</th>@endfor</tr></thead>
                        <tbody>
                            @forelse ($data['retention'] as $cohort)
                                <tr style="cursor:default">
                                    <td style="text-align:left">{{ \Carbon\CarbonImmutable::parse($cohort['week'])->locale('id')->translatedFormat('j M') }}</td>
                                    <td>{{ $n($cohort['size']) }}</td>
                                    @for ($week = 0; $week < 8; $week++)
                                        @php $value = $cohort['weeks'][$week] ?? null; @endphp
                                        <td x-bind:style="ret(@js($value))">{{ $value === null ? '' : $value.'%' }}</td>
                                    @endfor
                                </tr>
                            @empty
                                <tr><td colspan="10" class="skb-muted">0 pendaftar</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
