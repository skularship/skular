{{-- Voucher wallet & Interactive Multi-Mode Lucky Draw inside the Toko price card (signed-in mentees only).
     1. "Voucher kamu": usable vouchers as radio chips (best first) with their expiry; picking one drops a referral code.
     2. "Klaim kode": a code published by the team.
     3. "Lucky Draw Pro" (partials/gacha, revisi 2026-12-06: separate from the Diamond draw): 4 interactive mini-games inspired by MLBB / Free Fire / Duolingo (Tap Cepat, Tahan Aura,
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

    @include('livewire.premium.partials.gacha', [
        'gacha_target' => 'pro',
        'gacha_spins_left' => $spins_left,
        'gacha_boost' => $boost,
        'gacha_boost_discount' => $boost_discount,
        'gacha_final_total' => $final_total,
    ])
</div>
