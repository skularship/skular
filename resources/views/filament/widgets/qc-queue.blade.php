{{-- "Antrean QC" (App\Filament\Widgets\QcQueue, P2 2026-12-08): what the content team checks next. --}}
<x-filament-widgets::widget>
    <x-filament::section heading="Antrean QC" description="Cek beasiswa yang paling banyak dipilih mentee dulu." data-test="qc-queue">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.75rem;margin-bottom:1rem">
            <div><div style="font-size:1.5rem;font-weight:800">{{ $steps_unverified }}</div><div style="font-size:.8rem;color:#71717a">Tahapan dari AI belum dicek</div></div>
            <div><div style="font-size:1.5rem;font-weight:800">{{ $documents_unverified }}</div><div style="font-size:.8rem;color:#71717a">Berkas dari AI belum dicek</div></div>
            <div>
                <div style="font-size:1.5rem;font-weight:800">{{ $reports_open }}</div>
                <div style="font-size:.8rem;color:#71717a">
                    @if ($reports_url)
                        <a href="{{ $reports_url }}" style="text-decoration:underline">Aduan info terbuka</a>
                    @else
                        Aduan info terbuka
                    @endif
                </div>
            </div>
        </div>

        @if ($popular === [])
            <div style="font-size:.85rem;color:#15803d">Semua data beasiswa sudah dicek tim.</div>
        @else
            <table style="width:100%;border-collapse:collapse;font-size:.85rem;font-variant-numeric:tabular-nums">
                <thead><tr style="color:#71717a;text-align:left"><th style="padding:.35rem">Beasiswa</th><th style="text-align:right">Dipilih</th><th style="text-align:right">Tahapan</th><th style="text-align:right">Berkas</th></tr></thead>
                <tbody>
                    @foreach ($popular as $row)
                        <tr style="border-top:1px solid #f4f4f5">
                            <td style="padding:.4rem .35rem"><a href="{{ $row['url'] }}" style="font-weight:700;text-decoration:underline">{{ $row['name'] }}</a></td>
                            <td style="text-align:right">{{ $row['chosen'] }}</td>
                            <td style="text-align:right">{{ $row['steps_unverified'] }}</td>
                            <td style="text-align:right">{{ $row['documents_unverified'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
