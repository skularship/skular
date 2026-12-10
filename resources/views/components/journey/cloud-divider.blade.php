{{-- Revisi 2026-12-10 (Farhan "awan lebih tebal & tegas, tetap fade"): bigger, denser clouds with a firmer underside,
     still fading out on every edge. Volumetric cloud divider of the Daftar path: 3 atmospheric depth planes (far mist, sculpted sunlit cumulus,
     near translucent wisps) drifting smoothly at parallax speeds, with a multi-stop cubic fade on top, bottom,
     and sides so there is never a hard cut edge. Motion stops under prefers-reduced-motion. Prop: label. --}}
@props([
    'label',
])

@php
    $uid = 'sk-cd-'.substr(md5((string) $label), 0, 6);
    $cumulus = 'M16 58C6 58 2 50 6 42C2 32 12 22 24 25C29 10 49 4 63 14C73 4 94 7 99 22C114 20 126 32 119 45C124 54 114 60 104 58Z';
    $wisp = 'M10 34C4 34 2 28 7 24C8 16 20 12 30 16C38 8 56 8 64 17C74 15 84 22 80 30C82 35 74 36 68 34Z';
@endphp

<div {{ $attributes->class(['sk-clouds sk-clouds--volumetric pointer-events-none']) }} data-test="path-clouds">
    {{-- Soft atmospheric mist bank so top & bottom blend seamlessly into the warm page surface. --}}
    <div class="sk-clouds__mist" aria-hidden="true"></div>

    {{-- Far layer: soft large translucent clouds moving slowly. --}}
    <div class="sk-clouds__layer sk-clouds__layer--far" aria-hidden="true">
        @foreach ([[178, 0], [146, 12], [190, 4], [158, 16], [170, 8]] as [$width, $top])
            <svg viewBox="0 0 130 66" class="shrink-0" style="width: {{ $width }}px; margin-top: {{ $top }}px">
                <defs>
                    <linearGradient id="{{ $uid }}-f{{ $loop->index }}" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#ffffff" />
                        <stop offset="64%" stop-color="var(--color-brand-cream-deep)" stop-opacity="0.96" />
                        <stop offset="100%" stop-color="var(--color-brand-teal-soft)" stop-opacity="0.8" />
                    </linearGradient>
                </defs>
                <path d="{{ $cumulus }}" fill="url(#{{ $uid }}-f{{ $loop->index }})" />
            </svg>
        @endforeach
    </div>

    {{-- Mid layer: sculpted cumulus with sunlit crown & soft teal-mist shadow underneath. --}}
    <div class="sk-clouds__layer sk-clouds__layer--back" aria-hidden="true">
        @foreach ([[156, 18], [128, 8], [168, 22], [138, 10], [150, 16], [132, 24]] as [$width, $top])
            <svg viewBox="0 0 130 66" class="shrink-0 drop-shadow-[0_8px_14px_rgb(28_95_115/0.16)]" style="width: {{ $width }}px; margin-top: {{ $top }}px">
                <defs>
                    <linearGradient id="{{ $uid }}-m{{ $loop->index }}" x1="0.2" y1="0" x2="0.4" y2="1">
                        <stop offset="0%" stop-color="#ffffff" />
                        <stop offset="62%" stop-color="#fdfbf4" />
                        <stop offset="100%" stop-color="var(--color-brand-teal-soft)" />
                    </linearGradient>
                </defs>
                <path d="{{ $cumulus }}" fill="url(#{{ $uid }}-m{{ $loop->index }})" />
            </svg>
        @endforeach
    </div>

    {{-- Front layer: delicate foreground wisps drifting faster for realistic depth parallax. --}}
    <div class="sk-clouds__layer sk-clouds__layer--front" aria-hidden="true">
        @foreach ([[168, 40], [130, 52], [176, 34], [142, 48]] as [$width, $top])
            <svg viewBox="0 0 90 40" class="shrink-0 drop-shadow-[0_10px_16px_rgb(28_95_115/0.14)]" style="width: {{ $width }}px; margin-top: {{ $top }}px">
                <defs>
                    <linearGradient id="{{ $uid }}-n{{ $loop->index }}" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#ffffff" />
                        <stop offset="100%" stop-color="var(--color-brand-cream-deep)" stop-opacity="0.96" />
                    </linearGradient>
                </defs>
                <path d="{{ $wisp }}" fill="url(#{{ $uid }}-n{{ $loop->index }})" />
            </svg>
        @endforeach
    </div>

    <p class="sk-clouds__label relative mx-auto w-fit max-w-[88%] truncate rounded-full border-2 border-white/90 bg-white/95 px-4 py-1.5 text-center font-display text-[0.8125rem] font-extrabold text-brand-teal-deep shadow-[0_4px_0_var(--color-brand-line),0_12px_24px_-10px_rgb(28_95_115/0.28)] backdrop-blur-sm">
        {{ $label }}
    </p>
</div>
