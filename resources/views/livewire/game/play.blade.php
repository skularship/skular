{{-- Fullscreen launcher for Skular Arcade games (Skular Bird, Skular Run, Skular vs Zombie). --}}
<div
    class="fixed inset-0 bg-navy"
    {{-- Above the in-flow cookie banner (z-60) so "Menu Game" (Keluar) is always reachable; inline so it also beats the landscape rule. --}}
    style="z-index: 61"
    data-game-root
    x-effect="open ? (document.documentElement.dataset.gameMenu = '1') : delete document.documentElement.dataset.gameMenu"
    data-test="arcade-page-{{ $slug }}"
    x-data="{
        open: false,
        full: false,
        diamonds: {{ (int) $state['diamonds'] }},
        xp: {{ (int) $state['xp'] }},
        toggleFull() {
            const el = document.documentElement;
            if (document.fullscreenElement) { document.exitFullscreen?.(); } else { el.requestFullscreen?.().catch(() => {}); }
        },
        destroy() { window.dispatchEvent(new CustomEvent('skular-audio-resume', { detail: { reason: 'arcade' } })); },
    }"
    x-init="
        window.dispatchEvent(new CustomEvent('skular-audio-suspend', { detail: { reason: 'arcade' } }));
        document.addEventListener('fullscreenchange', () => full = !! document.fullscreenElement);
        window.addEventListener('message', (e) => {
            if (e.origin !== window.location.origin || e.data?.type !== 'skular:arcade-wallet') return;
            if (typeof e.data.diamonds === 'number') diamonds = e.data.diamonds;
            if (typeof e.data.xp === 'number') xp = e.data.xp;
        });
    "
>
    <iframe
        src="{{ asset($asset_path) }}"
        title="{{ $title }}"
        class="block h-dvh w-screen border-0"
        allow="fullscreen; autoplay"
        data-sfx="none"
        data-test="arcade-frame"
        x-on:load="$el.focus()"
    ></iframe>

    @include('partials.game-landscape', ['force_landscape' => $landscape])

    <div class="pointer-events-none fixed start-2 top-2 z-[90] flex items-start gap-2 sm:start-3 sm:top-3">
        <button
            type="button"
            x-on:click="open = ! open"
            data-sfx="none"
            class="sk-glass-dark pointer-events-auto grid size-10 place-items-center rounded-full text-white shadow-lg"
            x-bind:aria-expanded="open.toString()"
            aria-label="{{ __('Menu Game') }}"
        >
            <x-icons.app-icon name="bars-3" class="size-5" x-show="! open" />
            <x-icons.app-icon name="x-mark" class="size-5" x-show="open" x-cloak />
        </button>

        <div x-show="open" x-cloak x-transition.opacity.scale.origin.top.left class="sk-glass-dark pointer-events-auto flex flex-wrap items-center gap-2 rounded-[18px] p-1.5 pe-2 shadow-lg">
            <a href="{{ route('game.index') }}" wire:navigate data-sfx="back" class="inline-flex h-8 items-center gap-1.5 rounded-full bg-white/10 px-3 font-display text-xs font-black text-white hover:bg-white/20">
                <x-icons.app-icon name="arrow-left" class="size-4" /> {{ __('Keluar') }}
            </a>
            <span class="inline-flex h-8 items-center gap-1.5 rounded-full px-2 font-display text-xs font-black text-white" data-test="arcade-diamonds">
                <x-icons.diamond class="size-4" :glint="false" />
                <span class="num" x-text="Number(diamonds).toLocaleString('id-ID')">{{ number_format($state['diamonds'], 0, ',', '.') }}</span> {{ __('Diamond') }}
            </span>
            <span class="inline-flex h-8 items-center gap-1.5 rounded-full px-2 font-display text-xs font-black text-white">
                <x-icons.app-icon name="bolt" variant="s" class="size-4 text-tangerine" />
                <span class="num" x-text="Number(xp).toLocaleString('id-ID')">{{ number_format($state['xp'], 0, ',', '.') }}</span> EXP
            </span>
            @if (config('pricing.enabled'))
                <a href="{{ route('premium').'#diamond' }}" wire:navigate class="inline-flex h-8 items-center gap-1 rounded-full bg-honey px-3 font-display text-xs font-black text-ink">
                    <x-icons.app-icon name="plus" class="size-3.5" /> {{ __('Isi Diamond') }}
                </a>
            @endif
            <button type="button" x-on:click="toggleFull()" data-sfx="none" class="inline-flex h-8 items-center gap-1.5 rounded-full bg-white/10 px-3 font-display text-xs font-black text-white hover:bg-white/20">
                <x-icons.app-icon name="arrows-pointing-out" class="size-4" x-show="! full" />
                <x-icons.app-icon name="arrows-pointing-in" class="size-4" x-show="full" x-cloak />
                <span x-text="full ? @js(__('Keluar layar penuh')) : @js(__('Layar penuh'))"></span>
            </button>
        </div>
    </div>
</div>
