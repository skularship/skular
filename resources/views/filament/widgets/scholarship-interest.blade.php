{{-- "Peminat beasiswa" (App\Filament\Widgets\ScholarshipInterest): per scholarship, detail views, unique visits, mentees who ticked it and new ticks in the window. Click a header to sort. Folded until opened. --}}
@php
    $total_visitors = array_sum(array_column($rows, 'visitors'));
    $total_checked = array_sum(array_column($rows, 'checked'));
@endphp
<x-filament-widgets::widget>
    <style>
        .sksi-bar { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; justify-content: space-between; margin-bottom: .7rem; }
        .sksi-seg { display: inline-flex; padding: 2px; border-radius: 9999px; background: #f4f4f5; }
        .sksi-seg button { font-size: .78rem; padding: .28rem .8rem; border: 0; border-radius: 9999px; background: none; color: #52525b; cursor: pointer; }
        .sksi-seg button[aria-pressed="true"] { background: #fff; color: #18181b; font-weight: 700; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
        .sksi-wrap { overflow-x: auto; }
        .sksi { width: 100%; border-collapse: collapse; font-size: .84rem; }
        .sksi th { text-align: right; font-size: .72rem; color: #71717a; font-weight: 600; padding: .45rem .6rem; border-bottom: 1px solid #e4e4e7; cursor: pointer; white-space: nowrap; }
        .sksi th:first-child, .sksi td:first-child { text-align: left; }
        .sksi td { text-align: right; padding: .5rem .6rem; border-bottom: 1px solid #f4f4f5; font-variant-numeric: tabular-nums; }
        .sksi-name { font-weight: 600; color: #18181b; }
        .sksi-lvl { font-size: .7rem; color: #71717a; }
        .sksi-meter { display: block; height: 4px; margin-top: 4px; border-radius: 9999px; background: #2f8f6b; }
        .sksi-more { display: flex; gap: .5rem; flex-wrap: wrap; margin-top: .6rem; }
        .sksi-more button { font-size: .78rem; font-weight: 600; padding: .35rem .8rem; border: 1px solid #e4e4e7; border-radius: 9999px; background: #fff; color: #2f6fde; cursor: pointer; }
        .sksi-search { font-size: .8rem; padding: .3rem .7rem; border: 1px solid #e4e4e7; border-radius: 9999px; min-width: 12rem; }
    </style>

    <x-filament::section :heading="'Peminat beasiswa · '.number_format($total_visitors, 0, ',', '.').' kunjungan detail · '.number_format($total_checked, 0, ',', '.').' dicentang'" collapsible collapsed data-test="scholarship-interest">
        <div x-data="{
            rows: @js($rows),
            sort: 'checked',
            q: '',
            shown: 10,
            get list() {
                const q = this.q.toLowerCase();
                return this.rows.filter((r) => ! q || r.name.toLowerCase().includes(q))
                    .sort((a, b) => (b[this.sort] ?? -1) - (a[this.sort] ?? -1));
            },
            get visible() { return this.list.slice(0, this.shown); },
            get top() { return Math.max(1, ...this.rows.map((r) => r.checked)); },
            fmt(n) { return n === null ? '—' : Number(n).toLocaleString('id-ID'); },
        }">
            <div class="sksi-bar">
                <div class="sksi-seg" role="group">
                    @foreach ([7 => '7 hari', 30 => '30 hari', 90 => '90 hari', 0 => 'Semua'] as $value => $label)
                        <button type="button" wire:click="setDays({{ $value }})" aria-pressed="{{ $days === $value ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>
                <input type="search" x-model="q" x-on:input="shown = 10" placeholder="Cari beasiswa" class="sksi-search">
            </div>

            <div class="sksi-wrap">
                <table class="sksi">
                    <thead>
                        <tr>
                            <th>Beasiswa</th>
                            <th x-on:click="sort = 'views'" title="Berapa kali halaman detail dibuka">Dilihat <span x-show="sort === 'views'">↓</span></th>
                            <th x-on:click="sort = 'visitors'" title="Kunjungan unik yang membuka detail">Kunjungan <span x-show="sort === 'visitors'">↓</span></th>
                            <th x-on:click="sort = 'checked'" title="Mentee yang mencentang (total sekarang)">Dicentang <span x-show="sort === 'checked'">↓</span></th>
                            <th x-on:click="sort = 'checked_new'" title="Centang baru dalam rentang ini">Centang baru <span x-show="sort === 'checked_new'">↓</span></th>
                            <th x-on:click="sort = 'conversion_pct'" title="Centang baru ÷ kunjungan">Konversi <span x-show="sort === 'conversion_pct'">↓</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="row in visible" :key="row.id">
                            <tr>
                                <td>
                                    <a class="sksi-name" x-bind:href="row.url" x-text="row.name"></a>
                                    <span class="sksi-lvl" x-text="' · ' + row.level"></span>
                                    <span class="sksi-meter" x-bind:style="'width:' + (row.checked / top * 100) + '%'"></span>
                                </td>
                                <td x-text="fmt(row.views)"></td>
                                <td x-text="fmt(row.visitors)"></td>
                                <td><b x-text="fmt(row.checked)"></b></td>
                                <td x-text="fmt(row.checked_new)"></td>
                                <td x-text="row.conversion_pct === null ? '—' : row.conversion_pct + '%'"></td>
                            </tr>
                        </template>
                        <tr x-show="list.length === 0"><td colspan="6" style="text-align:center;color:#71717a">Belum ada data.</td></tr>
                    </tbody>
                </table>
            </div>
            {{-- Revisi 2026-12-10 (Farhan): top 10 first, the rest opens 50 at a time. --}}
            <div class="sksi-more" x-show="list.length > 10">
                <button type="button" x-show="shown < list.length" x-on:click="shown += 50" data-test="interest-more" x-text="'Tampilkan ' + Math.min(50, list.length - shown) + ' berikutnya (sisa ' + (list.length - shown) + ')'"></button>
                <button type="button" x-show="shown > 10" x-on:click="shown = 10">Ringkas lagi ke 10 teratas</button>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
