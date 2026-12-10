{{-- Small hand-drawn doodle beside a Daftar node on wide screens (revisi 2026-12-10 malam, Farhan: "Daftar desktop
     jangan flat, fun, cute, elegan, ringan"). Pure SVG, transform-only float animation, hidden on phones, paused on
     lite devices and under reduced motion. Props: kind (0-5, cycles the doodles). --}}
@props(['kind' => 0])

@php
    $kind = ((int) $kind) % 6;
@endphp

<span {{ $attributes->class(['sk-doodle pointer-events-none absolute hidden lg:block']) }} aria-hidden="true">
    @switch($kind)
        @case(0)
            {{-- Sparkle --}}
            <svg viewBox="0 0 48 48" class="size-11" fill="none">
                <path d="M24 4c1.6 9.4 5.6 13.4 15 15-9.4 1.6-13.4 5.6-15 15-1.6-9.4-5.6-13.4-15-15 9.4-1.6 13.4-5.6 15-15Z" fill="var(--color-brand-amber)" />
                <circle cx="40" cy="38" r="3" fill="var(--color-brand-teal-light)" />
                <circle cx="9" cy="40" r="2" fill="var(--color-coral)" />
            </svg>
            @break
        @case(1)
            {{-- Little cloud --}}
            <svg viewBox="0 0 64 40" class="h-10 w-16" fill="none">
                <path d="M16 34h34a10 10 0 0 0 0-20 14 14 0 0 0-26-3A11 11 0 0 0 16 34Z" fill="white" stroke="var(--color-brand-line)" stroke-width="2.5" />
                <circle cx="27" cy="24" r="1.8" fill="var(--color-brand-ink)" />
                <circle cx="38" cy="24" r="1.8" fill="var(--color-brand-ink)" />
                <path d="M30 28.5c1.4 1.3 3.6 1.3 5 0" stroke="var(--color-coral)" stroke-width="2" stroke-linecap="round" />
            </svg>
            @break
        @case(2)
            {{-- Paper plane with a dotted trail --}}
            <svg viewBox="0 0 64 48" class="h-11 w-14" fill="none">
                <path d="M4 40c10-2 16-8 22-16" stroke="var(--color-brand-teal-light)" stroke-width="2.5" stroke-linecap="round" stroke-dasharray="1 6" />
                <path d="M28 20 60 6 46 40l-8-12-10-8Z" fill="var(--color-brand-teal)" />
                <path d="M38 28 60 6" stroke="white" stroke-width="2" stroke-linecap="round" />
            </svg>
            @break
        @case(3)
            {{-- Open book --}}
            <svg viewBox="0 0 56 44" class="h-10 w-14" fill="none">
                <path d="M28 10c-6-5-14-6-22-4v30c8-2 16-1 22 4 6-5 14-6 22-4V6c-8-2-16-1-22 4Z" fill="var(--color-coral-soft)" stroke="var(--color-coral)" stroke-width="2.5" stroke-linejoin="round" />
                <path d="M28 10v30" stroke="var(--color-coral)" stroke-width="2.5" />
                <path d="M12 16h9M12 22h9M35 16h9M35 22h7" stroke="var(--color-coral)" stroke-width="2" stroke-linecap="round" opacity=".55" />
            </svg>
            @break
        @case(4)
            {{-- Graduation cap --}}
            <svg viewBox="0 0 60 44" class="h-10 w-14" fill="none">
                <path d="M30 6 4 17l26 11 26-11L30 6Z" fill="var(--color-brand-ink)" />
                <path d="M14 22v10c4 4 10 6 16 6s12-2 16-6V22l-16 7-16-7Z" fill="var(--color-brand-teal-deep)" />
                <path d="M52 18v12" stroke="var(--color-brand-amber)" stroke-width="2.5" stroke-linecap="round" />
                <circle cx="52" cy="32" r="3" fill="var(--color-brand-amber)" />
            </svg>
            @break
        @default
            {{-- Tiny heart --}}
            <svg viewBox="0 0 44 40" class="size-9" fill="none">
                <path d="M22 36S4 25 4 13a9 9 0 0 1 18-3 9 9 0 0 1 18 3c0 12-18 23-18 23Z" fill="var(--color-coral)" />
                <path d="M12 12a4 4 0 0 1 4-3" stroke="white" stroke-width="2.5" stroke-linecap="round" opacity=".7" />
            </svg>
    @endswitch
</span>
