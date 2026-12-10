{{-- "Langkah per beasiswa" (App\Filament\Widgets\ScholarshipStepProgress): per scholarship, mentees who picked it, how many
     finished each Daftar step (done / mentees for whom the step exists), finished everything, and where most of them
     stop. Search, sort by picks or by a step, folded until opened. "—" = the scholarship does not have that step. --}}
@php
    $n = fn (int $value): string => number_format($value, 0, ',', '.');
    $total = $data['total'];
    $stuck_total = array_key_first($total['stuck']);
    $titles = collect($data['steps'])->pluck('title', 'key')->all();
    $heading = 'Langkah per beasiswa · '.$n($total['mentees']).' mentee · '.$n($total['picks']).' pilihan';
@endphp
<x-filament-widgets::widget>
    <style>
        .sksp-bar { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; justify-content: space-between; margin-bottom: .7rem; }
        .sksp-note { font-size: .78rem; color: #52525b; }
        .sksp-note b { color: #b42318; }
        .sksp-search { font-size: .8rem; padding: .3rem .7rem; border: 1px solid #e4e4e7; border-radius: 9999px; min-width: 12rem; }
        .sksp-wrap { overflow-x: auto; }
        .sksp { width: 100%; border-collapse: collapse; font-size: .8rem; font-variant-numeric: tabular-nums; }
        .sksp th { font-size: .68rem; color: #71717a; font-weight: 600; padding: .4rem .35rem; border-bottom: 1px solid #e4e4e7; text-align: center; vertical-align: bottom; cursor: pointer; min-width: 4.6rem; }
        .sksp th:first-child, .sksp td:first-child { text-align: left; min-width: 13rem; }
        .sksp td { padding: .45rem .35rem; border-bottom: 1px solid #f4f4f5; text-align: center; }
        .sksp tr.sksp-total td { background: #fafaf9; font-weight: 700; }
        .sksp-cell { display: inline-grid; gap: 2px; min-width: 3.6rem; padding: .2rem .3rem; border-radius: .45rem; }
        .sksp-cell b { font-size: .82rem; }
        .sksp-cell span { font-size: .66rem; opacity: .8; }
        .sksp-name { font-weight: 600; color: #18181b; }
        .sksp-lvl { font-size: .7rem; color: #71717a; }
        .sksp-stuck { display: inline-block; font-size: .7rem; font-weight: 700; color: #b42318; background: #fef3f2; border-radius: 9999px; padding: .1rem .5rem; white-space: nowrap; }
        .sksp-none { color: #d4d4d8; }
    </style>

    <x-filament::section :heading="$heading" collapsible collapsed data-test="scholarship-step-progress">
        <div x-data="{
            rows: @js($data['rows']),
            steps: @js($data['steps']),
            total: @js($total),
            titles: @js($titles),
            sort: 'picks',
            q: '',
            pct(cell) { return cell && cell.of > 0 ? Math.round(cell.done / cell.of * 100) : null; },
            get list() {
                const q = this.q.toLowerCase();
                const key = (r) => this.sort === 'picks' ? r.picks : (this.sort === 'all_done' ? r.all_done : (this.pct(r.cells[this.sort]) ?? -1));
                return this.rows.filter((r) => ! q || r.name.toLowerCase().includes(q)).sort((a, b) => key(b) - key(a));
            },
            shade(cell) {
                const p = this.pct(cell);
                if (p === null) return '';
                return `background: rgba(47, 143, 107, ${0.06 + p / 100 * 0.7}); color: ${p >= 60 ? '#fff' : '#18181b'}`;
            },
            fmt(n) { return Number(n).toLocaleString('id-ID'); },
        }">
            <div class="sksp-bar">
                <p class="sksp-note">
                    Angka = mentee yang sudah menyelesaikan langkah itu / mentee yang memilih beasiswa dan punya langkah itu.
                    @if ($stuck_total)
                        Paling banyak berhenti di <b>{{ $titles[$stuck_total] ?? $stuck_total }}</b> ({{ $n($total['stuck'][$stuck_total]) }} pilihan).
                    @endif
                </p>
                <input type="search" x-model="q" placeholder="Cari beasiswa" class="sksp-search">
            </div>

            <div class="sksp-wrap">
                <table class="sksp">
                    <thead>
                        <tr>
                            <th>Beasiswa</th>
                            <th x-on:click="sort = 'picks'" title="Mentee yang mencentang beasiswa ini">Pemilih <span x-show="sort === 'picks'">↓</span></th>
                            <template x-for="step in steps" :key="step.key">
                                <th x-on:click="sort = step.key" x-bind:title="step.title"><span x-text="step.title"></span> <span x-show="sort === step.key">↓</span></th>
                            </template>
                            <th x-on:click="sort = 'all_done'" title="Semua langkah jalan beasiswa ini selesai">Tuntas <span x-show="sort === 'all_done'">↓</span></th>
                            <th>Macet di</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="sksp-total">
                            <td>Semua beasiswa</td>
                            <td x-text="fmt(total.picks)"></td>
                            <template x-for="step in steps" :key="'t' + step.key">
                                <td>
                                    <span class="sksp-cell" x-show="total.cells[step.key].of > 0" x-bind:style="shade(total.cells[step.key])">
                                        <b x-text="pct(total.cells[step.key]) + '%'"></b><span x-text="fmt(total.cells[step.key].done) + '/' + fmt(total.cells[step.key].of)"></span>
                                    </span>
                                    <span class="sksp-none" x-show="total.cells[step.key].of === 0">—</span>
                                </td>
                            </template>
                            <td>—</td>
                            <td></td>
                        </tr>
                        <template x-for="row in list" :key="row.id">
                            <tr>
                                <td><a class="sksp-name" x-bind:href="row.url" x-text="row.name"></a><span class="sksp-lvl" x-text="' · ' + row.level"></span></td>
                                <td><b x-text="fmt(row.picks)"></b></td>
                                <template x-for="step in steps" :key="row.id + step.key">
                                    <td>
                                        <span class="sksp-cell" x-show="row.cells[step.key].of > 0" x-bind:style="shade(row.cells[step.key])" x-bind:title="step.title">
                                            <b x-text="pct(row.cells[step.key]) + '%'"></b><span x-text="fmt(row.cells[step.key].done) + '/' + fmt(row.cells[step.key].of)"></span>
                                        </span>
                                        <span class="sksp-none" x-show="row.cells[step.key].of === 0">—</span>
                                    </td>
                                </template>
                                <td x-text="fmt(row.all_done)"></td>
                                <td><span class="sksp-stuck" x-show="row.stuck" x-text="(titles[row.stuck] || row.stuck) + ' · ' + row.stuck_count"></span></td>
                            </tr>
                        </template>
                        <tr x-show="list.length === 0"><td colspan="14" style="text-align:center;color:#71717a">Belum ada mentee yang memilih beasiswa.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
