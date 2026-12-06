{{-- Anchor styled as a button (<x-actions.link-button>). Props: variant (primary/teal/dark/outline/filled/ghost), size (xs/sm/base|md/lg), icon, iconTrailing; href and other attributes pass through. Same shapes as <x-actions.button>. --}}
@props([
    'variant' => 'primary',
    'size' => 'base',
    'icon' => null,
    'iconTrailing' => null,
])

@php
    $sizeClasses = match ($size) {
        'xs' => 'h-8 rounded-xl px-3 text-[13px]',
        'sm' => 'h-10 rounded-xl px-4 text-sm',
        'lg' => 'h-14 rounded-2xl px-6 text-base',
        default => 'h-11 rounded-2xl px-5 text-[15px]',
    };

    $variantClasses = match ($variant) {
        'teal' => 'sk-btn-3d sk-btn--teal',
        'dark' => 'sk-btn-3d sk-btn--dark',
        'outline' => 'sk-btn-3d sk-btn--outline',
        'filled' => 'bg-brand-cream-deep text-brand-ink hover:bg-brand-sand/70',
        'ghost' => 'text-zinc-600 hover:bg-brand-cream-deep/80 hover:text-zinc-900',
        default => 'sk-btn-3d sk-btn--primary',
    };
@endphp

<a {{ $attributes->class([
    'inline-flex select-none items-center justify-center gap-2 whitespace-nowrap font-display font-extrabold',
    $sizeClasses,
    $variantClasses,
]) }}>
    @if (filled($icon))
        <x-icons.app-icon :name="$icon" class="size-4" />
    @endif

    {{-- display: contents (app.css): no layout of its own, except inside a CTA bar where it ellipsizes. --}}
    <span class="sk-btn-label">{{ $slot }}</span>

    @if (filled($iconTrailing))
        <x-icons.app-icon :name="$iconTrailing" class="size-4" />
    @endif
</a>
