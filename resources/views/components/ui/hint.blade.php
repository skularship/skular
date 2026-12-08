{{-- Minimized note (revisi 2026-12-05, aturan "minimize by default"): a small "i" that opens one short line on tap.
     Use for any explanation, disclaimer, or price rule a mentee does not need to read first. Slot = the text. --}}
<span x-data="{ open: false }" {{ $attributes->class(['relative inline-flex align-middle']) }}>
    <button type="button" x-on:click="open = ! open" x-on:click.outside="open = false" data-sfx="none" class="-mx-1 grid size-8 place-items-center rounded-full text-zinc-400 hover:text-brand-teal-deep" aria-label="{{ __('Info') }}" x-bind:aria-expanded="open ? 'true' : 'false'">
        <x-icons.app-icon name="information-circle" class="size-4" />
    </button>
    <span x-show="open" x-cloak x-transition.opacity class="absolute bottom-full end-0 z-20 mb-1 w-56 rounded-xl bg-brand-ink px-3 py-2 text-[11px] leading-snug text-white shadow-lg" role="note">{{ $slot }}</span>
</span>
