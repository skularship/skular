{{-- "Latihan & Game" (App\Filament\Widgets\PracticeGameInsights, revisi 2026-12-10, Farhan): interest per practice and
     game, who plays, the latest Try Out scores, and the leaderboards with full names (team only). The panel has no
     Tailwind theme, so the layout uses inline styles. --}}
@php
    $cell = 'display:flex;justify-content:space-between;gap:.5rem;padding:.3rem 0;border-top:1px solid #f4f4f5';
    $num = 'flex:none;font-variant-numeric:tabular-nums;color:#52525b';
    $title = 'font-weight:800;margin-bottom:.4rem';
@endphp
<x-filament-widgets::widget>
    <x-filament::section heading="Latihan & Game" :description="$days.' hari terakhir. Minat, siapa yang main, skor Try Out, dan papan peringkat.'" collapsible collapsed data-test="practice-game-insights">
        <div style="display:grid;gap:1.25rem;grid-template-columns:repeat(auto-fit,minmax(17rem,1fr));font-size:.875rem">
            <div data-test="practice-interest">
                <div style="{{ $title }}">Minat per latihan & game</div>
                <div style="display:flex;justify-content:space-between;color:#71717a;font-size:.75rem;padding-bottom:.2rem"><span>Halaman</span><span>mentee · kunjungan · menit</span></div>
                @foreach ($pages as $page)
                    <div style="{{ $cell }}"><span>{{ $page['label'] }}</span><span style="{{ $num }}">{{ $page['mentees'] }} · {{ $page['visits'] }} · {{ number_format($page['minutes'], 0, ',', '.') }}</span></div>
                @endforeach
            </div>

            <div>
                <div style="{{ $title }}">Siapa yang main (jenjang)</div>
                @forelse ($players as $player)
                    <div style="{{ $cell }}"><span>{{ $player['label'] }}</span><span style="{{ $num }}">{{ $player['total'] }}</span></div>
                @empty
                    <div style="color:#71717a">Belum ada.</div>
                @endforelse

                <div style="{{ $title }};margin-top:1rem">Game arcade</div>
                @forelse ($arcade as $game)
                    <div style="{{ $cell }}"><span>{{ ucfirst($game['game']) }}</span><span style="{{ $num }}">{{ $game['players'] }} pemain · {{ $game['runs'] }} main · rekor {{ number_format($game['best'], 0, ',', '.') }}</span></div>
                @empty
                    <div style="color:#71717a">Belum ada skor.</div>
                @endforelse
            </div>

            <div data-test="practice-scores">
                <div style="{{ $title }}">Skor Try Out terbaru</div>
                @forelse ($scores as $score)
                    <div style="{{ $cell }}"><span style="min-width:0;overflow-wrap:anywhere">{{ $score['name'] }} <span style="color:#71717a">· {{ $score['tryout'] }}</span></span><span style="{{ $num }}">{{ $score['score'] }} <span style="color:#a1a1aa">{{ $score['at'] }}</span></span></div>
                @empty
                    <div style="color:#71717a">Belum ada Try Out selesai.</div>
                @endforelse
            </div>
        </div>

        <div style="margin-top:1.25rem;display:grid;gap:1.25rem;grid-template-columns:repeat(auto-fit,minmax(14rem,1fr));font-size:.875rem" data-test="admin-leaderboards">
            @foreach ([...$boards, 'arena' => ['title' => 'Arena minggu ini', ...$arena]] as $key => $board)
                <div>
                    <div style="{{ $title }}">{{ $board['title'] }} @if ($key === 'time_on_site')<span style="color:#b45309;font-size:.7rem">(hanya admin)</span>@endif</div>
                    @forelse ($board['rows'] as $row)
                        <div style="{{ $cell }}"><span style="min-width:0;overflow-wrap:anywhere"><strong style="font-variant-numeric:tabular-nums">#{{ $row['rank'] }}</strong> {{ $row['name'] }}</span><span style="{{ $num }}">{{ $row['label'] }}</span></div>
                    @empty
                        <div style="color:#71717a">Belum ada.</div>
                    @endforelse
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
