{{-- "Penyelesaian langkah per beasiswa" (App\Filament\Widgets\ScholarshipStepCompletion, 2026-12-09): per scholarship,
     chosen / finished all steps, and a row that expands into done/on-path per Daftar step. From steps:snapshot. --}}
<x-filament-widgets::widget>
    <x-filament::section heading="Penyelesaian langkah per beasiswa" :description="$date ? 'Snapshot '.\Illuminate\Support\Carbon::parse($date)->translatedFormat('j M Y').'. Klik baris untuk lihat tiap langkah.' : null" data-test="scholarship-step-completion">
        @if ($can_recount)
            <x-slot name="afterHeader">
                <x-filament::button size="sm" color="gray" icon="heroicon-m-arrow-path" wire:click="recount" wire:loading.attr="disabled" wire:target="recount" data-test="step-completion-recount">
                    <span wire:loading.remove wire:target="recount">Hitung sekarang</span>
                    <span wire:loading wire:target="recount">Menghitung...</span>
                </x-filament::button>
            </x-slot>
        @endif

        @if ($rows === [])
            <div style="font-size:.85rem;color:#71717a">Belum ada data. Tekan <strong>Hitung sekarang</strong> atau tunggu snapshot pukul 23.50 WIB.</div>
        @else
            <div style="overflow-x:auto">
                <table style="width:100%;border-collapse:collapse;font-size:.85rem;font-variant-numeric:tabular-nums;min-width:520px">
                    <thead>
                        <tr style="color:#71717a;text-align:left">
                            <th style="padding:.35rem">Beasiswa</th>
                            <th style="text-align:right;padding:.35rem">Memilih</th>
                            <th style="text-align:right;padding:.35rem">Selesai semua</th>
                            <th style="padding:.35rem;width:35%">Rata-rata langkah selesai</th>
                        </tr>
                    </thead>
                    @foreach ($rows as $row)
                        @php
                            $avg = count($row['steps']) > 0 ? (int) round(collect($row['steps'])->avg('done_percent')) : 0;
                        @endphp
                        <tbody x-data="{ open: false }" style="border-top:1px solid #f4f4f5" data-test="step-completion-{{ $row['id'] }}">
                            <tr x-on:click="open = ! open" style="cursor:pointer">
                                <td style="padding:.45rem .35rem">
                                    <span x-text="open ? '▾' : '▸'" style="color:#a1a1aa;display:inline-block;width:1rem">▸</span>
                                    <strong>{{ $row['name'] }}</strong>
                                    @if ($row['level'] !== '')<span style="color:#a1a1aa"> · {{ $row['level'] }}</span>@endif
                                </td>
                                <td style="text-align:right;padding:.35rem">{{ $row['chosen'] }}</td>
                                <td style="text-align:right;padding:.35rem;color:{{ $row['finished'] > 0 ? '#15803d' : '#71717a' }}">{{ $row['finished'] }} <span style="color:#a1a1aa">({{ $row['finished_percent'] }}%)</span></td>
                                <td style="padding:.35rem">
                                    <div style="display:flex;align-items:center;gap:.5rem">
                                        <div style="flex:1;height:.5rem;border-radius:999px;background:#f4f4f5;overflow:hidden"><div style="height:100%;width:{{ $avg }}%;background:#0d9488"></div></div>
                                        <span style="width:2.5rem;text-align:right">{{ $avg }}%</span>
                                    </div>
                                </td>
                            </tr>
                            <tr x-show="open" x-cloak>
                                <td colspan="4" style="padding:.25rem .35rem .75rem 1.6rem">
                                    <table style="width:100%;border-collapse:collapse;font-size:.8rem">
                                        @foreach ($row['steps'] as $step)
                                            <tr>
                                                <td style="padding:.2rem 0;width:45%">{{ $step['title'] }}</td>
                                                <td style="padding:.2rem 0">
                                                    <div style="display:flex;align-items:center;gap:.5rem">
                                                        <div style="flex:1;height:.4rem;border-radius:999px;background:#f4f4f5;overflow:hidden"><div style="height:100%;width:{{ $step['done_percent'] }}%;background:{{ $step['done_percent'] >= 50 ? '#15803d' : '#f59e0b' }}"></div></div>
                                                        <span style="min-width:6.5rem;text-align:right;color:#52525b">{{ $step['done'] }}/{{ $step['on_path'] }} selesai</span>
                                                    </div>
                                                </td>
                                                <td style="padding:.2rem 0;text-align:right;color:#a1a1aa;width:7rem">{{ $step['current'] }} sedang di sini</td>
                                            </tr>
                                        @endforeach
                                    </table>
                                </td>
                            </tr>
                        </tbody>
                    @endforeach
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
