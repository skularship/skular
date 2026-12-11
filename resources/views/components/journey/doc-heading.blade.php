{{-- Section heading of the "Profil Diri ala Skular" sheet (revisi 2026-12-11): a small numbered sticker and the
     title with a wavy underline. Props: number, title. --}}
@props(['number', 'title'])

<h2 {{ $attributes->class(['flex items-center gap-2.5']) }}>
    <span class="num grid size-7 shrink-0 rotate-[-6deg] place-items-center rounded-lg bg-coral font-display text-xs font-black text-white shadow-[0_2px_0_var(--color-coral-ink)]">{{ $number }}</span>
    <span class="relative font-display text-base font-black text-brand-ink">
        {{ $title }}
        <svg viewBox="0 0 60 6" preserveAspectRatio="none" class="absolute -bottom-1.5 left-0 h-1.5 w-full text-brand-gold" aria-hidden="true"><path d="M0 3 Q5 0 10 3 T20 3 T30 3 T40 3 T50 3 T60 3" fill="none" stroke="currentColor" stroke-width="2" /></svg>
    </span>
</h2>
