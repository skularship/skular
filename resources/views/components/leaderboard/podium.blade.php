{{-- Papan peringkat (revisi 2026-12-10, Farhan, reference: red 2-1-3 podium with white numbers). The top three
     stand on a podium that rises in (2, 3, then 1 with a crown); ranks 4-10 sit folded below with number medals; the
     viewer's own position shows at the bottom when they are not in the list. Used on Daftar, Try Out and the admin
     dashboard. Props: rows and me (LeaderboardServiceInterface), empty (text when nobody ranks yet), you (label). --}}
@props(['rows' => [], 'me' => null, 'empty' => null])

@php
    $top = collect($rows)->take(3)->values();
    $rest = collect($rows)->slice(3)->values();
    $order = [1, 0, 2];
    $heights = ['h-24', 'h-[4.5rem]', 'h-14'];
    $in_list = collect($rows)->contains('is_me', true);
@endphp

<div {{ $attributes->class(['sk-podium']) }}>
    @if ($top->isEmpty())
        <p class="py-6 text-center text-sm text-zinc-500" data-test="leaderboard-empty">{{ $empty ?? __('Belum ada yang masuk papan. Jadilah yang pertama!') }}</p>
    @else
        <div class="flex items-end justify-center gap-2 pt-6 sm:gap-3" data-test="leaderboard-podium">
            @foreach ($order as $slot => $position)
                @php($row = $top->get($position))
                @if ($row)
                    <div wire:key="podium-{{ $position }}-{{ $row['rank'] }}" class="sk-podium__col flex w-[30%] max-w-32 min-w-0 flex-col items-center" style="--d: {{ [0.15, 0.45, 0.3][$slot] }}s">
                        <div class="relative mb-1.5">
                            @if ($position === 0)
                                <x-icons.app-icon name="sparkles" variant="s" class="sk-podium__crown absolute -top-5 left-1/2 size-5 -translate-x-1/2 text-brand-gold" />
                            @endif
                            <span @class(['grid size-11 place-items-center rounded-full font-display text-base font-black shadow-[0_3px_0_var(--color-brand-line)] ring-2', 'bg-honey-soft text-brand-ink ring-brand-gold' => $position === 0, 'bg-white text-brand-ink ring-brand-line' => $position !== 0, 'ring-brand-teal!' => $row['is_me']])>
                                {{ mb_strtoupper(mb_substr($row['name'], 0, 1)) }}
                            </span>
                        </div>
                        <p @class(['w-full truncate text-center font-display text-xs font-extrabold', 'text-brand-teal-deep' => $row['is_me'], 'text-brand-ink' => ! $row['is_me']])>{{ $row['is_me'] ? __('Kamu') : $row['name'] }}</p>
                        <p class="num mb-1.5 text-center text-[0.6875rem] font-semibold text-zinc-500">{{ $row['label'] }}</p>
                        <div @class(['sk-podium__block grid w-full place-items-center rounded-t-2xl bg-coral text-white shadow-[inset_0_-4px_0_rgb(0_0_0/0.12)]', $heights[$position]])>
                            <span class="num font-display text-3xl font-black drop-shadow-[0_2px_0_rgb(0_0_0/0.15)]">{{ $row['rank'] }}</span>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
        <div class="h-1.5 rounded-full bg-coral/25"></div>

        @if ($rest->isNotEmpty())
            <div x-data="{ more: false }" class="mt-3">
                <button type="button" x-on:click="more = ! more" x-bind:aria-expanded="more ? 'true' : 'false'" class="flex w-full items-center justify-center gap-1 rounded-xl py-1.5 font-display text-xs font-extrabold text-brand-teal hover:bg-brand-cream" data-sfx="select" data-test="leaderboard-more">
                    <span x-text="more ? @js(__('Lipat')) : @js(__('Lihat peringkat 4-:n', ['n' => $rest->last()['rank'] ?? 10]))"></span>
                    <x-icons.app-icon name="chevron-down" class="size-3.5 transition" x-bind:class="more && 'rotate-180'" />
                </button>
                <ol x-show="more" x-collapse class="mt-1 grid gap-1" data-test="leaderboard-rest">
                    @foreach ($rest as $row)
                        <li wire:key="rest-{{ $row['rank'] }}-{{ $loop->index }}" @class(['flex items-center gap-2.5 rounded-xl px-2.5 py-1.5', 'bg-brand-teal-soft/60' => $row['is_me'], 'bg-brand-cream/50' => ! $row['is_me']])>
                            <span class="num grid size-7 shrink-0 place-items-center rounded-full bg-coral/15 font-display text-xs font-black text-coral-ink ring-1 ring-coral/30">{{ $row['rank'] }}</span>
                            <span class="min-w-0 flex-1 truncate text-sm font-semibold text-zinc-800">{{ $row['is_me'] ? __('Kamu') : $row['name'] }}</span>
                            <span class="num shrink-0 text-xs font-bold text-zinc-500">{{ $row['label'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    @endif

    @if ($me && ! $in_list)
        <p class="mt-3 flex items-center justify-between gap-2 rounded-xl bg-brand-teal-soft/60 px-3 py-2 text-sm" data-test="leaderboard-me">
            <span class="font-display font-extrabold text-brand-teal-deep">{{ __('Posisimu #:rank', ['rank' => number_format($me['rank'], 0, ',', '.')]) }}</span>
            <span class="num text-xs font-bold text-zinc-600">{{ $me['label'] }}</span>
        </p>
    @endif
</div>
