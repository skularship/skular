{{-- Diamond top-up sheet (App\Livewire\Wallet\TopUpSheet, revisi 2026-12-06). Slides up on any mentee page when a
     Diamond payment fails for lack of balance: how much was needed, a real time-limited discount (rescue voucher or
     a bigger Lucky Draw win) with its countdown, the packs at the discounted price paid right here with Snap, and a
     small "Pergi ke Toko". --}}
@use('App\Support\Rupiah')

<div
    x-data="{
        left: '',
        timer: null,
        tick(end) {
            const s = Math.max(0, Math.floor((end - Date.now()) / 1000));
            this.left = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
        },
        openSnap(detail, snap) {
            const finish = () => { window.location.href = detail.finish_url };
            const open = () => {
                if (! window.snap) { window.location.href = @js(route('premium').'#diamond'); return; }
                window.snap.pay(detail.token, { onSuccess: finish, onPending: finish, onError: () => {}, onClose: () => {} });
            };
            if (window.snap) { open(); return; }
            const script = document.createElement('script');
            script.id = 'midtrans-snap';
            script.src = snap.snap_js_url;
            script.setAttribute('data-client-key', snap.client_key);
            script.onload = open;
            script.onerror = () => { script.remove(); window.location.href = @js(route('premium').'#diamond') };
            document.head.appendChild(script);
        },
    }"
    x-on:top-up-snap.window="openSnap($event.detail, @js($snap))"
    x-on:keydown.escape.window="$wire.open && $wire.close()"
    data-float-ignore
    data-test="top-up-sheet"
>
    @if ($open)
        <div class="fixed inset-0 z-[96] bg-navy/50 backdrop-blur-[2px]" x-on:click="$wire.close()" x-transition.opacity aria-hidden="true"></div>
        <section
            class="sk-topup-sheet fixed inset-x-0 bottom-0 z-[97] mx-auto max-h-[88dvh] w-full max-w-lg overflow-y-auto rounded-t-[28px] bg-navy px-5 pt-3 pb-[max(1.25rem,env(safe-area-inset-bottom))] text-white shadow-[0_-24px_60px_-20px_rgb(0_0_0/0.5)]"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('Isi Diamond') }}"
        >
            <span class="mx-auto block h-1.5 w-12 rounded-full bg-white/25" aria-hidden="true"></span>

            <div class="mt-3 flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <x-icons.diamond class="size-11 sk-diamond--float" />
                    <div>
                        <p class="font-display text-lg leading-tight font-black">{{ __('Diamond-mu kurang dikit') }}</p>
                        <p class="num text-sm text-white/70">
                            @if ($need > 0)
                                {{ __('Butuh :need, saldo :balance', ['need' => number_format($need, 0, ',', '.'), 'balance' => number_format($balance, 0, ',', '.')]) }}
                            @else
                                {{ __('Saldo :balance', ['balance' => number_format($balance, 0, ',', '.')]) }}
                            @endif
                        </p>
                    </div>
                </div>
                <button type="button" wire:click="close" class="grid size-9 shrink-0 place-items-center rounded-full bg-white/10 hover:bg-white/20" aria-label="{{ __('Tutup') }}" data-sfx="back">
                    <x-icons.app-icon name="x-mark" class="size-5" />
                </button>
            </div>

            @if ($boost)
                {{-- A real discount: the rescue voucher or a bigger Lucky Draw win, with its true end time. --}}
                <div
                    class="sk-topup-deal relative mt-4 overflow-hidden rounded-2xl sk-grad-sunrise px-4 py-3 text-brand-ink"
                    x-init="const end = Date.parse(@js($boost->expires_at?->toIso8601String())); tick(end); clearInterval(timer); timer = setInterval(() => tick(end), 1000)"
                    x-on:remove="clearInterval(timer)"
                    data-test="top-up-deal"
                >
                    <span class="sk-gacha-shine pointer-events-none absolute inset-0 opacity-40" aria-hidden="true"></span>
                    <div class="relative flex items-center justify-between gap-3">
                        <div>
                            <p class="font-display text-[0.6875rem] font-black tracking-wide">{{ __('DISKON BESAR KHUSUS SEKARANG') }}</p>
                            <p class="num font-display text-3xl leading-none font-black">-{{ (int) $boost->percent }}%</p>
                        </div>
                        <div class="text-end">
                            <p class="text-[0.6875rem] font-bold">{{ __('Berakhir dalam') }}</p>
                            <p class="num font-display text-xl font-black tabular-nums" x-text="left"></p>
                        </div>
                    </div>
                </div>
            @endif

            @if ($error)
                <p class="mt-3 rounded-2xl bg-white px-4 py-2 text-sm font-semibold text-red-700" role="alert">{{ $error }}</p>
            @endif

            @php
                // The smallest pack that covers what was needed gets the "Pas buat ini" tag.
                $fit_index = $packs->search(fn ($pack): bool => $balance + (int) $pack->coin_amount >= $need);
            @endphp
            <div class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                @foreach ($packs as $pack)
                    @php
                        $normal = (int) $pack->price_normal;
                        $net = $boost ? $normal - intdiv($normal * (int) $boost->percent, 100) : $normal;
                        $is_fit = $fit_index === $loop->index;
                    @endphp
                    <button
                        type="button"
                        wire:click="buy('{{ $pack->code }}')"
                        wire:loading.attr="disabled"
                        wire:key="topup-{{ $pack->code }}"
                        data-sfx="select"
                        data-test="top-up-pack-{{ $pack->code }}"
                        @class([
                            'relative flex flex-col items-center gap-1 rounded-2xl border-2 bg-white/5 px-3 py-3 text-center transition hover:bg-white/10 disabled:opacity-60',
                            'border-gold' => $is_fit,
                            'border-white/15 hover:border-gold' => ! $is_fit,
                        ])
                    >
                        @if ($is_fit)
                            <span class="absolute -top-2.5 rounded-full bg-coral px-2 py-0.5 font-display text-[0.6875rem] font-black">{{ __('Pas buat ini') }}</span>
                        @endif
                        <x-icons.diamond class="size-7" :glint="false" />
                        <span class="num font-display text-xl font-black">{{ number_format((int) $pack->coin_amount, 0, ',', '.') }}</span>
                        @if ($net < $normal)
                            <s class="num text-xs text-white/55">{{ Rupiah::format($normal) }}</s>
                        @endif
                        <span class="num rounded-full bg-white px-3 py-1 font-display text-sm font-black text-brand-ink">{{ Rupiah::format($net) }}</span>
                    </button>
                @endforeach
            </div>

            <div class="mt-4 flex items-center justify-between gap-3">
                <p class="text-xs text-white/60">{{ __('Bayar di sini, Diamond masuk otomatis. Dari HP bisa langsung pakai GoPay.') }}</p>
                <a href="{{ route('premium') }}#diamond" wire:navigate class="shrink-0 rounded-full border border-white/25 px-3 py-1.5 font-display text-xs font-black text-white/85 hover:bg-white/10" data-test="top-up-to-shop">{{ __('Pergi ke Toko') }}</a>
            </div>
        </section>
    @endif
</div>
