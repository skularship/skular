{{-- Voucher wallet inside the Toko price card (revisi 2026-12-06), signed-in mentees only.
     1. "Voucher kamu": usable vouchers as radio chips (best first) with their expiry; picking one drops a referral code.
     2. "Klaim kode": a code published by the team.
     3. "Main buat diskon": gacha capsule or "tebak kotak" (pick one of three boxes), config('voucher.spins_per_day')
        chances a day. The browser only plays the animation; the outcome is drawn on the server (VoucherService::spin).
     Data: $wallet, $picked_voucher, $voucher_discount, $spins_left, $spin_result, $current (PriceQuote). --}}
@use('App\Support\Rupiah')

<div class="mt-4 flex flex-col gap-3 rounded-2xl border-2 border-dashed border-brand-orange/40 bg-brand-peach-soft/40 p-3.5" data-test="premium-vouchers">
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

    {{-- Gacha / tebak kotak --}}
    <div
        x-data="{
            game: 'gacha',
            rolling: false,
            box: null,
            async play(box = null) {
                if (this.rolling) return;
                this.box = box;
                this.rolling = true;
                window.skularSfx?.play?.('ai');
                const wait = new Promise((resolve) => setTimeout(resolve, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 200 : 1500));
                await Promise.all([wait, $wire.spin(this.game)]);
                this.rolling = false;
                window.skularSfx?.play?.($wire.spin_result > 0 ? 'unlock' : 'back');
            },
        }"
        class="rounded-2xl bg-white p-3 ring-1 ring-brand-line"
        data-test="voucher-game"
    >
        <div class="flex items-center justify-between gap-2">
            <p class="font-display text-sm font-black text-brand-ink">{{ __('Main buat diskon tambahan') }}</p>
            <span class="num rounded-full bg-brand-ink px-2 py-0.5 font-display text-[0.6875rem] font-black text-white" data-test="spins-left">{{ __(':n/:max kesempatan', ['n' => $spins_left, 'max' => (int) config('voucher.spins_per_day', 3)]) }}</span>
        </div>

        <div class="mt-2 flex gap-1.5 text-xs font-display font-extrabold">
            <button type="button" x-on:click="game = 'gacha'" :class="game === 'gacha' ? 'bg-brand-teal text-white' : 'bg-zinc-100 text-zinc-600'" class="rounded-full px-3 py-1">{{ __('Gacha') }}</button>
            <button type="button" x-on:click="game = 'tebak'" :class="game === 'tebak' ? 'bg-brand-teal text-white' : 'bg-zinc-100 text-zinc-600'" class="rounded-full px-3 py-1">{{ __('Tebak kotak') }}</button>
        </div>

        <div class="mt-3 flex min-h-28 items-center justify-center">
            {{-- Gacha capsule --}}
            <button type="button" x-show="game === 'gacha'" x-on:click="play()" :disabled="rolling || {{ $spins_left > 0 ? 'false' : 'true' }}" data-sfx="none" class="group flex flex-col items-center gap-1.5 disabled:opacity-50" data-test="spin-gacha">
                <span class="grid size-20 place-items-center rounded-full sk-grad-sunrise text-brand-ink shadow-[0_5px_0_var(--color-brand-gold-edge)]" :class="rolling && 'sk-gacha-shake'">
                    <x-icons.app-icon name="gift" variant="s" class="size-9" />
                </span>
                <span class="font-display text-xs font-black text-brand-ink" x-text="rolling ? @js(__('Lagi dikocok…')) : @js(__('Kocok!'))"></span>
            </button>

            {{-- Tebak kotak: pick one of three --}}
            <div x-cloak x-show="game === 'tebak'" class="flex gap-3">
                @foreach ([0, 1, 2] as $index)
                    <button type="button" x-on:click="play({{ $index }})" :disabled="rolling || {{ $spins_left > 0 ? 'false' : 'true' }}" data-sfx="none" class="grid size-16 place-items-center rounded-2xl sk-grad-ocean text-white shadow-[0_5px_0_var(--color-brand-teal-deep)] transition hover:-translate-y-1 disabled:opacity-50" :class="rolling && box === {{ $index }} && 'sk-gacha-shake'" data-test="spin-box">
                        <x-icons.app-icon name="cube" variant="s" class="size-8" />
                    </button>
                @endforeach
            </div>
        </div>

        @if ($spin_result !== null)
            <div x-show="! rolling" wire:key="spin-result-{{ $spins_left }}" class="sk-gacha-pop mt-1 rounded-xl px-3 py-2 text-center" data-test="spin-result">
                @if ($spin_result > 0)
                    <p class="font-display text-lg font-black text-brand-orange">{{ __('HOKI! Voucher :percent%', ['percent' => $spin_result]) }}</p>
                    <p class="text-xs text-zinc-600">{{ __('Udah kepasang. Berlaku :hours jam, gas checkout sebelum hangus.', ['hours' => (int) config('voucher.spin_valid_hours', 3)]) }}</p>
                @else
                    <p class="font-display text-base font-black text-zinc-600">{{ __('Zonk, belum hoki. Coba lagi!') }}</p>
                @endif
            </div>
        @endif
        @error('spin') <p class="mt-1 text-center text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
    </div>
</div>
