{{-- "Profil mentee" (App\Filament\Widgets\MenteeProfileInsight): the typical mentee (most common answer per profiling
     question), the top personas (jenjang → target · tujuan · bidang) with their buyer share, and the spread of every
     question as bars. Counts only, no names. Folded until opened. --}}
@php
    $n = fn (int $value): string => number_format($value, 0, ',', '.');
    $heading = 'Profil mentee · '.$n($data['profiled']).' dari '.$n($data['mentees']).' sudah isi profil ('.$data['profiled_pct'].'%)';
    $colors = ['#2f6fde', '#2f8f6b', '#e2725b', '#c28a00', '#6d4fd8', '#0e7490', '#be185d', '#4d7c0f', '#9a3412'];
@endphp
<x-filament-widgets::widget>
    <style>
        .skpi { display: grid; gap: .9rem; }
        .skpi-typical { border: 1px solid #fde68a; background: #fffbeb; border-radius: .9rem; padding: .8rem 1rem; }
        .skpi-typical h4 { margin: 0 0 .5rem; font-size: .8rem; color: #92400e; font-weight: 700; }
        .skpi-chips { display: flex; flex-wrap: wrap; gap: .4rem; }
        .skpi-chip { display: inline-flex; gap: .35rem; align-items: baseline; padding: .3rem .65rem; border-radius: 9999px; background: #fff; border: 1px solid #fde68a; font-size: .8rem; }
        .skpi-chip span { color: #78716c; font-size: .7rem; }
        .skpi-chip b { color: #18181b; }
        .skpi-chip i { font-style: normal; color: #a16207; font-size: .7rem; font-variant-numeric: tabular-nums; }
        .skpi-box { border: 1px solid #e4e4e7; border-radius: .9rem; padding: .8rem .9rem; background: #fff; }
        .skpi-box h4 { margin: 0 0 .5rem; font-size: .85rem; font-weight: 700; color: #18181b; }
        .skpi-table { width: 100%; border-collapse: collapse; font-size: .8rem; font-variant-numeric: tabular-nums; }
        .skpi-table th { font-size: .7rem; color: #71717a; font-weight: 600; text-align: right; padding: .3rem .4rem; border-bottom: 1px solid #e4e4e7; }
        .skpi-table td { text-align: right; padding: .4rem; border-bottom: 1px solid #f4f4f5; }
        .skpi-table th:first-child, .skpi-table td:first-child { text-align: left; }
        .skpi-grid { display: grid; gap: .8rem; grid-template-columns: repeat(auto-fit, minmax(15rem, 1fr)); }
        .skpi-row { display: grid; grid-template-columns: minmax(5rem, 8.5rem) 1fr auto; gap: .5rem; align-items: center; font-size: .76rem; padding: .12rem 0; }
        .skpi-row .l { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #27272a; }
        .skpi-row .l.muted { color: #a1a1aa; }
        .skpi-row .t { height: .5rem; border-radius: 9999px; background: #f4f4f5; overflow: hidden; }
        .skpi-row .t i { display: block; height: 100%; border-radius: 9999px; }
        .skpi-row .n { color: #3f3f46; font-variant-numeric: tabular-nums; }
    </style>

    <x-filament::section :heading="$heading" collapsible collapsed data-test="mentee-profile-insight">
        <div class="skpi">
            @if ($data['typical'] !== [])
                <div class="skpi-typical" data-test="typical-mentee">
                    <h4>Mentee paling umum (jawaban terbanyak per pertanyaan, dari yang mengisi)</h4>
                    <div class="skpi-chips">
                        @foreach ($data['typical'] as $item)
                            <span class="skpi-chip"><span>{{ $item['label'] }}</span><b>{{ $item['value'] }}</b><i>{{ $item['pct'] }}%</i></span>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="skpi-box">
                <h4>Persona terbanyak</h4>
                <table class="skpi-table">
                    <thead><tr><th>Jenjang → target · tujuan · bidang</th><th>Mentee</th><th>% profil</th><th title="Pernah membayar (Pro atau Diamond)">Pembeli</th></tr></thead>
                    <tbody>
                        @forelse ($data['personas'] as $persona)
                            <tr><td>{{ $persona['label'] }}</td><td>{{ $n($persona['count']) }}</td><td>{{ $persona['pct'] }}%</td><td>{{ $persona['buyers_pct'] }}%</td></tr>
                        @empty
                            <tr><td colspan="4" style="text-align:center;color:#71717a">Belum ada profil selesai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="skpi-grid">
                @foreach ($data['groups'] as $index => $group)
                    @php $max = max([1, ...array_column($group['rows'], 'count')]); @endphp
                    <div class="skpi-box" data-test="profile-group-{{ $group['key'] }}">
                        <h4>{{ $group['title'] }}</h4>
                        @foreach (array_slice($group['rows'], 0, 8) as $row)
                            <div class="skpi-row">
                                <span @class(['l', 'muted' => $row['label'] === 'Belum diisi']) title="{{ $row['label'] }}">{{ $row['label'] }}</span>
                                <span class="t"><i style="width: {{ $row['count'] / $max * 100 }}%; background: {{ $row['label'] === 'Belum diisi' ? '#d4d4d8' : $colors[$index % count($colors)] }}"></i></span>
                                <span class="n">{{ $n($row['count']) }} · {{ $row['pct'] }}%</span>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
