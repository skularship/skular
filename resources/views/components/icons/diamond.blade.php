{{-- Diamond Skular (revisi 2026-12-08): a brilliant-cut gem drawn from brand teal tokens, one tone per facet so it reads
     as cut glass at any size, plus a small glint that twinkles (.sk-diamond__glint, off under reduced motion).
     Revisi 2026-12-05 (perf): the facet gleam only runs on glinting diamonds ([data-gleam]) and pauses off screen.
     Props: glint (bool, default true). Size it with a class, e.g. <x-icons.diamond class="size-5" />. --}}
@props(['glint' => true])

<svg viewBox="0 0 32 32" aria-hidden="true" @if ($glint) data-gleam @endif {{ $attributes->class(['sk-diamond shrink-0']) }}>
    <polygon class="sk-diamond__facet" style="--f-delay: 0s" points="3,12 9,5 12,12" fill="var(--color-brand-teal-light)" />
    <polygon class="sk-diamond__facet" style="--f-delay: 0.18s" points="9,5 16,5 12,12" fill="var(--color-brand-teal-soft)" />
    <polygon class="sk-diamond__facet" style="--f-delay: 0.36s" points="12,12 16,5 20,12" fill="#fff" />
    <polygon class="sk-diamond__facet" style="--f-delay: 0.54s" points="16,5 23,5 20,12" fill="var(--color-brand-teal-soft)" />
    <polygon class="sk-diamond__facet" style="--f-delay: 0.72s" points="23,5 29,12 20,12" fill="var(--color-brand-teal)" />
    <polygon class="sk-diamond__facet" style="--f-delay: 0.25s" points="3,12 12,12 16,29" fill="var(--color-brand-teal)" />
    <polygon class="sk-diamond__facet" style="--f-delay: 0.45s" points="12,12 20,12 16,29" fill="var(--color-brand-teal-light)" />
    <polygon class="sk-diamond__facet" style="--f-delay: 0.65s" points="20,12 29,12 16,29" fill="var(--color-brand-teal-deep)" />
    <polygon points="3,12 9,5 23,5 29,12 16,29" fill="none" stroke="var(--color-brand-teal-deep)" stroke-width="1.1" stroke-linejoin="round" />
    <path d="M3 12h26" stroke="var(--color-brand-teal-deep)" stroke-width=".6" opacity=".55" />
    @if ($glint)
        <path class="sk-diamond__glint" d="M25 1.5l.9 2.6 2.6.9-2.6.9-.9 2.6-.9-2.6-2.6-.9 2.6-.9z" fill="#fff" stroke="var(--color-brand-teal-light)" stroke-width=".4" />
    @endif
</svg>
