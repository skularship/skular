{{-- Step indicator as rounded pills (done = gold with tick, current = white with a gold ring). Props: steps, current. --}}
@props([
    'steps' => [],
    'current' => 1,
])

<ol class="flex flex-wrap items-center gap-2" aria-label="{{ __('Progres langkah') }}">
    @foreach ($steps as $index => $label)
        @php
            $number = $index + 1;
            $isCompleted = $number < $current;
            $isCurrent = $number === $current;
        @endphp

        <li>
            <span @class([
                'inline-flex min-h-8 items-center gap-2 rounded-full border px-3 py-1.5 font-display text-xs font-bold transition-colors duration-300',
                'border-transparent bg-brand-gold text-brand-ink' => $isCompleted,
                'border-2 border-brand-gold-edge bg-white text-brand-ink' => $isCurrent,
                'border-brand-line bg-brand-cream text-zinc-400' => ! $isCompleted && ! $isCurrent,
            ])>
                @if ($isCompleted)
                    <x-icons.app-icon name="check" class="size-3.5" />
                @else
                    <span @class([
                        'flex size-4 items-center justify-center rounded-full text-[0.625rem] font-semibold',
                        'bg-brand-teal text-white' => $isCurrent,
                        'bg-brand-cream-deep text-zinc-500' => ! $isCurrent,
                    ])>{{ $number }}</span>
                @endif

                <span class="hidden sm:inline">{{ $label }}</span>
            </span>
        </li>
    @endforeach
</ol>
