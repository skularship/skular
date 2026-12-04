{{-- Folded panel (revisi 2026-12-04 malam): extra explanations stay closed so pages stay clean; one tap opens
     them. Only opacity/transform are animated, and the content stays in the HTML.
     Props: title, icon (heroicon), open (start open), tone (sunrise | ocean | leaf | coral | mist). --}}
@props([
    'title',
    'icon' => 'light-bulb',
    'open' => false,
    'tone' => 'sunrise',
])

<div x-data="{ open: @js((bool) $open) }" {{ $attributes->class(['rounded-[20px] border border-brand-line bg-white']) }}>
    <button
        type="button"
        x-on:click="open = ! open"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        data-sfx="select"
        class="flex w-full items-center gap-3 rounded-[20px] px-4 py-3 text-start transition-colors hover:bg-brand-cream/60"
    >
        <span @class(['grid size-8 shrink-0 place-items-center rounded-xl', 'sk-grad-'.$tone, 'text-white' => $tone !== 'sunrise' && $tone !== 'mist', 'text-brand-ink' => $tone === 'sunrise' || $tone === 'mist']) aria-hidden="true">
            <x-icons.app-icon :name="$icon" variant="s" class="size-4" />
        </span>
        <span class="min-w-0 flex-1 font-display text-[0.9375rem] leading-snug font-extrabold text-brand-ink">{{ $title }}</span>
        <x-icons.app-icon name="chevron-down" class="size-4 shrink-0 text-zinc-400 transition-transform duration-200" x-bind:class="open && 'rotate-180'" />
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition duration-200 ease-out"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition duration-150 ease-in"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="px-4 pb-4 text-[0.9375rem] leading-relaxed text-zinc-700"
    >
        {{ $slot }}
    </div>
</div>
