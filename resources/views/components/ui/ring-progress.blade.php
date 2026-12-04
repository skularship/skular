{{-- Circular progress ring (solid stroke on a warm track). Props: value (0-100), size, stroke, label, caption, tone (brand/teal/mint/leaf). The default slot replaces the centre percentage (small ESTAFET ring). --}}
@props([
    'value' => 0,
    'size' => 96,
    'stroke' => 9,
    'label' => null,
    'caption' => null,
    'tone' => 'brand',
])

@php
    $percentage = max(0, min(100, (int) $value));
    $radius = round(($size - $stroke) / 2, 2);
    $circumference = round(2 * M_PI * $radius, 2);
    $offset = round($circumference * (1 - $percentage / 100), 2);
    $stroke_color = match ($tone) {
        'teal' => 'var(--color-brand-teal)',
        'mint' => 'var(--color-emerald-500)',
        'leaf' => 'var(--color-leaf)',
        default => 'var(--color-brand-gold)',
    };
@endphp

<div {{ $attributes->class(['relative inline-flex items-center justify-center']) }}>
    <svg
        width="{{ $size }}"
        height="{{ $size }}"
        viewBox="0 0 {{ $size }} {{ $size }}"
        role="img"
        aria-label="{{ $label ?? __('Progress') }} {{ $percentage }}%"
        class="-rotate-90"
    >
        <circle
            cx="{{ $size / 2 }}"
            cy="{{ $size / 2 }}"
            r="{{ $radius }}"
            fill="none"
            stroke="var(--color-brand-cream-deep)"
            stroke-width="{{ $stroke }}"
        />

        <circle
            cx="{{ $size / 2 }}"
            cy="{{ $size / 2 }}"
            r="{{ $radius }}"
            fill="none"
            stroke="{{ $stroke_color }}"
            stroke-width="{{ $stroke }}"
            stroke-linecap="round"
            stroke-dasharray="{{ $circumference }}"
            stroke-dashoffset="{{ $offset }}"
            class="transition-[stroke-dashoffset] duration-700 ease-out motion-reduce:transition-none"
        />
    </svg>

    <div class="absolute inset-0 flex flex-col items-center justify-center">
        @if ($slot->isNotEmpty())
            <span class="num font-display text-xs font-bold text-ink">{{ $slot }}</span>
        @else
            <span class="num font-display text-lg font-extrabold text-zinc-900">{{ $percentage }}%</span>
        @endif
        @if (filled($caption))
            <span class="text-[0.6875rem] font-medium text-zinc-500">{{ $caption }}</span>
        @endif
    </div>
</div>
