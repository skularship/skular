{{-- Floating "Laporkan" button (App\Livewire\Support\QuickReport, revisi 2026-12-05). A small round button that tucks
     away while the mentee scrolls down and comes back when they stop or scroll up; it shows its label on hover. Tapping
     opens a clean sheet: pick what is wrong, optionally add a sentence, send. The browser adds the page, title, screen
     size and the last JS errors (window.skularErrors, resources/js/app.js); nothing else is collected. --}}
<div
    x-data="{
        open: false,
        hidden: false,
        kind: '',
        note: '',
        sent: false,
        sending: false,
        last: window.scrollY,
        idle: null,
        kinds: @js([
            ['key' => 'error', 'label' => __('Ada error'), 'icon' => 'exclamation-triangle'],
            ['key' => 'design', 'label' => __('Kurang menarik'), 'icon' => 'paint-brush'],
            ['key' => 'confusing', 'label' => __('Terlalu ribet'), 'icon' => 'question-mark-circle'],
            ['key' => 'other', 'label' => __('Lainnya'), 'icon' => 'chat-bubble-left-ellipsis'],
        ]),
        scrolled() {
            const y = window.scrollY;
            if (! this.open) { this.hidden = y > this.last && y > 120; }
            this.last = y;
            clearTimeout(this.idle);
            this.idle = setTimeout(() => { this.hidden = false }, 900);
        },
        async send() {
            if (! this.kind || this.sending) { return; }
            this.sending = true;
            const ok = await $wire.send(this.kind, this.note, {
                url: window.location.href,
                title: document.title,
                screen: window.innerWidth + 'x' + window.innerHeight,
                errors: (window.skularErrors || []).slice(-3),
            });
            this.sending = false;
            if (ok) { this.sent = true; this.note = ''; setTimeout(() => { this.open = false; this.sent = false; this.kind = '' }, 1600); }
        },
    }"
    x-on:scroll.window.passive="scrolled()"
    x-on:keydown.escape.window="open = false"
    class="pointer-events-none fixed end-4 bottom-[calc(max(0.75rem,env(safe-area-inset-bottom))+5.25rem)] z-40 flex flex-col items-end gap-3 lg:end-6 lg:bottom-6"
    data-no-reveal
    data-test="quick-report"
>
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition duration-200 ease-out"
        x-transition:enter-start="opacity-0 translate-y-2 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition duration-150 ease-in"
        x-transition:leave-end="opacity-0 translate-y-2 scale-95"
        x-on:click.outside="open = false"
        class="pointer-events-auto w-[min(20rem,calc(100vw-2rem))] origin-bottom-right rounded-3xl border border-brand-line bg-white p-4 shadow-[0_28px_60px_-28px_rgb(27_27_24/0.5)]"
        role="dialog"
        aria-label="{{ __('Laporkan masalah') }}"
    >
        <template x-if="! sent">
            <div>
                <p class="font-display text-[15px] font-extrabold text-brand-ink">{{ __('Ada yang ganjal?') }}</p>
                <p class="mt-0.5 text-xs text-zinc-500">{{ __('Pilih satu, sisanya sistem yang catat (halaman, layar, error).') }}</p>

                <div class="mt-3 grid grid-cols-2 gap-2">
                    <template x-for="option in kinds" :key="option.key">
                        <button
                            type="button"
                            x-on:click="kind = option.key"
                            data-sfx="select"
                            class="flex min-h-11 items-center gap-2 rounded-2xl border-2 px-3 text-start font-display text-[13px] font-extrabold transition"
                            x-bind:class="kind === option.key ? 'border-brand-teal bg-brand-teal-soft text-brand-teal-deep' : 'border-brand-line text-zinc-600 hover:border-brand-teal/50'"
                            x-bind:data-test="'quick-report-' + option.key"
                            x-text="option.label"
                        ></button>
                    </template>
                </div>

                <textarea
                    x-model="note"
                    x-show="kind !== ''"
                    x-cloak
                    rows="2"
                    maxlength="1200"
                    placeholder="{{ __('Opsional: ceritain singkat, misal tombol apa yang bikin bingung') }}"
                    class="mt-3 w-full resize-none rounded-2xl border-2 border-brand-line px-3 py-2 text-sm outline-none focus:border-brand-teal"
                    data-test="quick-report-note"
                ></textarea>

                @error('report')
                    <p class="mt-2 text-xs font-semibold text-coral-ink" role="alert">{{ $message }}</p>
                @enderror

                <button
                    type="button"
                    x-on:click="send()"
                    x-bind:disabled="! kind || sending"
                    data-sfx="success"
                    class="sk-btn-3d sk-btn--primary mt-3 inline-flex h-11 w-full items-center justify-center gap-2 rounded-2xl font-display text-sm font-black disabled:opacity-50"
                    data-test="quick-report-send"
                >
                    <span x-show="! sending">{{ __('Kirim laporan') }}</span>
                    <span x-show="sending" x-cloak>{{ __('Mengirim…') }}</span>
                </button>
            </div>
        </template>
        <template x-if="sent">
            <div class="py-3 text-center">
                <span class="sk-ov-pop mx-auto grid size-12 place-items-center rounded-full bg-leaf text-white"><x-icons.app-icon name="check" class="size-6" /></span>
                <p class="mt-2 font-display text-[15px] font-extrabold text-brand-ink">{{ __('Terkirim, makasih!') }}</p>
                <p class="text-xs text-zinc-500">{{ __('Tim Skular akan cek secepatnya.') }}</p>
            </div>
        </template>
    </div>

    <button
        type="button"
        x-on:click="open = ! open"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        x-bind:class="hidden && ! open ? 'translate-y-24 opacity-0' : 'translate-y-0 opacity-100'"
        data-sfx="select"
        class="group pointer-events-auto inline-flex h-11 items-center gap-0 rounded-full border border-brand-line bg-white/95 ps-3 pe-3 text-zinc-600 shadow-[0_14px_30px_-16px_rgb(27_27_24/0.55)] transition-[transform,opacity,padding,gap] duration-300 hover:gap-2 hover:pe-4 hover:text-brand-teal-deep focus-visible:gap-2 focus-visible:pe-4"
        aria-label="{{ __('Laporkan masalah') }}"
        data-test="quick-report-button"
    >
        <x-icons.app-icon name="flag" class="size-5" />
        <span class="max-w-0 overflow-hidden font-display text-sm font-extrabold whitespace-nowrap transition-[max-width] duration-300 group-hover:max-w-28 group-focus-visible:max-w-28">{{ __('Laporkan') }}</span>
    </button>
</div>
