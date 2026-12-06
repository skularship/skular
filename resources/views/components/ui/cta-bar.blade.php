{{-- Sticky bottom action bar (port of the ESTAFET CtaBar): sits above the phone bottom nav, near the bottom on desktop.
     Revisi 2026-12-06: full width again; the floating Mentor/Laporkan buttons lift above it (resources/js/float-dock.js).
     QC mobile 2026-12-06: .sk-cta-bar (app.css) lets the buttons shrink and ellipsize on narrow phones instead of
     running off the right edge. --}}
<div {{ $attributes->class(['sk-cta-bar sticky bottom-24 z-20 mt-8 lg:bottom-4']) }}>
    <div class="flex items-center gap-2 rounded-[24px] border border-line bg-white/95 p-2 shadow-[0_12px_32px_-12px_rgb(90_61_0_/_0.25)] sm:gap-3 sm:p-3">
        {{ $slot }}
    </div>
</div>
