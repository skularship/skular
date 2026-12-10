{{-- "5 hal yang perlu diperbaiki hari ini" (App\Filament\Widgets\FixToday, objektif 3, keputusan Farhan 2026-12-08):
     the daily digest from feedback (Bingung, tiket, aduan info) and behaviour (langkah macet, AI gagal). --}}
<x-filament-widgets::widget>
    <x-filament::section heading="Perlu diperbaiki hari ini" description="Dari jawaban Bingung, laporan mentee, aduan info, langkah macet, dan AI gagal. Disusun 05.40 WIB, juga dibaca agent malam." data-test="fix-today">
        @if ($items === [])
            <div style="font-size:.85rem;color:#71717a">Tidak ada yang mendesak hari ini.</div>
        @else
            <ol style="list-style:none;margin:0;padding:0;font-size:.875rem">
                @foreach ($items as $item)
                    <li style="display:flex;gap:.75rem;padding:.55rem 0;{{ $loop->first ? '' : 'border-top:1px solid #f4f4f5;' }}" data-test="fix-today-{{ $item['kind'] }}">
                        <span style="flex:none;display:grid;place-items:center;width:1.6rem;height:1.6rem;border-radius:999px;background:#fef3c7;color:#92400e;font-weight:800;font-variant-numeric:tabular-nums">{{ $loop->iteration }}</span>
                        <div style="min-width:0;flex:1">
                            <div style="font-weight:700;overflow-wrap:anywhere">
                                @if ($item['url'])
                                    <a href="{{ $item['url'] }}" style="color:inherit;text-decoration:underline;text-underline-offset:2px">{{ $item['title'] }}</a>
                                @else
                                    {{ $item['title'] }}
                                @endif
                            </div>
                            <div style="color:#71717a;overflow-wrap:anywhere">{{ $item['detail'] }}</div>
                        </div>
                        <span style="flex:none;align-self:flex-start;font-size:.75rem;color:#71717a;white-space:nowrap">{{ $owners[$item['view']] ?? '' }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
