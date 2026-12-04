{{-- Koin Skular packs in Toko (revisi 2026-12-06). 1 Koin = Rp100, bonus Koin on bigger packs; sold at the normal price
     (no voucher, referral or gacha). Paying goes through the same Midtrans Snap flow; the webhook credits the wallet. --}}
@use('App\Support\Rupiah')

@if ($coin_packs->isNotEmpty())
    <section id="koin" class="mt-6 scroll-mt-24 overflow-hidden rounded-[28px] bg-navy p-5 text-white" data-test="coin-packs">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="font-display text-xs font-black tracking-wide text-gold">{{ __('KOIN SKULAR') }}</p>
                <h2 class="font-display text-xl font-black">{{ __('Isi Koin buat Skular Arena') }}</h2>
            </div>
            <span class="rounded-full bg-white/10 px-3 py-1.5 font-display text-sm font-black" data-test="coin-balance">
                <span class="num">{{ number_format($coin_balance, 0, ',', '.') }}</span> {{ __('Koin') }}
            </span>
        </div>
        <p class="mt-1 text-sm text-white/70">{{ __('1 Koin = :rp. Pakai untuk skin, peti, dan pass di Arena.', ['rp' => Rupiah::format((int) config('coins.rupiah_per_coin', 100))]) }}</p>

        <div class="mt-4 grid grid-cols-2 gap-2.5">
            @foreach ($coin_packs as $pack)
                @php($base = intdiv($pack->price_normal, max(1, (int) config('coins.rupiah_per_coin', 100))))
                <button type="button" wire:click="buyCoins('{{ $pack->code }}')" wire:loading.attr="disabled" data-sfx="select" data-test="coin-pack-{{ $pack->code }}"
                    class="relative flex flex-col items-center gap-1 rounded-2xl border-2 border-white/15 bg-white/5 px-3 py-3.5 text-center transition hover:border-gold hover:bg-white/10 disabled:opacity-60">
                    @if ($pack->coin_amount > $base)
                        <span class="absolute -top-2.5 rounded-full bg-coral px-2 py-0.5 font-display text-[0.6875rem] font-black">{{ __('+:n bonus', ['n' => number_format($pack->coin_amount - $base, 0, ',', '.')]) }}</span>
                    @endif
                    <span class="num font-display text-2xl font-black text-gold">{{ number_format((int) $pack->coin_amount, 0, ',', '.') }}</span>
                    <span class="text-xs text-white/70">{{ __('Koin') }}</span>
                    <span class="num mt-1 rounded-full bg-white px-3 py-1 font-display text-sm font-black text-brand-ink">{{ Rupiah::format($pack->price_normal) }}</span>
                </button>
            @endforeach
        </div>
        <a href="{{ route('game.arena') }}" wire:navigate class="mt-3 inline-flex items-center gap-1 font-display text-sm font-black text-gold hover:underline">
            {{ __('Main Skular Arena') }} <x-icons.app-icon name="arrow-right" class="size-4" />
        </a>
    </section>
@endif
