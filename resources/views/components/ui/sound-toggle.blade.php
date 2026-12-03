{{-- Sound effects on/off (resources/js/sfx.js, Alpine "skularSoundToggle"). The choice is stored in the
     browser; every toggle on the page stays in sync. Prop: compact (icon-only square for the phone header). --}}
@props([
    'compact' => false,
])

<button
    type="button"
    x-data="skularSoundToggle"
    x-on:click="toggle()"
    x-bind:aria-pressed="(! muted).toString()"
    x-bind:aria-label="muted ? @js(__('Nyalakan suara')) : @js(__('Matikan suara'))"
    data-sfx="none"
    data-test="sound-toggle"
    {{ $attributes->class([
        'inline-flex shrink-0 items-center justify-center gap-1.5 font-display text-xs font-bold transition-colors',
        'size-10 rounded-xl border border-brand-line bg-white text-brand-ink hover:bg-brand-cream' => $compact,
        'h-8 rounded-xl px-2.5 text-zinc-500 hover:bg-white/60 hover:text-zinc-800' => ! $compact,
    ]) }}
>
    <x-icons.app-icon name="speaker-wave" x-show="! muted" @class(['size-[1.05rem]' => $compact, 'size-3.5' => ! $compact]) />
    <x-icons.app-icon name="speaker-x-mark" x-show="muted" x-cloak @class(['size-[1.05rem]' => $compact, 'size-3.5' => ! $compact]) />

    @unless ($compact)
        <span x-text="muted ? @js(__('Suara mati')) : @js(__('Suara'))">{{ __('Suara') }}</span>
    @endunless
</button>
