{{-- Payment status (App\Livewire\Premium\Status). A fresh paid order opens the full-screen celebration once. Pro is activated by the Midtrans webhook; while waiting, "Cek status pembayaran" asks Midtrans directly. --}}
@use('App\Support\Rupiah')
@use('App\Enums\OrderStatus')

<div class="mx-auto flex w-full max-w-xl flex-col gap-6 py-8" @if ($is_pending) wire:poll.5s @endif>
    <x-ui.card class="flex flex-col items-center gap-4 text-center" data-test="payment-status">
        @if ($order->status === OrderStatus::Paid)
            <div class="relative" data-payment-lock>
                <x-ui.icon-badge icon="check" tone="mint" size="lg" solid />
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight text-zinc-900">{{ __('Pembayaran berhasil') }}</h1>
            <p class="text-zinc-600">
                @if ($order->product->isCoinPack())
                    {{ __(':coins Diamond masuk dompetmu.', ['coins' => number_format((int) $order->product->coin_amount, 0, ',', '.')]) }}
                @elseif ($pro_until)
                    {{ __('Pro aktif sampai :date.', ['date' => $pro_until->locale('id')->translatedFormat('j F Y')]) }}
                @else
                    {{ __('Pro kamu sedang diaktifkan.') }}
                @endif
            </p>
            <x-actions.link-button :href="route('dashboard')" wire:navigate iconTrailing="arrow-right">{{ __('Lanjut ke dashboard') }}</x-actions.link-button>

            {{-- Festive full-screen celebration once per order in this browser, only for a payment that landed in the
                 last hour (also when the waiting page turns paid through wire:poll). --}}
            @if ($order->product->isCoinPack())
                <x-actions.link-button :href="route('game.arena')" variant="outline" icon="puzzle-piece">{{ __('Main Skular Arena') }}</x-actions.link-button>
            @elseif ($order->paid_at === null || $order->paid_at->gt(now()->subHour()))
                <div
                    hidden
                    data-test="payment-celebrate"
                    x-data
                    x-init="
                        const key = 'skular.paid.' + @js($order->order_id);
                        let seen = false;
                        try { seen = window.localStorage.getItem(key) === '1'; window.localStorage.setItem(key, '1'); } catch (error) {}
                        if (! seen) {
                            // Revisi 2026-12-10 malam: the same glass break as the Toko discount, then the celebration.
                            window.skularShatter?.(document.querySelector('[data-payment-lock]'), { radius: '9999px' });
                            window.skularCelebrate?.({
                                eyebrow: @js(__('Pembayaran berhasil')),
                                title: @js(__('Yeay, kamu udah Pro!')),
                                lines: [
                                    @js($pro_until ? __('Semua fitur Pro kebuka sampai :date.', ['date' => $pro_until->locale('id')->translatedFormat('j F Y')]) : __('Semua fitur Pro langsung kebuka.')),
                                    @js(__('Mulai dari Setoran Berkas: setor sekali, pakai buat semua beasiswa.')),
                                ],
                                badge: 'gift',
                                cta: @js(__('Gas pakai Pro!')),
                            });
                        }
                    "
                ></div>
            @endif
        @elseif ($is_pending)
            <x-ui.icon-badge icon="clock" tone="amber" size="lg" solid />
            <h1 class="text-2xl font-extrabold tracking-tight text-zinc-900">{{ __('Menunggu pembayaran') }}</h1>
            <p class="text-zinc-600">{{ __('Selesaikan pembayaranmu.') }}</p>
            <div class="flex flex-wrap justify-center gap-3">
                <x-actions.button wire:click="checkStatus" icon="arrow-path" loading-text="{{ __('Mengecek...') }}" data-test="payment-check">{{ __('Cek status pembayaran') }}</x-actions.button>
                <x-actions.link-button :href="route('premium', ['paket' => $order->product->code])" variant="outline">{{ __('Buka lagi halaman pembayaran') }}</x-actions.link-button>
            </div>
            @if ($notice)
                <p class="text-sm text-zinc-600" role="status" data-test="payment-check-notice">{{ $notice }}</p>
            @endif
        @else
            <x-ui.icon-badge icon="x-mark" tone="rose" size="lg" solid />
            <h1 class="text-2xl font-extrabold tracking-tight text-zinc-900">{{ __('Pembayaran belum berhasil') }}</h1>
            <p class="text-zinc-600">{{ __('Kamu belum ditagih. Kamu bisa mencoba lagi kapan saja.') }}</p>
            <x-actions.link-button :href="route('premium', ['paket' => $order->product->code])">{{ __('Coba lagi') }}</x-actions.link-button>
        @endif

        <dl class="mt-2 grid w-full grid-cols-2 gap-3 border-t border-zinc-100 pt-4 text-start text-sm">
            <dt class="text-zinc-500">{{ __('Paket') }}</dt>
            <dd class="font-semibold text-zinc-800">{{ $order->product->name }}</dd>
            <dt class="text-zinc-500">{{ __('Jumlah') }}</dt>
            <dd class="font-semibold text-zinc-800">{{ Rupiah::format($order->amount) }}</dd>
            <dt class="text-zinc-500">{{ __('Nomor pesanan') }}</dt>
            <dd class="font-mono text-xs font-semibold break-all text-zinc-800">{{ $order->order_id }}</dd>
        </dl>
    </x-ui.card>

    <a href="https://wa.me/{{ config('services.support.whatsapp') }}?text={{ rawurlencode('Halo Skular, saya mau tanya soal pesanan '.$order->order_id) }}" target="_blank" rel="noopener" class="text-center text-sm font-semibold text-brand-teal hover:underline">
        {{ __('Tanya lewat WhatsApp') }}
    </a>
</div>
