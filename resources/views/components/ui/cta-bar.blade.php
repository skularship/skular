{{-- Sticky bottom action bar (port of the ESTAFET CtaBar): sits above the phone bottom nav, near the bottom on desktop.
     Revisi 2026-12-06: full width again; the floating Mentor/Laporkan buttons lift above it (resources/js/float-dock.js). --}}
<div {{ $attributes->class(['sticky bottom-24 z-20 mt-8 lg:bottom-4']) }}>
    <div class="flex items-center gap-3 rounded-[24px] border border-line bg-white/95 p-3 shadow-[0_12px_32px_-12px_rgb(90_61_0_/_0.25)]">
        {{ $slot }}
    </div>
</div>
