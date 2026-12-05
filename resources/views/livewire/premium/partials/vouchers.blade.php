{{-- Voucher wallet inside the Toko price card (revisi 2026-12-06), signed-in mentees only.
     1. "Voucher kamu": usable vouchers as radio chips (best first) with their expiry; picking one drops a referral code.
     2. "Klaim kode": a code published by the team.
     3. "Lucky Draw Skular" (revisi 2026-12-06): an extra discount that stacks with the voucher and the referral code.
        Orb or "Tebak Peti", config('voucher.spins_per_day') tickets a day, full-screen stage (charge, flash, rarity card,
        sparks). The browser only plays the show; the outcome is drawn on the server (VoucherService::spin) and the
        odds are listed. Data: $wallet, $picked_voucher, $voucher_discount, $boost, $boost_discount, $final_total,
        $spins_left, $current (PriceQuote). --}}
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
                    @class(['relative flex flex-col items-start rounded-xl border-2 px-3 py-1.5 text-start transition', 'border-brand-orange bg-white shadow-[0_3px_0_var(--color-brand-orange)]' => $on, 'border-brand-line bg-white/70 hover:border-brand-orange/50' => ! $on])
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
        <p class="text-xs text-zinc-600">{{ __('Belum ada voucher. Klaim kode atau main dulu di bawah, siapa tau hoki.') }}</p>
    @endif

    <form wire:submit="claimVoucher" class="flex gap-2">
        <label for="voucher-code" class="sr-only">{{ __('Kode voucher') }}</label>
        <input id="voucher-code" type="text" wire:model="voucher_code" maxlength="40" autocomplete="off" placeholder="{{ __('Punya kode voucher?') }}" class="sk-field h-10 min-w-0 flex-1 px-3 text-sm uppercase" />
        <x-actions.button type="submit" size="sm" variant="outline" loading="send">{{ __('Klaim') }}</x-actions.button>
    </form>
    @error('voucher') <p class="text-xs font-semibold text-red-600" data-test="voucher-error">{{ $message }}</p> @enderror

    {{-- Gacha: an extra discount ("diskon tambahan") that stacks with the voucher and the referral code. --}}
    @php
        $weights = (array) config('voucher.spin_weights', []);
        $weight_total = max(1, array_sum($weights));
        $tier_of = fn (int $percent): string => $percent <= 0 ? 'zonk' : ($percent >= 12 ? 'legend' : ($percent >= 10 ? 'epic' : 'rare'));
        $tier_names = ['zonk' => __('Zonk'), 'rare' => __('Rare'), 'epic' => __('Epic'), 'legend' => __('LEGENDARY')];
    @endphp
    <div
        x-data="{
            open: false,
            phase: 'idle',
            game: 'gacha',
            box: null,
            result: null,
            tier: 'rare',
            sparks: [],
            reduce: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
            tierOf(p) { return p <= 0 ? 'zonk' : (p >= 12 ? 'legend' : (p >= 10 ? 'epic' : 'rare')) },
            sleep(ms) { return new Promise((r) => setTimeout(r, this.reduce ? Math.min(ms, 150) : ms)) },
            async play(box = null) {
                if (this.phase !== 'idle' && this.phase !== 'done') return;
                this.box = box; this.result = null; this.tier = 'rare'; this.open = true; this.phase = 'charge';
                document.documentElement.classList.add('overflow-hidden');
                window.skularSfx?.play?.('ai');
                navigator.vibrate?.([30, 60, 30, 60, 30]);
                const call = $wire.spin(this.game);
                await this.sleep(900);
                await call;
                this.result = $wire.spin_result ?? 0;
                this.tier = this.tierOf(this.result);
                // The orb hints the rarity before the burst, like a lucky draw.
                window.skularSfx?.play?.(this.tier === 'zonk' ? 'tap' : 'select');
                await this.sleep(this.tier === 'legend' ? 1700 : 1200);
                this.phase = 'flash';
                navigator.vibrate?.(this.tier === 'zonk' ? 20 : [80, 40, 160]);
                await this.sleep(260);
                this.sparks = this.tier === 'zonk' || this.reduce ? [] : Array.from({ length: this.tier === 'legend' ? 42 : 26 }, (_, i) => ({
                    id: i + '-' + Date.now(),
                    dx: (Math.cos(i * 2.4) * (140 + Math.random() * 180)).toFixed(0) + 'px',
                    dy: (Math.sin(i * 2.4) * (140 + Math.random() * 180)).toFixed(0) + 'px',
                    hue: ['var(--color-brand-amber)', 'var(--color-coral)', 'var(--color-brand-teal)', '#fff'][i % 4],
                    delay: (Math.random() * 0.25).toFixed(2) + 's',
                }));
                this.phase = 'reveal';
                window.skularSfx?.play?.(this.tier === 'zonk' ? 'back' : (this.tier === 'legend' ? 'success' : 'unlock'));
            },
            close() {
                this.open = false; this.phase = 'idle'; this.sparks = [];
                document.documentElement.classList.remove('overflow-hidden');
            },
        }"
        x-on:keydown.escape.window="open && phase === 'reveal' && close()"
        class="relative overflow-hidden rounded-2xl bg-brand-ink p-4 text-white"
        data-test="voucher-game"
    >
        <div class="sk-gacha-rays pointer-events-none absolute -inset-1/2 opacity-60" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="font-display text-[0.6875rem] font-black tracking-wide text-brand-amber">{{ __('DISKON TAMBAHAN') }}</p>
                    <p class="font-display text-base font-black">{{ __('Lucky Draw Skular') }}</p>
                </div>
                <span class="num rounded-full bg-white/15 px-2.5 py-1 font-display text-xs font-black" data-test="spins-left">{{ __(':n/:max tiket', ['n' => $spins_left, 'max' => (int) config('voucher.spins_per_day', 3)]) }}</span>
            </div>
            <p class="text-xs text-white/75">{{ __('Bisa digabung sama voucher dan kode referral. Hasil terbaik otomatis kepasang, berlaku :hours jam.', ['hours' => (int) config('voucher.spin_valid_hours', 3)]) }}</p>

            <div class="flex gap-1.5 font-display text-xs font-extrabold">
                <button type="button" x-on:click="game = 'gacha'" :class="game === 'gacha' ? 'bg-brand-amber text-brand-ink' : 'bg-white/10 text-white/80'" class="rounded-full px-3 py-1" data-sfx="select">{{ __('Orb Hoki') }}</button>
                <button type="button" x-on:click="game = 'tebak'" :class="game === 'tebak' ? 'bg-brand-amber text-brand-ink' : 'bg-white/10 text-white/80'" class="rounded-full px-3 py-1" data-sfx="select">{{ __('Tebak Peti') }}</button>
            </div>

            <div class="flex min-h-32 items-center justify-center">
                <button type="button" x-show="game === 'gacha'" x-on:click="play()" @disabled($spins_left <= 0) data-sfx="none" class="sk-gacha-btn flex flex-col items-center rounded-[22px] px-8 py-4 text-brand-ink disabled:opacity-40 disabled:[animation:none]" data-test="spin-gacha">
                    <span class="font-display text-2xl font-black">{{ __('TARIK!') }}</span>
                    <span class="font-display text-[0.6875rem] font-extrabold">{{ __('1 tiket') }}</span>
                </button>
                <div x-cloak x-show="game === 'tebak'" class="flex gap-3">
                    @foreach ([0, 1, 2] as $index)
                        <button type="button" x-on:click="play({{ $index }})" @disabled($spins_left <= 0) data-sfx="none" class="sk-gacha-btn grid size-20 place-items-center rounded-2xl text-brand-ink transition hover:-translate-y-1 disabled:opacity-40" data-test="spin-box">
                            <x-icons.app-icon name="gift" variant="s" class="size-9" />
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

            <details class="text-xs text-white/70">
                <summary class="cursor-pointer font-display font-bold">{{ __('Lihat peluang') }}</summary>
                <ul class="mt-1.5 grid grid-cols-2 gap-1" data-test="gacha-odds">
                    @foreach ($weights as $percent => $weight)
                        <li class="flex justify-between rounded-lg bg-white/10 px-2 py-1"><span>{{ (int) $percent === 0 ? __('Zonk') : $tier_names[$tier_of((int) $percent)].' '.$percent.'%' }}</span><span class="num">{{ round($weight / $weight_total * 100) }}%</span></li>
                    @endforeach
                </ul>
            </details>
        </div>

        {{-- Full-screen stage --}}
        <template x-teleport="body">
            <div x-cloak x-show="open" class="sk-gacha-stage fixed inset-0 z-[90] flex flex-col items-center justify-center overflow-hidden text-white" :data-phase="phase" :data-tier="phase === 'reveal' || phase === 'flash' ? tier : (result !== null ? tier : 'rare')" role="dialog" aria-modal="true" aria-label="{{ __('Lucky Draw Skular') }}" data-test="gacha-stage">
                <div class="sk-gacha-rays pointer-events-none absolute -inset-1/2" aria-hidden="true"></div>

                <div x-show="phase === 'charge'" class="relative flex flex-col items-center gap-6">
                    <p class="font-display text-sm font-black tracking-[0.3em] text-brand-amber" x-text="result === null ? 'MENGISI ENERGI…' : (tier === 'legend' ? 'AURA EMAS?!' : 'HAMPIR…')"></p>
                    <div class="sk-gacha-orb size-36 rounded-full" :data-tier="result === null ? 'rare' : tier" aria-hidden="true"></div>
                    <p class="font-display text-xs font-bold text-white/60">{{ __('Tahan napas…') }}</p>
                </div>

                <div x-show="phase === 'flash'" class="sk-gacha-flash pointer-events-none absolute inset-0 bg-white" aria-hidden="true"></div>

                <div x-show="phase === 'reveal'" class="relative flex flex-col items-center gap-5 px-6 text-center">
                    <template x-for="spark in sparks" :key="spark.id">
                        <span class="sk-gacha-spark" :style="`--dx:${spark.dx};--dy:${spark.dy};background:${spark.hue};animation-delay:${spark.delay}`" aria-hidden="true"></span>
                    </template>
                    <p class="sk-gacha-title font-display text-3xl font-black tracking-wide sm:text-4xl" :class="tier === 'legend' ? 'text-brand-amber' : (tier === 'epic' ? 'text-coral' : (tier === 'rare' ? 'text-white' : 'text-white/70'))" x-text="({ zonk: 'Zonk!', rare: 'RARE!', epic: 'EPIC!!', legend: 'LEGENDARY!!!' })[tier]"></p>
                    <div class="sk-gacha-card relative flex h-52 w-40 flex-col items-center justify-center gap-1 overflow-hidden rounded-[22px]" :data-tier="tier" :class="tier === 'zonk' ? 'text-brand-ink' : 'text-white'">
                        <span class="sk-gacha-shine pointer-events-none absolute inset-0" x-show="tier !== 'zonk'" aria-hidden="true"></span>
                        <span class="font-display text-xs font-black tracking-widest opacity-80" x-text="tier === 'zonk' ? 'COBA LAGI' : 'DISKON'"></span>
                        <span class="num font-display text-6xl font-black drop-shadow" x-text="tier === 'zonk' ? ':(' : result + '%'"></span>
                        <span class="font-display text-[0.6875rem] font-black" x-show="tier !== 'zonk'">{{ __('TAMBAHAN') }}</span>
                    </div>
                    <p class="max-w-xs text-sm text-white/80" x-text="tier === 'zonk' ? 'Belum hoki kali ini. Tiketmu masih ada? Gas lagi!' : 'Kepasang otomatis dan bisa digabung sama voucher. Berlaku {{ (int) config('voucher.spin_valid_hours', 3) }} jam, jangan sampai hangus!'"></p>
                    <div class="flex flex-wrap justify-center gap-2">
                        <x-actions.button type="button" x-on:click="close(); $nextTick(() => document.querySelector('[data-test=premium-checkout]')?.scrollIntoView({ behavior: 'smooth', block: 'center' }))" x-show="tier !== 'zonk'" data-sfx="next">{{ __('Pakai sekarang') }}</x-actions.button>
                        <x-actions.button type="button" variant="outline" x-on:click="close()" data-sfx="back">{{ __('Tutup') }}</x-actions.button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
