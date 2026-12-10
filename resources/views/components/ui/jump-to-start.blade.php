{{-- Jump to the start button (revisi 2026-12-10, Farhan): Try Out, Tes IQ and other practice intros are long on a
     phone, and "Mulai" sits at the very bottom. A small floating pill scrolls straight to the element with the
     target id and hides itself while that element is already on screen.
     Props: target (element id without #), label. --}}
@props(['target' => 'mulai', 'label' => null])

<div
    x-data="{
        away: false,
        init() {
            const el = document.getElementById(@js($target));
            if (! el || ! ('IntersectionObserver' in window)) { return; }
            const watch = new IntersectionObserver(([entry]) => { this.away = ! entry.isIntersecting; }, { threshold: 0.4 });
            watch.observe(el);
            this.$cleanup?.(() => watch.disconnect());
        },
        go() {
            const el = document.getElementById(@js($target));
            el?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center' });
        },
    }"
    x-show="away"
    x-cloak
    x-transition.opacity
    class="pointer-events-none fixed inset-x-0 bottom-[calc(env(safe-area-inset-bottom)+5.25rem)] z-30 flex justify-center lg:bottom-6"
    data-test="jump-to-start"
>
    <button
        type="button"
        x-on:click="go()"
        data-sfx="next"
        class="sk-btn-3d sk-btn--primary pointer-events-auto inline-flex h-11 items-center gap-1.5 rounded-full px-4 font-display text-sm font-black shadow-lg"
    >
        <x-icons.app-icon name="arrow-down" class="size-4" />
        {{ $label ?? __('Ke tombol Mulai') }}
    </button>
</div>
