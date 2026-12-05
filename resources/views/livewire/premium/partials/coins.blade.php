{{-- Diamond Skular packs in Toko (revisi 2026-12-08, dulu Koin). Abstract prices on purpose: each pack shows its
     Diamond and its price only, with a tag from config('coins.pack_tags'), never a rate or a "bonus" number. Sold at
     the normal price (no voucher, referral or gacha); the webhook credits the wallet. --}}
@use('App\Support\Rupiah')

@if ($coin_packs->isNotEmpty())
    @php $pack_tags = (array) config('coins.pack_tags', []); @endphp
    <section id="diamond" class="mt-6 scroll-mt-24 overflow-hidden rounded-[28px] bg-navy p-5 text-white" data-test="coin-packs">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <x-icons.diamond class="size-11 sk-diamond--float" />
                <div>
                    <p class="font-display text-xs font-black tracking-wide text-gold">{{ __('DIAMOND SKULAR') }}</p>
                    <h2 class="font-display text-xl font-black">{{ __('Isi Diamond') }}</h2>
                </div>
            </div>
            <span class="flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 font-display text-sm font-black" data-test="coin-balance">
                <x-icons.diamond class="size-4" :glint="false" /><span class="num">{{ number_format($coin_balance, 0, ',', '.') }}</span>
            </span>
        </div>
        <p class="mt-1 text-sm text-white/70">{{ __('Buat item di Skular Arena dan layanan tambahan: bantuan AI ekstra, event privat, sampai private coaching.') }}</p>

        <div class="mt-4 grid grid-cols-2 gap-2.5">
            @foreach ($coin_packs as $pack)
                <button type="button" wire:click="buyCoins('{{ $pack->code }}')" wire:loading.attr="disabled" data-sfx="select" data-test="coin-pack-{{ $pack->code }}"
                    class="relative flex flex-col items-center gap-1 rounded-2xl border-2 border-white/15 bg-white/5 px-3 py-3.5 text-center transition hover:border-gold hover:bg-white/10 disabled:opacity-60">
                    @if (filled($pack_tags[$loop->index] ?? null))
                        <span class="absolute -top-2.5 rounded-full bg-coral px-2 py-0.5 font-display text-[0.6875rem] font-black">{{ __($pack_tags[$loop->index]) }}</span>
                    @endif
                    <x-icons.diamond class="size-8" :glint="$loop->last" />
                    <span class="num font-display text-2xl font-black text-white">{{ number_format((int) $pack->coin_amount, 0, ',', '.') }}</span>
                    <span class="num mt-1 rounded-full bg-white px-3 py-1 font-display text-sm font-black text-brand-ink">{{ Rupiah::format($pack->price_normal) }}</span>
                </button>
            @endforeach
        </div>
        <div class="mt-3 flex flex-wrap gap-4">
            <a href="{{ route('diamond.index') }}" wire:navigate class="inline-flex items-center gap-1 font-display text-sm font-black text-gold hover:underline">
                {{ __('Tukar Diamond') }} <x-icons.app-icon name="arrow-right" class="size-4" />
            </a>
            <a href="{{ route('game.arena') }}" wire:navigate class="inline-flex items-center gap-1 font-display text-sm font-black text-white/80 hover:underline">
                {{ __('Main Skular Arena') }} <x-icons.app-icon name="arrow-right" class="size-4" />
            </a>
        </div>
    </section>
@endif
