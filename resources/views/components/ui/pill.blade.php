{{-- Pill/badge label (Nunito, fully rounded, sentence case). Props: variant (neutral/success/warning/danger/info/peach/brand/gold, ESTAFET tones goldsoft/navy/navysoft/coral/sky/leaf/honey/tangerine/white), icon. --}}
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
        'goldsoft' => 'bg-gold-light text-gold-deep',
        'navy' => 'bg-navy text-white',
        'navysoft' => 'bg-navy-soft text-navy',
        'coral' => 'bg-coral-soft text-coral-ink',
        'sky' => 'bg-sky-soft text-sky-ink',
        'leaf' => 'bg-leaf-soft text-leaf-ink',
        'honey' => 'bg-honey-soft text-honey-ink',
        'tangerine' => 'bg-tangerine-soft text-tangerine-ink',
        'white' => 'bg-white text-ink',
        default => 'bg-brand-cream-deep text-zinc-700',
    };
@endphp

<span {{ $attributes->class([
    'inline-flex min-h-7 items-center gap-1.5 whitespace-nowrap rounded-full px-3 py-1 font-display text-xs font-bold',
    $variantClasses,
]) }}>
    @if (filled($icon))
        <x-icons.app-icon :name="$icon" class="size-3.5" />
    @endif

    {{ $slot }}
</span>
