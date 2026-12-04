{{-- Wavy connector line (port of the ESTAFET WavyLine): a dashed warm track with a solid fill from the start.
     Props: progress (0-100), color, track (CSS colours), waves, amp, width, dashed. Decorative. --}}
@props([
    'progress' => 0,
    'color' => 'var(--color-gold)',
    'track' => 'var(--color-sand)',
    'waves' => 2,
    'amp' => 5,
    'width' => 3,
    'dashed' => true,
])

@php
    $segments = max(1, (int) $waves) * 2;
    $step = 100 / $segments;
    $mid = $amp + $width;
    $path = "M 0 {$mid}";

    for ($i = 0; $i < $segments; $i++) {
        $x0 = $i * $step;
        $x1 = $x0 + $step;
        $y = $mid + ($i % 2 === 0 ? -$amp : $amp);
        $cx = $x0 + $step / 2;
        $path .= " C {$cx} {$y}, {$cx} {$y}, {$x1} {$mid}";
    }

    $height = $amp * 2 + $width * 2;
    $fill = max(0, min(100, (int) $progress));
@endphp

<svg {{ $attributes->class(['block w-full shrink-0 overflow-visible']) }} style="height: {{ $height }}px" viewBox="0 0 100 {{ $height }}" preserveAspectRatio="none" aria-hidden="true">
    <path d="{{ $path }}" fill="none" stroke="{{ $track }}" stroke-width="{{ $width }}" @if ($dashed) stroke-dasharray="5 6" @endif stroke-linecap="round" vector-effect="non-scaling-stroke" />
    <path d="{{ $path }}" fill="none" stroke="{{ $color }}" stroke-width="{{ $width }}" stroke-linecap="round" vector-effect="non-scaling-stroke" pathLength="100" stroke-dasharray="100 100" stroke-dashoffset="{{ 100 - $fill }}" class="transition-[stroke-dashoffset] duration-1000 ease-out motion-reduce:transition-none" />
</svg>
