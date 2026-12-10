{{-- Daftar stats row, Duolingo-style small pill: the streak only. Revisi 2026-12-10: XP and its level are no longer
     shown to mentees (same as the header Diamond badge, revisi 2026-12-09); XP is still recorded for the missions.
     Data: $journey. --}}
<span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 font-display text-sm font-extrabold text-coral-ink ring-1 ring-brand-line" title="{{ __('Hari beruntun kamu mencicil persiapan') }}" data-test="stat-streak">
    <x-icons.app-icon name="fire" variant="s" class="size-4 text-brand-orange" />
    <span class="num">{{ $journey->streak }}</span>
    <span class="sr-only">{{ __('hari beruntun') }}</span>
</span>
