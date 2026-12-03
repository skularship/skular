{{-- Pill/badge label (Nunito, fully rounded, sentence case). Props: variant (neutral/success/warning/danger/info/peach/brand/gold), icon. --}}
@props([
    'variant' => 'neutral',
    'icon' => null,
])

@php
    $variantClasses = match ($variant) {
        'success' => 'bg-emerald-50 text-emerald-700',
        'warning' => 'bg-amber-50 text-amber-800',
        'danger' => 'bg-red-50 text-red-700',
        'info' => 'bg-brand-teal-soft text-brand-teal-deep',
        'peach' => 'bg-brand-peach-soft text-brand-orange',
        'brand' => 'bg-brand-amber-soft text-brand-teal-deep',
        'gold' => 'bg-brand-gold text-brand-ink',
        default => 'bg-brand-cream-deep text-zinc-700',
    };
@endphp

<span {{ $attributes->class([
    'inline-flex min-h-7 items-center gap-1.5 rounded-full px-3 py-1 font-display text-xs font-bold',
    $variantClasses,
]) }}>
    @if (filled($icon))
        <x-icons.app-icon :name="$icon" class="size-3.5" />
    @endif

    {{ $slot }}
</span>
