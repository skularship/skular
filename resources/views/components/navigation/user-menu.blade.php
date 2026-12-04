{{-- Avatar dropdown user menu. Prop: showName. --}}
@props([
    'showName' => true,
])

@php
    $user = auth()->user();
@endphp

@unless ($showName)
    {{-- Mobile header: the button sits at the top edge, so the menu opens downward. --}}
    <div
        x-data="{ open: false }"
        x-on:click.outside="open = false"
        x-on:keydown.escape.window="open = false"
        class="relative"
    >
        <button
            type="button"
            x-on:click="open = ! open"
            aria-haspopup="true"
            x-bind:aria-expanded="open"
            aria-label="{{ __('Menu profil') }}"
            class="group relative flex size-10 items-center justify-center rounded-xl transition hover:bg-white/60"
        >
            <x-display.avatar :initials="$user->initials()" :name="$user->name" />
            @if (config('pricing.enabled') && $user->hasPro())
                <span class="absolute -top-0.5 -end-0.5 grid size-4 place-items-center rounded-full sk-grad-sunrise text-brand-ink ring-2 ring-white" title="{{ __('Pro') }}"><x-icons.app-icon name="star" variant="s" class="size-2.5" /></span>
            @endif
        </button>

        <div
            x-show="open"
            x-cloak
            x-transition
            x-transition.origin.top.right
            class="absolute end-0 top-full z-60 mt-2 min-w-64 rounded-2xl border border-brand-line bg-white p-1.5 shadow-[0_22px_50px_-24px_rgb(27_27_24/0.4)]"
        >
            <x-navigation.user-menu-items :on-click-string="'open = false'" />
        </div>
    </div>
@endunless

@if ($showName)
    {{-- Sidebar: the button sits at the bottom edge, so the menu must open upward to avoid clipping. --}}
    <div
        x-data="{ open: false }"
        x-on:click.outside="open = false"
        x-on:keydown.escape.window="open = false"
        class="relative"
    >
        <button
            type="button"
            x-on:click="open = ! open"
            data-test="sidebar-menu-button"
            aria-haspopup="true"
            x-bind:aria-expanded="open"
            class="group flex w-full items-center rounded-xl p-1.5 transition hover:bg-white/45"
        >
            <x-display.avatar :initials="$user->initials()" :name="$user->name" />

            <span class="mx-2 flex min-w-0 flex-1 items-center gap-1.5 text-start font-display text-sm font-bold text-zinc-700 group-hover:text-brand-ink">
                <span class="truncate">{{ $user->name }}</span>
                <x-premium.plan-badge :user="$user" />
            </span>

            <span class="flex size-8 shrink-0 items-center justify-center text-zinc-400 transition group-hover:text-zinc-800">
                <x-icons.app-icon name="chevron-down" variant="m" class="size-4 transition-transform duration-200" x-bind:class="open ? 'rotate-180' : ''" />
            </span>
        </button>

        <div
            x-show="open"
            x-cloak
            x-transition
            x-transition.origin.bottom.left
            class="absolute start-0 bottom-full z-60 mb-2 min-w-64 rounded-2xl border border-brand-line bg-white p-1.5 shadow-[0_22px_50px_-24px_rgb(27_27_24/0.4)]"
        >
            <x-navigation.user-menu-items :on-click-string="'open = false'" />
        </div>
    </div>
@endif
