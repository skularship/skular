{{-- Landing call-to-action link (<x-landing.cta>), ESTAFET 3D button shape with solid brand colors. At least 44px
     tall, presses down on click, visible keyboard focus. Props: variant (primary/quiet/inverse), size (base/lg),
     iconTrailing. "inverse" is for dark panels. --}}
@props([
    'variant' => 'primary',
    'size' => 'base',
    'iconTrailing' => null,
])

@php
    $sizeClasses = match ($size) {
        'lg' => 'h-14 px-6 text-base',
        default => 'min-h-11 px-5 text-sm',
    };

    $variantClasses = match ($variant) {
        'quiet' => 'sk-btn-3d sk-btn--outline',
        'inverse' => 'border-2 border-white/40 text-white transition-colors hover:border-brand-amber hover:text-brand-amber',
        default => 'sk-btn-3d sk-btn--primary',
    };
@endphp

<a {{ $attributes->class([
    'relative inline-flex select-none items-center justify-center gap-2 rounded-2xl font-display font-extrabold whitespace-nowrap',
    $sizeClasses,
    $variantClasses,
]) }}>
    {{ $slot }}

    @if (filled($iconTrailing))
        <x-icons.app-icon :name="$iconTrailing" class="size-4" />
    @endif
</a>
