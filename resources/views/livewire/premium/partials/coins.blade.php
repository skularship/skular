{{-- Diamond Skular packs in Toko (revisi 2026-12-08, dulu Koin). Abstract prices on purpose: each pack shows its
     Diamond and its price only, with a tag from config('coins.pack_tags'), never a rate. Sold at the normal price (no
     voucher); the webhook credits the wallet. Revisi 2026-12-06 (Farhan): a referral code (10%, once per account for
     Diamond) and the Lucky Draw discount stack on packs and on "Isi sesukamu"; the shown prices already include them
     and the server prices the order again (CheckoutService::startCoins()).
     Revisi 2026-12-05: "Isi sesukamu" lets the mentee pick any amount (slider or number). The slider prices it in the
     browser with the same numbers as PricingService::coinQuote() for instant feedback, but only the amount is sent and
     the server prices it again. Bigger amounts show the true volume discount ("Hemat N%"). The slider and presets play
     skularSfx.slide(): the bigger the amount, the brighter the sound. Full-width landscape card (custom left, packs
     right on large screens). --}}
@use('App\Support\Rupiah')

@if ($coin_packs->isNotEmpty())
    @php
        $pack_tags = (array) config('coins.pack_tags', []);
        // Same order and rounding as CheckoutService: referral (rounded), then Lucky Draw (floored) on what is left.
        $coin_net = function (int $price) use ($coin_referral_percent, $coin_boost_percent): int {
            $after = $price - (int) round($price * $coin_referral_percent / 100);

            return $after - intdiv($after * $coin_boost_percent, 100);
        };
        $coin_has_discount = $coin_referral_percent > 0 || $coin_boost_percent > 0;
    @endphp
    <section id="diamond" class="scroll-mt-24 overflow-hidden rounded-[28px] bg-navy p-5 text-white" data-test="coin-packs">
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
        <p class="mt-1 text-sm text-white/70">{{ __('Buat Arena dan layanan tambahan.') }}</p>

        {{-- Revisi 2026-12-06: referral code and Lucky Draw also work on Diamond. --}}
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <div class="flex min-w-0 flex-1 items-center gap-1.5 rounded-2xl bg-white/10 px-3 py-1.5">
                <label for="coin-promo" class="sr-only">{{ __('Kode referral') }}</label>
                <input id="coin-promo" type="text" wire:model.live.debounce.500ms="coin_promo" maxlength="20" autocomplete="off" placeholder="{{ __('Kode referral (opsional)') }}" class="num min-w-0 flex-1 bg-transparent text-sm font-bold text-white uppercase placeholder:text-white/50 placeholder:normal-case focus:outline-none" data-test="coin-promo" />
                <x-ui.hint class="[&_button]:text-white/60" x-on:click="if (open) { $wire.surpriseVoucher() }">{{ __('Kode referral itu kode milik temanmu yang sudah pakai Skular. Mintain ke dia, kodenya ada di menu Paket dan Tagihan miliknya.') }}</x-ui.hint>
            </div>
            @if ($coin_referral_percent > 0)
                <span class="rounded-full bg-leaf px-2.5 py-1 font-display text-xs font-black" data-test="coin-referral-on">{{ __('Referral -:n%', ['n' => $coin_referral_percent]) }}</span>
            @endif
            @if ($coin_boost_percent > 0)
                <span class="rounded-full bg-brand-amber px-2.5 py-1 font-display text-xs font-black text-brand-ink" data-test="coin-boost-on">{{ __('Diskon -:n%', ['n' => $coin_boost_percent]) }}</span>
            @endif
        </div>
        @if ($coin_promo_error)
            <p class="mt-1.5 text-xs font-semibold text-coral" data-test="coin-promo-error">{{ $coin_promo_error }}</p>
        @endif

        @if ($coin_error)
            <p class="mt-3 rounded-2xl bg-white px-4 py-2 text-sm font-semibold text-red-700" role="alert" data-test="coin-error">{{ $coin_error }}</p>
        @endif

        <div @class(['mt-4 grid gap-4', 'lg:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)] lg:items-start' => $coin_custom['enabled']])>
        @if ($coin_custom['enabled'])
            @php
                $custom_start = collect($coin_custom['presets'])->first(fn (int $value): bool => $value >= 300) ?? $coin_custom['min'];
            @endphp
            <div
                class="rounded-[22px] bg-white p-4 text-brand-ink"
                data-test="coin-custom"
                x-data="{
                    min: {{ $coin_custom['min'] }},
                    max: {{ $coin_custom['max'] }},
                    rate: {{ $coin_custom['rate'] }},
                    roundTo: {{ $coin_custom['round_to'] }},
                    tiers: @js($coin_custom['tiers']),
                    amount: {{ $custom_start }},
                    get clamped() { const n = Math.round(Number(this.amount) || 0); return Math.min(this.max, Math.max(this.min, n)) },
                    get valid() { const n = Number(this.amount); return Number.isFinite(n) && n >= this.min && n <= this.max },
                    discountFor(n) { return this.tiers.reduce((d, t) => n >= t.from ? Math.max(d, t.discount) : d, 0) },
                    get discount() { return this.discountFor(this.clamped) },
                    round(v) { return Math.ceil(Math.round(v * 10000) / 10000 / this.roundTo) * this.roundTo },
                    refPercent: {{ $coin_referral_percent }},
                    boostPercent: {{ $coin_boost_percent }},
                    get base() { return this.round(this.clamped * this.rate * (100 - this.discount) / 100) },
                    get price() { const after = this.base - Math.round(this.base * this.refPercent / 100); return after - Math.floor(after * this.boostPercent / 100) },
                    get normal() { return this.round(this.clamped * this.rate) },
                    get nextTier() { return this.tiers.find((t) => t.from > this.clamped && t.discount > this.discount) || null },
                    get slider() { return Math.round(1000 * Math.log(this.clamped / this.min) / Math.log(this.max / this.min)) },
                    set slider(p) {
                        const raw = this.min * Math.pow(this.max / this.min, Number(p) / 1000);
                        const step = raw >= 3000 ? 50 : (raw >= 300 ? 10 : 1);
                        this.amount = Math.min(this.max, Math.max(this.min, Math.round(raw / step) * step));
                    },
                    rp(v) { return 'Rp' + Math.round(v).toLocaleString('id-ID') },
                    num(v) { return Math.round(v).toLocaleString('id-ID') },
                }"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="font-display text-sm font-black">{{ __('Isi sesukamu') }}</p>
                    <span class="rounded-full bg-leaf-soft px-2.5 py-0.5 font-display text-xs font-black text-leaf-ink" x-show="discount > 0" x-cloak data-test="coin-custom-discount">
                        <span x-text="'{{ __('Hemat') }} ' + discount + '%'"></span>
                    </span>
                </div>

                <div class="mt-3 flex items-center gap-3">
                    <x-icons.diamond class="size-9 shrink-0" :glint="false" />
                    <label class="sr-only" for="coin-custom-amount">{{ __('Jumlah Diamond') }}</label>
                    <input id="coin-custom-amount" type="number" inputmode="numeric" x-model.number="amount" x-on:change="amount = clamped" x-on:blur="amount = clamped" :min="min" :max="max" step="1"
                        class="sk-field num w-full min-w-0 font-display text-2xl font-black" data-test="coin-custom-amount" />
                </div>

                <label class="sr-only" for="coin-custom-slider">{{ __('Geser jumlah Diamond') }}</label>
                <input id="coin-custom-slider" type="range" min="0" max="1000" step="1" x-model.number="slider"
                    x-on:input="window.skularSfx?.slide($event.target.value / 1000)"
                    class="sk-range mt-4 w-full" data-sfx="none" data-test="coin-custom-slider" />

                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach ($coin_custom['presets'] as $preset)
                        <button type="button" x-on:click="amount = {{ $preset }}; $nextTick(() => window.skularSfx?.slide(slider / 1000))" data-sfx="none"
                            class="num rounded-full border-2 px-3 py-1 font-display text-xs font-black transition"
                            :class="clamped === {{ $preset }} ? 'border-navy bg-navy text-white' : 'border-brand-line text-zinc-700 hover:border-navy'">
                            {{ number_format($preset, 0, ',', '.') }}
                        </button>
                    @endforeach
                </div>

                <p class="mt-3 min-h-5 text-xs font-semibold text-leaf-ink" x-show="valid && nextTier" x-cloak>
                    <span x-text="nextTier ? '{{ __('Tambah') }} ' + num(nextTier.from - clamped) + ' {{ __('Diamond lagi biar hemat') }} ' + nextTier.discount + '%' : ''"></span>
                </p>
                <p class="mt-3 text-xs font-semibold text-red-600" x-show="! valid" x-cloak>
                    {{ __('Pilih antara :min dan :max Diamond ya.', ['min' => number_format($coin_custom['min'], 0, ',', '.'), 'max' => number_format($coin_custom['max'], 0, ',', '.')]) }}
                </p>

                <div class="mt-3 flex items-center justify-between gap-3">
                    <div>
                        <p class="num text-xs text-zinc-500 line-through" x-show="normal > price" x-cloak x-text="rp(normal)"></p>
                        <p class="num font-display text-2xl font-black" x-text="rp(price)" data-test="coin-custom-price"></p>
                    </div>
                    <x-actions.button type="button" x-on:click="valid && $wire.buyCustomCoins(clamped)" x-bind:disabled="! valid" wire:loading.attr="disabled" wire:target="buyCustomCoins" data-sfx="select" data-test="coin-custom-buy">
                        <span wire:loading.remove wire:target="buyCustomCoins">{{ __('Beli') }}</span>
                        <span wire:loading wire:target="buyCustomCoins">{{ __('Membuka...') }}</span>
                    </x-actions.button>
                </div>
            </div>

        @endif

        <div>
        @if ($coin_custom['enabled'])
            <p class="font-display text-xs font-black text-white/60">{{ __('Atau pilih paket') }}</p>
        @endif
        <div class="mt-2 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
            @foreach ($coin_packs as $pack)
                <button type="button" wire:click="buyCoins('{{ $pack->code }}')" wire:loading.attr="disabled" data-sfx="select" data-test="coin-pack-{{ $pack->code }}"
                    class="relative flex flex-col items-center gap-1 rounded-2xl border-2 border-white/15 bg-white/5 px-3 py-3.5 text-center transition hover:border-gold hover:bg-white/10 disabled:opacity-60">
                    @if (filled($pack_tags[$loop->index] ?? null))
                        <span class="absolute -top-2.5 rounded-full bg-coral px-2 py-0.5 font-display text-[0.6875rem] font-black">{{ __($pack_tags[$loop->index]) }}</span>
                    @endif
                    <x-icons.diamond class="size-8" :glint="$loop->last" />
                    <span class="num font-display text-2xl font-black text-white">{{ number_format((int) $pack->coin_amount, 0, ',', '.') }}</span>
                    @if ($coin_has_discount)
                        <s class="num text-xs text-white/55">{{ Rupiah::format($pack->price_normal) }}</s>
                    @endif
                    <span class="num mt-1 rounded-full bg-white px-3 py-1 font-display text-sm font-black text-brand-ink">{{ Rupiah::format($coin_net((int) $pack->price_normal)) }}</span>
                </button>
            @endforeach
        </div>
        </div>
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
