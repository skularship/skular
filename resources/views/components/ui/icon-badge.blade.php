{{-- Icon inside a tinted rounded square. Props: icon, tone (amber/teal/peach/mint/rose), size (sm/md/lg), solid (gold fill). --}}
@props([
    'icon',
    'tone' => 'amber',
    'size' => 'md',
    'solid' => false,
])

@php
    $sizeClasses = match ($size) {
        'sm' => 'size-8 rounded-xl',
        'lg' => 'size-14 rounded-2xl',
        default => 'size-11 rounded-2xl',
    };

    $iconSize = match ($size) {
        'sm' => 'size-4',
        'lg' => 'size-7',
        default => 'size-5',
    };

    $toneClasses = match ($tone) {
        'teal' => 'bg-brand-teal-soft text-brand-teal',
        'peach' => 'bg-brand-peach-soft text-brand-orange',
        'mint' => 'bg-brand-mint-soft text-emerald-700',
        'rose' => 'bg-brand-rose-soft text-red-600',
        default => 'bg-brand-amber-soft text-brand-gold',
    };
@endphp

<span {{ $attributes->class([
    'inline-flex shrink-0 items-center justify-center',
    $sizeClasses,
    $solid ? 'bg-brand-gold text-brand-ink shadow-[0_3px_0_0_var(--color-brand-gold-edge)]' : $toneClasses,
]) }}>
    <x-icons.app-icon :name="$icon" class="{{ $iconSize }}" />
</span>
