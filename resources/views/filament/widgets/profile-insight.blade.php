{{-- "Sebaran profil mentee" (App\Filament\Widgets\ProfileInsight, 2026-12-09): most common mentee shapes + the spread of
     every profiling answer. Aggregates only, cached 10 minutes. --}}
<x-filament-widgets::widget>
    <x-filament::section heading="Sebaran profil mentee" :description="$profiled.' dari '.$total.' mentee sudah profiling ('.(int) round($profiled / max(1, $total) * 100).'%). Diperbarui tiap 10 menit.'" data-test="profile-insight">
        @if ($profiled === 0)
            <div style="font-size:.85rem;color:#71717a">Belum ada mentee yang menyelesaikan profiling.</div>
        @else
            @if ($persona !== [])
                <div style="margin-bottom:1rem">
                    <div style="font-size:.75rem;font-weight:700;color:#71717a;margin-bottom:.4rem">Bentuk mentee paling sering</div>
                    <div style="display:flex;flex-wrap:wrap;gap:.5rem">
                        @foreach ($persona as $index => $shape)
                            <div style="border:1px solid {{ $index === 0 ? '#0d9488' : '#e4e4e7' }};background:{{ $index === 0 ? '#f0fdfa' : '#fff' }};border-radius:.75rem;padding:.5rem .75rem;font-size:.85rem" data-test="persona-{{ $index }}">
                                <strong>{{ $shape['label'] }}</strong>
                                <span style="color:#71717a">· {{ $shape['count'] }} ({{ $shape['percent'] }}%)</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(15rem,1fr));gap:1rem">
                @foreach ($groups as $group)
                    @continue($group['rows'] === [])
                    <div data-test="profile-group-{{ $group['key'] }}">
                        <div style="display:flex;justify-content:space-between;font-size:.75rem;font-weight:700;color:#52525b;margin-bottom:.35rem">
                            <span>{{ $group['title'] }}</span>
                            <span style="color:#a1a1aa;font-weight:500">{{ $group['answered'] }} jawab</span>
                        </div>
                        @foreach ($group['rows'] as $row)
                            <div style="display:flex;align-items:center;gap:.5rem;font-size:.8rem;margin:.2rem 0">
                                <span style="width:7.5rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
                                <div style="flex:1;height:.45rem;border-radius:999px;background:#f4f4f5;overflow:hidden"><div style="height:100%;width:{{ $row['percent'] }}%;background:#0d9488"></div></div>
                                <span style="width:4.5rem;text-align:right;font-variant-numeric:tabular-nums;color:#52525b">{{ $row['count'] }} · {{ $row['percent'] }}%</span>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
