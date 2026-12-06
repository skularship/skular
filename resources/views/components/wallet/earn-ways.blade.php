{{-- "Cara dapat Diamond" (revisi 2026-12-06 malam, Farhan): the reward is visible from the start, biggest first.
     Diamond comes from real effort (EffortRewardService), one-time and limited, so it stays scarce.
     Props: ways (list of {title, reward, note}), compact (top 3 only). --}}
@props(['ways' => [], 'compact' => false])

@if ($ways !== [])
    <div {{ $attributes->class(['rounded-2xl border border-sky/30 bg-sky-soft/50 p-3']) }} data-test="earn-ways">
        <p class="font-display text-sm font-black text-brand-ink">{{ __('Cara dapat Diamond') }}</p>
        <ul class="mt-2 grid gap-1.5">
            @foreach ($compact ? array_slice($ways, 0, 3) : $ways as $way)
                <li class="flex items-start justify-between gap-3 rounded-xl bg-white px-3 py-2">
                    <div class="min-w-0">
                        <p class="flex items-center gap-1.5 text-sm font-semibold text-zinc-800">
                            {{ $way['title'] }}
                            @if ($loop->first)
                                <span class="rounded-full bg-honey-soft px-2 py-0.5 font-display text-[10px] font-black text-honey-ink">{{ __('Paling banyak') }}</span>
                            @endif
                        </p>
                        @if ($way['note'] && ! $compact)
                            <p class="text-xs text-zinc-500">{{ $way['note'] }}</p>
                        @endif
                    </div>
                    <span class="num inline-flex shrink-0 items-center gap-1 font-display text-sm font-black text-sky-ink"><x-icons.diamond class="size-4" :glint="false" />+{{ $way['reward'] }}</span>
                </li>
            @endforeach
        </ul>
        @if ($compact)
            <a href="{{ route('diamond.index') }}#cara-dapat" wire:navigate class="mt-2 inline-block font-display text-xs font-extrabold text-brand-teal-deep hover:underline">{{ __('Lihat semua cara') }} →</a>
        @endif
    </div>
@endif
