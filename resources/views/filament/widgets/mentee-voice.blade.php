{{-- "Suara mentee" (App\Filament\Widgets\MenteeVoice, keputusan Farhan 2026-12-10): the short feedback mentees leave
     (Langkah ini jelas?, rating rekomendasi, sesi Mentor AI) and what they ask the mentor. Aggregate, no names. --}}
<x-filament-widgets::widget>
    <x-filament::section heading="Suara mentee" :description="$days.' hari terakhir. Masukan singkat + yang ditanya ke Mentor AI, tanpa nama.'" collapsible data-test="mentee-voice">
        <div style="display:grid;gap:1.25rem;grid-template-columns:repeat(auto-fit,minmax(16rem,1fr));font-size:.875rem">
            <div data-test="mentee-voice-steps">
                <div style="font-weight:800;margin-bottom:.4rem">Langkah ini jelas?</div>
                @forelse ($steps as $step)
                    <div style="display:flex;justify-content:space-between;gap:.5rem;padding:.3rem 0;{{ $loop->first ? '' : 'border-top:1px solid #f4f4f5;' }}">
                        <span style="min-width:0;overflow-wrap:anywhere">{{ $step['title'] }}</span>
                        <span style="flex:none;font-variant-numeric:tabular-nums;color:{{ $step['confused_percent'] >= 30 ? '#b91c1c' : '#71717a' }}">{{ $step['confused_percent'] }}% bingung · {{ $step['confused'] + $step['clear'] }}</span>
                    </div>
                @empty
                    <div style="color:#71717a">Belum ada jawaban.</div>
                @endforelse
            </div>

            <div>
                <div style="font-weight:800;margin-bottom:.4rem">Rekomendasi & Mentor AI</div>
                <div style="padding:.3rem 0">Cocok rekomendasi: <strong style="font-variant-numeric:tabular-nums">{{ $match['average'] !== null ? $match['average'].' / 5' : '-' }}</strong> <span style="color:#71717a">({{ $match['count'] }} nilai)</span></div>
                <div style="padding:.3rem 0;border-top:1px solid #f4f4f5">Sesi Mentor AI ({{ $mentor['total'] }} masukan):</div>
                @foreach ($mentor['rows'] as $row)
                    <div style="display:flex;justify-content:space-between;padding:.15rem 0;color:#52525b"><span>{{ $row['label'] }}</span><span style="font-variant-numeric:tabular-nums">{{ $row['percent'] }}%</span></div>
                @endforeach
            </div>

            <div data-test="mentee-voice-topics">
                <div style="font-weight:800;margin-bottom:.4rem">Yang ditanya ke Mentor AI</div>
                @forelse (array_slice($asks['topics'], 0, 6) as $topic)
                    <div style="display:flex;justify-content:space-between;gap:.5rem;padding:.3rem 0;{{ $loop->first ? '' : 'border-top:1px solid #f4f4f5;' }}">
                        <span>{{ $topic['label'] }}</span>
                        <span style="flex:none;font-variant-numeric:tabular-nums;color:#71717a">{{ $topic['total'] }} · {{ $topic['mentees'] }} mentee</span>
                    </div>
                @empty
                    <div style="color:#71717a">Belum ada pertanyaan.</div>
                @endforelse
            </div>
        </div>

        @if ($asks['questions'] !== [])
            <details style="margin-top:1rem;font-size:.85rem" data-test="mentee-voice-questions">
                <summary style="cursor:pointer;font-weight:700">Pertanyaan terbaru (disamarkan)</summary>
                <ul style="margin:.5rem 0 0;padding:0;list-style:none">
                    @foreach ($asks['questions'] as $question)
                        <li style="padding:.35rem 0;{{ $loop->first ? '' : 'border-top:1px solid #f4f4f5;' }}">
                            <span style="color:#71717a">{{ $question['topic'] }} · {{ $question['page'] }}:</span> {{ $question['text'] }}
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
