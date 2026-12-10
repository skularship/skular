{{-- Pro nudge pop-up (App\Livewire\Notifications\ProNudge, revisi 2026-12-07), non-Pro mentees only, never on Toko, profiling or a timed test runner. It sits above the report button (quick-report) and waits while a guided tour is open.
     The browser keeps the clock in localStorage (skular.nudge.last) so the interval survives page changes, and asks
     after a full-screen celebration closes (skular:celebrate-closed, i.e. a finished step). The code, its percent and
     expiry come from the server. Data: $offer, $active, $interval_ms. --}}
<div
    @if ($active)
        x-data="{
            every: {{ $interval_ms }},
            copied: false,
            tick() {
                const last = Number(localStorage.getItem('skular.nudge.last') || 0);
                if (! last) { localStorage.setItem('skular.nudge.last', String(Date.now())); return; }
                // QC 2026-12-05: never on top of a guided tour (it waits for the next tick instead).
                const touring = Array.from(document.querySelectorAll('[data-test=product-tour]')).some((tour) => tour.getClientRects().length > 0);
                if (Date.now() - last >= this.every && document.visibilityState === 'visible' && ! touring) {
                    localStorage.setItem('skular.nudge.last', String(Date.now()));
                    $wire.nudge('timer');
                }
            },
            copy(code) {
                navigator.clipboard?.writeText(code).then(() => { this.copied = true; setTimeout(() => this.copied = false, 1800); });
            },
        }"
        x-init="setTimeout(() => tick(), 3000); const timer = setInterval(() => tick(), 15000); document.addEventListener('livewire:navigating', () => clearInterval(timer), { once: true })"
        x-on:skular:celebrate-closed.window="localStorage.setItem('skular.nudge.last', String(Date.now())); setTimeout(() => $wire.nudge('step'), 700)"
    @endif
    data-test="pro-nudge"
