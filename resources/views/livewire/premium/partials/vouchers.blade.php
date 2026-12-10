{{-- Voucher wallet & Interactive Multi-Mode Lucky Draw inside the Toko price card (signed-in mentees only).
     Revisi 2026-12-10 (Farhan: "jangan tampilkan terlalu banyak voucher, MAKE IT SIMPLE"): only the best voucher shows,
     picked by itself (Index::$voucher_auto); the others sit behind "Ganti", and the code, referral and Lucky Draw sit
     behind one "Punya kode / Lucky Draw" fold.
     1. "Voucher kamu": usable vouchers as radio chips (best first) with their expiry.
     2. "Klaim kode": a code published by the team. Referral code (12 months only).
     3. "Lucky Draw Pro" (partials/gacha, revisi 2026-12-06: separate from the Diamond draw): 4 interactive mini-games inspired by MLBB / Free Fire / Duolingo (Tap Cepat, Tahan Aura,
        Tepat Waktu, Tebak Peti 3D). Extra discount stacks with voucher & referral! Outcome is ALWAYS drawn securely on
        the server (VoucherService::spin), odds are listed transparently, and reduced-motion skips heavy effects. --}}
@use('App\Support\Rupiah')

<div
    id="voucher"
    class="mt-4 flex scroll-mt-24 flex-col gap-3 rounded-2xl border-2 border-dashed border-brand-orange/40 bg-brand-peach-soft/40 p-3.5"
    x-data="{ more: @js($errors->has('voucher') || $promo !== '' || $promo_error !== null), swap: false }"
    data-test="premium-vouchers"
>
    @if ($picked_voucher)
        <div class="flex items-center gap-3">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white font-display text-base font-black text-brand-orange shadow-[0_3px_0_var(--color-brand-orange)]"><span class="num">{{ $picked_voucher->percent }}%</span></span>
            <span class="flex min-w-0 flex-1 flex-col">
                <span class="font-display text-sm font-black text-brand-ink">{{ __('Voucher terbaikmu sudah terpasang') }}</span>
                @if ($voucher_discount > 0 && $current)
                    <span class="text-xs font-semibold text-brand-teal-deep" data-test="voucher-ok">{{ __('Hemat :amount. Total jadi :total.', ['amount' => Rupiah::format($voucher_discount), 'total' => Rupiah::format($current->amount - $voucher_discount)]) }}</span>
                @elseif ($picked_voucher->expires_at)
                    <span class="text-xs text-zinc-500">{{ __('s.d. :time', ['time' => $picked_voucher->expires_at->locale('id')->translatedFormat('j M, H:i')]) }}</span>
                @endif
            </span>
            @if ($wallet->count() > 1)
                <button type="button" x-on:click="swap = ! swap" class="text-xs font-bold text-zinc-500 hover:text-brand-ink" data-sfx="select">{{ __('Ganti') }}</button>
            @endif
            <button type="button" wire:click="useVoucher" class="text-xs font-bold text-zinc-500 hover:text-brand-ink">{{ __('Lepas') }}</button>
        </div>
    @elseif ($wallet->isNotEmpty())
        <button type="button" wire:click="useVoucher({{ $wallet->first()->id }})" class="flex items-center gap-2 text-start font-display text-sm font-black text-brand-orange" data-sfx="select" data-test="voucher-use-best">
            <x-icons.app-icon name="ticket" class="size-4" />{{ __('Pakai voucher terbaikmu (:n%)', ['n' => $wallet->first()->percent]) }}
        </button>
    @endif

    @if ($wallet->count() > 1)
        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('Pilih voucher') }}" x-show="swap" x-cloak>
            @foreach ($wallet as $voucher)
                @php $on = $picked_voucher?->id === $voucher->id; @endphp
                <button
                    type="button"
                    role="radio"
                    aria-checked="{{ $on ? 'true' : 'false' }}"
                    wire:click="useVoucher({{ $voucher->id }})"
                    x-on:click="swap = false"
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
    @endif

    <button type="button" x-on:click="more = ! more" class="flex items-center justify-between gap-2 text-start text-xs font-bold text-zinc-600 hover:text-brand-ink" :aria-expanded="more" data-sfx="select" data-test="voucher-more">
        <span class="flex items-center gap-1.5"><x-icons.app-icon name="gift" class="size-4 text-brand-orange" />{{ __('Punya kode, atau mau coba Lucky Draw?') }}</span>
        <x-icons.app-icon name="chevron-down" class="size-4 transition" x-bind:class="more && 'rotate-180'" />
    </button>

    <div class="flex flex-col gap-3" x-show="more" x-cloak>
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

        @if ($current?->code === 'pro_12bln')
            <div class="rounded-2xl border border-zinc-200 bg-white/80 p-3.5" data-test="premium-promo">
                <p class="flex items-center gap-1">
                    <label for="promo" class="text-sm font-semibold text-zinc-700">{{ __('Punya kode referral?') }}</label>
                    {{-- Revisi 2026-12-06: minimized; the first tap also brings a surprise voucher (once per account). --}}
                    <x-ui.hint x-on:click="if (open) { $wire.surpriseVoucher() }" data-test="referral-info">{{ __('Kode referral itu kode milik temanmu yang sudah pakai Skular. Mintain ke dia, kodenya ada di menu Paket dan Tagihan miliknya.') }}</x-ui.hint>
                </p>
                <input id="promo" type="text" wire:model.live.debounce.500ms="promo" maxlength="20" autocomplete="off" placeholder="{{ __('Contoh: K7M2QPX') }}" class="mt-1.5 w-full rounded-xl border border-zinc-200 bg-white px-3.5 py-2 focus:border-brand-teal focus:ring-brand-teal" />
                @if ($promo_error)
                    <p class="mt-1.5 text-sm text-red-600" data-test="promo-error">{{ $promo_error }}</p>
                @elseif ($promo_discount > 0)
                    <p class="mt-1.5 text-sm font-semibold text-brand-teal" data-test="promo-ok">{{ __('Diskon referral :amount. Bisa digabung dengan voucher dan Lucky Draw.', ['amount' => Rupiah::format($promo_discount)]) }}</p>
                @endif
            </div>
        @endif

        @include('livewire.premium.partials.gacha', [
            'gacha_target' => 'pro',
            'gacha_spins_left' => $spins_left,
            'gacha_boost' => $boost,
            'gacha_boost_discount' => $boost_discount,
            'gacha_final_total' => $final_total,
        ])
    </div>
</div>
