{{-- Super Admin "Perilaku Pengguna" page (App\Filament\Pages\BehaviorAnalytics, revisi 2026-12-05): funnel, sources,
     pages, flows, purchase page, unpaid checkouts, paid orders and retention. Inline styles because the panel has no
     custom Tailwind theme. --}}
@php
    $time = fn (?int $s): string => $s === null ? '—' : ($s >= 60 ? intdiv($s, 60).' mnt '.($s % 60).' dtk' : $s.' dtk');
    $rp = fn (int $n): string => 'Rp'.number_format($n, 0, ',', '.');
    $num = fn (int $n): string => number_format($n, 0, ',', '.');
    $cell = 'padding: 0.5rem 0.5rem; border-top: 1px solid rgba(127,127,127,0.18);';
    $head = 'padding: 0.5rem 0.5rem; text-align: left; font-weight: 600; opacity: 0.65; font-size: 0.75rem;';
    $right = 'text-align: right; font-variant-numeric: tabular-nums;';
    $table = 'width: 100%; border-collapse: collapse; font-size: 0.875rem;';
    $grid2 = 'display: grid; gap: 1.5rem; grid-template-columns: repeat(auto-fit, minmax(22rem, 1fr));';
@endphp

<x-filament-panels::page>
    <div style="display: flex; justify-content: flex-end;">
        <x-filament::input.wrapper style="width: 12rem;">
            <x-filament::input.select wire:model.live="days" aria-label="Rentang waktu" data-test="behavior-days">
                <option value="7">7 hari terakhir</option>
                <option value="30">30 hari terakhir</option>
                <option value="90">90 hari terakhir</option>
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </div>

    {{-- Headline numbers --}}
    <div style="display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr));" data-test="behavior-overview">
        @foreach ([
            ['Kunjungan', $num($overview['visits'])],
            ['Tampilan halaman', $num($overview['page_views'])],
            ['Rata-rata waktu/halaman', $time($overview['average_seconds'])],
            ['Akun baru', $num($overview['signups'])],
            ['Mentee bayar', $num($overview['paid_users'])],
            ['Pendapatan', $rp($overview['revenue'])],
            ['Dari HP', $overview['mobile_share'] === null ? '—' : $overview['mobile_share'].'%'],
        ] as [$label, $value])
            <x-filament::section compact>
                <div style="font-size: 0.75rem; opacity: 0.65;">{{ $label }}</div>
                <div style="font-size: 1.5rem; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $value }}</div>
            </x-filament::section>
        @endforeach
    </div>

    {{-- Funnel --}}
    <x-filament::section heading="Funnel: dari kunjungan sampai kembali lagi" description="Mulai langkah 'Daftar akun', angka dihitung dari mentee yang daftar di rentang ini.">
        <table style="{{ $table }}" data-test="behavior-funnel">
            <thead><tr>
                <th style="{{ $head }}">Langkah</th>
                <th style="{{ $head }} {{ $right }}">Jumlah</th>
                <th style="{{ $head }} {{ $right }}">Dari langkah sebelumnya</th>
                <th style="{{ $head }} {{ $right }}">Dari yang daftar</th>
                <th style="{{ $head }} width: 30%;"></th>
            </tr></thead>
            <tbody>
                @php $max = max(1, ...array_column($funnel, 'count')); @endphp
                @foreach ($funnel as $step)
                    <tr>
                        <td style="{{ $cell }} font-weight: 600;">{{ $loop->iteration }}. {{ $step['label'] }}</td>
                        <td style="{{ $cell }} {{ $right }}">{{ $num($step['count']) }}</td>
                        <td style="{{ $cell }} {{ $right }}">{{ $step['of_previous'] === null ? '—' : $step['of_previous'].'%' }}</td>
                        <td style="{{ $cell }} {{ $right }}">{{ $step['of_first'] === null ? '—' : $step['of_first'].'%' }}</td>
                        <td style="{{ $cell }}">
                            <div style="height: 0.6rem; border-radius: 9999px; background: rgba(127,127,127,0.15);">
                                <div style="height: 100%; width: {{ (int) round($step['count'] / $max * 100) }}%; border-radius: 9999px; background: rgb(13,148,136);"></div>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-filament::section>

    <div style="{{ $grid2 }}">
        {{-- Sources --}}
        <x-filament::section heading="Datang dari mana" description="Sumber kunjungan (utm_source atau situs asal). Daftar dan bayar memakai sumber pertama akun.">
            <table style="{{ $table }}" data-test="behavior-sources">
                <thead><tr>
                    <th style="{{ $head }}">Sumber</th>
                    <th style="{{ $head }} {{ $right }}">Kunjungan</th>
                    <th style="{{ $head }} {{ $right }}">Daftar</th>
                    <th style="{{ $head }} {{ $right }}">Bayar</th>
                    <th style="{{ $head }} {{ $right }}">Konversi daftar</th>
                </tr></thead>
                <tbody>
                    @forelse ($sources as $row)
                        <tr>
                            <td style="{{ $cell }} font-weight: 600;">{{ $row['source'] }}</td>
                            <td style="{{ $cell }} {{ $right }}">{{ $num($row['visits']) }}</td>
                            <td style="{{ $cell }} {{ $right }}">{{ $num($row['signups']) }}</td>
                            <td style="{{ $cell }} {{ $right }}">{{ $num($row['paid']) }}</td>
                            <td style="{{ $cell }} {{ $right }}">{{ $row['conversion'] === null ? '—' : $row['conversion'].'%' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="{{ $cell }} opacity: 0.6;">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>

        {{-- Purchase page --}}
        <x-filament::section heading="Laman pembelian (Toko + Pembayaran)">
            <div style="display: grid; gap: 1rem; grid-template-columns: repeat(2, 1fr);" data-test="behavior-purchase">
                @foreach ([
                    ['Kunjungan ke Toko', $num($purchase['visits'])],
                    ['Mentee login yang buka', $num($purchase['signed_in'])],
                    ['Rata-rata lama di Toko', $time($purchase['average_seconds'])],
                    ['Median lama di Toko', $time($purchase['median_seconds'])],
                    ['Klik bayar, belum bayar', $num(count($unpaid))],
                    ['Sudah bayar', $num(count($paid))],
                ] as [$label, $value])
                    <div>
                        <div style="font-size: 0.75rem; opacity: 0.65;">{{ $label }}</div>
                        <div style="font-size: 1.25rem; font-weight: 700; font-variant-numeric: tabular-nums;">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    </div>

    {{-- Pages --}}
    <x-filament::section heading="Halaman paling sering dibuka" description="Halaman sejenis digabung ({id} = nomor/ID). Waktu = waktu tab benar-benar terlihat.">
        <table style="{{ $table }}" data-test="behavior-pages">
            <thead><tr>
                <th style="{{ $head }}">Halaman</th>
                <th style="{{ $head }} {{ $right }}">Dibuka</th>
                <th style="{{ $head }} {{ $right }}">Kunjungan unik</th>
                <th style="{{ $head }} {{ $right }}">Rata-rata lama</th>
            </tr></thead>
            <tbody>
                @forelse ($pages as $row)
                    <tr>
                        <td style="{{ $cell }} font-family: ui-monospace, monospace;">{{ $row['page'] }}</td>
                        <td style="{{ $cell }} {{ $right }}">{{ $num($row['views']) }}</td>
                        <td style="{{ $cell }} {{ $right }}">{{ $num($row['visits']) }}</td>
                        <td style="{{ $cell }} {{ $right }}">{{ $time($row['average_seconds']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="{{ $cell }} opacity: 0.6;">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-filament::section>

    {{-- Flows --}}
    <x-filament::section heading="Alur klik paling sering" description="Perpindahan halaman dalam satu kunjungan.">
        <table style="{{ $table }}" data-test="behavior-flows">
            <thead><tr>
                <th style="{{ $head }}">Dari</th>
                <th style="{{ $head }}"></th>
                <th style="{{ $head }}">Ke</th>
                <th style="{{ $head }} {{ $right }}">Kali</th>
            </tr></thead>
            <tbody>
                @forelse ($flows['flows'] as $row)
                    <tr>
                        <td style="{{ $cell }} font-family: ui-monospace, monospace;">{{ $row['from'] }}</td>
                        <td style="{{ $cell }} opacity: 0.5;">→</td>
                        <td style="{{ $cell }} font-family: ui-monospace, monospace;">{{ $row['to'] }}</td>
                        <td style="{{ $cell }} {{ $right }}">{{ $num($row['count']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="{{ $cell }} opacity: 0.6;">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-filament::section>

    <div style="{{ $grid2 }}">
        @foreach ([['Halaman pertama (pintu masuk)', $flows['landings'], 'behavior-landings'], ['Halaman terakhir sebelum pergi', $flows['exits'], 'behavior-exits']] as [$heading, $rows, $test])
            <x-filament::section :heading="$heading">
                <table style="{{ $table }}" data-test="{{ $test }}">
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td style="{{ $cell }} font-family: ui-monospace, monospace;">{{ $row['page'] }}</td>
                                <td style="{{ $cell }} {{ $right }}">{{ $num($row['count']) }}</td>
                            </tr>
                        @empty
                            <tr><td style="{{ $cell }} opacity: 0.6;">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-filament::section>
        @endforeach
    </div>

    {{-- Unpaid checkouts --}}
    <x-filament::section heading="Sudah klik bayar, belum bayar" description="Pesanan terakhir tiap mentee yang belum lunas dan belum ada pembayaran sesudahnya. Hubungi dengan sopan, tanpa memaksa.">
        <div style="overflow-x: auto;">
            <table style="{{ $table }}" data-test="behavior-unpaid">
                <thead><tr>
                    <th style="{{ $head }}">Mentee</th>
                    <th style="{{ $head }}">Kontak</th>
                    <th style="{{ $head }}">Produk</th>
                    <th style="{{ $head }} {{ $right }}">Nominal</th>
                    <th style="{{ $head }}">Status</th>
                    <th style="{{ $head }}">Waktu</th>
                    <th style="{{ $head }}">Sumber</th>
                </tr></thead>
                <tbody>
                    @forelse ($unpaid as $row)
                        <tr>
                            <td style="{{ $cell }} font-weight: 600;"><a href="{{ \App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $row['order_id']]) }}" style="text-decoration: underline;">{{ $row['name'] }}</a></td>
                            <td style="{{ $cell }}">{{ $row['email'] }}@if ($row['phone'])<br><span style="opacity: 0.7;">{{ $row['phone'] }}</span>@endif</td>
                            <td style="{{ $cell }}">{{ $row['product'] }}</td>
                            <td style="{{ $cell }} {{ $right }}">{{ $rp($row['amount']) }}</td>
                            <td style="{{ $cell }}">{{ $row['status'] }}</td>
                            <td style="{{ $cell }}">{{ $row['created_at'] }}</td>
                            <td style="{{ $cell }}">{{ $row['source'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="{{ $cell }} opacity: 0.6;">Tidak ada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    {{-- Paid --}}
    <x-filament::section heading="Yang akhirnya bayar">
        <div style="overflow-x: auto;">
            <table style="{{ $table }}" data-test="behavior-paid">
                <thead><tr>
                    <th style="{{ $head }}">Mentee</th>
                    <th style="{{ $head }}">Produk</th>
                    <th style="{{ $head }} {{ $right }}">Nominal</th>
                    <th style="{{ $head }}">Dibayar</th>
                    <th style="{{ $head }} {{ $right }}">Hari sejak daftar</th>
                    <th style="{{ $head }}">Sumber</th>
                </tr></thead>
                <tbody>
                    @forelse ($paid as $row)
                        <tr>
                            <td style="{{ $cell }} font-weight: 600;"><a href="{{ \App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $row['order_id']]) }}" style="text-decoration: underline;">{{ $row['name'] }}</a><br><span style="opacity: 0.7;">{{ $row['email'] }}</span></td>
                            <td style="{{ $cell }}">{{ $row['product'] }}</td>
                            <td style="{{ $cell }} {{ $right }}">{{ $rp($row['amount']) }}</td>
                            <td style="{{ $cell }}">{{ $row['paid_at'] }}</td>
                            <td style="{{ $cell }} {{ $right }}">{{ $row['days_to_pay'] ?? '—' }}</td>
                            <td style="{{ $cell }}">{{ $row['source'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="{{ $cell }} opacity: 0.6;">Belum ada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    {{-- Retention --}}
    <x-filament::section heading="Retensi mingguan" description="Mentee per minggu daftar, dan berapa persen yang aktif lagi di minggu ke-1, 2, 3, ... sesudahnya.">
        <div style="overflow-x: auto;">
            <table style="{{ $table }}" data-test="behavior-retention">
                <thead><tr>
                    <th style="{{ $head }}">Minggu daftar</th>
                    <th style="{{ $head }} {{ $right }}">Mentee</th>
                    @for ($week = 1; $week < 8; $week++)
                        <th style="{{ $head }} {{ $right }}">M{{ $week }}</th>
                    @endfor
                </tr></thead>
                <tbody>
                    @forelse ($retention as $row)
                        <tr>
                            <td style="{{ $cell }} font-weight: 600;">{{ $row['cohort'] }}</td>
                            <td style="{{ $cell }} {{ $right }}">{{ $num($row['size']) }}</td>
                            @foreach ($row['weeks'] as $share)
                                <td style="{{ $cell }} {{ $right }} {{ $share === null ? 'opacity: 0.3;' : 'background: rgba(13,148,136,'.round(0.08 + $share / 100 * 0.6, 2).');' }}">{{ $share === null ? '·' : $share.'%' }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="9" style="{{ $cell }} opacity: 0.6;">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
