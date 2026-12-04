{{-- The 5-step lane of the Beranda hero (port of the ESTAFET RelayLane): round nodes with a progress ring,
     wavy lines between them and the amber step mark under the current one.
     Props: legs (array of {key, title, progress, url}), current (index), dark (on navy), compact (no labels). --}}
@props([
    'legs' => [],
    'current' => 0,
    'dark' => false,
    'compact' => false,
])

<ol {{ $attributes->class(['flex items-start']) }}>
    @foreach ($legs as $index => $leg)
        @php
            $done = $leg['progress'] >= 100;
            $is_current = $index === $current;
        @endphp
        <li class="flex min-w-0 flex-1 items-start last:flex-none">
            <a href="{{ $leg['url'] }}" wire:navigate class="group flex w-[58px] shrink-0 flex-col items-center text-center sm:w-[72px] xl:w-[92px]" @if ($is_current) aria-current="step" @endif>
                <span class="relative grid size-12 place-items-center">
                    @if ($is_current)
                        <span class="absolute inset-0 -m-1.5 rounded-full {{ $dark ? 'bg-gold/30' : 'bg-gold/25' }}"></span>
                    @endif
                    <svg class="absolute inset-0 -rotate-90" viewBox="0 0 48 48" aria-hidden="true">
                        <circle cx="24" cy="24" r="21" fill="none" stroke="{{ $dark ? 'rgb(255 255 255 / 0.16)' : 'var(--color-brand-cream-deep)' }}" stroke-width="4" />
                        <circle cx="24" cy="24" r="21" fill="none" stroke="var(--color-gold)" stroke-width="4" stroke-linecap="round" stroke-dasharray="132" stroke-dashoffset="{{ round(132 * (1 - $leg['progress'] / 100), 2) }}" class="transition-[stroke-dashoffset] duration-700 ease-out motion-reduce:transition-none" />
                    </svg>
                    <span @class([
                        'relative grid size-9 place-items-center rounded-full font-display text-sm font-bold',
                        'bg-gold text-ink' => $done,
                        'bg-white text-navy' => ! $done && $is_current && $dark,
                        'bg-navy text-white' => ! $done && $is_current && ! $dark,
                        'bg-white/10 text-white/70' => ! $done && ! $is_current && $dark,
                        'bg-surface-alt text-muted' => ! $done && ! $is_current && ! $dark,
                    ])>
                        @if ($done)
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 12.5 5 5L20 6.5" /></svg>
                            <span class="sr-only">{{ __('Selesai') }}</span>
                        @else
                            {{ $index + 1 }}
                        @endif
                    </span>
                </span>
                @unless ($compact)
                    <span class="mt-2 font-display text-[11px] leading-tight font-bold sm:text-[13px] {{ $dark ? 'text-white' : 'text-ink' }}">{{ $leg['title'] }}</span>
                    @if ($is_current)
                        <span class="sk-mark mt-1.5" aria-hidden="true"></span>
                    @endif
                @endunless
            </a>
            @if (! $loop->last)
                <div class="mt-[17px] min-w-0 flex-1 px-0.5">
                    <x-journey.wavy-line :progress="$done ? 100 : 0" :track="$dark ? 'rgb(255 255 255 / 0.22)' : 'var(--color-sand)'" :waves="1" :amp="5" />
                </div>
            @endif
        </li>
    @endforeach
</ol>
