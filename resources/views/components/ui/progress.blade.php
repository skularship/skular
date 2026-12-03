{{-- Linear progress bar (solid fill on a warm track, width eases in). Props: value (0-100), label, showValue, size (sm/md/lg), tone (brand/teal/mint). --}}
@props([
    'value' => 0,
    'label' => null,
    'showValue' => true,
    'size' => 'md',
    'tone' => 'brand',
])

@php
    $percentage = max(0, min(100, (int) $value));
    $height = match ($size) {
        'sm' => 'h-1.5',
        'lg' => 'h-2.5',
        default => 'h-2',
    };

    $toneClasses = match ($tone) {
        'teal' => 'bg-brand-teal',
        'mint' => 'bg-emerald-500',
        default => 'bg-brand-gold',
    };
@endphp

<div {{ $attributes }}>
    @if (filled($label) || $showValue)
        <div class="mb-1.5 flex items-center justify-between text-xs font-medium text-zinc-600">
            @if (filled($label))
                <span>{{ $label }}</span>
            @endif

            @if ($showValue)
                <span class="num font-display font-bold text-zinc-800">{{ $percentage }}%</span>
            @endif
        </div>
    @endif

    <div
        class="{{ $height }} w-full overflow-hidden rounded-full bg-brand-cream-deep"
        role="progressbar"
        aria-valuenow="{{ $percentage }}"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-label="{{ $label ?: __('Progress') }}"
    >
        <div class="{{ $height }} {{ $toneClasses }} rounded-full transition-[width] duration-700 ease-out motion-reduce:transition-none" style="width: {{ $percentage }}%"></div>
    </div>
</div>
