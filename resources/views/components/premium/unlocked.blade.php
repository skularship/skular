{{-- "Pro kebuka" badge (revisi 2026-12-06): on a Pro feature that is open for this account, a shining badge and a
     wiggling padlock invite a tap; the padlock breaks and a full-screen "CONGRATS" plays once per feature and
     browser (fx.js skUnlock). Props: key (feature key), title (feature name). --}}
@props([
    'key',
    'title' => '',
])

<span
    {{ $attributes->class(['inline-flex items-center gap-1.5']) }}
    x-data="skUnlock(@js($key), @js($title))"
    data-test="pro-unlocked"
>
    <span class="sk-unlocked-badge inline-flex items-center gap-1 rounded-full sk-grad-sunrise px-2.5 py-0.5 font-display text-[0.6875rem] font-black text-brand-ink shadow-[0_2px_0_var(--color-brand-gold-edge)]">
        <x-icons.app-icon name="star" variant="s" class="size-3" />{{ __('Pro kebuka') }}
    </span>
    <button
        type="button"
        x-show="! broken"
        x-ref="lock"
        x-on:click="smash()"
        class="sk-unlock-lock relative size-7 rounded-full bg-brand-ink text-brand-amber"
        aria-label="{{ __('Pecahkan gembok :title', ['title' => $title]) }}"
        title="{{ __('Klik gemboknya!') }}"
        data-sfx="none"
    >
        <svg viewBox="0 0 24 24" class="size-4" fill="currentColor" aria-hidden="true">
            <path class="sk-unlock-lock__shackle" d="M8 10V7a4 4 0 0 1 8 0v3h-2V7a2 2 0 1 0-4 0v3H8Z" />
            <path class="sk-unlock-lock__left" d="M5 10h7v11H7a2 2 0 0 1-2-2v-9Z" />
            <path class="sk-unlock-lock__right" d="M12 10h7v9a2 2 0 0 1-2 2h-5V10Z" />
        </svg>
    </button>
</span>
