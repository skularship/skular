{{-- CEO dashboard "Keluhan & kebutuhan" (App\Filament\Widgets\IssueBoard): two tabs with counts, rows by priority with a count badge, click a row for its detail, admin link and the suggested fix (App\Support\IssuePlaybook, revisi 2026-12-09). Revisi 2026-12-10: opening a row loads its drill-down ($wire.drill): the bottleneck sentence, facts, funnel, a breakdown that filters the rows, the reporter's last pages, and each mentee linked to their Jejak page. --}}
@php
    $high = count(array_filter($issues['keluhan'], fn (array $item): bool => ($item['severity'] ?? '') === 'tinggi'));
    $heading = 'Keluhan & kebutuhan · '.count($issues['keluhan']).' keluhan'.($high > 0 ? ' ('.$high.' prioritas tinggi)' : '').' · '.count($issues['kebutuhan']).' kebutuhan';
@endphp
<x-filament-widgets::widget>
    <style>
        .ski2 { display: grid; gap: .7rem; }
        .ski2-tabs { display: inline-flex; padding: 2px; border-radius: 9999px; background: #f4f4f5; justify-self: start; }
        .ski2-tabs button { font-size: .8rem; padding: .3rem .85rem; border: 0; border-radius: 9999px; background: none; color: #52525b; cursor: pointer; }
        .ski2-tabs button[aria-pressed="true"] { background: #fff; color: #18181b; font-weight: 700; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
        .ski2-item { border: 1px solid #e4e4e7; border-radius: .8rem; background: #fff; }
        .ski2-row { display: grid; grid-template-columns: .7rem 1fr auto; gap: .7rem; align-items: center; width: 100%; text-align: left; padding: .65rem .9rem; border: 0; background: none; cursor: pointer; }
        .ski2-dot { width: .6rem; height: .6rem; border-radius: 9999px; }
        .ski2-title { font-weight: 600; font-size: .875rem; color: #18181b; }
        .ski2-meta { font-size: .72rem; color: #71717a; }
        .ski2-count { font-weight: 800; font-variant-numeric: tabular-nums; color: #18181b; }
        .ski2-detail { padding: 0 .9rem .75rem 2.3rem; font-size: .8rem; color: #3f3f46; }
        .ski2-detail a { color: #2f6fde; font-weight: 600; }
        .ski2-note { font-size: .75rem; color: #71717a; }
        .ski2-fix { margin-top: .5rem; padding: .55rem .7rem; border-radius: .6rem; background: #ecfdf5; color: #065f46; }
        .ski2-drill { margin-top: .7rem; display: grid; gap: .7rem; }
        .ski2-sum { font-weight: 700; color: #18181b; font-size: .85rem; display: flex; gap: .45rem; align-items: baseline; }
        .ski2-sum::before { content: ""; flex: none; width: .42rem; height: .42rem; border-radius: 9999px; background: #dc2626; transform: translateY(-.1rem); }
        .ski2-facts { display: grid; gap: .45rem; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); }
        .ski2-fact { border: 1px solid #f4f4f5; border-radius: .6rem; padding: .4rem .6rem; background: #fafafa; }
        .ski2-fact span { display: block; font-size: .68rem; color: #71717a; }
        .ski2-fact b { font-size: .8rem; color: #18181b; word-break: break-word; }
        .ski2-h { font-size: .72rem; font-weight: 700; color: #52525b; text-transform: none; margin-bottom: .25rem; }
        .ski2-funnel { display: grid; gap: .25rem; }
        .ski2-step { display: grid; grid-template-columns: minmax(7rem, 10rem) 1fr 5.5rem; gap: .5rem; align-items: center; font-size: .78rem; }
        .ski2-step .t { height: .55rem; border-radius: 9999px; background: #f4f4f5; overflow: hidden; }
        .ski2-step .t i { display: block; height: 100%; background: #6d4fd8; border-radius: 9999px; }
        .ski2-step.worst .t i { background: #dc2626; }
        .ski2-step .n { text-align: right; font-variant-numeric: tabular-nums; color: #3f3f46; }
        .ski2-step .drop { color: #dc2626; font-weight: 700; }
        .ski2-groups { display: grid; gap: .2rem; }
        .ski2-group { display: grid; grid-template-columns: minmax(7rem, 14rem) 1fr 4.5rem; gap: .5rem; align-items: center; width: 100%; text-align: left; border: 0; border-radius: .45rem; background: none; padding: .2rem .35rem; font-size: .78rem; cursor: pointer; color: #27272a; }
        .ski2-group:hover { background: #f4f4f5; }
        .ski2-group.on { background: #eef2ff; font-weight: 700; }
        .ski2-group .l { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ski2-group .t { height: .45rem; border-radius: 9999px; background: #f4f4f5; overflow: hidden; }
        .ski2-group .t i { display: block; height: 100%; background: #f59e0b; border-radius: 9999px; }
        .ski2-group .n { text-align: right; font-variant-numeric: tabular-nums; }
        .ski2-trail { display: flex; flex-wrap: wrap; gap: .3rem; align-items: center; font-size: .72rem; }
        .ski2-trail span { border: 1px solid #e4e4e7; border-radius: 9999px; padding: .12rem .5rem; background: #fff; }
        .ski2-trail span:last-child { border-color: #dc2626; color: #b91c1c; font-weight: 700; }
        .ski2-rows { width: 100%; border-collapse: collapse; font-size: .78rem; }
        .ski2-rows td { padding: .4rem .35rem; border-bottom: 1px solid #f4f4f5; vertical-align: top; }
        .ski2-rows td.at { white-space: nowrap; color: #71717a; font-variant-numeric: tabular-nums; }
        .ski2-rows td.who a { color: #2f6fde; font-weight: 600; white-space: nowrap; }
        .ski2-rows .m { display: block; font-size: .7rem; color: #71717a; margin-top: .1rem; }
        .ski2-more { font-size: .75rem; border: 1px solid #e4e4e7; border-radius: 9999px; padding: .25rem .75rem; background: #fff; cursor: pointer; justify-self: start; }
        .ski2-chip { font-size: .7rem; border-radius: 9999px; padding: .1rem .5rem; background: #eef2ff; color: #3730a3; border: 0; cursor: pointer; }
    </style>

    <x-filament::section :heading="$heading" collapsible data-test="issue-board">
        <div class="ski2" x-data="{
            tab: 'keluhan', open: null, drills: {}, loading: null, sel: null, limit: 20,
            async toggle(id) {
                this.sel = null; this.limit = 20;
                if (this.open === id) { this.open = null; return; }
                this.open = id;
                if (this.drills[id] !== undefined) { return; }
                this.loading = id;
                try { this.drills[id] = await $wire.drill(id); } catch (e) { this.drills[id] = null; }
                this.loading = null;
            },
            rows(id) { const d = this.drills[id]; if (! d) { return []; } return this.sel === null ? d.rows : d.rows.filter((r) => r.group === this.sel); },
            worst(d) { return d.funnel.reduce((w, s, i) => (i > 0 && s.drop > (w ? w.drop : 0) ? s : w), null); },
        }">
            <div class="ski2-tabs" role="group">
                <button type="button" x-on:click="tab = 'keluhan'; open = null" x-bind:aria-pressed="tab === 'keluhan'">Keluhan {{ count($issues['keluhan']) }}</button>
                <button type="button" x-on:click="tab = 'kebutuhan'; open = null" x-bind:aria-pressed="tab === 'kebutuhan'">Kebutuhan {{ count($issues['kebutuhan']) }}</button>
            </div>

            @foreach (['keluhan', 'kebutuhan'] as $kind)
                <div class="ski2" x-show="tab === '{{ $kind }}'" @if ($kind !== 'keluhan') x-cloak @endif>
                    @forelse ($issues[$kind] as $item)
                        @php $id = (string) ($item['id'] ?? $loop->index); @endphp
                        <div class="ski2-item">
                            <button type="button" class="ski2-row" x-on:click="toggle(@js($id))" data-test="issue-row">
                                <span class="ski2-dot" style="background: {{ match ($item['severity'] ?? 'sedang') { 'tinggi' => '#dc2626', 'rendah' => '#a1a1aa', default => '#d97706' } }}"></span>
                                <span>
                                    <span class="ski2-title">{{ $item['title'] ?? '' }}</span><br>
                                    <span class="ski2-meta">{{ collect([$item['source'] ?? null, $item['category'] ?? null, $item['page'] ?? null])->filter()->implode(' · ') }}</span>
                                </span>
                                <span class="ski2-count">{{ number_format((int) ($item['count'] ?? 1), 0, ',', '.') }}×</span>
                            </button>
                            <div class="ski2-detail" x-show="open === @js($id)" x-cloak>
                                {{ $item['detail'] ?? '' }}
                                @if (! empty($item['link']))
                                    · <a href="{{ $item['link'] }}">Buka</a>
                                @endif
                                <div class="ski2-drill" data-test="issue-drill">
                                    <div class="ski2-note" x-show="loading === @js($id)">Memuat rincian…</div>
                                    <template x-if="drills[@js($id)]">
                                        <div class="ski2-drill" x-data="{ get d() { return drills[@js($id)]; } }">
                                            <div class="ski2-sum" x-text="d.summary"></div>
                                            <div class="ski2-facts">
                                                <template x-for="f in d.facts" :key="f.label"><div class="ski2-fact"><span x-text="f.label"></span><b x-text="f.value"></b></div></template>
                                            </div>
                                            <template x-if="d.funnel.length">
                                                <div class="ski2-funnel" data-test="issue-funnel">
                                                    <div class="ski2-h">Perjalanan (merah = paling banyak berhenti)</div>
                                                    <template x-for="st in d.funnel" :key="st.key">
                                                        <div class="ski2-step" :class="{ worst: worst(d) && worst(d).key === st.key }"><span x-text="st.label"></span><span class="t"><i :style="`width:${st.pct}%`"></i></span><span class="n"><span x-text="st.count"></span> <span class="drop" x-show="st.drop > 0" x-text="'−' + st.drop"></span></span></div>
                                                    </template>
                                                </div>
                                            </template>
                                            <template x-if="d.groups.length">
                                                <div class="ski2-groups" data-test="issue-groups">
                                                    <div class="ski2-h"><span x-text="d.group_label"></span> · klik untuk menyaring</div>
                                                    <template x-for="g in d.groups" :key="g.key">
                                                        <button type="button" class="ski2-group" :class="{ on: sel === g.key }" x-on:click="sel = sel === g.key ? null : g.key; limit = 20"><span class="l" x-text="g.label" :title="g.label"></span><span class="t"><i :style="`width:${g.pct}%`"></i></span><span class="n" x-text="`${g.count} · ${g.pct}%`"></span></button>
                                                    </template>
                                                </div>
                                            </template>
                                            <template x-if="d.trail.length">
                                                <div>
                                                    <div class="ski2-h">Jejak pelapor sebelum melapor</div>
                                                    <div class="ski2-trail"><template x-for="(t, i) in d.trail" :key="i"><span :title="t.at" x-text="t.label + (t.seconds ? ` (${Math.round(t.seconds / 60) || '<1'} mnt)` : '')"></span></template></div>
                                                </div>
                                            </template>
                                            <div>
                                                <div class="ski2-h"><span x-text="rows(@js($id)).length"></span> kejadian <button type="button" class="ski2-chip" x-show="sel !== null" x-on:click="sel = null" x-text="sel + ' ✕'"></button></div>
                                                <table class="ski2-rows" data-test="issue-rows">
                                                    <tbody>
                                                        <template x-for="(r, i) in rows(@js($id)).slice(0, limit)" :key="i">
                                                            <tr><td class="at" x-text="r.at"></td><td class="who"><template x-if="r.url"><a :href="r.url" target="_blank" rel="noopener" x-text="r.who"></a></template><template x-if="! r.url"><span x-text="r.who"></span></template></td><td><span x-text="r.text"></span><span class="m" x-show="r.meta" x-text="r.meta"></span></td></tr>
                                                        </template>
                                                    </tbody>
                                                </table>
                                                <button type="button" class="ski2-more" x-show="rows(@js($id)).length > limit" x-on:click="limit += 50" x-text="`Tampilkan ${Math.min(50, rows(@js($id)).length - limit)} berikutnya`"></button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                                @php $fix = \App\Support\IssuePlaybook::for($item); @endphp
                                <div class="ski2-fix" data-test="issue-fix">
                                    <b>Saran solusi:</b> {{ $fix['action'] }}
                                    @if ($fix['link'] !== null)
                                        <a href="{{ $fix['link'] }}">{{ $fix['label'] }} →</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="ski2-note">0 {{ $kind }}</div>
                    @endforelse
                </div>
            @endforeach

            <div class="ski2-note" data-test="ai-autofix-note">📝 Catatan: AI yang memperbaiki keluhan otomatis · belum dibuat</div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
