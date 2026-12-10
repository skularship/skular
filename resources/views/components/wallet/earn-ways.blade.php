{{-- "Cara dapat Diamond" (revisi 2026-12-06 malam, Farhan): the reward is visible from the start, biggest first.
     Diamond comes from real effort (EffortRewardService), one-time and limited, so it stays scarce.
     Revisi 2026-12-09 (Farhan: "misi dan cara dapat Diamond satu tujuan, jadikan satu dan bisa diklik langsung"):
     today's missions sit in the same list on top, and every row is a link straight to where it is earned (the
     mentor-feedback row opens the floating Live Mentor). EXP is not shown anywhere.
     Revisi 2026-12-10: a one-time milestone already paid shows "Beres" (listed last); one reached before the reward
     existed (profiling) shows a Klaim button that calls the parent component's claimWay().
     Props: ways (list of {key, title, reward, note, url, action, state}), missions (MissionService::today() rows, optional;
     claim buttons call the parent Livewire component's claim()), compact (top 3 effort ways only). --}}
@props(['ways' => [], 'missions' => [], 'compact' => false])

@if ($ways !== [] || $missions !== [])
    <div {{ $attributes->class(['rounded-2xl border border-sky/30 bg-sky-soft/50 p-3']) }} data-test="earn-ways">
        <p class="font-display text-sm font-black text-brand-ink">{{ __('Cara dapat Diamond') }}</p>

        @if ($missions !== [])
            <p class="sk-label mt-2 mb-1 text-[0.6875rem] text-zinc-500">{{ __('Hari ini') }}</p>
            <ul class="grid gap-1.5">
                @foreach ($missions as $mission)
                    <li wire:key="mission-{{ $mission['key'] }}" class="flex items-center gap-2" data-test="mission-{{ $mission['key'] }}">
                        <a href="{{ $mission['url'] }}" wire:navigate @class(['flex min-w-0 flex-1 items-center gap-2.5 rounded-xl px-3 py-2 transition', 'bg-leaf-soft/60' => $mission['claimed'], 'bg-white hover:bg-brand-cream' => ! $mission['claimed']]) data-sfx="next">
                            <span @class(['grid size-7 shrink-0 place-items-center rounded-lg', 'bg-leaf text-white' => $mission['done'], 'bg-brand-cream text-zinc-400' => ! $mission['done']])>
                                <x-icons.app-icon :name="$mission['done'] ? 'check' : 'flag'" variant="s" class="size-3.5" />
                            </span>
                            <span class="min-w-0 flex-1 text-sm font-semibold text-zinc-800">{{ $mission['title'] }}</span>
                            @if ($mission['diamond'] > 0)
                                <span class="num inline-flex shrink-0 items-center gap-1 font-display text-sm font-black text-sky-ink"><x-icons.diamond class="size-4" :glint="false" />+{{ $mission['diamond'] }}</span>
                            @elseif (! $mission['done'])
                                <x-icons.app-icon name="arrow-right" class="size-4 shrink-0 text-brand-teal" />
                            @endif
                        </a>
                        @if ($mission['claimed'])
                            <span class="shrink-0 font-display text-xs font-black text-leaf-ink">{{ __('Beres') }}</span>
                        @elseif ($mission['done'])
                            <button type="button" wire:click="claim('{{ $mission['key'] }}')" wire:loading.attr="disabled" data-sfx="none" class="shrink-0 rounded-xl sk-btn-3d sk-btn--primary px-3 py-1.5 text-xs" data-test="mission-claim-{{ $mission['key'] }}">{{ __('Klaim') }}</button>
                        @endif
                    </li>
                @endforeach
            </ul>
            <p class="mt-1 text-[0.6875rem] text-zinc-500">{{ __('Beresin semua misi, pasti dapat Diamond.') }}</p>
            @if ($ways !== [])
                <p class="sk-label mt-3 mb-1 text-[0.6875rem] text-zinc-500">{{ __('Paling banyak') }}</p>
            @endif
        @endif

        <ul @class(['grid gap-1.5', 'mt-2' => $missions === []])>
            @foreach ($compact ? array_slice($ways, 0, 3) : $ways as $way)
                @php($action = $way['action'] ?? null)
                @php($state = $way['state'] ?? 'open')
                @php($url = $state === 'open' ? ($way['url'] ?? null) : null)
                <li wire:key="way-{{ $way['key'] ?? $loop->index }}" data-test="earn-way-{{ $way['key'] ?? $loop->index }}">
                    @if ($state === 'claimable')
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-honey-soft/70 px-3 py-2 ring-1 ring-honey/40">
                            <p class="min-w-0 text-sm font-semibold text-zinc-800">{{ $way['title'] }}</p>
                            <button type="button" wire:click="claimWay('{{ $way['key'] }}')" wire:loading.attr="disabled" data-sfx="none" class="inline-flex shrink-0 items-center gap-1 rounded-xl sk-btn-3d sk-btn--primary px-3 py-1.5 text-xs" data-test="earn-way-claim-{{ $way['key'] }}">
                                {{ __('Klaim') }} <x-icons.diamond class="size-3.5" :glint="false" />+{{ $way['reward'] }}
                            </button>
                        </div>
                    @elseif ($state === 'done')
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-leaf-soft/50 px-3 py-2 opacity-80">
                            <p class="flex min-w-0 items-center gap-1.5 text-sm font-semibold text-zinc-600"><x-icons.app-icon name="check" variant="s" class="size-3.5 shrink-0 text-leaf" />{{ $way['title'] }}</p>
                            <span class="shrink-0 font-display text-xs font-black text-leaf-ink">{{ __('Beres') }}</span>
                        </div>
                    @else
                    @if ($action === 'mentor')
                        <button type="button" x-on:click="$dispatch('live-mentor-open')" class="flex w-full items-start justify-between gap-3 rounded-xl bg-white px-3 py-2 text-left transition hover:bg-brand-cream" data-sfx="next" data-test="earn-way-link">
                    @elseif ($url)
                        <a href="{{ $url }}" wire:navigate class="flex items-start justify-between gap-3 rounded-xl bg-white px-3 py-2 transition hover:bg-brand-cream" data-sfx="next" data-test="earn-way-link">
                    @else
                        <div class="flex items-start justify-between gap-3 rounded-xl bg-white px-3 py-2">
                    @endif
                        <div class="min-w-0">
                            <p class="flex items-center gap-1.5 text-sm font-semibold text-zinc-800">
                                {{ $way['title'] }}
                                @if ($loop->first && $missions === [])
                                    <span class="rounded-full bg-honey-soft px-2 py-0.5 font-display text-[10px] font-black text-honey-ink">{{ __('Paling banyak') }}</span>
                                @endif
                            </p>
                            @if ($way['note'] && ! $compact)
                                <p class="text-xs text-zinc-500">{{ $way['note'] }}</p>
                            @endif
                        </div>
                        <span class="num inline-flex shrink-0 items-center gap-1 font-display text-sm font-black text-sky-ink"><x-icons.diamond class="size-4" :glint="false" />+{{ $way['reward'] }}</span>
                    @if ($action === 'mentor')
                        </button>
                    @elseif ($url)
                        </a>
                    @else
                        </div>
                    @endif
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($compact)
            <a href="{{ route('diamond.index') }}#cara-dapat" wire:navigate class="mt-2 inline-block font-display text-xs font-extrabold text-brand-teal-deep hover:underline">{{ __('Lihat semua cara') }} →</a>
        @endif
    </div>
@endif
