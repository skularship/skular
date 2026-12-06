{{-- Phone game start (revisi 2026-12-06 malam, Farhan): on a touch phone the first tap goes full screen and locks
     landscape. Browsers only allow both after a tap, so a small cover asks for one.
     QC mobile 2026-12-06: landscape games are never played upright. While a phone is held upright (iOS has no
     orientation lock, Android may refuse it) html[data-force-landscape] turns the whole game root ([data-game-root])
     sideways with CSS (app.css), so the game always runs in landscape. $force_landscape (default true) is false for
     games made for any orientation (Skular Bird): the cover then only asks for full screen. Included inside the game
     page's Alpine root. --}}
@php($force_landscape = $force_landscape ?? true)
<div
    x-data="{
        phone: window.matchMedia('(pointer: coarse)').matches && Math.min(screen.width, screen.height) < 820,
        landscape: @js($force_landscape),
        started: false,
        sync() {
            if (! this.landscape) {
                return;
            }
            const upright = window.matchMedia('(orientation: portrait)').matches;
            if (this.phone && upright) {
                document.documentElement.dataset.forceLandscape = '1';
            } else {
                delete document.documentElement.dataset.forceLandscape;
            }
        },
        async go() {
            this.started = true;
            try { await document.documentElement.requestFullscreen?.({ navigationUI: 'hide' }); } catch (e) {}
            if (this.landscape) {
                try { await screen.orientation?.lock?.('landscape'); } catch (e) {}
            }
            this.sync();
            document.querySelector('iframe')?.focus();
        },
        destroy() { delete document.documentElement.dataset.forceLandscape; },
    }"
    x-init="sync(); window.matchMedia('(orientation: portrait)').addEventListener('change', () => sync()); window.addEventListener('resize', () => sync())"
    x-show="phone && ! started"
    x-cloak
    class="absolute inset-0 z-40 grid place-items-center bg-navy/90 p-6 text-center text-white"
    data-test="game-landscape"
>
    <div>
        <x-icons.app-icon name="device-phone-mobile" @class(['mx-auto size-12 motion-safe:animate-pulse', 'rotate-90' => $force_landscape]) />
        <p class="mt-3 font-display text-lg font-black">{{ $force_landscape ? __('Main layar penuh, posisi miring') : __('Main layar penuh') }}</p>
        <button type="button" x-on:click="go()" class="rounded-xl sk-btn-3d sk-btn--primary mt-4 px-6 py-3" data-sfx="next" data-test="game-landscape-start">{{ __('Mulai main') }}</button>
    </div>
</div>
