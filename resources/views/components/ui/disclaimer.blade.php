{{-- Folded disclaimer / long note (revisi 2026-12-05, Skular rule: long notes, explanations and disclaimers stay
     minimized behind a toggle). The text stays in the HTML (x-show), so it is still read by tests and screen readers
     can reach it after one tap. Props: text (string; the slot is used when empty), label (toggle text), align
     (center | start). --}}
@props([
    'text' => null,
    'label' => null,
    'align' => 'center',
])

<div x-data="{ open: false }" {{ $attributes->merge(['data-test' => 'disclaimer'])->class(['text-xs text-zinc-500', 'text-center' => $align === 'center']) }}>
    <button
        type="button"
        x-on:click="open = ! open"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        data-sfx="select"
        class="inline-flex min-h-7 items-center gap-1 rounded-full px-2.5 py-1 font-semibold text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-700"
    >
        <x-icons.app-icon name="information-circle" class="size-3.5" />
        <span>{{ $label ?? __('Disclaimer') }}</span>
        <x-icons.app-icon name="chevron-down" class="size-3 transition-transform" x-bind:class="open && 'rotate-180'" />
    </button>
    <p x-show="open" x-cloak x-transition.opacity class="mx-auto mt-1.5 max-w-2xl leading-relaxed">{{ filled($text) ? $text : $slot }}</p>
</div>
