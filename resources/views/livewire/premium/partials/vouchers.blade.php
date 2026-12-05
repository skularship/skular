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
        <p class="text-xs text-zinc-600">{{ __('Belum ada voucher. Klaim kode atau main Lucky Draw di bawah buat tumpuk diskon tambahan!') }}</p>
    @endif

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
            tierOf(p) { return p <= 0 ? 'zonk' : (p >= 12 ? 'legend' : (p >= 10 ? 'epic' : 'rare')) },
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
                    this.runChestOrCharge();
                    return;
                }

                this.phase = 'play';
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
                window.skularParticles?.burst?.({
                    count: 10,
                    speed: 280 + this.charge * 2.4,
                    life: 0.75,
                    colors: this.charge >= 70 ? ['--color-brand-amber', '--color-brand-orange', '#fff'] : ['--color-brand-teal-light', '--color-brand-amber'],
                    shapes: ['diamond', 'circle'],
                });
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
                        const tickGap = Math.max(85, 280 - this.charge * 1.9);
                        if (now - lastTick > tickGap) {
                            lastTick = now;
                            window.skularSfx?.play?.('charge_tick');
                            navigator.vibrate?.(14);
                        }
                        if (this.charge >= 100) {
                            this.holding = false;
                            this.finishMiniGame();
                            return;
                        }
                    } else if (this.charge > 0) {
                        this.charge = Math.max(0, this.charge - dt * 26);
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
                    // Smooth speed curve: slightly faster in center for juicy skill feel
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
                    window.skularSfx?.play?.('critical');
                    navigator.vibrate?.([40, 30, 90]);
                    window.skularParticles?.burst?.({ count: 36, speed: 540, colors: ['--color-brand-amber', '--color-brand-gold', '#fff'], shapes: ['diamond'] });
                } else if (dist <= 20) {
                    this.timingLabel = 'GREAT LOCK!';
                    window.skularSfx?.play?.('select');
                    navigator.vibrate?.(35);
                } else {
                    this.timingLabel = 'LOCKED!';
                    window.skularSfx?.play?.('tap');
                }
                setTimeout(() => this.finishMiniGame(), 680);
            },
            async runChestOrCharge() {
                this.phase = 'charge';
                window.skularSfx?.play?.(this.game === 'tebak' ? 'chest_open' : 'ai');
                navigator.vibrate?.([30, 60, 30, 60, 30]);
                await this.sleep(850);
                await this.finishMiniGame(true);
            },
            async finishMiniGame(alreadyCharging = false) {
                this.stopLoops();
                if (!alreadyCharging) {
                    this.phase = 'charge';
                    window.skularSfx?.play?.('ai');
                    navigator.vibrate?.([35, 50, 70]);
                }
                await this.spinPromise;
                this.result = $wire.spin_result ?? 0;
                this.tier = this.tierOf(this.result);
                window.skularSfx?.play?.(this.tier === 'zonk' ? 'tap' : 'select');
                await this.sleep(this.tier === 'legend' ? 1450 : 950);
                this.phase = 'flash';
                navigator.vibrate?.(this.tier === 'zonk' ? 20 : [80, 40, 160]);
                await this.sleep(240);
                this.phase = 'reveal';
                if (this.tier !== 'zonk' && !this.reduce) {
                    const tierColors = this.tier === 'legend'
                        ? ['--color-brand-amber', '--color-brand-gold', '--color-brand-orange', '#fff']
                        : (this.tier === 'epic'
                            ? ['--color-coral', '--color-brand-orange', '--color-brand-amber', '#fff']
                            : ['--color-brand-teal-light', '--color-brand-teal', '--color-brand-amber', '#fff']);
                    window.skularParticles?.burst?.({
                        count: this.tier === 'legend' ? 96 : (this.tier === 'epic' ? 64 : 44),
                        speed: this.tier === 'legend' ? 740 : 580,
                        colors: tierColors,
                        shapes: ['diamond', 'rect', 'circle'],
                    });
                }
                window.skularSfx?.play?.(this.tier === 'zonk' ? 'back' : (this.tier === 'legend' ? 'powerup' : 'unlock'));
            },
            close(applyBoost = false) {
                this.stopLoops();
                const wonPercent = this.tier !== 'zonk' ? this.result : 0;
                this.open = false;
                this.phase = 'idle';
                document.documentElement.classList.remove('overflow-hidden');
                if (wonPercent > 0) {
                    setTimeout(() => {
                        window.dispatchEvent(new CustomEvent('skular:discount-shatter', { detail: { source: 'gacha', percent: wonPercent } }));
                        if (applyBoost) {
                            document.querySelector('[data-test=final-total], [data-test=premium-checkout]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    }, 160);
                }
            },
        }"
        x-on:keydown.escape.window="open && phase === 'reveal' && close()"
        x-on:keydown.space.window="if (open && phase === 'play') { $event.preventDefault(); if (game === 'tap') hitTap(); else if (game === 'timing') lockTiming(); else if (game === 'hold') holding = true; }"
        x-on:keyup.space.window="if (open && phase === 'play' && game === 'hold') { holding = false; }"
        class="relative overflow-hidden rounded-2xl bg-brand-ink p-4 text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.14)]"
        data-test="voucher-game"
    >
        <div class="sk-gacha-rays pointer-events-none absolute -inset-1/2 opacity-55" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="font-display text-[0.6875rem] font-black tracking-wide text-brand-amber">{{ __('DISKON TAMBAHAN · BISA DITUMPUK') }}</p>
                    <p class="font-display text-base font-black">{{ __('Lucky Draw Skular') }}</p>
                </div>
                <span class="num rounded-full bg-white/15 px-2.5 py-1 font-display text-xs font-black" data-test="spins-left">{{ __(':n/:max tiket', ['n' => $spins_left, 'max' => (int) config('voucher.spins_per_day', 3)]) }}</span>
            </div>
            <p class="text-xs text-white/75">{{ __('Pilih gaya mainmu! Diskon ini otomatis menumpuk di atas voucher & referral, berlaku :hours jam.', ['hours' => (int) config('voucher.spin_valid_hours', 3)]) }}</p>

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
                    <span class="font-display text-[0.6875rem] font-extrabold opacity-85" x-text="game === 'tap' ? 'Spam tap orb · 1 tiket' : (game === 'hold' ? 'Tahan sampai 100% · 1 tiket' : 'Kunci di zona emas · 1 tiket')"></span>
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

        {{-- Full-screen Interactive Gacha Stage --}}
        <template x-teleport="body">
            <div x-cloak x-show="open" class="sk-gacha-stage fixed inset-0 z-[90] flex flex-col items-center justify-center overflow-hidden px-4 text-white" :data-phase="phase" :data-tier="phase === 'reveal' || phase === 'flash' ? tier : (result !== null ? tier : (charge >= 75 ? 'legend' : (charge >= 40 ? 'epic' : 'rare')))" role="dialog" aria-modal="true" aria-label="{{ __('Lucky Draw Skular') }}" data-test="gacha-stage">
                <div class="sk-gacha-rays pointer-events-none absolute -inset-1/2" aria-hidden="true"></div>

                {{-- PHASE: INTERACTIVE PLAY (Tap Cepat / Tahan Aura / Tepat Waktu) --}}
                <div x-show="phase === 'play'" class="relative flex w-full max-w-sm flex-col items-center gap-6 text-center">
                    {{-- Mode 1: TAP CEPAT --}}
                    <template x-if="game === 'tap'">
                        <div class="flex w-full flex-col items-center gap-5">
                            <div class="flex items-center gap-3">
                                <span class="rounded-full bg-brand-amber/20 px-3 py-1 font-display text-xs font-black tracking-widest text-brand-amber">TAP SECEPAT-CEPATNYA!</span>
                                <span class="num rounded-full bg-white/15 px-3 py-1 font-display text-sm font-black" x-text="tapLeft.toFixed(1) + 's'"></span>
                            </div>

                            <button
                                type="button"
                                x-on:pointerdown.prevent="hitTap()"
                                data-sfx="none"
                                class="sk-gacha-orb-wrap relative grid size-48 cursor-pointer place-items-center select-none focus:outline-none"
                                :style="`transform: scale(${tapPulse ? 0.9 : (1 + charge * 0.0022)})`"
                            >
                                <span class="sk-gacha-ring sk-gacha-ring--1" :style="`animation-duration: ${Math.max(0.55, 2.2 - charge * 0.016)}s`"></span>
                                <span class="sk-gacha-ring sk-gacha-ring--2" :style="`animation-duration: ${Math.max(0.75, 3.0 - charge * 0.02)}s`"></span>
                                <span class="sk-gacha-orb grid size-36 place-items-center rounded-full font-display text-3xl font-black text-brand-ink transition-transform duration-75" :data-tier="charge >= 75 ? 'legend' : (charge >= 40 ? 'epic' : 'rare')">
                                    <span class="num" x-text="Math.round(charge) + '%'"></span>
                                </span>
                            </button>

                            <div class="w-full">
                                <div class="h-3.5 w-full overflow-hidden rounded-full bg-white/15 p-0.5">
                                    <div class="h-full rounded-full sk-grad-sunrise transition-all duration-75" :style="`width: ${charge}%`"></div>
                                </div>
                                <p class="mt-2 font-display text-sm font-black text-brand-amber" x-text="charge >= 80 ? 'OVERDRIVE!! SEDIKIT LAGI!!' : (charge >= 40 ? 'MAKIN PANAS! GAS TERUS!' : 'TAP ORB-NYA BERKALI-KALI!')"></p>
                            </div>
                        </div>
                    </template>

                    {{-- Mode 2: TAHAN AURA --}}
                    <template x-if="game === 'hold'">
                        <div class="flex w-full flex-col items-center gap-5">
                            <span class="rounded-full bg-brand-teal/35 px-3.5 py-1 font-display text-xs font-black tracking-widest text-brand-amber">TAHAN TERUS SAMPAI PENUH 100%!</span>

                            <button
                                type="button"
                                x-on:pointerdown.prevent="holding = true"
                                x-on:pointerup="holding = false"
                                x-on:pointerleave="holding = false"
                                x-on:pointercancel="holding = false"
                                data-sfx="none"
                                class="sk-gacha-orb-wrap relative grid size-52 cursor-pointer place-items-center select-none touch-none focus:outline-none"
                                :class="holding && 'sk-gacha-tremble'"
                                :style="`transform: scale(${1 + charge * 0.0028})`"
                            >
                                <span class="sk-gacha-ring sk-gacha-ring--1" :style="`animation-duration: ${holding ? Math.max(0.45, 1.8 - charge * 0.013) : 3.2}s`"></span>
                                <span class="sk-gacha-ring sk-gacha-ring--2" :style="`animation-duration: ${holding ? Math.max(0.6, 2.4 - charge * 0.017) : 4.2}s`"></span>
                                <span class="sk-gacha-orb grid size-36 place-items-center rounded-full font-display font-black text-brand-ink" :data-tier="charge >= 75 ? 'legend' : (charge >= 40 ? 'epic' : 'rare')">
                                    <span class="flex flex-col items-center">
                                        <span class="num text-3xl leading-none" x-text="Math.round(charge) + '%'"></span>
                                        <span class="mt-1 text-[10px] tracking-widest uppercase" x-text="holding ? 'MENGISI…' : 'TAHAN'"></span>
                                    </span>
                                </span>
                            </button>

                            <div class="w-full">
                                <div class="h-3.5 w-full overflow-hidden rounded-full bg-white/15 p-0.5">
                                    <div class="h-full rounded-full sk-grad-sunrise" :style="`width: ${charge}%`"></div>
                                </div>
                                <p class="mt-2 font-display text-xs font-bold text-white/75" x-text="holding ? (charge >= 75 ? 'AURA MAKSIMAL! TAHAN DIKIT LAGI!' : 'Rasain energinya naik… jangan lepas!') : 'Tekan dan tahan orb (atau tombol Spasi)'"></p>
                            </div>
                        </div>
                    </template>

                    {{-- Mode 3: TEPAT WAKTU (CRITICAL TIMING LOCK) --}}
                    <template x-if="game === 'timing'">
                        <div class="flex w-full flex-col items-center gap-6">
                            <span class="rounded-full bg-brand-amber/20 px-3.5 py-1 font-display text-xs font-black tracking-widest text-brand-amber">PENCET PAS DI ZONA EMAS!</span>

                            <div class="sk-gacha-orb-wrap" aria-hidden="true">
                                <span class="sk-gacha-ring sk-gacha-ring--1"></span>
                                <div class="sk-gacha-orb grid size-32 place-items-center rounded-full" :data-tier="timingLabel.includes('CRITICAL') ? 'legend' : 'rare'">
                                    <x-icons.diamond class="size-14" />
                                </div>
                            </div>

                            {{-- Timing Bar with Gold Sweet Spot --}}
                            <div class="w-full">
                                <div class="relative h-9 w-full overflow-hidden rounded-full border-2 border-white/25 bg-white/10 shadow-inner">
                                    {{-- Great zone --}}
                                    <div class="absolute inset-y-0 left-[30%] w-[40%] bg-brand-teal/45"></div>
                                    {{-- Critical Gold sweet spot --}}
                                    <div class="absolute inset-y-0 left-[41%] w-[18%] sk-grad-sunrise shadow-[0_0_24px_var(--color-brand-amber)]"></div>
                                    {{-- Moving glowing needle --}}
                                    <div
                                        class="absolute top-0 bottom-0 w-2.5 -translate-x-1/2 rounded-full bg-white shadow-[0_0_18px_#fff,0_0_8px_var(--color-brand-amber)]"
                                        :style="`left: ${needle}%`"
                                    ></div>
                                </div>
                                <p class="mt-2 min-h-6 font-display text-lg font-black text-brand-amber" x-text="timingLabel || 'Tunggu jarum masuk tengah…'"></p>
                            </div>

                            <button
                                type="button"
                                x-on:pointerdown.prevent="lockTiming()"
                                :disabled="timingLocked"
                                data-sfx="none"
                                class="sk-btn-3d sk-btn--primary sk-cta-shine min-h-14 w-full rounded-2xl font-display text-lg font-black"
                            >{{ __('KUNCI SEKARANG!') }}</button>
                        </div>
                    </template>
                </div>

                {{-- PHASE: SUSPENSE CHARGE / CHEST OPENING --}}
                <div x-show="phase === 'charge'" class="relative flex flex-col items-center gap-8">
                    <p class="font-display text-sm font-black tracking-[0.3em] text-brand-amber" x-text="result === null ? (game === 'tebak' ? 'MEMBUKA PETI…' : 'MENGISI ENERGI…') : (tier === 'legend' ? 'AURA EMAS?!' : 'HAMPIR PECAH…')"></p>
                    <div class="sk-gacha-orb-wrap" aria-hidden="true">
                        <span class="sk-gacha-ring sk-gacha-ring--1"></span>
                        <span class="sk-gacha-ring sk-gacha-ring--2"></span>
                        <template x-if="game === 'tebak'">
                            <img src="{{ asset('images/3d/lucky-chest.webp') }}" alt="" width="220" height="220" class="sk-gacha-tremble relative z-10 size-44 object-contain drop-shadow-[0_0_35px_rgba(242,201,76,0.85)]" />
                        </template>
                        <template x-if="game !== 'tebak'">
                            <div class="sk-gacha-orb size-36 rounded-full" :data-tier="result === null ? 'rare' : tier"></div>
                        </template>
                    </div>
                    <p class="font-display text-xs font-bold text-white/60">{{ __('Tahan napas…') }}</p>
                </div>

                {{-- PHASE: WHITE IMPACT FLASH --}}
                <div x-show="phase === 'flash'" class="sk-gacha-flash pointer-events-none absolute inset-0 bg-white" aria-hidden="true"></div>

                {{-- PHASE: 3D HOLOGRAPHIC FOIL CARD REVEAL --}}
                <div x-show="phase === 'reveal'" class="relative flex flex-col items-center gap-5 px-6 text-center">
                    <p class="sk-gacha-title font-display text-3xl font-black tracking-wide sm:text-4xl" :class="tier === 'legend' ? 'text-brand-amber' : (tier === 'epic' ? 'text-coral' : (tier === 'rare' ? 'text-white' : 'text-white/70'))" x-text="({ zonk: 'Zonk!', rare: 'RARE!', epic: 'EPIC!!', legend: 'LEGENDARY!!!' })[tier]"></p>
                    <div class="sk-gacha-card-scene">
                        <div class="sk-gacha-card-3d sk-gacha-card-flip-in" x-tilt:holo="13">
                            <div class="sk-gacha-card sk-gacha-card-face relative flex h-56 w-44 flex-col items-center justify-center gap-1 overflow-hidden rounded-[24px]" :data-tier="tier" :class="tier === 'zonk' ? 'text-brand-ink' : 'text-white'">
                                <span class="sk-gacha-shine pointer-events-none absolute inset-0" x-show="tier !== 'zonk'" aria-hidden="true"></span>
                                <span class="sk-z-1 font-display text-xs font-black tracking-widest opacity-85" x-text="tier === 'zonk' ? 'COBA LAGI' : 'DISKON'"></span>
                                <span class="sk-z-2 num font-display text-6xl font-black drop-shadow" x-text="tier === 'zonk' ? ':(' : result + '%'"></span>
                                <span class="sk-z-1 font-display text-[0.6875rem] font-black" x-show="tier !== 'zonk'">{{ __('TAMBAHAN · STACK') }}</span>
                            </div>
                            <div class="sk-gacha-card-back grid place-items-center rounded-[24px]" aria-hidden="true">
                                <x-icons.diamond class="size-16" :glint="false" />
                            </div>
                        </div>
                    </div>
                    <p class="max-w-xs text-sm text-white/80" x-text="tier === 'zonk' ? 'Belum hoki kali ini. Tiketmu masih ada? Coba mode gacha lain!' : 'Kepasang otomatis & siap memecah harga lama jadi makin hemat! Berlaku {{ (int) config('voucher.spin_valid_hours', 3) }} jam.'"></p>
                    <div class="flex flex-wrap justify-center gap-2">
                        <x-actions.button type="button" x-on:click="close(true)" x-show="tier !== 'zonk'" data-sfx="next">{{ __('Pasang & pecahkan harga!') }}</x-actions.button>
                        <x-actions.button type="button" variant="outline" x-on:click="close(false)" data-sfx="back">{{ __('Tutup') }}</x-actions.button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
