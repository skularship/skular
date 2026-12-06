{{-- Voucher wallet & Interactive Multi-Mode Lucky Draw inside the Toko price card (signed-in mentees only).
     1. "Voucher kamu": usable vouchers as radio chips (best first) with their expiry; picking one drops a referral code.
     2. "Klaim kode": a code published by the team.
     3. "Lucky Draw Skular": 4 interactive mini-games inspired by MLBB / Free Fire / Duolingo (Tap Cepat, Tahan Aura,
        Tepat Waktu, Tebak Peti 3D). Extra discount stacks with voucher & referral! Outcome is ALWAYS drawn securely on
        the server (VoucherService::spin), odds are listed transparently, and reduced-motion skips heavy effects. --}}
@use('App\Support\Rupiah')

<div id="voucher" class="mt-4 flex scroll-mt-24 flex-col gap-3 rounded-2xl border-2 border-dashed border-brand-orange/40 bg-brand-peach-soft/40 p-3.5" data-test="premium-vouchers">
    <div class="flex items-center justify-between gap-2">
        <p class="flex items-center gap-1.5 font-display text-sm font-black text-brand-ink"><x-icons.app-icon name="ticket" class="size-4 text-brand-orange" />{{ __('Voucher kamu') }}</p>
        @if ($picked_voucher)
            <button type="button" wire:click="useVoucher" class="text-xs font-bold text-zinc-500 hover:text-brand-ink">{{ __('Lepas') }}</button>
        @endif
    </div>

    @if ($wallet->isNotEmpty())
        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('Pilih voucher') }}">
            @foreach ($wallet as $voucher)
                @php $on = $picked_voucher?->id === $voucher->id; @endphp
                <button
                    type="button"
                    role="radio"
                    aria-checked="{{ $on ? 'true' : 'false' }}"
                    wire:click="useVoucher({{ $voucher->id }})"
                    data-sfx="select"
                    @class(['relative flex flex-col items-start rounded-xl border-2 px-3 py-1.5 text-start transition active:scale-95', 'border-brand-orange bg-white shadow-[0_3px_0_var(--color-brand-orange)]' => $on, 'border-brand-line bg-white/70 hover:-translate-y-0.5 hover:border-brand-orange/50' => ! $on])
                    data-test="voucher-{{ $voucher->id }}"
                >
                    <span class="num font-display text-base font-black text-brand-orange">{{ $voucher->percent }}%</span>
                    <span class="text-[0.6875rem] font-semibold text-zinc-500">
                        {{ $voucher->expires_at ? __('s.d. :time', ['time' => $voucher->expires_at->locale('id')->translatedFormat('j M, H:i')]) : __('tanpa batas') }}
                    </span>
                </button>
            @endforeach
        </div>
        @if ($picked_voucher && $voucher_discount > 0 && $current)
            <p class="text-sm font-semibold text-brand-teal-deep" data-test="voucher-ok">{{ __('Diskon voucher :amount. Total jadi :total.', ['amount' => Rupiah::format($voucher_discount), 'total' => Rupiah::format($current->amount - $voucher_discount)]) }}</p>
        @endif
    @else
        <p class="text-xs text-zinc-600">{{ __('Belum ada voucher.') }}</p>
    @endif

    <p class="-mb-1 flex items-center gap-1 text-xs font-bold text-zinc-600">
        {{ __('Kode diskon') }}
        {{-- Revisi 2026-12-06: minimized; the first tap also brings a surprise voucher (once per account). --}}
        <x-ui.hint x-on:click="if (open) { $wire.surpriseVoucher() }" data-test="voucher-code-info">{{ __('Kode diskon dibagikan tim Skular lewat Instagram, event, email, dan lonceng notifikasi. Kadang juga datang tiba-tiba, jadi sering mampir ya.') }}</x-ui.hint>
    </p>
    <form wire:submit="claimVoucher" class="flex gap-2">
        <label for="voucher-code" class="sr-only">{{ __('Kode voucher') }}</label>
        <input id="voucher-code" type="text" wire:model="voucher_code" maxlength="40" autocomplete="off" placeholder="{{ __('Punya kode voucher?') }}" class="sk-field h-10 min-w-0 flex-1 px-3 text-sm uppercase" />
        <x-actions.button type="submit" size="sm" variant="outline" loading="send">{{ __('Klaim') }}</x-actions.button>
    </form>
    @error('voucher') <p class="text-xs font-semibold text-red-600" data-test="voucher-error">{{ $message }}</p> @enderror

    {{-- Interactive 4-Mode Lucky Draw Skular --}}
    @php
        $weights = (array) config('voucher.spin_weights', []);
        $weight_total = max(1, array_sum($weights));
        $tier_of = fn (int $percent): string => $percent <= 0 ? 'zonk' : ($percent >= 12 ? 'legend' : ($percent >= 10 ? 'epic' : 'rare'));
        $tier_names = ['zonk' => __('Zonk'), 'rare' => __('Rare'), 'epic' => __('Epic'), 'legend' => __('LEGENDARY')];
        $gacha_modes = [
            ['id' => 'tap', 'label' => __('Tap Cepat'), 'hint' => __('Spam tap orb sampai OVERDRIVE!')],
            ['id' => 'hold', 'label' => __('Tahan Aura'), 'hint' => __('Tahan tombolnya sampai penuh 100%!')],
            ['id' => 'timing', 'label' => __('Tepat Waktu'), 'hint' => __('Kunci jarum pas di zona emas!')],
            ['id' => 'tebak', 'label' => __('Tebak Peti'), 'hint' => __('Pilih 1 dari 3 peti 3D keberuntunganmu!')],
        ];
    @endphp
    <div
        x-data="{
            open: false,
            phase: 'idle',
            game: 'tap',
            box: null,
            result: null,
            tier: 'rare',
            reduce: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
            // Interactive mini-game state
            charge: 0,
            taps: 0,
            tapPulse: false,
            tapTimer: null,
            tapLeft: 3.8,
            holding: false,
            holdRaf: 0,
            lastTs: 0,
            needle: 0,
            needleDir: 1,
            needleRaf: 0,
            timingLocked: false,
            timingLabel: '',
            spinPromise: null,
            stage3d: null,
            tierOf(p) { return p <= 0 ? 'zonk' : (p >= 12 ? 'legend' : (p >= 10 ? 'epic' : 'rare')) },
            liveTier() {
                if (this.phase === 'reveal' || this.phase === 'flash' || this.result !== null) return this.tier;
                return this.charge >= 75 ? 'legend' : (this.charge >= 40 ? 'epic' : 'rare');
            },
            syncStage3D() {
                this.stage3d?.update?.({
                    phase: this.phase,
                    charge: this.charge,
                    tier: this.liveTier(),
                    game: this.game,
                });
            },
            mountStage3D() {
                this.destroyStage3D();
                this.$nextTick(() => {
                    const el = document.querySelector('[data-test=gacha-stage]');
                    if (el && window.skularStage3D) {
                        this.stage3d = window.skularStage3D.mount(el, {
                            mode: 'gacha',
                            phase: this.phase,
                            charge: this.charge,
                            tier: this.liveTier(),
                            game: this.game,
                        });
                    }
                });
            },
            destroyStage3D() {
                this.stage3d?.destroy?.();
                this.stage3d = null;
            },
            sleep(ms) { return new Promise((r) => setTimeout(r, this.reduce ? Math.min(ms, 150) : ms)) },
            stopLoops() {
                clearInterval(this.tapTimer);
                cancelAnimationFrame(this.holdRaf);
                cancelAnimationFrame(this.needleRaf);
                this.holding = false;
            },
            startInteractive(box = null) {
                if (this.phase !== 'idle' && this.phase !== 'done') return;
                this.stopLoops();
                this.box = box;
                this.result = null;
                this.tier = 'rare';
                this.charge = 0;
                this.taps = 0;
                this.tapLeft = 3.8;
                this.timingLocked = false;
                this.timingLabel = '';
                this.open = true;
                document.documentElement.classList.add('overflow-hidden');

                // Server draw starts immediately in parallel so there is zero network lag on reveal.
                this.spinPromise = $wire.spin(this.game);

                if (this.reduce || this.game === 'tebak') {
                    this.phase = 'charge';
                    this.mountStage3D();
                    this.runChestOrCharge();
                    return;
                }

                this.phase = 'play';
                this.mountStage3D();
                if (this.game === 'tap') {
                    this.startTapGame();
                } else if (this.game === 'hold') {
                    this.startHoldLoop();
                } else if (this.game === 'timing') {
                    this.startTimingLoop();
                }
            },
            // Mode 1: Tap Cepat (Power Smash)
            startTapGame() {
                this.tapLeft = 3.8;
                this.tapTimer = setInterval(() => {
                    this.tapLeft = Math.max(0, Number((this.tapLeft - 0.1).toFixed(1)));
                    if (this.tapLeft <= 0 && this.phase === 'play') {
                        this.finishMiniGame();
                    }
                }, 100);
            },
            hitTap() {
                if (this.phase !== 'play' || this.game !== 'tap') return;
                this.taps += 1;
                this.charge = Math.min(100, this.charge + 10);
                this.tapPulse = true;
                setTimeout(() => this.tapPulse = false, 90);
                window.skularSfx?.play?.('charge_tick');
                navigator.vibrate?.(18);
                this.syncStage3D();
                this.stage3d?.impulse?.(0.95 + this.charge * 0.008);
                if (this.charge >= 100) {
                    this.finishMiniGame();
                }
            },
            // Mode 2: Tahan Aura (Charge Hold)
            startHoldLoop() {
                this.lastTs = performance.now();
                let lastTick = 0;
                const step = (now) => {
                    if (this.phase !== 'play' || this.game !== 'hold') return;
                    const dt = Math.min(0.05, (now - this.lastTs) / 1000);
                    this.lastTs = now;
                    if (this.holding) {
                        this.charge = Math.min(100, this.charge + dt * 42);
                        this.syncStage3D();
                        const tickGap = Math.max(85, 280 - this.charge * 1.9);
                        if (now - lastTick > tickGap) {
                            lastTick = now;
                            window.skularSfx?.play?.('charge_tick');
                            navigator.vibrate?.(14);
                            this.stage3d?.impulse?.(0.55);
                        }
                        if (this.charge >= 100) {
                            this.holding = false;
                            this.finishMiniGame();
                            return;
                        }
                    } else if (this.charge > 0) {
                        this.charge = Math.max(0, this.charge - dt * 26);
                        this.syncStage3D();
                    }
                    this.holdRaf = requestAnimationFrame(step);
                };
                this.holdRaf = requestAnimationFrame(step);
            },
            // Mode 3: Tepat Waktu (Timing Lock)
            startTimingLoop() {
                this.needle = 12;
                this.needleDir = 1;
                this.lastTs = performance.now();
                const step = (now) => {
                    if (this.phase !== 'play' || this.game !== 'timing' || this.timingLocked) return;
                    const dt = Math.min(0.05, (now - this.lastTs) / 1000);
                    this.lastTs = now;
                    const speed = 135;
                    this.needle += this.needleDir * speed * dt;
                    if (this.needle >= 96) { this.needle = 96; this.needleDir = -1; }
                    if (this.needle <= 4) { this.needle = 4; this.needleDir = 1; }
                    this.needleRaf = requestAnimationFrame(step);
                };
                this.needleRaf = requestAnimationFrame(step);
            },
            lockTiming() {
                if (this.phase !== 'play' || this.game !== 'timing' || this.timingLocked) return;
                this.timingLocked = true;
                cancelAnimationFrame(this.needleRaf);
                const dist = Math.abs(this.needle - 50);
                if (dist <= 9) {
                    this.timingLabel = 'CRITICAL PERFECT!!';
                    this.charge = 100;
                    window.skularSfx?.play?.('critical');
                    navigator.vibrate?.([40, 30, 90]);
                    this.syncStage3D();
                    this.stage3d?.impulse?.(1.7);
                } else if (dist <= 20) {
                    this.timingLabel = 'GREAT LOCK!';
                    this.charge = 65;
                    window.skularSfx?.play?.('select');
                    navigator.vibrate?.(35);
                    this.syncStage3D();
                    this.stage3d?.impulse?.(1.1);
                } else {
                    this.timingLabel = 'LOCKED!';
                    window.skularSfx?.play?.('tap');
                    this.stage3d?.impulse?.(0.6);
                }
                setTimeout(() => this.finishMiniGame(), 620);
            },
            async runChestOrCharge() {
                this.phase = 'charge';
                this.syncStage3D();
                window.skularSfx?.play?.(this.game === 'tebak' ? 'chest_open' : 'ai');
                navigator.vibrate?.([30, 60, 30, 60, 30]);
                await this.sleep(850);
                await this.finishMiniGame(true);
            },
            async finishMiniGame(alreadyCharging = false) {
                this.stopLoops();
                if (!alreadyCharging) {
                    this.phase = 'charge';
                    this.syncStage3D();
                    window.skularSfx?.play?.('ai');
                    navigator.vibrate?.([35, 50, 70]);
                }
                await this.spinPromise;
                // A refused draw (no ticket left) closes the stage; the error shows under the game.
                if ($wire.spin_result === null) {
                    this.close();
                    return;
                }
                this.result = $wire.spin_result;
                this.tier = this.tierOf(this.result);
                this.syncStage3D();
                window.skularSfx?.play?.(this.tier === 'zonk' ? 'tap' : 'select');
                await this.sleep(this.tier === 'legend' ? 1350 : 900);
                this.phase = 'flash';
                this.syncStage3D();
                navigator.vibrate?.(this.tier === 'zonk' ? 20 : [80, 40, 160]);
                await this.sleep(260);
                this.phase = 'reveal';
                this.syncStage3D();
                window.skularSfx?.play?.(this.tier === 'zonk' ? 'back' : (this.tier === 'legend' ? 'jackpot' : 'fanfare'));
                if (this.tier !== 'zonk') {
                    setTimeout(() => window.skularSfx?.play?.('coins'), 380);
                }
            },
            close(applyBoost = false) {
                this.stopLoops();
                this.destroyStage3D();
                const wonPercent = this.tier !== 'zonk' ? this.result : 0;
                this.open = false;
                this.phase = 'idle';
                document.documentElement.classList.remove('overflow-hidden');
                // The draw ran without a re-render: one refresh now shows the ticket count, the voucher and the new
                // total; the price card plays its level-up when its total changes (index.blade.php).
                if (wonPercent > 0) {
                    window.skularShatterNext = true;
                }
                $wire.$refresh().then(() => {
                    if (wonPercent > 0 && applyBoost) {
                        document.querySelector('[data-test=final-total], [data-test=premium-checkout]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
            },
        }"
        x-on:keydown.escape.window="open && phase === 'reveal' && close()"
        x-on:keydown.space.window="if (open && phase === 'play') { $event.preventDefault(); if (game === 'tap') hitTap(); else if (game === 'timing') lockTiming(); else if (game === 'hold') holding = true; }"
        x-on:keyup.space.window="if (open && phase === 'play' && game === 'hold') { holding = false; }"
        class="relative overflow-hidden rounded-2xl bg-brand-ink p-4 text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.14)]"
        data-test="voucher-game"
    >
        <div class="sk-gacha-rays pointer-events-none absolute -inset-1/2 opacity-40" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="font-display text-[0.6875rem] font-black tracking-wide text-brand-amber">{{ __('DISKON TAMBAHAN · BISA DITUMPUK') }}</p>
                    <p class="font-display text-base font-black">{{ __('Lucky Draw Skular') }}</p>
                </div>
                <span class="num rounded-full bg-white/15 px-2.5 py-1 font-display text-xs font-black" data-test="spins-left">{{ __(':n/:max tiket', ['n' => $spins_left, 'max' => (int) config('voucher.spins_per_day', 3)]) }}</span>
            </div>
            <p class="text-xs text-white/75">{{ __('Berlaku :hours jam, numpuk dengan diskon lain.', ['hours' => (int) config('voucher.spin_valid_hours', 3)]) }}</p>

            {{-- 4 Interactive Mode Tabs --}}
            <div class="grid grid-cols-2 gap-1.5 font-display text-[0.7rem] font-extrabold sm:grid-cols-4">
                @foreach ($gacha_modes as $mode)
                    <button
                        type="button"
                        x-on:click="game = '{{ $mode['id'] }}'"
                        :class="game === '{{ $mode['id'] }}' ? 'bg-brand-amber text-brand-ink shadow-[0_2px_0_var(--color-brand-gold-edge)]' : 'bg-white/10 text-white/80 hover:bg-white/20'"
                        class="rounded-xl px-2 py-1.5 transition"
                        data-sfx="select"
                        data-test="gacha-mode-{{ $mode['id'] }}"
                    >{{ $mode['label'] }}</button>
                @endforeach
            </div>

            <div class="flex min-h-34 flex-col items-center justify-center gap-2 py-1">
                <button
                    type="button"
                    x-show="game !== 'tebak'"
                    x-on:click="startInteractive()"
                    @disabled($spins_left <= 0)
                    data-sfx="none"
                    class="sk-gacha-btn sk-cta-shine relative flex flex-col items-center overflow-hidden rounded-[22px] px-7 py-3.5 text-brand-ink transition active:scale-95 disabled:opacity-40 disabled:[animation:none]"
                    data-test="spin-gacha"
                >
                    <span class="font-display text-xl font-black" x-text="game === 'tap' ? 'MULAI TAP CEPAT!' : (game === 'hold' ? 'MULAI TAHAN AURA!' : 'MULAI TEPAT WAKTU!')"></span>
                    <span class="font-display text-[0.6875rem] font-extrabold opacity-85" x-text="game === 'tap' ? 'Spam tap kristal 3D · 1 tiket' : (game === 'hold' ? 'Tahan sampai 100% · 1 tiket' : 'Kunci di zona emas · 1 tiket')"></span>
                </button>

                <div x-cloak x-show="game === 'tebak'" class="flex items-center gap-3">
                    @foreach ([0, 1, 2] as $index)
                        <button
                            type="button"
                            x-on:click="startInteractive({{ $index }})"
                            @disabled($spins_left <= 0)
                            data-sfx="none"
                            class="sk-gacha-chest group relative grid size-22 place-items-center rounded-2xl border border-brand-amber/40 bg-white/10 p-1.5 backdrop-blur-sm transition hover:-translate-y-2 hover:border-brand-amber hover:bg-white/15 active:scale-95 disabled:opacity-40"
                            data-test="spin-box"
                        >
                            <img src="{{ asset('images/3d/lucky-chest.webp') }}" alt="" width="120" height="120" loading="lazy" class="size-16 object-contain drop-shadow-[0_6px_12px_rgba(242,201,76,0.45)] transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-3" />
                            <span class="absolute -bottom-1.5 rounded-full bg-brand-amber px-2 py-0.5 font-display text-[10px] font-black text-brand-ink shadow">#{{ $index + 1 }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            @if ($boost)
                <p class="rounded-xl bg-white/10 px-3 py-2 text-center text-sm font-semibold" data-test="boost-active">
                    {{ __('Diskon tambahan :percent% aktif sampai :time.', ['percent' => $boost->percent, 'time' => $boost->expires_at?->locale('id')->translatedFormat('H:i')]) }}
                    @if ($boost_discount > 0)
                        <span class="block font-display text-base font-black text-brand-amber">{{ __('Hemat :amount, total jadi :total', ['amount' => Rupiah::format($boost_discount), 'total' => Rupiah::format($final_total)]) }}</span>
                    @endif
                </p>
            @endif
            @error('spin') <p class="text-center text-xs font-semibold text-coral">{{ $message }}</p> @enderror

            <details class="sk-accordion text-xs text-white/70">
                <summary class="cursor-pointer font-display font-bold">{{ __('Lihat peluang') }}</summary>
                <ul class="mt-1.5 grid grid-cols-2 gap-1" data-test="gacha-odds">
                    @foreach ($weights as $percent => $weight)
                        <li class="flex justify-between rounded-lg bg-white/10 px-2 py-1"><span>{{ (int) $percent === 0 ? __('Zonk') : $tier_names[$tier_of((int) $percent)].' '.$percent.'%' }}</span><span class="num">{{ round($weight / $weight_total * 100) }}%</span></li>
                    @endforeach
                </ul>
            </details>
        </div>

        {{-- Full-screen Real-Time 3D Interactive Gacha Stage --}}
        <template x-teleport="body">
            <div x-cloak x-show="open" class="sk-gacha-stage fixed inset-0 z-[90] flex flex-col items-center justify-center overflow-hidden px-4 text-white" :data-phase="phase" :data-tier="liveTier()" role="dialog" aria-modal="true" aria-label="{{ __('Lucky Draw Skular') }}" data-test="gacha-stage">

                {{-- PHASE: INTERACTIVE PLAY OVER LIVE 3D CRYSTAL CORE --}}
                <div x-show="phase === 'play'" class="relative z-10 flex w-full max-w-sm flex-col items-center gap-6 text-center">
                    {{-- Mode 1: TAP CEPAT --}}
                    <template x-if="game === 'tap'">
                        <div class="flex w-full flex-col items-center justify-between gap-6">
                            <div class="flex items-center gap-3">
                                <span class="rounded-full border border-brand-amber/35 bg-brand-ink/70 px-3.5 py-1.5 font-display text-xs font-black tracking-widest text-brand-amber backdrop-blur-md">TAP KRISTAL 3D SECEPATNYA!</span>
                                <span class="num rounded-full border border-white/20 bg-brand-ink/70 px-3 py-1.5 font-display text-sm font-black backdrop-blur-md" x-text="tapLeft.toFixed(1) + 's'"></span>
                            </div>

                            {{-- Translucent Tactile Hit-Target aligned directly over the live 3D icosahedron crystal! --}}
                            <button
                                type="button"
                                x-on:pointerdown.prevent="hitTap()"
                                data-sfx="none"
                                class="sk-gacha-core-hit relative grid size-56 cursor-pointer place-items-center rounded-full select-none focus:outline-none"
                                :style="`transform: scale(${tapPulse ? 0.91 : 1})`"
                            >
                                <span class="num rounded-full border border-white/30 bg-brand-ink/55 px-4 py-1.5 font-display text-2xl font-black text-white shadow-[0_0_24px_rgba(0,0,0,0.6)] backdrop-blur-md" x-text="Math.round(charge) + '%'"></span>
                            </button>

                            <div class="w-full rounded-2xl border border-white/15 bg-brand-ink/65 p-3.5 backdrop-blur-md">
                                <div class="h-3.5 w-full overflow-hidden rounded-full bg-white/15 p-0.5">
                                    <div class="h-full rounded-full sk-grad-sunrise shadow-[0_0_18px_rgba(245,189,56,0.75)] transition-all duration-75" :style="`width: ${charge}%`"></div>
                                </div>
                                <p class="mt-2 font-display text-xs font-black tracking-wide text-brand-amber" x-text="charge >= 80 ? 'OVERDRIVE!! SEDIKIT LAGI!!' : (charge >= 40 ? 'ENERGI MEMUNCAK! GAS TERUS!' : 'TAP KRISTALNYA BERKALI-KALI!')"></p>
                            </div>
                        </div>
                    </template>

                    {{-- Mode 2: TAHAN AURA --}}
                    <template x-if="game === 'hold'">
                        <div class="flex w-full flex-col items-center gap-6">
                            <span class="rounded-full border border-brand-teal-light/40 bg-brand-ink/70 px-3.5 py-1.5 font-display text-xs font-black tracking-widest text-brand-amber backdrop-blur-md">TAHAN KRISTAL SAMPAI 100%!</span>

                            <button
                                type="button"
                                x-on:pointerdown.prevent="holding = true"
                                x-on:pointerup="holding = false"
                                x-on:pointerleave="holding = false"
                                x-on:pointercancel="holding = false"
                                data-sfx="none"
                                class="sk-gacha-core-hit relative grid size-56 cursor-pointer place-items-center rounded-full select-none touch-none focus:outline-none"
                                :class="holding && 'sk-gacha-tremble'"
                            >
                                <span class="flex flex-col items-center rounded-2xl border border-white/25 bg-brand-ink/60 px-5 py-2 backdrop-blur-md">
                                    <span class="num font-display text-3xl leading-none font-black text-white" x-text="Math.round(charge) + '%'"></span>
                                    <span class="mt-1 font-display text-[10px] font-black tracking-widest text-brand-amber uppercase" x-text="holding ? 'MENGISI…' : 'TAHAN'"></span>
                                </span>
                            </button>

                            <div class="w-full rounded-2xl border border-white/15 bg-brand-ink/65 p-3.5 backdrop-blur-md">
                                <div class="h-3.5 w-full overflow-hidden rounded-full bg-white/15 p-0.5">
                                    <div class="h-full rounded-full sk-grad-sunrise shadow-[0_0_18px_rgba(245,189,56,0.75)]" :style="`width: ${charge}%`"></div>
                                </div>
                                <p class="mt-2 font-display text-xs font-bold text-white/80" x-text="holding ? (charge >= 75 ? 'AURA MAKSIMAL! TAHAN DIKIT LAGI!' : 'Rasain pusaran energinya naik… jangan lepas!') : 'Tekan & tahan kristal 3D (atau tombol Spasi)'"></p>
                            </div>
                        </div>
                    </template>

                    {{-- Mode 3: TEPAT WAKTU (CRITICAL TIMING LOCK) --}}
                    <template x-if="game === 'timing'">
                        <div class="flex w-full flex-col items-center gap-6">
                            <span class="rounded-full border border-brand-amber/35 bg-brand-ink/70 px-3.5 py-1.5 font-display text-xs font-black tracking-widest text-brand-amber backdrop-blur-md">KUNCI PAS DI ZONA EMAS!</span>

                            <div class="h-44 w-44" aria-hidden="true"></div>

                            {{-- Timing Bar with Gold Sweet Spot --}}
                            <div class="w-full rounded-2xl border border-white/15 bg-brand-ink/70 p-4 backdrop-blur-md">
                                <div class="relative h-9 w-full overflow-hidden rounded-full border-2 border-white/25 bg-white/10 shadow-inner">
                                    <div class="absolute inset-y-0 left-[30%] w-[40%] bg-brand-teal/45"></div>
                                    <div class="absolute inset-y-0 left-[41%] w-[18%] sk-grad-sunrise shadow-[0_0_24px_var(--color-brand-amber)]"></div>
                                    <div
                                        class="absolute top-0 bottom-0 w-2.5 -translate-x-1/2 rounded-full bg-white shadow-[0_0_18px_#fff,0_0_8px_var(--color-brand-amber)]"
                                        :style="`left: ${needle}%`"
                                    ></div>
                                </div>
                                <p class="mt-2.5 min-h-6 font-display text-base font-black text-brand-amber" x-text="timingLabel || 'Tunggu jarum masuk tengah…'"></p>
                                <button
                                    type="button"
                                    x-on:pointerdown.prevent="lockTiming()"
                                    :disabled="timingLocked"
                                    data-sfx="none"
                                    class="sk-btn-3d sk-btn--primary sk-cta-shine mt-3 min-h-13 w-full rounded-2xl font-display text-lg font-black"
                                >{{ __('KUNCI SEKARANG!') }}</button>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- PHASE: SUSPENSE CHARGE / 3D CHEST OPENING --}}
                <div x-show="phase === 'charge'" class="relative z-10 flex flex-col items-center gap-8">
                    <p class="rounded-full border border-brand-amber/35 bg-brand-ink/65 px-4 py-1.5 font-display text-xs font-black tracking-[0.26em] text-brand-amber backdrop-blur-md" x-text="result === null ? (game === 'tebak' ? 'MEMBUKA PETI 3D…' : 'MENGISI ENERGI…') : (tier === 'legend' ? 'AURA EMAS LEGENDARIS!!' : 'HAMPIR PECAH…')"></p>
                    <div class="relative grid size-52 place-items-center" aria-hidden="true">
                        <template x-if="game === 'tebak'">
                            <img src="{{ asset('images/3d/lucky-chest.webp') }}" alt="" width="240" height="240" class="sk-gacha-tremble relative z-10 size-48 object-contain drop-shadow-[0_0_45px_rgba(245,189,56,0.9)]" />
                        </template>
                    </div>
                    <p class="font-display text-xs font-bold tracking-widest text-white/70 uppercase">{{ __('Tahan napas…') }}</p>
                </div>

                {{-- PHASE: WHITE IMPACT FLASH --}}
                <div x-show="phase === 'flash'" class="sk-gacha-flash pointer-events-none absolute inset-0 z-20 bg-white" aria-hidden="true"></div>

                {{-- PHASE: BEVELED 3D HOLOGRAPHIC FOIL CARD REVEAL --}}
                <div x-show="phase === 'reveal'" class="relative z-10 flex flex-col items-center gap-5 px-6 text-center">
                    <p class="sk-gacha-title font-display text-3xl font-black tracking-wider sm:text-4xl" :class="tier === 'legend' ? 'text-brand-amber' : (tier === 'epic' ? 'text-coral' : (tier === 'rare' ? 'text-white' : 'text-white/70'))" x-text="({ zonk: 'Zonk!', rare: 'RARE!', epic: 'EPIC!!', legend: 'LEGENDARY!!!' })[tier]"></p>
                    <div class="sk-gacha-card-scene">
                        <div class="sk-gacha-card-3d sk-gacha-card-flip-in" x-tilt:holo="15">
                            <div class="sk-gacha-card sk-gacha-card-face relative flex h-64 w-48 flex-col items-center justify-center gap-1.5 overflow-hidden rounded-[26px]" :data-tier="tier" :class="tier === 'zonk' ? 'text-brand-ink' : 'text-white'">
                                <span class="sk-gacha-holo-foil pointer-events-none absolute inset-0" x-show="tier !== 'zonk'" aria-hidden="true"></span>
                                <span class="sk-gacha-shine pointer-events-none absolute inset-0" x-show="tier !== 'zonk'" aria-hidden="true"></span>
                                <img x-show="tier === 'legend'" src="{{ asset('images/3d/celebrate-trophy.webp') }}" alt="" width="64" height="64" class="sk-z-1 -mt-1 size-14 object-contain drop-shadow-[0_6px_14px_rgba(0,0,0,0.4)]" />
                                <img x-show="tier === 'epic'" src="{{ asset('images/3d/celebrate-fire.webp') }}" alt="" width="64" height="64" class="sk-z-1 -mt-1 size-13 object-contain drop-shadow-[0_6px_14px_rgba(0,0,0,0.4)]" />
                                <img x-show="tier === 'rare'" src="{{ asset('images/3d/celebrate-sparkles.webp') }}" alt="" width="64" height="64" class="sk-z-1 -mt-1 size-13 object-contain drop-shadow-[0_6px_14px_rgba(0,0,0,0.4)]" />
                                <span class="sk-z-1 font-display text-[11px] font-black tracking-[0.2em] uppercase opacity-90" x-text="tier === 'zonk' ? 'COBA LAGI' : 'DISKON'"></span>
                                <span class="sk-z-2 num font-display text-6xl leading-none font-black drop-shadow-[0_4px_10px_rgba(0,0,0,0.32)]" x-text="tier === 'zonk' ? ':(' : result + '%'"></span>
                                <span class="sk-z-1 rounded-full bg-black/20 px-2.5 py-0.5 font-display text-[0.65rem] font-black tracking-wider backdrop-blur-sm" x-show="tier !== 'zonk'">{{ __('TAMBAHAN · STACK') }}</span>
                            </div>
                            <div class="sk-gacha-card-back grid place-items-center rounded-[26px]" aria-hidden="true">
                                <img src="{{ asset('images/3d/pro-emblem.webp') }}" alt="" width="96" height="96" class="size-24 object-contain" />
                            </div>
                        </div>
                    </div>
                    <p class="max-w-xs rounded-2xl border border-white/10 bg-brand-ink/60 px-4 py-2.5 text-sm text-white/85 backdrop-blur-md" x-text="tier === 'zonk' ? 'Belum hoki kali ini. Tiketmu masih ada? Coba mode gacha lain!' : 'Kepasang otomatis & siap memecah harga lama jadi makin hemat! Berlaku {{ (int) config('voucher.spin_valid_hours', 3) }} jam.'"></p>
                    <div class="flex flex-wrap justify-center gap-2.5">
                        <x-actions.button type="button" x-on:click="close(true)" x-show="tier !== 'zonk'" data-sfx="next">{{ __('Pasang & pecahkan harga!') }}</x-actions.button>
                        <x-actions.button type="button" variant="outline" x-on:click="close(false)" data-sfx="back">{{ __('Tutup') }}</x-actions.button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
