{{-- Skular Arena (App\Livewire\Game\Arena, revisi 2026-12-07): the 3D battle game from public/games/arena fills the
     whole screen (layouts.fullscreen). A small overlay holds the exit, Diamond/EXP, top up, and the browser full-screen
     toggle; it folds into one button so it never covers the game HUD for long. The game reads and changes Diamond
     Skular only through ArenaWalletController (session auth). --}}

<div
    class="fixed inset-0 bg-navy"
    data-game-root
    x-effect="open ? (document.documentElement.dataset.gameMenu = '1') : delete document.documentElement.dataset.gameMenu"
    data-test="arena-page"
    x-data="{
        open: true,
        full: false,
        toggleFull() {
            const el = document.documentElement;
            if (document.fullscreenElement) { document.exitFullscreen?.(); } else { el.requestFullscreen?.().catch(() => {}); }
        },
        {{-- The game has its own music: the site ambient music pauses here and comes back on leaving. --}}
        destroy() { window.dispatchEvent(new CustomEvent('skular-audio-resume', { detail: { reason: 'arena' } })); },
    }"
    x-init="window.dispatchEvent(new CustomEvent('skular-audio-suspend', { detail: { reason: 'arena' } })); setTimeout(() => open = false, 6000); document.addEventListener('fullscreenchange', () => full = !! document.fullscreenElement)"
>
    <iframe
        src="{{ asset('games/arena/index.html') }}"
        title="{{ __('Skular Arena') }}"
        class="block h-dvh w-screen border-0"
        allow="fullscreen; autoplay"
        data-sfx="none"
        data-test="arena-frame"
        x-on:load="$el.focus()"
    ></iframe>

    @include('partials.game-landscape')

    <div class="pointer-events-none fixed start-2 top-2 z-30 flex items-start gap-2 sm:start-3 sm:top-3">
        <button
            type="button"
            x-on:click="open = ! open"
            data-sfx="none"
            class="sk-glass-dark pointer-events-auto grid size-10 place-items-center rounded-full text-white shadow-lg"
            x-bind:aria-expanded="open.toString()"
            aria-label="{{ __('Menu Arena') }}"
        >
            <x-icons.app-icon name="bars-3" class="size-5" x-show="! open" />
            <x-icons.app-icon name="x-mark" class="size-5" x-show="open" x-cloak />
        </button>

        <div x-show="open" x-transition.opacity.scale.origin.top.left class="sk-glass-dark pointer-events-auto flex flex-wrap items-center gap-2 rounded-[18px] p-1.5 pe-2 shadow-lg">
            <a href="{{ route('game.index') }}" wire:navigate data-sfx="back" class="inline-flex h-8 items-center gap-1.5 rounded-full bg-white/10 px-3 font-display text-xs font-black text-white hover:bg-white/20">
                <x-icons.app-icon name="arrow-left" class="size-4" /> {{ __('Keluar') }}
            </a>
            <span class="inline-flex h-8 items-center gap-1.5 rounded-full px-2 font-display text-xs font-black" data-test="arena-coins">
                <x-icons.diamond class="size-4" :glint="false" />
                <span class="num">{{ number_format($state['coins'], 0, ',', '.') }}</span> {{ __('Diamond') }}
            </span>
            <span class="inline-flex h-8 items-center gap-1.5 rounded-full px-2 font-display text-xs font-black">
                <x-icons.app-icon name="bolt" variant="s" class="size-4 text-tangerine" />
                <span class="num">{{ number_format($state['xp'], 0, ',', '.') }}</span> EXP
            </span>
            @if (config('pricing.enabled'))
                <a href="{{ route('premium').'#diamond' }}" wire:navigate data-test="arena-topup" class="inline-flex h-8 items-center gap-1 rounded-full bg-honey px-3 font-display text-xs font-black text-ink">
                    <x-icons.app-icon name="plus" class="size-3.5" /> {{ __('Isi Diamond') }}
                </a>
            @endif
            <button type="button" x-on:click="toggleFull()" data-sfx="none" class="inline-flex h-8 items-center gap-1.5 rounded-full bg-white/10 px-3 font-display text-xs font-black text-white hover:bg-white/20">
                <x-icons.app-icon name="arrows-pointing-out" class="size-4" x-show="! full" />
                <x-icons.app-icon name="arrows-pointing-in" class="size-4" x-show="full" x-cloak />
                <span x-text="full ? @js(__('Keluar layar penuh')) : @js(__('Layar penuh'))"></span>
            </button>
            <p class="basis-full px-2 pb-0.5 text-[10px] leading-snug text-white/60">
                {{ __('Main sampai selesai dapat EXP.', [
                    'n' => (int) config('coins.arena.xp_matches_per_day', 5),
                    'free' => (int) config('coins.arena.daily_free_coins', 60),
                ]) }}
            </p>
        </div>
    </div>
</div>
