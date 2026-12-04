{{-- Cloud divider of the Daftar path (revisi 2026-12-04 malam): soft clouds drifting slowly, fading at the top and
     bottom, that separate the shared story steps from the steps of one scholarship. The path line runs behind them.
     Decorative; the label is the only content. Motion stops with prefers-reduced-motion. Prop: label. --}}
@props([
    'label',
])

@php
    $cloud = 'M26 52C12 52 6 42 10 34C4 24 14 14 26 18C30 6 48 2 58 12C66 2 86 4 90 18C104 16 114 28 108 38C114 48 104 54 96 52Z';
@endphp

<div {{ $attributes->class(['sk-clouds pointer-events-none']) }} data-test="path-clouds">
    <div class="sk-clouds__layer sk-clouds__layer--back" aria-hidden="true">
        @foreach ([[96, 14], [70, 2], [110, 20], [80, 6], [92, 12]] as [$width, $top])
            <svg viewBox="0 0 120 60" class="shrink-0 fill-brand-cream-deep" style="width: {{ $width }}px; margin-top: {{ $top }}px"><path d="{{ $cloud }}" /></svg>
        @endforeach
    </div>
    <div class="sk-clouds__layer sk-clouds__layer--front" aria-hidden="true">
        @foreach ([[120, 44], [88, 60], [132, 40], [100, 56]] as [$width, $top])
            <svg viewBox="0 0 120 60" class="shrink-0 fill-white stroke-brand-line" stroke-width="1.5" style="width: {{ $width }}px; margin-top: {{ $top }}px"><path d="{{ $cloud }}" /></svg>
        @endforeach
    </div>

    <p class="sk-clouds__label relative mx-auto w-fit max-w-[88%] truncate rounded-full border-2 border-brand-line bg-white px-4 py-1.5 text-center font-display text-[0.8125rem] font-extrabold text-brand-teal-deep shadow-[0_3px_0_var(--color-brand-line)]">
        {{ $label }}
    </p>
</div>
