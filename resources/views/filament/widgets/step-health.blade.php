{{-- "Langkah terburuk" (App\Filament\Widgets\StepHealth, P2 2026-12-08): Daftar steps to fix first, from steps:snapshot. --}}
<x-filament-widgets::widget>
    <x-filament::section heading="Langkah yang perlu diperbaiki dulu" description="Dari snapshot tadi malam: belum selesai, macet lebih dari 7 hari, dan jawaban Bingung." data-test="step-health">
        @if ($steps === [])
            <div style="font-size:.85rem;color:#71717a">Belum ada data. Snapshot pertama tersimpan malam ini pukul 23.50 WIB.</div>
        @else
            <table style="width:100%;border-collapse:collapse;font-size:.85rem;font-variant-numeric:tabular-nums">
                <thead>
                    <tr style="color:#71717a;text-align:left">
                        <th style="padding:.35rem">Langkah</th>
                        <th style="text-align:right">Selesai</th>
                        <th style="text-align:right">Macet</th>
                        <th style="text-align:right">Bingung</th>
                        <th style="text-align:right">Dibuka 7 hari</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($steps as $step)
                        <tr style="border-top:1px solid #f4f4f5" data-test="step-health-{{ $step['key'] }}">
                            <td style="padding:.4rem .35rem"><strong>{{ $step['title'] }}</strong></td>
                            <td style="text-align:right;color:{{ $step['done_percent'] >= 50 ? '#15803d' : '#b91c1c' }}">{{ $step['done_percent'] }}% <span style="color:#a1a1aa">({{ $step['done'] }}/{{ $step['on_path'] }})</span></td>
                            <td style="text-align:right">{{ $step['stuck'] }}</td>
                            <td style="text-align:right">{{ $step['confused'] }}</td>
                            <td style="text-align:right">{{ $step['opened'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
