{{-- Pro checkout pop-up (App\Livewire\Premium\QuickCheckout, revisi 2026-12-10 malam). Opens from a Pro cloud lock
     on any mentee page: pick a plan, the best voucher and Lucky Draw win are already applied (same rules as Toko),
     pay here with Snap. Referral codes and the full comparison stay in Toko. --}}
@use('App\Support\Rupiah')

<div
    x-data="{
        openSnap(detail, snap) {
            const finish = () => { window.location.href = detail.finish_url };
            const open = () => {
                if (! window.snap) { window.location.href = @js(route('premium')); return; }
                window.snap.pay(detail.token, { onSuccess: finish, onPending: finish, onError: () => {}, onClose: () => {} });
            };
            if (window.snap) { open(); return; }
            const script = document.createElement('script');
            script.id = 'midtrans-snap';
            script.src = snap.snap_js_url;
            script.setAttribute('data-client-key', snap.client_key);
            script.onload = open;
            script.onerror = () => { script.remove(); window.location.href = @js(route('premium')) };
            document.head.appendChild(script);
        },
    }"
    x-init="window.skularProCheckout = true"
    x-on:pro-snap.window="openSnap($event.detail, @js($snap))"
    x-on:keydown.escape.window="$wire.open && $wire.close()"
    data-float-ignore
    data-test="quick-checkout"
>
    @if ($open)
        <div class="fixed inset-0 z-[96] bg-navy/50 backdrop-blur-[2px]" x-on:click="$wire.close()" x-transition.opacity aria-hidden="true"></div>
        <section
            class="sk-topup-sheet fixed inset-x-0 bottom-0 z-[97] mx-auto max-h-[88dvh] w-full max-w-lg overflow-y-auto rounded-t-[28px] bg-white px-5 pt-3 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-[0_-24px_60px_-20px_rgb(0_0_0/0.35)] sm:bottom-6 sm:rounded-[28px]"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('Buka Pro') }}"
        >
            <span class="mx-auto block h-1.5 w-12 rounded-full bg-zinc-200 sm:hidden" aria-hidden="true"></span>

            <div class="mt-3 flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="sk-prolock__lock sk-quick-lock" aria-hidden="true">
                        <svg viewBox="0 0 48 48" class="size-full" fill="none">
                            <path class="sk-quick-lock__shackle" d="M15 22v-6a9 9 0 0 1 18 0v6" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" />
                            <rect x="9" y="21" width="30" height="22" rx="7" fill="currentColor" />
                            <circle cx="24" cy="30.5" r="3.2" fill="white" />
                        </svg>
                    </span>
                    <div>
                        <p class="font-display text-lg leading-tight font-black text-brand-ink">{{ __('Buka semua dengan Pro') }}</p>
                        <p class="text-sm text-zinc-600">{{ __('Bayar di sini, langsung kebuka.') }}</p>
                    </div>
                </div>
                <button type="button" wire:click="close" class="grid size-9 shrink-0 place-items-center rounded-full bg-zinc-100 hover:bg-zinc-200" aria-label="{{ __('Tutup') }}" data-sfx="back">
                    <x-icons.app-icon name="x-mark" class="size-5" />
                </button>
            </div>

            @if ($voucher || $boost)
                <div class="mt-4 flex flex-wrap gap-1.5" data-test="quick-checkout-discounts">
                    @if ($voucher)
                        <span class="sk-discount-chip rounded-full sk-grad-sunrise px-3 py-1 font-display text-xs font-black text-brand-ink">{{ __('Voucher -:p%', ['p' => $voucher->percent]) }}</span>
                    @endif
                    @if ($boost)
                        <span class="sk-discount-chip rounded-full bg-coral-soft px-3 py-1 font-display text-xs font-black text-coral-ink">{{ __('Lucky Draw -:p%', ['p' => $boost->percent]) }}</span>
                    @endif
                    <span class="self-center text-xs text-zinc-500">{{ __('sudah otomatis dipakai') }}</span>
                </div>
            @endif

            @if ($error)
                <p class="mt-3 rounded-2xl bg-red-50 px-4 py-2 text-sm font-semibold text-red-700" role="alert">{{ $error }}</p>
            @endif

            <div class="mt-4 grid gap-2">
                @foreach ($plans as $plan)
                    @php
                        $quote = $plan['quote'];
                        $is_on = $quote->code === $selected;
                    @endphp
                    <button
                        type="button"
                        wire:click="pick('{{ $quote->code }}')"
                        wire:key="quick-{{ $quote->code }}"
                        data-sfx="select"
                        @class([
                            'flex items-center justify-between gap-3 rounded-2xl border-2 px-4 py-3 text-start transition',
                            'border-brand-teal bg-brand-teal-soft' => $is_on,
                            'border-brand-line bg-white hover:border-brand-teal/50' => ! $is_on,
                        ])
                        data-test="quick-plan-{{ $quote->code }}"
                    >
                        <span>
                            <span class="block font-display font-extrabold text-brand-ink">{{ $quote->name }}</span>
                            <span class="text-xs text-zinc-500">{{ trans_choice(':n bulan|:n bulan', $quote->months, ['n' => $quote->months]) }}</span>
                        </span>
                        <span class="text-end">
                            @if ($plan['total'] < $quote->amount)
                                <s class="sk-strike num block text-xs text-zinc-400">{{ Rupiah::format($quote->amount) }}</s>
                            @endif
                            <span class="num font-display text-lg font-black text-brand-ink">{{ Rupiah::format($plan['total']) }}</span>
                        </span>
                    </button>
                @endforeach
            </div>

            <x-actions.button type="button" wire:click="pay" class="mt-4 w-full justify-center" icon="lock-open" data-sfx="unlock" data-test="quick-checkout-pay">{{ __('Bayar & buka Pro') }}</x-actions.button>

            <div class="mt-3 flex items-center justify-between gap-3 text-[11px] text-zinc-500">
                <p>
                    {{ __('Dengan membayar, kamu setuju') }}
                    <a href="{{ route('legal.terms') }}" target="_blank" class="underline">{{ __('S&K') }}</a>
                    {{ __('dan') }}
                    <a href="{{ route('legal.refund') }}" target="_blank" class="underline">{{ __('Pengembalian Dana') }}</a>.
                </p>
                <a href="{{ route('premium') }}" wire:navigate class="shrink-0 font-bold text-brand-teal-deep hover:underline" data-test="quick-checkout-to-shop">{{ __('Kode referral? Ke Toko') }}</a>
            </div>
        </section>
    @endif
</div>
