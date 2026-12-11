{{-- Papan peringkat (revisi 2026-12-10, Farhan, reference: red 2-1-3 podium with white numbers; upgraded
     2026-12-11 "lebih bagus, tetap elegan dan ringan"). The top three stand on a 3D coral podium that rises in (2, 3,
     then 1) with medal rings (gold, silver, bronze), a crown and a slow shine on #1; ranks 4-10 sit folded below with
     a thin bar relative to #1; the viewer's own position shows at the bottom with how much is left to reach the list.
     Pure CSS animations, all off under prefers-reduced-motion. Used on Daftar, Try Out and the admin dashboard.
     Props: rows and me (LeaderboardServiceInterface), empty (text when nobody ranks yet), unit (word after the gap
     number; empty = no gap line). --}}
@props(['rows' => [], 'me' => null, 'empty' => null, 'unit' => null])

@php
    $top = collect($rows)->take(3)->values();
    $rest = collect($rows)->slice(3)->values();
    $order = [1, 0, 2];
    $heights = ['h-24', 'h-[4.5rem]', 'h-14'];
    $medals = ['gold', 'silver', 'bronze'];
    $in_list = collect($rows)->contains('is_me', true);
    $best = max(1, (int) ($rows[0]['value'] ?? 1));
    $last = collect($rows)->last();
    $gap = $me && ! $in_list && $unit && $last && count($rows) >= 10 ? max(1, (int) $last['value'] - (int) $me['value'] + 1) : null;
@endphp

<div {{ $attributes->class(['sk-podium']) }}>
    @if ($top->isEmpty())
        <div class="flex flex-col items-center gap-2 py-6 text-center" data-test="leaderboard-empty">
            <span class="sk-podium__empty grid size-12 place-items-center rounded-2xl bg-brand-amber-soft text-brand-gold-edge">
                <x-icons.app-icon name="trophy" class="size-6" />
            </span>
            <p class="text-sm text-zinc-500">{{ $empty ?? __('Belum ada yang masuk papan. Jadilah yang pertama!') }}</p>
        </div>
    @else
        <div class="sk-podium__stage relative flex items-end justify-center gap-2 pt-8 sm:gap-3" data-test="leaderboard-podium">
            @foreach ($order as $slot => $position)
                @php($row = $top->get($position))
                @if ($row)
                    <div wire:key="podium-{{ $position }}-{{ $row['rank'] }}" class="sk-podium__col flex w-[30%] max-w-32 min-w-0 flex-col items-center" style="--d: {{ [0.15, 0.45, 0.3][$slot] }}s">
                        <div class="relative mb-2">
                            @if ($position === 0)
                                <svg viewBox="0 0 24 16" class="sk-podium__crown absolute -top-4 left-1/2 h-4 w-6 -translate-x-1/2 text-brand-gold drop-shadow-[0_1px_0_var(--color-brand-gold-edge)]" aria-hidden="true">
                                    <path fill="currentColor" d="M2 14 1 4l6 4 5-7 5 7 6-4-1 10Z" />
                                </svg>
                            @endif
                            <span @class(['sk-podium__avatar grid place-items-center rounded-full font-display font-black text-brand-ink', 'sk-podium__avatar--'.$medals[$position], 'size-14 text-lg' => $position === 0, 'size-12 text-base' => $position !== 0, 'is-me' => $row['is_me']])>
                                <span class="grid size-full place-items-center rounded-full bg-white">{{ $row['is_me'] ? 'K' : mb_strtoupper(mb_substr($row['name'], 0, 1)) }}</span>
                            </span>
                        </div>
                        <p @class(['w-full truncate text-center font-display text-xs font-extrabold', 'text-brand-teal-deep' => $row['is_me'], 'text-brand-ink' => ! $row['is_me']])>{{ $row['is_me'] ? __('Kamu') : $row['name'] }}</p>
                        <p class="num mb-2 mt-0.5 rounded-full bg-white/80 px-2 py-0.5 text-center text-[0.6875rem] font-bold text-zinc-600 ring-1 ring-brand-line">{{ $row['label'] }}</p>
                        <div @class(['sk-podium__block relative grid w-full place-items-center overflow-hidden rounded-t-2xl text-white', $heights[$position], 'is-first' => $position === 0])>
                            <span class="num relative font-display text-3xl font-black drop-shadow-[0_2px_0_rgb(0_0_0/0.15)]">{{ $row['rank'] }}</span>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
        <div class="sk-podium__floor h-2 rounded-full"></div>

        @if ($rest->isNotEmpty())
            <div x-data="{ more: false }" class="mt-3">
                <button type="button" x-on:click="more = ! more" x-bind:aria-expanded="more ? 'true' : 'false'" class="flex w-full items-center justify-center gap-1 rounded-xl py-1.5 font-display text-xs font-extrabold text-brand-teal transition hover:bg-brand-cream" data-sfx="select" data-test="leaderboard-more">
                    <span x-text="more ? @js(__('Lipat')) : @js(__('Lihat peringkat 4-:n', ['n' => $rest->last()['rank'] ?? 10]))"></span>
                    <x-icons.app-icon name="chevron-down" class="size-3.5 transition" x-bind:class="more && 'rotate-180'" />
                </button>
                <ol x-show="more" x-collapse class="mt-1 grid gap-1" data-test="leaderboard-rest">
                    @foreach ($rest as $row)
                        <li wire:key="rest-{{ $row['rank'] }}-{{ $loop->index }}" @class(['sk-podium__row relative flex items-center gap-2.5 overflow-hidden rounded-xl px-2.5 py-2', 'bg-brand-teal-soft/70 ring-1 ring-brand-teal/30' => $row['is_me'], 'bg-brand-cream/60' => ! $row['is_me']]) style="--w: {{ min(100, max(4, round(((int) $row['value'] / $best) * 100))) }}%">
                            <span class="num relative w-5 shrink-0 text-center font-display text-xs font-black text-zinc-400">{{ $row['rank'] }}</span>
                            <span class="relative grid size-7 shrink-0 place-items-center rounded-full bg-white font-display text-xs font-black text-brand-ink ring-1 ring-brand-line">{{ $row['is_me'] ? 'K' : mb_strtoupper(mb_substr($row['name'], 0, 1)) }}</span>
                            <span class="relative min-w-0 flex-1 truncate text-sm font-semibold text-zinc-800">{{ $row['is_me'] ? __('Kamu') : $row['name'] }}</span>
                            <span class="num relative shrink-0 text-xs font-bold text-zinc-500">{{ $row['label'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    @endif

    @if ($me && ! $in_list)
        <div class="sk-grad-mist mt-3 flex items-center gap-3 rounded-2xl px-3 py-2.5 ring-1 ring-brand-teal/20" data-test="leaderboard-me">
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-white font-display text-sm font-black text-brand-teal-deep ring-2 ring-brand-teal">K</span>
            <span class="min-w-0 flex-1">
                <span class="block font-display text-sm font-extrabold text-brand-teal-deep">{{ __('Posisimu #:rank', ['rank' => number_format($me['rank'], 0, ',', '.')]) }}</span>
                @if ($gap)
                    <span class="block text-xs text-zinc-600" data-test="leaderboard-gap">{{ __('Kurang :n :unit lagi buat masuk 10 besar.', ['n' => number_format($gap, 0, ',', '.'), 'unit' => $unit]) }}</span>
                @endif
            </span>
            <span class="num shrink-0 rounded-full bg-white px-2 py-0.5 text-xs font-bold text-zinc-600 ring-1 ring-brand-line">{{ $me['label'] }}</span>
        </div>
    @endif
</div>
