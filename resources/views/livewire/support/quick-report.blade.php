{{-- Floating "Tanya / lapor" button (App\Livewire\Support\QuickReport, revisi 2026-12-05; Feedback T1 2026-12-08:
     "Aku bingung" first, WhatsApp with the report number after every send, opened by "Bingung" on a Daftar step through
     the window event quick-report-open {kind, note}). A small round button that tucks
     away while the mentee scrolls down and comes back when they stop or scroll up; it shows its label on hover. Tapping
     opens a clean sheet: pick what is wrong, optionally add a sentence, send. The browser adds the page, title, screen
     size and the last JS errors (window.skularErrors, resources/js/app.js); nothing else is collected. Perbaikan 2026-12-09:
     the sheet opens at once; the page snapshot runs later (planCapture) so opening never freezes.
     Revisi 2026-12-05: every minute (counted across pages in sessionStorage) a small bubble "Ada masalah? Laporkan!"
     points at the button for 10 seconds, then shrinks smoothly into it. Off when $hint is false (Try Out runner).
     Feedback T2 2026-12-08: "Laporanmu" lists the mentee's reports with their status and the answer of the team or
     Mentor AI; a dot on the button (users.support_reply_unread_at) means an answer is waiting and opens the list. --}}
<div
    x-data="{
        open: false,
        hidden: false,
        kind: '',
        note: '',
        sent: false,
        sending: false,
        showInbox: false,
        step: '',
        scholarship: null,
        wa: '',
        shot: null,
        shotBusy: false,
        canCapture: true,
        captureTimer: null,
        last: window.scrollY,
        idle: null,
        hint: false,
        hintOn: @js($hint),
        hintTimer: null,
        hintHide: null,
        init() {
            if (this.hintOn) { this.planHint(); }
        },
        openWith(detail) {
            this.hideHint();
            this.sent = false;
            this.kind = (detail && this.kinds.some((option) => option.key === detail.kind)) ? detail.kind : '';
            this.note = (detail && typeof detail.note === 'string') ? detail.note.slice(0, 300) : '';
            this.step = (detail && typeof detail.step === 'string') ? detail.step.slice(0, 32) : '';
            this.scholarship = (detail && Number.isInteger(detail.scholarship)) ? detail.scholarship : null;
            this.showInbox = false;
            this.hidden = false;
            this.open = true;
            this.$nextTick(() => this.$refs.sheet?.querySelector('textarea')?.focus());
        },
        destroy() {
            clearTimeout(this.hintTimer);
            clearTimeout(this.hintHide);
            this.cancelCapture();
            this.dockHint(false);
            delete document.documentElement.dataset.reportOpen;
        },
        dockHint(on) {
            // Revisi 2026-12-06: the Mentor button rises first, then the bubble comes in above the flag.
            document.documentElement.style.setProperty('--sk-report-hint', on ? '3.9rem' : '0px');
        },
        hideHint() {
            this.hint = false;
            clearTimeout(this.hintHide);
            setTimeout(() => { if (! this.hint) { this.dockHint(false); } }, 450);
        },
        planHint() {
            const every = 60000;
            let at = Number(sessionStorage.getItem('skular.report.hint') || 0);
            if (! at) { at = Date.now(); try { sessionStorage.setItem('skular.report.hint', String(at)); } catch (e) {} }
            const wait = Math.max(4000, every - (Date.now() - at));
            clearTimeout(this.hintTimer);
            this.hintTimer = setTimeout(() => this.showHint(), wait);
        },
        showHint() {
            try { sessionStorage.setItem('skular.report.hint', String(Date.now())); } catch (e) {}
            if (! this.open && document.visibilityState === 'visible') {
                this.hidden = false;
                this.dockHint(true);
                clearTimeout(this.hintHide);
                setTimeout(() => { if (! this.open) { this.hint = true; } }, 320);
                this.hintHide = setTimeout(() => this.hideHint(), 10320);
            }
            this.planHint();
        },
        kinds: @js([
            ['key' => 'confusing', 'label' => __('Aku bingung'), 'icon' => 'question-mark-circle'],
            ['key' => 'error', 'label' => __('Ada error'), 'icon' => 'exclamation-triangle'],
            ['key' => 'scholarship', 'label' => __('Info beasiswa salah'), 'icon' => 'academic-cap'],
            ['key' => 'other', 'label' => __('Saran / lainnya'), 'icon' => 'chat-bubble-left-ellipsis'],
        ]),
        // Revisi 2026-12-07: the page is snapshotted from the DOM (no permission prompt, the dock is skipped); the
        // mentee can remove it, retake it, or pick a file. Uploaded only when sent.
        // Perbaikan 2026-12-09: the snapshot blocks the main thread for a moment, so it never runs while the sheet
        // opens. It waits until a kind is picked, the sheet has finished animating and the browser is idle.
        planCapture() {
            this.cancelCapture();
            if (! this.open || ! this.kind || this.shot || this.sent || this.showInbox) { return; }
            this.captureTimer = setTimeout(() => {
                const run = () => { this.captureTimer = null; this.capture(); };
                if (window.requestIdleCallback) {
                    this.captureTimer = requestIdleCallback(run, { timeout: 1500 });
                    this.captureIdle = true;
                } else {
                    run();
                }
            }, 450);
        },
        cancelCapture() {
            if (this.captureIdle && window.cancelIdleCallback) { cancelIdleCallback(this.captureTimer); }
            clearTimeout(this.captureTimer);
            this.captureTimer = null;
            this.captureIdle = false;
        },
        captureIdle: false,
        async capture() {
            if (this.shotBusy || ! window.skularCaptureScreen) { return; }
            this.shotBusy = true;
            try {
                const file = await window.skularCaptureScreen();
                // A late picture never lands in a closed or already sent sheet.
                if (file && ! this.shot && this.open && ! this.sent) { this.setShot(file); }
            } finally {
                this.shotBusy = false;
            }
        },
        setShot(file) {
            if (! file || ! file.type.startsWith('image/')) { return; }
            if (this.shot) { URL.revokeObjectURL(this.shot.url); }
            this.shot = { file, url: URL.createObjectURL(file) };
        },
        pasted(event) {
            const item = [...(event.clipboardData?.items || [])].find((i) => i.type.startsWith('image/'));
            if (item) { this.setShot(item.getAsFile()); }
        },
        dropShot() {
            if (this.shot) { URL.revokeObjectURL(this.shot.url); }
            this.shot = null;
        },
        openInbox() {
            this.hideHint();
            this.showInbox = true;
            this.open = true;
            $wire.loadInbox();
        },
        close() {
            this.cancelCapture();
            this.open = false;
            setTimeout(() => { this.showInbox = false }, 200);
            if (this.sent) { setTimeout(() => { this.sent = false; this.kind = '' }, 200); }
        },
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
            if (this.shot) {
                try {
                    await new Promise((resolve, reject) => $wire.upload('shot', this.shot.file, resolve, reject));
                } catch (e) { /* send without the picture */ }
            }
            const focus = window.skularMentorFocus ? window.skularMentorFocus() : null;
            const ok = await $wire.send(this.kind, this.note, {
                url: window.location.href,
                title: document.title,
                referrer: document.referrer,
                focus: focus ? (focus.dataset.mentorLabel || focus.dataset.mentorFocus || '') : '',
                scroll: Math.round(window.scrollY) + ' px dari ' + Math.round(document.documentElement.scrollHeight) + ' px',
                screen: window.innerWidth + 'x' + window.innerHeight,
                errors: (window.skularErrors || []).slice(-3),
                failed: (window.skularFailedRequests || []).slice(-3),
                device: [navigator.userAgentData?.platform || navigator.platform || '', window.matchMedia('(pointer: coarse)').matches ? 'layar sentuh' : 'mouse', 'zoom ' + Math.round((window.devicePixelRatio || 1) * 100) + '%'].filter(Boolean).join(', '),
                network: (navigator.onLine ? 'online' : 'offline') + (navigator.connection?.effectiveType ? ' (' + navigator.connection.effectiveType + ')' : ''),
                stay: Math.round(performance.now() / 1000) + ' detik di halaman ini',
                step: this.step,
                scholarship: this.scholarship,
            });
            this.sending = false;
            // Revisi 2026-12-07: the WhatsApp link is read from the component after sending, because a Blade if-block inside
            // <template x-if> is never refreshed by Livewire (the urgent box never showed).
            if (ok) { this.wa = $wire.urgent_url || ''; this.sent = true; this.note = ''; this.step = ''; this.scholarship = null; this.dropShot(); }
        },
    }"
    x-on:scroll.window.passive="scrolled()"
    x-on:keydown.escape.window="close()"
    x-on:quick-report-open.window="openWith($event.detail)"
    x-effect="open ? (document.documentElement.dataset.reportOpen = '1') : delete document.documentElement.dataset.reportOpen"
    x-init="$watch('open', () => planCapture()); $watch('kind', () => planCapture())"
    data-float-dock="report"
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
        x-on:click.outside="close()"
        x-on:paste="pasted($event)"
        x-ref="sheet"
        class="pointer-events-auto w-[min(20rem,calc(100vw-2rem))] origin-bottom-right rounded-3xl border border-brand-line bg-white p-4 shadow-[0_28px_60px_-28px_rgb(27_27_24/0.5)]"
        role="dialog"
        aria-label="{{ __('Tanya atau lapor ke tim') }}"
    >
        {{-- Laporanmu (Feedback T2): outside the x-if templates so Livewire refreshes it after loadInbox. --}}
        <div x-show="showInbox" x-cloak data-test="quick-report-inbox">
            <div class="flex items-center justify-between gap-2">
                <p class="font-display text-[15px] font-extrabold text-brand-ink">{{ __('Laporanmu') }}</p>
                <button type="button" x-on:click="showInbox = false; planCapture()" class="font-display text-xs font-extrabold text-brand-teal-deep" data-test="quick-report-new">{{ __('+ Lapor baru') }}</button>
            </div>
            <div class="mt-2 max-h-80 space-y-2 overflow-y-auto">
                <p wire:loading wire:target="loadInbox" class="text-xs text-zinc-500">{{ __('Memuat…') }}</p>
                @if ($inbox_loaded)
                    @forelse ($inbox as $item)
                        <div class="rounded-2xl border border-brand-line p-3" data-test="inbox-item-{{ $item['id'] }}">
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="font-display font-extrabold text-zinc-600">#{{ $item['id'] }} · {{ $item['kind'] }}</span>
                                <span @class([
                                    'shrink-0 rounded-full px-2 py-0.5 font-display font-extrabold',
                                    'bg-leaf-soft text-leaf-ink' => $item['tone'] === 'leaf',
                                    'bg-honey-soft text-honey-ink' => $item['tone'] === 'honey',
                                    'bg-zinc-100 text-zinc-600' => $item['tone'] === 'mist',
                                ])>{{ $item['status'] }}</span>
                            </div>
                            @if (filled($item['reply']))
                                <p class="mt-2 text-sm text-brand-ink" data-test="inbox-reply-{{ $item['id'] }}">{{ $item['reply'] }}</p>
                                <p class="mt-1 text-[10px] text-zinc-400">{{ $item['from_ai'] ? __('Jawaban cepat Mentor AI · tim tetap mengecek') : __('Dari tim Skular') }}</p>
                            @else
                                <p class="mt-1 text-xs text-zinc-500">{{ __('Belum ada balasan.') }} <span class="text-zinc-400">{{ $item['at'] }}</span></p>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-zinc-500">{{ __('Belum ada laporan. Kalau bingung, tanya aja.') }}</p>
                    @endforelse
                @endif
            </div>
        </div>

        <template x-if="! sent && ! showInbox">
            <div>
                <p class="font-display text-[15px] font-extrabold text-brand-ink">{{ __('Bingung atau ada yang salah?') }}</p>
                <p class="mt-0.5 text-xs text-zinc-500">{{ __('Pilih satu, sisanya sistem yang catat.') }}</p>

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
                    rows="3"
                    maxlength="1200"
                    placeholder="{{ __('Ceritain singkat, misal bagian mana yang bikin bingung') }}"
                    class="mt-3 w-full resize-none rounded-2xl border-2 border-brand-line px-3 py-2 text-sm outline-none focus:border-brand-teal"
                    data-test="quick-report-note"
                ></textarea>

                {{-- Screenshot (revisi 2026-12-07). --}}
                <div x-show="kind !== ''" x-cloak class="mt-2" data-test="quick-report-shot">
                    <template x-if="shot">
                        <div class="relative overflow-hidden rounded-2xl border-2 border-brand-line">
                            <img x-bind:src="shot.url" alt="{{ __('Tangkapan layar') }}" class="max-h-32 w-full object-cover object-top">
                            <button type="button" x-on:click="dropShot()" class="absolute end-1.5 top-1.5 grid size-7 place-items-center rounded-full bg-white/95 text-zinc-600 shadow" aria-label="{{ __('Hapus tangkapan layar') }}"><x-icons.app-icon name="x-mark" class="size-4" /></button>
                        </div>
                    </template>
                    <div x-show="! shot" class="flex gap-2">
                        <button type="button" x-show="canCapture" x-on:click="capture()" x-bind:disabled="shotBusy" data-sfx="select"
                            class="inline-flex min-h-10 flex-1 items-center justify-center gap-1.5 rounded-2xl border-2 border-dashed border-brand-line px-2 font-display text-[12px] font-extrabold text-zinc-600 hover:border-brand-teal/60 hover:text-brand-teal-deep" data-test="quick-report-capture">
                            <x-icons.app-icon name="camera" class="size-4" /><span x-text="shotBusy ? @js(__('Memotret layar...')) : @js(__('Ambil layar'))"></span>
                        </button>
                        <label class="inline-flex min-h-10 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-2xl border-2 border-dashed border-brand-line px-2 font-display text-[12px] font-extrabold text-zinc-600 hover:border-brand-teal/60 hover:text-brand-teal-deep">
                            <x-icons.app-icon name="photo" class="size-4" />{{ __('Pilih gambar') }}
                            <input type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" x-on:change="setShot($event.target.files[0]); $event.target.value = ''">
                        </label>
                    </div>
                </div>

                @error('shot')
                    <p class="mt-2 text-xs font-semibold text-coral-ink" role="alert">{{ $message }}</p>
                @enderror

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
                    <span x-show="! sending">{{ __('Kirim ke tim') }}</span>
                    <span x-show="sending" x-cloak>{{ __('Mengirim…') }}</span>
                </button>

                <button type="button" x-on:click="openInbox()" class="mt-2 w-full text-center font-display text-xs font-extrabold text-zinc-500 hover:text-brand-teal-deep" data-test="quick-report-inbox-open">{{ __('Laporan & balasanmu') }}</button>
            </div>
        </template>
        <template x-if="sent && ! showInbox">
            <div class="py-3 text-center">
                <span class="sk-ov-pop mx-auto grid size-12 place-items-center rounded-full bg-leaf text-white"><x-icons.app-icon name="check" class="size-6" /></span>
                <p class="mt-2 font-display text-[15px] font-extrabold text-brand-ink">{{ __('Terkirim, makasih!') }}</p>
                <p class="text-xs text-zinc-500">{{ __('Balasannya muncul di tombol ini. Kalau sudah diperbaiki, kamu dapat :n Diamond.', ['n' => (int) config('coins.report_fixed_reward', 1)]) }}</p>
                {{-- Feedback T1 2026-12-08: mentees already chat with the team on WhatsApp, so every report offers it,
                     with the report number in the message (the report itself is already stored). --}}
                <template x-if="wa">
                    <div class="mt-4 rounded-2xl bg-leaf-soft p-3 text-start" data-test="quick-report-urgent">
                        <p class="font-display text-[13px] font-extrabold text-leaf-ink">{{ __('Mau dibalas lebih cepat?') }}</p>
                        <p class="mt-0.5 text-[11px] text-leaf-ink/80">{{ __('Nomor laporanmu sudah ada di pesannya.') }}</p>
                        <a x-bind:href="wa" target="_blank" rel="noopener noreferrer" data-sfx="select"
                            class="mt-2 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-xl bg-leaf px-3 font-display text-sm font-black text-white transition hover:brightness-110">
                            <x-icons.app-icon name="chat-bubble-left-right" class="size-4" />{{ __('Lanjut chat di WhatsApp') }}
                        </a>
                    </div>
                </template>
                <button type="button" x-on:click="close()" class="mt-3 font-display text-xs font-extrabold text-zinc-500 hover:text-brand-ink" data-test="quick-report-close">{{ __('Tutup') }}</button>
            </div>
        </template>
    </div>

    @if ($hint)
        <button
            type="button"
            x-show="hint && ! open"
            x-cloak
            x-on:click="hideHint(); open = true"
            x-transition:enter="transition duration-700 ease-out"
            x-transition:enter-start="opacity-0 translate-y-3 scale-75"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition duration-700 ease-in"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-6 scale-0"
            class="sk-report-hint pointer-events-auto absolute end-0 bottom-14 w-max origin-bottom-right rounded-2xl border border-brand-line bg-white px-3.5 py-2.5 text-start shadow-[0_18px_40px_-20px_rgb(27_27_24/0.55)] motion-reduce:transition-none"
            data-sfx="select"
            data-test="quick-report-hint"
        >
            <span class="flex items-center gap-2">
                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-coral-soft text-coral-ink"><x-icons.app-icon name="chat-bubble-oval-left-ellipsis" variant="s" class="size-3.5" /></span>
                <span class="font-display text-[13px] leading-tight font-extrabold text-brand-ink">{{ __('Bingung?') }} <span class="text-brand-teal-deep">{{ __('Tanya tim!') }}</span></span>
            </span>
            {{-- Little tail pointing down at the flag (revisi 2026-12-06: above the flag; the Mentor button moves up to make room). --}}
            <span class="absolute -bottom-1.5 end-4 size-3 rotate-45 border-e border-b border-brand-line bg-white" aria-hidden="true"></span>
        </button>
    @endif

    <button
        type="button"
        x-on:click="if (! open && $el.dataset.unread === '1') { openInbox() } else { hideHint(); open = ! open }"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        data-unread="{{ $unread ? '1' : '0' }}"
        x-bind:class="[hidden && ! open ? 'translate-y-24 opacity-0' : 'translate-y-0 opacity-100', hint ? 'gap-2 pe-4 text-brand-teal-deep ring-2 ring-brand-teal/40' : '']"
        data-sfx="select"
        class="group pointer-events-auto relative inline-flex h-11 items-center gap-0 rounded-full border border-brand-line bg-white/95 ps-3 pe-3 text-zinc-600 shadow-[0_14px_30px_-16px_rgb(27_27_24/0.55)] transition-[transform,opacity,padding,gap] duration-300 hover:gap-2 hover:pe-4 hover:text-brand-teal-deep focus-visible:gap-2 focus-visible:pe-4"
        aria-label="{{ __('Tanya atau lapor ke tim') }}"
        data-test="quick-report-button"
    >
        <x-icons.app-icon name="chat-bubble-oval-left-ellipsis" class="size-5" />
        @if ($unread)
            <span class="absolute -end-0.5 -top-0.5 size-3 rounded-full bg-coral ring-2 ring-white" data-test="quick-report-unread"><span class="sr-only">{{ __('Ada balasan untukmu') }}</span></span>
        @endif
        <span x-bind:class="hint ? 'max-w-28' : ''" class="max-w-0 overflow-hidden font-display text-sm font-extrabold whitespace-nowrap transition-[max-width] duration-300 group-hover:max-w-28 group-focus-visible:max-w-28">{{ __('Tanya / lapor') }}</span>
    </button>
</div>
