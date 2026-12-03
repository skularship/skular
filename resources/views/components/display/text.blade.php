{{-- Body text paragraph/span. Props: inline, variant, color, size. --}}
@props([
    'inline' => false,
    'variant' => null,
    'color' => null,
    'size' => null,
])

@php
    $sizeClasses = match ($size) {
        'xl' => 'text-lg',
        'lg' => 'text-base',
        'sm' => 'text-xs',
        default => 'text-sm',
    };

    $colorClasses = match ($color) {
        'red' => 'text-red-600',
        'green' => 'text-green-600',
        'lime' => 'text-lime-600',
        'amber' => 'text-amber-600',
        default => match ($variant) {
            'strong' => 'text-zinc-800',
            'subtle' => 'text-zinc-400',
            default => 'text-zinc-500',
        },
    };
@endphp

@if ($inline)
    <span {{ $attributes->class(['font-normal', $sizeClasses, $colorClasses]) }}>{{ $slot }}</span>
@else
    <p {{ $attributes->class(['font-normal', $sizeClasses, $colorClasses]) }}>{{ $slot }}</p>
@endif
