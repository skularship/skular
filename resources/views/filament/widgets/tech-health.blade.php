{{-- "Teknis" (App\Filament\Widgets\TechHealth): technical problems. --}}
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

        </div>
    </x-filament::section>
</x-filament-widgets::widget>
