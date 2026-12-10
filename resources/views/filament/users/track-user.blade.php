{{-- "Jejak mentee" (App\Filament\Resources\Users\Pages\TrackUser, permintaan Farhan 2026-12-10): one mentee seen whole.
     Scoped styles because the panel has no Tailwind theme. Data: $track from MenteeTrackServiceInterface::profile(). --}}
@php
    $id = $track['identity'];
    $b = $track['behavior'];
    $n = fn (int|float $value): string => number_format($value, 0, ',', '.');
    $hour_max = max(1, ...$b['hours']);
    $page_max = max(1, ...array_column($b['pages'] ?: [['views' => 1]], 'views'));
    $time = fn (?int $s): string => $s === null ? '–' : ($s >= 60 ? intdiv($s, 60).' m '.($s % 60).' d' : $s.' d');
@endphp
<x-filament-panels::page>
    <style>
        .skm { display: grid; gap: 1rem; }
        .skm-card { border: 1px solid #e4e4e7; border-radius: 1rem; background: #fff; padding: 1rem 1.1rem; }
        .skm-card h3 { margin: 0 0 .7rem; font-size: .95rem; font-weight: 700; color: #18181b; }
        .skm-head { display: flex; flex-wrap: wrap; gap: .5rem 1.4rem; align-items: center; font-size: .85rem; color: #52525b; }
        .skm-head b { color: #18181b; }
        .skm-pill { display: inline-flex; align-items: center; gap: .3rem; padding: .15rem .6rem; border-radius: 9999px; font-size: .75rem; font-weight: 700; background: #f4f4f5; color: #3f3f46; }
        .skm-pill.pro { background: #fef3c7; color: #92400e; } .skm-pill.ok { background: #dcfce7; color: #166534; } .skm-pill.no { background: #fee2e2; color: #991b1b; }
        .skm-tiles { display: grid; gap: .6rem; grid-template-columns: repeat(auto-fit, minmax(8rem, 1fr)); }
        .skm-tile { border: 1px solid #e4e4e7; border-radius: .8rem; padding: .55rem .75rem; }
        .skm-tile span { font-size: .72rem; color: #71717a; } .skm-tile b { display: block; font-size: 1.2rem; font-weight: 800; color: #18181b; font-variant-numeric: tabular-nums; }
        .skm-grid { display: grid; gap: .3rem 1rem; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); font-size: .84rem; }
        .skm-grid dt { font-size: .72rem; color: #71717a; } .skm-grid dd { margin: 0 0 .4rem; color: #18181b; font-weight: 600; }
        .skm-cols { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(19rem, 1fr)); }
        .skm-table { width: 100%; border-collapse: collapse; font-size: .82rem; }
        .skm-table th { text-align: left; font-size: .7rem; color: #71717a; font-weight: 600; padding: .35rem .4rem; border-bottom: 1px solid #e4e4e7; }
        .skm-table td { padding: .4rem; border-bottom: 1px solid #f4f4f5; vertical-align: top; }
        .skm-table a { color: #2f6fde; font-weight: 600; }
        .skm-steps { display: flex; gap: .25rem; flex-wrap: wrap; }
        .skm-steps span { font-size: .68rem; padding: .1rem .45rem; border-radius: 9999px; background: #f4f4f5; color: #a1a1aa; }
        .skm-steps span.on { background: #dcfce7; color: #166534; font-weight: 700; }
        .skm-confused { color: #b91c1c; font-size: .75rem; }
        .skm-hours { display: flex; align-items: flex-end; gap: 2px; height: 5rem; }
        .skm-hours div { flex: 1; background: #c7bdf3; border-radius: .2rem .2rem 0 0; min-height: 2px; }
        .skm-axis { display: flex; justify-content: space-between; font-size: .66rem; color: #a1a1aa; margin-top: .2rem; }
        .skm-bar { display: grid; grid-template-columns: minmax(6rem, 12rem) 1fr auto; gap: .5rem; align-items: center; font-size: .78rem; padding: .15rem 0; }
        .skm-bar .t { height: .45rem; border-radius: 9999px; background: #f4f4f5; overflow: hidden; } .skm-bar .t i { display: block; height: 100%; background: #6d4fd8; border-radius: 9999px; }
        .skm-bar .l { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .skm-muted { font-size: .78rem; color: #a1a1aa; }
        .skm-plus { color: #166534; font-weight: 700; } .skm-minus { color: #b91c1c; font-weight: 700; }
        .skm-scroll { max-height: 22rem; overflow: auto; }
    </style>

    <div class="skm" data-test="mentee-track">
        <div class="skm-card">
            <div class="skm-head">
                <b>{{ $id['email'] }}</b>
                @if ($id['phone'])<span>{{ $id['phone'] }}</span>@endif
                <span>Daftar {{ $id['joined'] }}</span>
                <span class="skm-pill {{ $id['verified'] ? 'ok' : 'no' }}">{{ $id['verified'] ? 'Email terverifikasi' : 'Belum verifikasi' }}</span>
                <span class="skm-pill {{ $id['profiled'] ? 'ok' : 'no' }}">{{ $id['profiled'] ? 'Profiling '.$id['profiled'] : 'Belum profiling' }}</span>
                @if ($id['pro_until'])<span class="skm-pill pro">Pro sampai {{ $id['pro_until'] }}</span>@endif
                <span class="skm-pill">{{ $n((int) $id['diamond']) }} Diamond</span>
                @if ($id['source'])<span>Datang dari <b>{{ $id['source'] }}</b>@if ($id['campaign']) · {{ $id['campaign'] }}@endif @if ($id['landing']) · masuk di {{ $id['landing'] }}@endif</span>@endif
            </div>
        </div>

        <div class="skm-card">
            <h3>Perilaku</h3>
            <div class="skm-tiles">
                <div class="skm-tile"><span>Kunjungan</span><b>{{ $n($b['visits']) }}</b></div>
                <div class="skm-tile"><span>Halaman dibuka</span><b>{{ $n($b['pageviews']) }}</b></div>
                <div class="skm-tile"><span>Hari aktif</span><b>{{ $n($b['active_days']) }}</b></div>
                <div class="skm-tile"><span>Total menit</span><b>{{ $n($b['minutes']) }}</b></div>
                <div class="skm-tile"><span>Dari HP</span><b>{{ $b['mobile_pct'] }}%</b></div>
                <div class="skm-tile"><span>Terakhir aktif</span><b style="font-size:.9rem">{{ $b['last_seen'] ?? '–' }}</b></div>
            </div>
            <div class="skm-cols" style="margin-top:1rem">
                <div>
                    <div class="skm-muted">Jam mulai kunjungan (WIB)</div>
                    <div class="skm-hours">
                        @foreach ($b['hours'] as $hour => $count)
                            <div style="height: {{ $count / $hour_max * 100 }}%" title="{{ sprintf('%02d', $hour) }}.00: {{ $count }} kunjungan"></div>
                        @endforeach
                    </div>
                    <div class="skm-axis"><span>00</span><span>06</span><span>12</span><span>18</span><span>23</span></div>
                    <div class="skm-muted" style="margin-top:.8rem">Sumber</div>
                    @forelse ($b['sources'] as $source)
                        <div class="skm-bar"><span class="l">{{ $source['source'] }}</span><span class="t"><i style="width: {{ $source['visits'] / max(1, $b['visits']) * 100 }}%;background:#2f6fde"></i></span><span>{{ $n($source['visits']) }}</span></div>
                    @empty
                        <div class="skm-muted">Belum ada kunjungan tercatat.</div>
                    @endforelse
                </div>
                <div>
                    <div class="skm-muted">Halaman paling sering · rata-rata lama</div>
                    @forelse ($b['pages'] as $page)
                        <div class="skm-bar"><span class="l" title="{{ $page['label'] }}">{{ $page['label'] }}</span><span class="t"><i style="width: {{ $page['views'] / $page_max * 100 }}%"></i></span><span>{{ $n($page['views']) }} · {{ $time($page['avg_seconds']) }}</span></div>
                    @empty
                        <div class="skm-muted">–</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="skm-cols">
            <div class="skm-card">
                <h3>Preferensi & profil</h3>
                @if ($track['preferences'] === [])
                    <div class="skm-muted">Belum mengisi profiling.</div>
                @else
                    <dl class="skm-grid">
                        @foreach ($track['preferences'] as $row)
                            <div><dt>{{ $row['label'] }}</dt><dd>{{ $row['value'] }}</dd></div>
                        @endforeach
                    </dl>
                @endif
            </div>

            <div class="skm-card">
                <h3>Beasiswa dipilih ({{ count($track['scholarships']) }})</h3>
                @forelse ($track['scholarships'] as $row)
                    <div style="padding:.45rem 0;border-bottom:1px solid #f4f4f5">
                        <a href="{{ $scholarship_url($row['id']) }}" style="color:#2f6fde;font-weight:700;font-size:.85rem">{{ $row['name'] }}</a>
                        <span class="skm-muted"> · {{ $row['level'] }} · {{ $row['status'] }}@if ($row['primary']) · utama @endif · dipilih {{ $row['selected_at'] }}</span>
                        <div class="skm-steps" style="margin-top:.3rem">
                            <span @class(['on' => $row['checked']])>Cek syarat</span>
                            <span @class(['on' => $row['documents']])>Berkas</span>
                            <span @class(['on' => $row['exported']])>Paket daftar</span>
                            <span @class(['on' => $row['submitted']])>Kirim</span>
                            <span @class(['on' => $row['result'] !== null])>{{ $row['result'] ?? 'Hasil' }}</span>
                        </div>
                        @if ($row['confused'] !== [])
                            <div class="skm-confused">Bingung di: {{ implode(', ', $row['confused']) }}</div>
                        @endif
                    </div>
                @empty
                    <div class="skm-muted">Belum memilih beasiswa.</div>
                @endforelse
            </div>
        </div>

        <div class="skm-card">
            <h3>Jejak terakhir ({{ count($b['timeline']) }} halaman)</h3>
            <div class="skm-scroll">
                <table class="skm-table">
                    <thead><tr><th>Waktu (WIB)</th><th>Halaman</th><th>Lama</th><th>Sumber</th></tr></thead>
                    <tbody>
                        @forelse ($b['timeline'] as $row)
                            <tr><td>{{ $row['at'] }}</td><td>{{ $row['label'] }}</td><td>{{ $time($row['seconds']) }}</td><td>{{ $row['source'] }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="skm-muted">Belum ada.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="skm-cols">
            <div class="skm-card">
                <h3>Pembelian</h3>
                <table class="skm-table">
                    <tbody>
                        @forelse ($track['money']['orders'] as $order)
                            <tr><td>{{ $order['at'] }}</td><td>{{ $order['product'] }}</td><td>Rp{{ $n($order['amount']) }}</td><td>{{ $order['status'] }}</td></tr>
                        @empty
                            <tr><td class="skm-muted">Belum pernah membeli.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="skm-card">
                <h3>Diamond terakhir</h3>
                <div class="skm-scroll" style="max-height:14rem">
                    <table class="skm-table">
                        <tbody>
                            @forelse ($track['money']['diamonds'] as $line)
                                <tr><td>{{ $line['at'] }}</td><td class="{{ $line['amount'] >= 0 ? 'skm-plus' : 'skm-minus' }}">{{ $line['amount'] >= 0 ? '+' : '' }}{{ $n($line['amount']) }}</td><td>{{ $line['reason'] }}</td><td>{{ $n($line['balance']) }}</td></tr>
                            @empty
                                <tr><td class="skm-muted">Belum ada.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="skm-card">
                <h3>Tanya / lapor</h3>
                <table class="skm-table">
                    <tbody>
                        @forelse ($track['support'] as $ticket)
                            <tr><td>{{ $ticket['at'] }}</td><td>{{ $ticket['subject'] }}</td><td>{{ $ticket['status'] }}</td></tr>
                        @empty
                            <tr><td class="skm-muted">Belum pernah melapor.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
