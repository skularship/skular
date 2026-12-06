{{-- Phone game start (revisi 2026-12-06 malam, Farhan): on a touch phone the first tap goes full screen and locks
     landscape. Browsers only allow both after a tap, so a small cover asks for one; iOS (no orientation lock) gets a
     "putar HP" hint while it is held upright. Included inside the game page's Alpine root (needs toggleFull/full). --}}
<div
    x-data="{
        phone: window.matchMedia('(pointer: coarse)').matches && Math.min(screen.width, screen.height) < 820,
        upright: window.matchMedia('(orientation: portrait)').matches,
        started: false,
        async go() {
            this.started = true;
            try { await document.documentElement.requestFullscreen?.({ navigationUI: 'hide' }); } catch (e) {}
            try { await screen.orientation?.lock?.('landscape'); } catch (e) {}
            document.querySelector('iframe')?.focus();
        },
    }"
    x-init="window.matchMedia('(orientation: portrait)').addEventListener('change', (e) => upright = e.matches)"
    x-show="phone && (! started || upright)"
    x-cloak
    class="fixed inset-0 z-40 grid place-items-center bg-navy/90 p-6 text-center text-white"
    data-test="game-landscape"
>
    <div>
        <x-icons.app-icon name="device-phone-mobile" class="mx-auto size-12 rotate-90 motion-safe:animate-pulse" />
        <p class="mt-3 font-display text-lg font-black" x-text="started ? @js(__('Putar HP-mu ke samping ya')) : @js(__('Main layar penuh, posisi miring'))"></p>
        <button type="button" x-show="! started" x-on:click="go()" class="rounded-xl sk-btn-3d sk-btn--primary mt-4 px-6 py-3" data-sfx="next" data-test="game-landscape-start">{{ __('Mulai main') }}</button>
        <button type="button" x-show="started" x-on:click="upright = false" class="mt-4 text-sm font-bold text-white/70 underline" data-sfx="none">{{ __('Tetap tegak') }}</button>
    </div>
</div>
