{{-- Admin "Ringkasan minggu ini" (App\Filament\Widgets\WeeklyInsight): one sentence, four KPI tiles (7 days vs the 7 before; click for the 8-week trend), and the current mentee path with the biggest drop highlighted. Scoped styles because the panel has no custom Tailwind theme. --}}
@php
    $fmt = fn (array $kpi, int $value): string => $kpi['key'] === 'revenue' ? \App\Support\Rupiah::format($value) : number_format($value, 0, ',', '.');
    $max = max(1, ...array_column($focused['trend'], 'value'));
    $first = $path['steps'][0]['count'] ?? 0;
@endphp
<x-filament-widgets::widget>
    <style>
        .ski { display: grid; gap: 1rem; }
        .ski-hero { border-radius: 1rem; padding: 1.25rem 1.5rem; background: #fdfaef; border: 1px solid #fae79b; }
        .ski-eyebrow { font-size: .8rem; color: #a85c2b; font-weight: 600; }
        .ski-title { margin-top: .35rem; font-size: 1.35rem; line-height: 1.4; font-weight: 700; color: #18181b; }
        .ski-kpis { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); }
        .ski-kpi { text-align: left; border-radius: .9rem; padding: .9rem 1rem; background: #fff; border: 1px solid #e4e4e7; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
        .ski-kpi:hover { border-color: #f6d969; }
        .ski-kpi[aria-pressed="true"] { border-color: #f2994a; box-shadow: 0 0 0 2px #fcf3cf; }
        .ski-kpi-label { font-size: .8rem; font-weight: 600; color: #52525b; }
        .ski-kpi-val { margin-top: .2rem; font-size: 1.75rem; font-weight: 800; font-variant-numeric: tabular-nums; color: #18181b; }
        .ski-kpi-sub { margin-top: .15rem; font-size: .75rem; color: #71717a; }
        .ski-up { color: #15803d; font-weight: 700; }
        .ski-down { color: #b91c1c; font-weight: 700; }
        .ski-bars { display: flex; align-items: flex-end; gap: .5rem; height: 10rem; padding-top: 1.25rem; }
        .ski-bar-col { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; gap: .25rem; min-width: 0; }
        .ski-bar { width: 100%; max-width: 3rem; border-radius: .4rem .4rem .15rem .15rem; background: #fae79b; }
        .ski-bar-col.is-now .ski-bar { background: #f2994a; }
        .ski-bar-val { font-size: .7rem; font-weight: 700; color: #3f3f46; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .ski-bar-lbl { font-size: .7rem; color: #71717a; white-space: nowrap; }
        .ski-steps { display: grid; gap: .5rem; }
        .ski-step { display: grid; grid-template-columns: minmax(10rem, 16rem) 1fr 16rem; gap: .75rem; align-items: center; padding: .55rem .75rem; border-radius: .7rem; }
        .ski-step.is-stuck { background: #fef2f2; border: 1px solid #fecaca; }
        .ski-step-name { font-weight: 600; font-size: .875rem; color: #18181b; }
        .ski-step-hint { font-size: .72rem; color: #71717a; }
        .ski-track { height: .65rem; border-radius: 9999px; background: #f4f4f5; overflow: hidden; }
        .ski-fill { height: 100%; border-radius: 9999px; background: #277c93; }
        .ski-step.is-stuck .ski-fill { background: #dc2626; }
        .ski-num { text-align: right; font-variant-numeric: tabular-nums; font-size: .875rem; white-space: nowrap; }
        .ski-num small { display: block; font-size: .72rem; color: #71717a; }
        .ski-step.is-stuck .ski-num small { color: #b91c1c; font-weight: 700; }
        .ski-note { font-size: .75rem; color: #71717a; }
        @media (max-width: 640px) { .ski-step { grid-template-columns: 1fr auto; } .ski-track { grid-column: 1 / -1; } }
    </style>

    <div class="ski" data-test="weekly-insight">
        <section class="ski-hero">
            <div class="ski-eyebrow">{{ $greeting }} · 7 hari terakhir</div>
            <div class="ski-title" data-test="weekly-insight-headline">{{ $headline }}</div>
        </section>

        <section class="ski-kpis" aria-label="Angka utama">
            @foreach ($kpis as $kpi)
                <button type="button" class="ski-kpi" wire:click="focusOn('{{ $kpi['key'] }}')" aria-pressed="{{ $kpi['key'] === $focused['key'] ? 'true' : 'false' }}" data-test="kpi-{{ $kpi['key'] }}">
                    <div class="ski-kpi-label">{{ $kpi['label'] }}</div>
                    <div class="ski-kpi-val">{{ $fmt($kpi, $kpi['value']) }}</div>
                    <div class="ski-kpi-sub">
                        @if ($kpi['change'] === null)
                            Minggu lalu {{ $fmt($kpi, $kpi['previous']) }}
                        @else
                            <span class="{{ $kpi['change'] >= 0 ? 'ski-up' : 'ski-down' }}">{{ $kpi['change'] >= 0 ? '▲' : '▼' }} {{ abs($kpi['change']) }}%</span>
                            dari minggu lalu ({{ $fmt($kpi, $kpi['previous']) }})
                        @endif
                    </div>
                </button>
            @endforeach
        </section>

        <x-filament::section :heading="$focused['label'] . ' · 8 minggu terakhir'" :description="$focused['hint'] . '. Klik kartu angka di atas untuk ganti grafik.'" compact>
            <div class="ski-bars" role="img" aria-label="Grafik {{ $focused['label'] }} 8 minggu">
                @foreach ($focused['trend'] as $point)
                    <div class="ski-bar-col {{ $loop->last ? 'is-now' : '' }}" title="{{ $point['label'] }}: {{ $fmt($focused, $point['value']) }}">
                        <span class="ski-bar-val">{{ $fmt($focused, $point['value']) }}</span>
                        <span class="ski-bar" style="height: {{ max(3, (int) round($point['value'] / $max * 100)) }}%"></span>
                        <span class="ski-bar-lbl">{{ $point['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        <x-filament::section heading="Perjalanan mentee sekarang" description="Dari mentee yang daftar di rentang ini, berapa yang sampai di tiap langkah alur Beasiswa → Daftar. Baris merah = tempat paling banyak berhenti.">
            <x-slot name="afterHeader">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="days" aria-label="Rentang pendaftaran">
                        <option value="7">Daftar 7 hari terakhir</option>
                        <option value="30">Daftar 30 hari terakhir</option>
                        <option value="90">Daftar 90 hari terakhir</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </x-slot>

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
                            <strong>{{ number_format($step['count'], 0, ',', '.') }}</strong> mentee
                            @if ($step['of_previous'] !== null)
                                <small>{{ $stuck ? 'Titik macet: ' : '' }}{{ $step['of_previous'] }}% lanjut dari langkah sebelumnya</small>
                            @elseif ($step['of_first'] !== null)
                                <small>{{ $step['of_first'] }}% dari yang daftar</small>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($behavior_url)
                <p class="ski-note" style="margin-top: .75rem;">Sumber trafik, halaman teratas, dan retensi ada di <a href="{{ $behavior_url }}" style="color: #277c93; font-weight: 600;">Perilaku Pengguna</a>.</p>
            @endif
        </x-filament::section>
    </div>
</x-filament-widgets::widget>