>
    @if ($active && $offer)
        <aside
            class="sk-pop-in fixed end-3 bottom-[calc(max(0.75rem,env(safe-area-inset-bottom))+9rem)] w-[min(22rem,calc(100vw-1.5rem))] overflow-hidden rounded-[24px] bg-navy text-white shadow-[0_6px_0_var(--color-brand-line),0_24px_60px_-20px_rgb(9_9_11/0.5)] lg:end-6 lg:bottom-[5.5rem] z-[60]"
            role="dialog"
            data-float-ignore
            aria-label="{{ __('Diskon Pro buat kamu') }}"
            wire:key="nudge-{{ $offer['code'] }}"
            data-test="pro-nudge-card"
        >
            <span class="sk-gacha-rays pointer-events-none absolute -end-20 -top-20 size-56 opacity-30" aria-hidden="true"></span>
            <button type="button" wire:click="dismiss" class="absolute end-1.5 top-1.5 z-10 grid size-10 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="{{ __('Tutup') }}" data-sfx="back" data-fx="none" data-test="pro-nudge-close">
                <x-icons.app-icon name="x-mark" class="size-4" />
            </button>

            <div class="relative p-4 pe-12">
                <p class="font-display text-[0.6875rem] font-black tracking-wide text-gold uppercase">{{ $offer['fresh'] ? __('Voucher baru buat kamu') : __('Vouchermu masih ada') }}</p>
                <p class="mt-1 font-display text-[1.0625rem] leading-snug font-black">{{ $offer['line'] }}</p>
            </div>

            <div class="relative mx-4 flex items-center gap-3 rounded-2xl border-2 border-dashed border-gold/60 bg-white/5 p-2.5">
                <span class="num grid size-14 shrink-0 place-items-center rounded-xl sk-grad-sunrise font-display text-xl font-black text-brand-ink">{{ $offer['percent'] }}%</span>
                <div class="min-w-0 flex-1">
                    <p class="font-mono text-base font-bold tracking-wider" data-test="pro-nudge-code">{{ $offer['code'] }}</p>
                    @if ($offer['expires'])
                        <p class="text-[0.6875rem] text-white/60">{{ __('Berakhir :when', ['when' => $offer['expires']]) }}</p>
                    @endif
                    {{-- Keputusan Farhan 2026-12-09: the percent follows the mentee's effort (voucher.nudge.effort_tiers). --}}
                    <p class="text-[0.6875rem] text-gold/90" data-test="pro-nudge-effort">{{ __('Makin rajin kamu, makin gede diskon berikutnya.') }}</p>
                </div>
                <button type="button" x-on:click="copy(@js($offer['code']))" class="shrink-0 rounded-full bg-white/10 px-3 py-1.5 font-display text-xs font-black hover:bg-white/20" data-sfx="select">
                    <span x-show="! copied">{{ __('Salin') }}</span>
                    <span x-show="copied" x-cloak>{{ __('Tersalin!') }}</span>
                </button>
            </div>

            <div class="relative mx-4 mt-3 flex items-start gap-2 rounded-xl bg-white/5 p-2.5 text-[0.8125rem] text-white/85">
                <x-icons.app-icon :name="$offer['benefit']['icon']" variant="s" class="mt-0.5 size-4 shrink-0 text-gold" />
                <span><span class="font-display font-black text-white">{{ __('Bocoran Pro:') }}</span> {{ $offer['benefit']['text'] }}</span>
            </div>

            <div class="relative flex items-center gap-2 p-4">
                <a href="{{ route('premium') }}#voucher" wire:navigate class="sk-btn-3d sk-btn--primary inline-flex h-10 flex-1 items-center justify-center rounded-2xl font-display text-sm font-black" data-sfx="next" data-test="pro-nudge-cta">{{ __('Pakai di Toko') }}</a>
                <button type="button" wire:click="dismiss" class="h-10 rounded-2xl px-3 font-display text-xs font-bold text-white/60 hover:text-white" data-sfx="none" data-test="pro-nudge-later">{{ __('Nanti aja') }}</button>
            </div>
        </aside>
    @elseif ($active && $flash)
        {{-- FLASH SALE tab (revisi 2026-12-06 malam): small, on the right edge above the floating buttons, closable per
             code (localStorage), with a live countdown to the code's expiry. --}}
        <div
            x-data="{
                code: @js($flash['code']),
                ends: {{ $flash['ends_ms'] }},
                left: '',
                hidden: false,
                init() {
                    this.hidden = localStorage.getItem('skular.flash.closed') === this.code;
                    const run = () => {
                        const s = Math.max(0, Math.floor((this.ends - Date.now()) / 1000));
                        if (s === 0) { this.hidden = true; }
                        this.left = [Math.floor(s / 3600), Math.floor(s / 60) % 60, s % 60].map((n) => String(n).padStart(2, '0')).join(':');
                    };
                    run();
                    const timer = setInterval(run, 1000);
                    document.addEventListener('livewire:navigating', () => clearInterval(timer), { once: true });
                },
            }"
            x-show="! hidden"
            x-cloak
            wire:key="flash-{{ $flash['code'] }}"
            class="sk-pop-in fixed end-2 top-[38%] z-30 block w-[6.75rem] rounded-2xl bg-gold px-2 pt-2 pb-2.5 text-center text-brand-ink shadow-[0_4px_0_var(--color-brand-line),0_14px_30px_-12px_rgb(9_9_11/0.45)] ring-2 ring-white transition hover:-translate-y-0.5 sm:w-32 lg:end-4"
            data-float-obstacle
            data-test="flash-sale"
        >
            <button type="button" x-on:click="hidden = true; localStorage.setItem('skular.flash.closed', code)" class="absolute -start-3 -top-3 z-10 grid size-8 place-items-center rounded-full bg-navy text-white" aria-label="{{ __('Tutup') }}" data-sfx="back" data-test="flash-sale-close">
                <x-icons.app-icon name="x-mark" class="size-3.5" />
            </button>
            <a href="{{ route('premium') }}#voucher" wire:navigate class="block" data-sfx="next">
            <span class="block font-display text-[0.625rem] font-black tracking-wider uppercase">{{ __('Flash sale!!') }}</span>
            <span class="num block font-display text-xl leading-none font-black">-{{ $flash['percent'] }}%</span>
            <span class="num mt-1 block rounded-lg bg-white/70 px-1 py-0.5 font-mono text-xs font-bold tracking-wider sm:text-sm" x-text="left"></span>
            </a>
        </div>
    @endif
</div>
