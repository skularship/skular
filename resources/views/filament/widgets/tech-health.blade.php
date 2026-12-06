{{-- "Teknis" (App\Filament\Widgets\TechHealth): technical problems and the dashboard.skularship.com sync per data type. --}}
@php
    $when = fn ($moment): string => $moment ? \Carbon\CarbonImmutable::parse($moment, 'UTC')->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j M H.i') : '–';
@endphp
<x-filament-widgets::widget>
    <x-filament::section heading="Teknis" data-test="tech-health">
        <div style="display:grid;gap:1rem">
            <div>
                <div style="font-size:.8rem;font-weight:700;color:#52525b;margin-bottom:.4rem">Masalah teknis · {{ count($issues) }}</div>
                @forelse ($issues as $item)
                    <div style="display:flex;justify-content:space-between;gap:1rem;padding:.45rem 0;border-bottom:1px solid #f4f4f5;font-size:.85rem">
                        <span><strong>{{ $item['title'] ?? '' }}</strong> <span style="color:#71717a">· {{ $item['detail'] ?? '' }}</span></span>
                        <strong>{{ number_format((int) ($item['count'] ?? 0), 0, ',', '.') }}×</strong>
                    </div>
                @empty
                    <div style="font-size:.85rem;color:#15803d">0 masalah</div>
                @endforelse
            </div>

            <div>
                <div style="font-size:.8rem;font-weight:700;color:#52525b;margin-bottom:.4rem">Sinkron ke dashboard.skularship.com · {{ $sync_on ? 'aktif' : 'mati (SKULAR_DASHBOARD_URL kosong)' }}</div>
                <table style="width:100%;border-collapse:collapse;font-size:.82rem;font-variant-numeric:tabular-nums">
                    <thead><tr style="color:#71717a;text-align:left"><th style="padding:.3rem">Data</th><th>Terakhir sukses</th><th>Data sampai</th><th style="text-align:right">Terkirim</th><th style="padding-left:1rem">Error terakhir</th></tr></thead>
                    <tbody>
                        @forelse ($cursors as $cursor)
                            <tr style="border-top:1px solid #f4f4f5">
                                <td style="padding:.3rem">{{ $cursor->type }}</td>
                                <td>{{ $when($cursor->last_success_at) }}</td>
                                <td>{{ $when($cursor->synced_until) }}</td>
                                <td style="text-align:right">{{ number_format((int) $cursor->sent_total, 0, ',', '.') }}</td>
                                <td style="padding-left:1rem;color:{{ $cursor->last_error ? '#b91c1c' : '#15803d' }}">{{ $cursor->last_error ?: 'OK' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="padding:.3rem;color:#a1a1aa">Belum pernah sinkron</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
