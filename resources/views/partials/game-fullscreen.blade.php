{{-- Game shell helper (revisi 2026-12-10, keputusan Farhan "misi efisiensi"): put inside the game root, after the iframe.
     1. Full screen: asks the browser for full screen as soon as the game opens and again on the first tap inside the
        game (the iframe posts `skular:game-gesture`, since browsers only allow it after a user gesture), unless the
        mentee left full screen on purpose. Leaving the game (Keluar, wire:navigate, back) always returns to normal.
     2. Light loading: nothing is drawn while the game loads fast; a small loader in the Arena style appears only
        when loading takes longer than 0.7 s, and goes away on the iframe load or the game's `skular:game-ready`.
     3. Back guard: on a phone the edge swipe or back button used to leave the game by accident (and coming back fast
        left the joystick stuck). The first "back" now opens the game menu instead; a second "back" leaves for real.
     Expects: $title (game name). The game root listens for the `skular-game-menu` window event to open its menu. --}}

<div
    x-data="{
        slow: false,
        loaded: false,
        user_exited: false,
        menu_open: false,
        leaving: false,
        frame: null,
        enter() {
            if (this.leaving || this.user_exited || document.fullscreenElement) return;
            document.documentElement.requestFullscreen?.({ navigationUI: 'hide' })?.catch?.(() => {});
        },
        leave() {
            this.leaving = true;
            if (document.fullscreenElement) document.exitFullscreen?.()?.catch?.(() => {});
        },
        done() { this.loaded = true; this.slow = false; },
        onMessage(e) {
            if (e.origin !== window.location.origin) return;
            if (e.data?.type === 'skular:game-gesture') this.enter();
            if (e.data?.type === 'skular:game-ready') this.done();
        },
        onPop(e) {
            if (this.leaving || history.state?.skular_game_guard) return;
            e.stopImmediatePropagation();
            if (this.menu_open) { this.leave(); history.back(); return; }
            history.pushState({ ...(history.state ?? {}), skular_game_guard: true }, '');
            this.menu_open = true;
            setTimeout(() => { this.menu_open = false; }, 4000);
            window.dispatchEvent(new CustomEvent('skular-game-menu'));
        },
        onFullChange() {
            if (! document.fullscreenElement && ! this.leaving) this.user_exited = true;
        },
        init() {
            this.frame = this.$el.parentElement.querySelector('iframe');
            this.frame?.addEventListener('load', () => this.done(), { once: true });
            try { if (this.frame?.contentDocument?.readyState === 'complete' && this.frame.contentDocument.URL !== 'about:blank') this.done(); } catch (e) {}
            setTimeout(() => { if (! this.loaded) this.slow = true; }, 700);
            this._msg = (e) => this.onMessage(e);
            this._fs = () => this.onFullChange();
            this._nav = () => this.leave();
            this._pop = (e) => this.onPop(e);
            if (! history.state?.skular_game_guard) history.pushState({ ...(history.state ?? {}), skular_game_guard: true }, '');
            window.addEventListener('popstate', this._pop, true);
            window.addEventListener('message', this._msg);
            document.addEventListener('fullscreenchange', this._fs);
            document.addEventListener('livewire:navigating', this._nav);
            window.addEventListener('pagehide', this._nav);
            this.enter();
        },
        destroy() {
            this.leave();
            window.removeEventListener('message', this._msg);
            document.removeEventListener('fullscreenchange', this._fs);
            document.removeEventListener('livewire:navigating', this._nav);
            window.removeEventListener('pagehide', this._nav);
            window.removeEventListener('popstate', this._pop, true);
        },
    }"
    data-test="game-fullscreen"
>
    <div
        x-show="slow"
        x-cloak
        x-transition.opacity.duration.300ms
        class="pointer-events-none fixed inset-0 z-20 grid place-items-center content-center gap-4 bg-navy-dark font-display text-xs font-black tracking-[0.22em] text-white/80"
        role="status"
        data-test="game-loading"
    >
        <span class="sk-game-spin" aria-hidden="true"></span>
        <span>{{ \Illuminate\Support\Str::upper(__('Memuat :game…', ['game' => $title])) }}</span>
        <span class="sk-game-bar" aria-hidden="true"></span>
    </div>
</div>
