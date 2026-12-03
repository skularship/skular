{{-- One-off confetti rain for big wins (module done, scholarship chosen). Pure CSS, decorative, hidden with
     prefers-reduced-motion. Place it inside a `relative` container. Prop: sound (play the "success" SFX once;
     off by default so nothing sounds on a fresh page load). --}}
@props([
    'sound' => false,
])

@php
    // Skular palette only: amber, gold, orange, teal, teal light, peach.
    $colors = ['var(--color-brand-amber)', 'var(--color-brand-gold)', 'var(--color-brand-orange)', 'var(--color-brand-teal)', 'var(--color-brand-teal-light)', 'var(--color-brand-peach)'];
    $bits = [];

    foreach (range(0, 27) as $i) {
        $bits[] = [
            'left' => (($i * 37) % 100).'%',
            'delay' => (($i % 7) * 0.07).'s',
            'dx' => ((($i * 53) % 120) - 60).'px',
            'rot' => (($i * 97) % 360).'deg',
            'color' => $colors[$i % count($colors)],
            'width' => $i % 3 === 0 ? 10 : 6,
            'height' => $i % 3 === 0 ? 4 : 8,
        ];
    }
@endphp

<div
    {{ $attributes->class(['sk-confetti pointer-events-none absolute inset-x-0 top-0 z-10 h-72 overflow-hidden']) }}
    aria-hidden="true"
    @if ($sound) x-data x-init="$sfx('success')" @endif
>
    @foreach ($bits as $bit)
        <span style="left: {{ $bit['left'] }}; width: {{ $bit['width'] }}px; height: {{ $bit['height'] }}px; background: {{ $bit['color'] }}; --dx: {{ $bit['dx'] }}; --rot: {{ $bit['rot'] }}; animation-delay: {{ $bit['delay'] }};"></span>
    @endforeach
</div>
