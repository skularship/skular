{{-- Volumetric atmospheric cloud veil (Coming Soon / locked Pro previews): multi-layered sculpted clouds + smooth
     radial mist fading organically at the top and edges instead of flat circular bubbles. Place inside a
     `relative overflow-hidden` box. Props: full (cover the whole box). --}}
@props(['full' => false])

@php
    $bank = 'M0 90 L0 58 Q18 32 46 42 Q66 12 104 26 Q132 4 170 24 Q202 10 232 34 Q264 16 296 36 Q326 22 356 44 Q380 34 400 54 L400 90 Z';
@endphp

<span {{ $attributes->class(['sk-veil sk-veil--volumetric', 'sk-veil--full' => $full]) }} aria-hidden="true">
    <span class="sk-veil__mist"></span>
    <svg class="sk-veil__bank sk-veil__bank--far" viewBox="0 0 400 90" preserveAspectRatio="none">
        <defs>
            <linearGradient id="sk-veil-g-far" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#ffffff" stop-opacity="0.72" />
                <stop offset="55%" stop-color="var(--color-brand-teal-soft)" stop-opacity="0.62" />
                <stop offset="100%" stop-color="#ffffff" stop-opacity="0.95" />
            </linearGradient>
        </defs>
        <path d="{{ $bank }}" fill="url(#sk-veil-g-far)" />
    </svg>
    <svg class="sk-veil__bank sk-veil__bank--mid" viewBox="0 0 400 90" preserveAspectRatio="none">
        <defs>
            <linearGradient id="sk-veil-g-mid" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#ffffff" stop-opacity="0.94" />
                <stop offset="62%" stop-color="#fdfaef" stop-opacity="0.95" />
                <stop offset="100%" stop-color="#ffffff" stop-opacity="1" />
            </linearGradient>
        </defs>
        <path d="{{ $bank }}" fill="url(#sk-veil-g-mid)" />
    </svg>
    <svg class="sk-veil__bank sk-veil__bank--near" viewBox="0 0 400 90" preserveAspectRatio="none">
        <path d="{{ $bank }}" fill="#ffffff" fill-opacity="0.92" />
    </svg>
    <span class="sk-veil__puff"></span>
    <span class="sk-veil__puff"></span>
    <span class="sk-veil__puff"></span>
    <span class="sk-veil__puff"></span>
</span>
