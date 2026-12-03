{{-- Rounded card container (.sk-card: radius 22px, warm hairline, soft shadow). Props: padding (none/sm/md/lg), variant (plain/amber/teal/peach/mint/rose/brand, solid soft tints), hover. --}}
@props([
    'padding' => 'md',
    'variant' => 'plain',
    'hover' => false,
])

@php
    $paddingClasses = match ($padding) {
        'none' => '',
        'sm' => 'p-4',
        'lg' => 'p-8',
        default => 'p-6',
    };

    // Each variant maps to a functional role instead of pure decoration.
    // Solid soft tints (no gradients); each maps to a functional role, not decoration.
    $variantClasses = match ($variant) {
        'amber' => 'border-brand-amber/45 bg-brand-amber-soft/70',
        'teal' => 'border-brand-teal/20 bg-brand-teal-soft/70',
        'peach' => 'border-brand-orange/25 bg-brand-peach-soft/70',
        'mint' => 'border-emerald-200/80 bg-brand-mint-soft/70',
        'rose' => 'border-red-200/70 bg-brand-rose-soft/70',
        'brand' => 'border-brand-line bg-brand-cream',
        default => 'border-brand-line bg-white',
    };
@endphp

<div {{ $attributes->class([
    'sk-card',
    $variantClasses,
    $paddingClasses,
    'sk-lift' => (bool) $hover,
]) }}>
    {{ $slot }}
</div>
