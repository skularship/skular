{{-- Toko page (App\Livewire\Premium\Index), revisi 2026-12-05 in the style of a game-like store: guests see it in the public
     layout with a "Masuk dulu" banner; signed-in mentees see it inside the app shell (menu Toko). Sales cues are always
     true: plan order 12 → 1 → 6 with "Paling hemat", strike prices the PricingService can prove, price per day, a live
     countdown only while the launching promo really runs, a mentee counter only above config('pricing.social_proof_min'),
     and testimonials only from the Testimoni table (real quotes posted with permission). The selected price counts up
     and the picked plan pops (transform/opacity only, off under reduced motion). Top section is a two-column grid on desktop: left = headline, the Skular
     logo in a halo with a speech bubble (no mascot), then "Yang kebuka di Pro" as a list with small illustrations; right = the
     price card (plan picker, referral code, checkout, WhatsApp, consent), sticky on tall desktop screens. On phones the same DOM
     stacks as headline → logo → price card → feature list. Below: journey timeline, how-it-works example, Free vs Pro, FAQ,
     closing call, and a bottom bar that appears once the price card has scrolled away.
     Only Pro features that exist in the code are listed; a future one may carry a "Coming Soon" badge ('soon' => true) and is never sold as available.
     Revisi 2026-12-06: plan badge (Gratis vs Pro, the padlock breaks for Pro), "Isi sekali, daftar banyak" as the
     featured card with a "FITUR UNGGULAN" corner ribbon, the voucher wallet with claim + gacha / tebak kotak (3 chances a
     day, result drawn on the server), Max (12 beasiswa) coming soon, "Apa yang sudah kamu kerjakan di Skular?" from real
     progress, and testimonials in two rows sliding in opposite directions. --}}
@use('App\Support\Rupiah')

@php
    $year = $quotes->get('pro_12bln');
    $month = $quotes->get('pro_1bln');
    $current = $quotes->get($selected) ?? $year ?? $month;
    // Store order: the best-value plan first, then the others from short to long (12, 1, 6 like a game store).
    $plans = $quotes->sortBy(fn ($quote) => $quote->code === 'pro_12bln' ? 0 : $quote->months)->values();
    $launch_until = $year?->is_launching ? $year->launching_until : null;
    $normal_year = $year ? ($year->is_launching ? $year->strike_total : $year->amount) : null;
    $whatsapp_url = 'https://wa.me/'.config('services.support.whatsapp').'?text='.rawurlencode('Halo Skular, saya mau tanya soal paket Pro.');

    $benefits = [
        ['image' => 'tracker', 'title' => __('Tracker dan pengingat deadline'), 'text' => __('Checklist berkas tiap beasiswa, plus pengingat email H-7, H-3, dan H-1.'), 'soon' => false],
        ['image' => 'tracker', 'title' => __('Esai dan berkas mendalam'), 'text' => __('Editor esai, contoh esai asli, contoh berkas.'), 'soon' => false],
        ['image' => 'video-live', 'title' => __('Live class dan rekaman'), 'text' => __('Live class Pro + semua rekamannya.'), 'soon' => false],
        ['image' => 'tryout-ielts', 'title' => __('Try Out lengkap'), 'text' => __('Skor, pembahasan, Pelajari soal, mentor AI.'), 'soon' => false],
        ['image' => 'tes-iq', 'title' => __('Hasil Tes IQ Latihan'), 'text' => __('Skor, pembahasan, materi, mentor AI.'), 'soon' => false],
    ];
    $has_coming_soon = collect($benefits)->contains('soon', true);

    $journey = [
        ['icon' => 'folder-open', 'tone' => 'bg-brand-teal-soft text-brand-teal', 'when' => __('Hari ini'), 'text' => __('Profil dan berkas penting tersimpan di satu tempat.')],
        ['icon' => 'clipboard-document-check', 'tone' => 'bg-brand-amber-soft text-brand-orange', 'when' => __('Minggu ini'), 'text' => __('Checklist tiap beasiswa jelas, tinggal centang.')],
        ['icon' => 'bell-alert', 'tone' => 'bg-brand-mint-soft text-emerald-700', 'when' => __('Jelang deadline'), 'text' => __('Pengingat masuk ke email. Nggak ada yang kelewat.')],
    ];

    // [feature, free, pro, coming soon]; true = check mark, false = locked, string = shown as is.
    // Only features that exist in the code are listed (each row is enforced on the server).
    // Revisi 2026-12-06 malam (Farhan): config Diamond prices are Pro prices; without Pro they cost coins.non_pro_multiplier times.
    $diamond_x = fn (int $pro_price): int => (int) ceil($pro_price * max(1, (float) config('coins.non_pro_multiplier', 2)));

    $compare = [
        [__('Info semua beasiswa'), true, true, false],
        [__('Beasiswa yang bisa dipilih sekaligus'), __(':n beasiswa', ['n' => $limits['free']]), __(':n beasiswa', ['n' => $limits['pro']]), false],
        [__('Profiling dan rekomendasi beasiswa'), true, true, false],
        [__('Setoran Berkas (simpan berkas di Skular)'), __(':n berkas', ['n' => (int) config('plans.free.vault_files', 3)]), __('Tanpa batas'), false],
        [__('Daftar berkas tiap beasiswa (centang sendiri)'), true, true, false],
        [__('Halaman checklist + lampiran dari Setoran Berkas'), false, true, false],
        [__('Contoh berkas yang oke dan detail format tiap berkas'), false, true, false],
        [__('Editor esai per blok, Kanvas, dan contoh esai'), false, true, false],
        [__('Reminder deadline lewat email (H-7, H-3, H-1)'), __('1 beasiswa'), true, false],
        [__('Live class khusus Pro dan rekamannya'), __('1 rekaman pratinjau'), true, false],
        [__('Try Out: kerjakan semua subtes'), true, true, false],
        [__('Try Out: skor, band estimasi, dan level'), false, true, false],
        [__('Try Out: kunci jawaban, pembahasan, Pelajari soal, dan mentor AI'), __('Hasil + pembahasan :n Diamond per sesi', ['n' => (int) config('coins.unlock.tryout_review', 296)]), true, false],
        [__('Teori IELTS (dibaca di website)'), false, true, false],
        [__('Ulangi Sesi Try Out'), __(':n Diamond', ['n' => (int) config('coins.retake.tryout_non_pro', 296)]), __(':n Diamond', ['n' => (int) config('coins.retake.tryout', 65)]), false],
        [__('Pakai Diamond (Rapikan AI, Mentor, dll.)'), __('Ketengan, harga 2x lipat'), __('Harga Pro, hemat 2x'), false],
        [__('Tes IQ Latihan: mengerjakan soal'), true, true, false],
        [__('Tes IQ Latihan: skor, kategori, pembahasan, materi, dan mentor AI'), false, true, false],
    ];

    $faqs = [
        [__('Worth it nggak sih?'), $year ? __('Hitung per bulan: paket 12 bulan hanya :price per bulan. Satu beasiswa yang lolos bernilai jauh lebih besar dari itu.', ['price' => Rupiah::format($year->monthly)]) : __('Hitung per bulan: paket 12 bulan jauh lebih murah dari paket 1 bulan.')],
        [__('Bedanya Pro sama gratis apa?'), __('Info beasiswa, profiling, rekomendasi, centang berkas, dan Setoran Berkas sampai :n berkas tetap gratis. Pro membuka Setoran Berkas tanpa batas, halaman checklist berkas tiap beasiswa, pengingat deadline untuk semua beasiswa pilihanmu, live class khusus Pro dan rekamannya, hasil, pembahasan, dan mentor AI Try Out, serta hasil lengkap Tes IQ Latihan.', ['n' => (int) config('plans.free.vault_files', 3)])],
        [__('Paket yang lebih lama, fiturnya lebih banyak?'), __('Fitur sama. Bedanya di lama aktif dan harga per bulan.')],
        [__('Try Out dan Tes IQ bisa dicoba gratis?'), __('Bisa. Semua subtes Try Out bisa kamu kerjakan gratis sekali per paket, dan soal Tes IQ Latihan bisa dikerjakan gratis. Pro membuka skor dan band estimasi, pembahasan, Pelajari soal, mentor AI, teori, dan hasil lengkap Tes IQ, plus semua pemakaian Diamond jadi hemat 2x. Tanpa Pro, hasil dan pembahasan satu Try Out bisa dibuka pakai Diamond. Semua skor adalah estimasi latihan, bukan skor resmi.')],
        [__('Kalau aku nggak sempat ikut live class?'), __('Tenang, rekamannya bisa kamu tonton kapan saja di halaman Event selama Pro aktif.')],
        [__('Bayarnya gimana?'), __('Sekali bayar lewat QRIS, GoPay, virtual account, dan metode lain. Tanpa auto-renew. Pro aktif setelah pembayaran terkonfirmasi, biasanya langsung.').($normal_year ? ' '.__('Perpanjangan memakai harga normal :price untuk 12 bulan.', ['price' => Rupiah::format($normal_year)]) : '')],
        [__('Bisa dipakai di HP dan laptop?'), __('Bisa, lewat akun yang sama.')],
        [__('Kalau ada fitur baru, harus bayar lagi?'), __('Tidak. Semua fitur Pro baru yang rilis selama paketmu aktif langsung terbuka.')],
    ];
@endphp

<div
    x-data="{
        loading: false,
        stickyBar: false,
        pastCard: false,
        inDiamond: false,
        @include('livewire.premium.partials.snap-open')
    }"
    x-on:open-snap.window="openSnap($event.detail)"
    x-init="
        const card = $refs.priceCard;
        if (card && 'IntersectionObserver' in window) {
            // QA 2026-12-08: the Pro bar hides while Isi Diamond is on screen, so it never covers the Diamond Beli button.
            const sync = () => { stickyBar = pastCard && ! inDiamond };
            new IntersectionObserver(([entry]) => { pastCard = ! entry.isIntersecting && entry.boundingClientRect.top < 0; sync() }).observe(card);
            const diamond = document.getElementById('diamond');
            if (diamond) {
                new IntersectionObserver(([entry]) => { inDiamond = entry.isIntersecting; sync() }).observe(diamond);
            }
        }
    "
    @class(['pb-36', 'bg-warm-cream' => ! $in_app])
    data-test="premium-page"
>
    {{-- Top: two columns on desktop (hero + logo + feature list | price card); one column on phones in DOM order --}}
    <section @class([
        'sk-toko-hero relative',
        'rounded-[28px] py-8 sm:py-10' => $in_app,
        'pt-10 pb-12 sm:pt-14 lg:pb-16' => ! $in_app,
    ]) data-tour="premium-hero">
        <div class="mx-auto grid grid-cols-1 w-full max-w-6xl gap-10 px-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_26rem] lg:grid-rows-[auto_1fr_auto] lg:gap-x-12 lg:gap-y-12">
            {{-- Hero: headline, promises and the logo illustration --}}
            <div class="lg:col-start-1 lg:row-start-1">
                @guest
                    <div class="mb-6 flex items-center justify-between gap-3 rounded-3xl border border-zinc-200 bg-white px-4 py-3 text-sm text-zinc-600 sm:px-5" data-test="premium-login-banner">
                        <p>
                            {{ __('Masuk dulu ke akunmu untuk berlangganan.') }}
                            {{ __('Belum punya akun?') }}
                            <a href="{{ route('register') }}" class="font-bold text-zinc-900 underline underline-offset-2">{{ __('Daftar gratis') }}</a>
                        </p>
                        <a href="{{ route('login') }}" class="shrink-0 rounded-full border border-zinc-300 bg-white px-4 py-2 text-sm font-bold text-zinc-900 transition hover:border-brand-teal">{{ __('Masuk') }}</a>
                    </div>
                @endguest

                <h1 class="text-[2rem] leading-[1.12] font-extrabold tracking-tight text-zinc-900 sm:text-5xl lg:text-[3.5rem]">
                    {{ __('Daftar banyak beasiswa,') }} <span class="rounded-xl bg-brand-teal-soft px-2 whitespace-nowrap">{{ __('sekali isi.') }}</span>
                </h1>

                @auth
                    {{-- Distinct plan badge: Gratis vs Pro (Pro gets the breakable padlock). --}}
                    <div class="mt-4 flex flex-wrap items-center gap-2" data-test="plan-badge">
                        @if ($has_pro)
                            <span class="inline-flex items-center gap-1.5 rounded-full sk-grad-sunrise px-3.5 py-1.5 font-display text-sm font-black text-brand-ink shadow-[0_3px_0_var(--color-brand-gold-edge)]">
                                <x-icons.app-icon name="star" variant="s" class="size-4" />{{ __('Akunmu: PRO') }}
                            </span>
                            <x-premium.unlocked key="pro-account" :title="__('Skular Pro')" />
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full border-2 border-zinc-300 bg-white px-3.5 py-1.5 font-display text-sm font-extrabold text-zinc-600">
                                <x-icons.app-icon name="user" class="size-4" />{{ __('Akunmu: Gratis · maks :n beasiswa', ['n' => $limits['free']]) }}
                            </span>
                        @endif
                    </div>
                @endauth

                @if ($mentee_count)
                    <p class="mt-4 flex items-center gap-2 text-sm text-zinc-600" data-test="premium-social-proof">
                        <span class="flex -space-x-2" aria-hidden="true">
                            <span class="size-6 rounded-full border-2 border-white sk-grad-sunrise"></span>
                            <span class="size-6 rounded-full border-2 border-white sk-grad-ocean"></span>
                            <span class="size-6 rounded-full border-2 border-white sk-grad-leaf"></span>
                        </span>
                        <strong class="num font-display text-zinc-900">{{ number_format($mentee_count, 0, ',', '.') }}+</strong> {{ __('pejuang beasiswa udah mulai di Skular') }}
                    </p>
                @endif

                <ul class="mt-5 flex flex-wrap gap-x-4 gap-y-2 text-sm text-zinc-600">
                    @foreach ([__('Info beasiswa tetap gratis'), __('Sekali bayar'), __('Tanpa auto-renew')] as $point)
                        <li class="flex items-center gap-1.5">
                            <x-icons.app-icon name="check" class="size-4 text-brand-teal" />
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>

                {{-- Revisi 2026-12-05 (Farhan): the Pro emblem floats in a slow orbit and the Pro features pop up next to it one by
                     one (clean cards, one at a time, every 2.6 s). Transform/opacity only; under reduced motion the
                     first card stays and nothing loops. --}}
                @php
                    $pops = [
                        ['icon' => 'clipboard-document-check', 'title' => __('Checklist berkas'), 'text' => __('per beasiswa, tinggal centang')],
                        ['icon' => 'pencil-square', 'title' => __('Editor esai per blok'), 'text' => __('tips tiap blok dan mode Kanvas')],
                        ['icon' => 'bell-alert', 'title' => __('Pengingat deadline'), 'text' => __('H-7, H-3, H-1 ke emailmu')],
                        ['icon' => 'academic-cap', 'title' => __('Pembahasan Try Out'), 'text' => __('plus mentor AI dan teori')],
                        ['icon' => 'video-camera', 'title' => __('Live class Pro'), 'text' => __('dan semua rekamannya')],
                        ['icon' => 'chart-bar', 'title' => __('Hasil Tes IQ'), 'text' => __('kategori dan pembahasan')],
                    ];
                @endphp
                <div
                    class="relative mx-auto mt-6 flex w-full max-w-md justify-center pt-6 pb-20 sm:pt-8 lg:mt-8"
                    x-data="{
                        i: 0,
                        total: {{ count($pops) }},
                        timer: null,
                        init() {
                            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
                            this.timer = setInterval(() => { this.i = (this.i + 1) % this.total }, 2600);
                        },
                        destroy() { clearInterval(this.timer) },
                    }"
                    data-test="premium-emblem"
                >
                    <div class="relative" x-data x-tilt="6">
                        <span class="sk-think-spin pointer-events-none absolute -inset-5 rounded-full border border-brand-teal/25 sm:-inset-6" style="animation-duration: 28s" aria-hidden="true"></span>
                        <span class="sk-think-spin pointer-events-none absolute -inset-10 rounded-full border border-dashed border-brand-gold/30 sm:-inset-11" style="animation-duration: 40s; animation-direction: reverse" aria-hidden="true">
                            <span class="absolute -top-1 start-1/2 size-2 -translate-x-1/2 rounded-full bg-brand-gold"></span>
                        </span>

                        <div class="relative flex size-44 items-center justify-center rounded-full bg-white shadow-[inset_0_0_0_1px_var(--color-brand-line),0_30px_60px_-28px_rgb(28_95_115/0.45)] sm:size-52 lg:size-60">
                            <img src="{{ asset('images/3d/pro-emblem.webp') }}" width="512" height="512" alt="Skular Pro" decoding="async" class="sk-float h-auto w-[82%] drop-shadow-[0_16px_20px_rgb(28_95_115/0.28)]" />
                        </div>
                    </div>

                    {{-- One feature card at a time, below-right of the emblem. --}}
                    <div class="absolute inset-x-0 bottom-0 flex justify-center" aria-live="polite">
                        @foreach ($pops as $index => $pop)
                            <div
                                x-show="i === {{ $index }}"
                                @if ($index > 0) x-cloak @endif
                                x-transition:enter="transition duration-500 ease-out"
                                x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                x-transition:leave="transition duration-300 ease-in absolute"
                                x-transition:leave-start="opacity-100"
                                x-transition:leave-end="opacity-0 -translate-y-2"
                                class="flex items-center gap-3 rounded-2xl border border-brand-line bg-white/95 py-2.5 ps-2.5 pe-4 shadow-[0_18px_40px_-24px_rgb(27_27_24/0.45)]"
                                data-test="premium-emblem-pop"
                            >
                                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-teal-soft text-brand-teal-deep"><x-icons.app-icon :name="$pop['icon']" class="size-5" /></span>
                                <span class="min-w-0">
                                    <span class="block font-display text-sm font-extrabold text-brand-ink">{{ $pop['title'] }}</span>
                                    <span class="block text-xs text-zinc-500">{{ $pop['text'] }}</span>
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="absolute bottom-[-0.9rem] flex gap-1.5" aria-hidden="true">
                        @foreach ($pops as $index => $pop)
                            <span class="h-1 rounded-full transition-all duration-300" x-bind:class="i === {{ $index }} ? 'w-5 bg-brand-teal' : 'w-1.5 bg-brand-line'"></span>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Price column: Pro status, the price card, then the billing link --}}
            {{-- Revisi 2026-12-06: the sticky card lives in a wrapper that spans only rows 1-2, so on tall wide screens it
                 can never slide down over the Diamond packs in row 3. --}}
            <div class="lg:col-start-2 lg:row-span-2 lg:row-start-1">
            <div class="lg:[@media(min-height:58rem)]:sticky lg:[@media(min-height:58rem)]:top-24">
                @if ($has_pro && $pro_until)
                    <p class="mb-5 flex items-start gap-2 rounded-2xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                        <x-icons.app-icon name="check" class="mt-0.5 size-4" />
                        {{ __('Pro kamu aktif sampai :date. Membeli lagi menyambung dari tanggal itu.', ['date' => $pro_until->locale('id')->translatedFormat('j F Y')]) }}
                    </p>
                @endif

                {{-- Revisi 2026-12-06 malam (Farhan): a Pro account sees no Pro checkout, only Diamond. --}}
                @unless ($has_pro)
                {{-- Price card: plan picker, referral code, checkout and consent --}}
                <div class="rounded-[28px] border border-zinc-200 bg-white p-5 shadow-[0_28px_50px_-30px_rgb(27_27_24/0.45)]" x-ref="priceCard" data-test="premium-price-card">
                    <p class="text-sm font-bold text-zinc-500">{{ __('Paket Pro Skular') }}</p>

                    @if ($launch_until)
                        {{-- Live countdown: only while the launching promo really runs (config pricing.launching_until) --}}
                        <div
                            class="mt-3 flex items-center gap-2 rounded-2xl bg-brand-peach-soft px-3.5 py-2 text-xs font-bold text-brand-orange"
                            x-data="{
                                end: Date.parse(@js($launch_until->toIso8601String())),
                                left: '',
                                tick() {
                                    const s = Math.max(0, Math.floor((this.end - Date.now()) / 1000));
                                    const d = Math.floor(s / 86400);
                                    const clock = [Math.floor((s % 86400) / 3600), Math.floor((s % 3600) / 60), s % 60].map((v) => String(v).padStart(2, '0')).join(':');
                                    this.left = (d > 0 ? d + ' hari ' : '') + clock;
                                },
                            }"
                            x-init="tick(); setInterval(() => tick(), 1000)"
                            data-test="premium-countdown"
                        >
                            <x-icons.app-icon name="clock" class="size-4" />
                            {{ __('Harga promo tinggal') }}
                            <span class="num font-display tabular-nums" x-text="left">{{ $launch_until->locale('id')->translatedFormat('j F Y') }}</span>
                        </div>
                    @endif

                    <div class="mt-6 flex flex-col gap-5" role="radiogroup" aria-label="{{ __('Pilih paket') }}">
                        @foreach ($plans as $quote)
                            @php
                                $is_year = $quote->months > 1;
                                $is_selected = $quote->code === $current?->code;
                                $has_ticket = $quote->is_launching && $quote->launching_until;
                            @endphp

                            <button
                                type="button"
                                role="radio"
                                aria-checked="{{ $is_selected ? 'true' : 'false' }}"
                                wire:click="select('{{ $quote->code }}')"
                                data-test="plan-{{ $quote->code }}"
                                @class([
                                    'relative w-full rounded-3xl border-2 bg-white text-start transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal',
                                    'border-brand-teal-light ring-4 ring-brand-teal-soft' => $is_selected,
                                    'border-zinc-200 hover:border-brand-teal-light/60' => ! $is_selected,
                                ])
                            >
                                @if ($is_year)
                                    <span class="absolute -top-3 start-4 rounded-full border border-brand-teal-light bg-white px-3 py-1 text-[0.7rem] font-bold text-brand-teal-deep">{{ __('Paling hemat') }}</span>
                                @endif

                                <span @class(['block px-4 pt-5 pb-4', 'sk-plan-pop' => $is_selected]) wire:key="plan-body-{{ $quote->code }}-{{ $is_selected ? 'on' : 'off' }}">
                                    <span class="flex items-center justify-between gap-3">
                                        <span class="flex items-center gap-3 text-base font-bold text-zinc-900">
                                            <span @class(['flex size-5 items-center justify-center rounded-full border-2', 'border-brand-ink' => $is_selected, 'border-zinc-300' => ! $is_selected])>
                                                @if ($is_selected)
                                                    <span class="size-2.5 rounded-full bg-brand-ink"></span>
                                                @endif
                                            </span>
                                            {{ $quote->months }} {{ __('bulan') }}
                                        </span>

                                        @if ($quote->saving_percent)
                                            <span class="rounded-full bg-red-600 px-2.5 py-1 text-xs font-bold text-white">{{ __('Hemat :percent%', ['percent' => $quote->saving_percent]) }}</span>
                                        @endif
                                    </span>

                                    <span class="mt-2 block ps-8">
                                        <span class="block text-[2rem] leading-tight font-extrabold tracking-tight text-zinc-900">
                                            {{-- The selected price counts up from a lower number when picked (text only, skipped under reduced motion) --}}
                                            <span
                                                class="num tabular-nums"
                                                @if ($is_selected)
                                                    x-data="{ target: {{ (int) $quote->monthly }} }"
                                                    x-init="
                                                        if (! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                                                            const from = Math.round(target * 0.6), start = performance.now();
                                                            const step = (now) => {
                                                                const p = Math.min(1, (now - start) / 650);
                                                                $el.textContent = 'Rp' + Math.round(from + (target - from) * (1 - Math.pow(1 - p, 3))).toLocaleString('id-ID');
                                                                if (p < 1) requestAnimationFrame(step);
                                                            };
                                                            requestAnimationFrame(step);
                                                        }
                                                    "
                                                @endif
                                            >{{ Rupiah::format($quote->monthly) }}</span><span class="text-sm font-semibold text-zinc-500">/bln</span>
                                        </span>

                                        @if ($quote->strike_monthly)
                                            <span class="block text-sm text-zinc-400 line-through">{{ Rupiah::format($quote->strike_monthly) }}/bln</span>
                                        @endif

                                        <span class="mt-1 block text-sm text-zinc-600">
                                            {{ __('Sekali bayar') }} <strong class="font-bold text-zinc-900">{{ Rupiah::format($quote->amount) }}</strong> {{ __('untuk :months bulan', ['months' => $quote->months]) }}
                                        </span>

                                        <span class="mt-1 block text-xs font-semibold text-zinc-500" data-test="plan-per-day-{{ $quote->code }}">
                                            @php $per_day = (int) ceil($quote->amount / ($quote->months * 30)); @endphp
                                            {{ $per_day <= 3000
                                                ? __('Cuma :price per hari, lebih murah dari segelas es teh.', ['price' => Rupiah::format($per_day)])
                                                : __('Sekitar :price per hari.', ['price' => Rupiah::format($per_day)]) }}
                                        </span>

                                        @if ($is_year && ! $has_ticket)
                                            <span class="mt-3 flex items-center gap-2 border-t border-dashed border-zinc-200 pt-2.5 text-sm font-semibold text-brand-teal-deep">
                                                <x-icons.app-icon name="receipt-percent" class="size-4" />
                                                {{ __('Harga per bulan paling hemat') }}
                                            </span>
                                        @endif
                                    </span>
                                </span>

                                {{-- Launch promo as a torn ticket stub along the bottom of the option --}}
                                @if ($has_ticket)
                                    <span class="relative block rounded-b-[1.4rem] border-t-2 border-dashed border-brand-orange/50 bg-brand-peach-soft/70 px-4 py-2.5">
                                        <span @class(['absolute -top-2 -start-3 size-4 rounded-full border-2 bg-white', 'border-brand-teal-light' => $is_selected, 'border-zinc-200' => ! $is_selected]) aria-hidden="true"></span>
                                        <span @class(['absolute -top-2 -end-3 size-4 rounded-full border-2 bg-white', 'border-brand-teal-light' => $is_selected, 'border-zinc-200' => ! $is_selected]) aria-hidden="true"></span>
                                        <span class="flex items-start gap-2 text-start">
                                            <x-icons.app-icon name="gift" class="mt-0.5 size-4 text-brand-orange" />
                                            <span>
                                                <strong class="block text-xs leading-snug text-zinc-900">{{ __('Amankan semua fitur masa depan sebelum harga normal') }}</strong>
                                                <span class="block text-xs text-zinc-600">{{ __('Promo berakhir :date', ['date' => $quote->launching_until->locale('id')->translatedFormat('j F Y')]) }}</span>
                                            </span>
                                        </span>
                                    </span>
                                @endif
                            </button>
                        @endforeach

                        {{-- Max: more scholarships at once, not for sale yet (coming soon behind thick clouds). --}}
                        <x-ui.coming-soon :title="__('Skular Max')" :text="__('Sampai :n beasiswa sekaligus. Lagi diracik, sabar ya.', ['n' => $limits['max']])" data-test="plan-max">
                            <p class="font-display text-lg font-black text-brand-ink">{{ __('Max') }} · {{ __(':n beasiswa', ['n' => $limits['max']]) }}</p>
                            <p class="mt-1 text-sm text-zinc-600">{{ __('Semua fitur Pro, slot beasiswa lebih banyak.') }}</p>
                        </x-ui.coming-soon>
                        <p class="-mt-2 text-center text-xs font-semibold text-zinc-500" data-test="plan-caps">{{ __('Gratis :free beasiswa · Pro :pro beasiswa · Max :max beasiswa (segera)', ['free' => $limits['free'], 'pro' => $limits['pro'], 'max' => $limits['max']]) }}</p>
                    </div>

                    @auth
                        @include('livewire.premium.partials.vouchers')

                        @if ($current?->code === 'pro_12bln')
                            <div class="mt-4 rounded-2xl border border-zinc-200 bg-warm-cream/60 p-3.5" data-test="premium-promo">
                                <p class="flex items-center gap-1">
                                    <label for="promo" class="text-sm font-semibold text-zinc-700">{{ __('Punya kode referral?') }}</label>
                                    {{-- Revisi 2026-12-06: minimized; the first tap also brings a surprise voucher (once per account). --}}
                                    <x-ui.hint x-on:click="if (open) { $wire.surpriseVoucher() }" data-test="referral-info">{{ __('Kode referral itu kode milik temanmu yang sudah pakai Skular. Mintain ke dia, kodenya ada di menu Paket dan Tagihan miliknya.') }}</x-ui.hint>
                                </p>
                                <input id="promo" type="text" wire:model.live.debounce.500ms="promo" maxlength="20" autocomplete="off" placeholder="{{ __('Contoh: K7M2QPX') }}" class="mt-1.5 w-full rounded-xl border border-zinc-200 bg-white px-3.5 py-2 focus:border-brand-teal focus:ring-brand-teal" />
                                @if ($promo_error)
                                    <p class="mt-1.5 text-sm text-red-600" data-test="promo-error">{{ $promo_error }}</p>
                                @elseif ($promo_discount > 0)
                                    <p class="mt-1.5 text-sm font-semibold text-brand-teal" data-test="promo-ok">{{ __('Diskon referral :amount. Bisa digabung dengan voucher dan Lucky Draw.', ['amount' => Rupiah::format($promo_discount)]) }}</p>
                                @endif
                            </div>
                        @endif
                    @endauth

                    @auth
                        @php
                            $has_launch_layer = (bool) ($current?->is_launching);
                            // Revisi 2026-12-05: referral, voucher code and Lucky Draw are separate layers that all stack.
                            $has_referral_layer = $promo_discount > 0;
                            $has_code_layer = $voucher_discount > 0;
                            $has_boost_layer = $boost_discount > 0;
                            $discount_level = ($has_launch_layer ? 1 : 0) + ($has_referral_layer ? 1 : 0) + ($has_code_layer ? 1 : 0) + ($has_boost_layer ? 1 : 0);
                            $total_saved = $current ? max(0, $current->amount - $final_total) : 0;
                            $tier_tone = match (true) {
                                $discount_level >= 3 => 'sk-stack-lv3',
                                $discount_level === 2 => 'sk-stack-lv2',
                                default => 'sk-stack-lv1',
                            };
                        @endphp

                        {{-- 3D Shatter Price Card & Discount Stack Level System: when any discount attaches or stacks,
                             the old card shatters into 12 flying 3D shards with SFX (shatter + powerup) & particle burst! --}}
                        @if ($current && ($final_total < $current->amount || $discount_level > 0))
                            <div
                                class="relative mt-4"
                                x-data="{
                                    total: {{ (int) $final_total }},
                                    shownTotal: {{ (int) $final_total }},
                                    level: {{ $discount_level }},
                                    shattering: false,
                                    reduce: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
                                    shards: [
                                        { clip: 'polygon(0 0, 34% 0, 26% 48%, 0 42%)', sx: '-64px', sy: '-42px', sz: '60px', rx: '35deg', ry: '-45deg', rz: '-24deg', d: '0ms' },
                                        { clip: 'polygon(34% 0, 68% 0, 60% 44%, 26% 48%)', sx: '-6px', sy: '-58px', sz: '80px', rx: '48deg', ry: '18deg', rz: '14deg', d: '20ms' },
                                        { clip: 'polygon(68% 0, 100% 0, 100% 46%, 60% 44%)', sx: '68px', sy: '-40px', sz: '65px', rx: '30deg', ry: '52deg', rz: '28deg', d: '35ms' },
                                        { clip: 'polygon(0 42%, 26% 48%, 22% 100%, 0 100%)', sx: '-72px', sy: '46px', sz: '50px', rx: '-36deg', ry: '-40deg', rz: '-32deg', d: '15ms' },
                                        { clip: 'polygon(26% 48%, 60% 44%, 66% 100%, 22% 100%)', sx: '4px', sy: '60px', sz: '75px', rx: '-44deg', ry: '12deg', rz: '-10deg', d: '40ms' },
                                        { clip: 'polygon(60% 44%, 100% 46%, 100% 100%, 66% 100%)', sx: '76px', sy: '48px', sz: '58px', rx: '-32deg', ry: '44deg', rz: '26deg', d: '25ms' },
                                    ],
                                    triggerShatter(newTotal, newLevel) {
                                        const baseAmount = {{ (int) ($current?->amount ?? $final_total) }};
                                        const from = this.shownTotal === newTotal && baseAmount > newTotal ? baseAmount : this.shownTotal;
                                        this.total = newTotal;
                                        this.level = newLevel;
                                        if (this.reduce) { this.shownTotal = newTotal; return; }
                                        this.shattering = false;
                                        this.$nextTick(() => {
                                            this.shattering = true;
                                            window.skularSfx?.play?.('shatter');
                                            setTimeout(() => window.skularSfx?.play?.(newLevel >= 2 ? 'levelup' : 'powerup'), 170);
                                            setTimeout(() => window.skularSfx?.play?.('coins'), 520);
                                            const rect = this.$el.getBoundingClientRect();
                                            window.skularParticles?.burst?.({
                                                x: rect.left + rect.width / 2,
                                                y: rect.top + rect.height / 2,
                                                count: newLevel >= 3 ? 54 : (newLevel === 2 ? 36 : 22),
                                                speed: 440,
                                                life: 1.5,
                                                colors: newLevel >= 3
                                                    ? ['--color-brand-amber', '--color-brand-gold', '--color-coral', '#fff']
                                                    : ['--color-brand-teal-light', '--color-brand-amber', '#fff'],
                                                shapes: ['diamond', 'rect'],
                                            });
                                            const start = performance.now();
                                            const roll = (now) => {
                                                const p = Math.min(1, (now - start) / 620);
                                                this.shownTotal = Math.round(from + (newTotal - from) * (1 - Math.pow(1 - p, 3)));
                                                if (p < 1) requestAnimationFrame(roll);
                                            };
                                            requestAnimationFrame(roll);
                                            setTimeout(() => this.shattering = false, 820);
                                        });
                                    },
                                    init() {
                                        // First discount from the gacha: the card is new, so play the level-up from the full price.
                                        if (window.skularShatterNext) {
                                            window.skularShatterNext = false;
                                            this.shownTotal = {{ (int) ($current?->amount ?? $final_total) }};
                                            this.$nextTick(() => this.triggerShatter(this.total, this.level));
                                        }
                                    },
                                    syncTotal(nextTotal, nextLevel) {
                                        window.skularShatterNext = false;
                                        if (nextTotal === this.total && nextLevel === this.level) {
                                            return;
                                        }
                                        if (nextTotal < this.total || nextLevel > this.level) {
                                            this.triggerShatter(nextTotal, nextLevel);
                                        } else {
                                            this.total = nextTotal;
                                            this.shownTotal = nextTotal;
                                            this.level = nextLevel;
                                        }
                                    },
                                }"
                                x-on:skular:discount-shatter.window="triggerShatter({{ (int) $final_total }}, {{ $discount_level }})"
                            >
                                {{-- Keyed Livewire-to-Alpine sync beacon: mounts a fresh node whenever final_total or discount_level changes --}}
                                <span
                                    class="sr-only"
                                    aria-hidden="true"
                                    wire:key="shatter-sync-{{ (int) $final_total }}-{{ $discount_level }}"
                                    x-init="syncTotal({{ (int) $final_total }}, {{ $discount_level }})"
                                ></span>

                                {{-- 3D Shattering Glass/Gold Shards Overlay --}}
                                <div x-show="shattering" x-cloak class="sk-shatter-stage pointer-events-none absolute -inset-1 z-20" aria-hidden="true">
                                    <div class="sk-shatter-flash absolute inset-0 rounded-2xl bg-white"></div>
                                    <template x-for="(s, idx) in shards" :key="idx">
                                        <span
                                            class="sk-shard absolute inset-0 rounded-2xl"
                                            :style="`clip-path:${s.clip};--sx:${s.sx};--sy:${s.sy};--sz:${s.sz};--srx:${s.rx};--sry:${s.ry};--srz:${s.rz};animation-delay:${s.d}`"
                                        ></span>
                                    </template>
                                </div>

                                {{-- Revealed Discounted Card --}}
                                <div
                                    @class([
                                        'relative overflow-hidden rounded-2xl p-4 text-white transition-all',
                                        $tier_tone,
                                    ])
                                    :class="shattering && 'sk-shatter-reveal'"
                                    x-tilt="{{ $discount_level >= 3 ? 8 : 5 }}"
                                    data-test="final-total"
                                >
                                    <span class="sk-gacha-shine pointer-events-none absolute inset-0 opacity-45" aria-hidden="true"></span>

                                    {{-- Revisi 2026-12-06 (Farhan): an interactive "level hemat" meter instead of a list of discount
                                         kinds. Each discount that attaches lights one more gem and raises the level; one mystery gem
                                         always waits after the last, so the mentee never learns how high it can go. Tap the badge. --}}
                                    <div class="relative flex items-center gap-3" data-test="discount-stack">
                                        <button
                                            type="button"
                                            x-data="{ poke: 0 }"
                                            x-on:click="poke++; window.skularSfx?.play?.('star'); $el.animate([{ transform: 'scale(1)' }, { transform: 'scale(1.18) rotate(-6deg)' }, { transform: 'scale(1)' }], { duration: 420, easing: 'cubic-bezier(.2,.9,.3,1.3)' })"
                                            class="sk-level-badge relative grid size-16 shrink-0 place-items-center rounded-2xl font-display"
                                            aria-label="{{ __('Level hemat :level', ['level' => $discount_level]) }}"
                                            data-sfx="none"
                                            data-test="discount-level"
                                        >
                                            <span class="text-[0.625rem] leading-none font-black tracking-wide opacity-80">{{ __('LV') }}</span>
                                            <span class="num -mt-2 text-3xl leading-none font-black" x-text="level">{{ $discount_level }}</span>
                                        </button>
                                        <div class="min-w-0 flex-1">
                                            <p class="flex flex-wrap items-center gap-x-2 font-display text-sm leading-tight font-black">
                                                <span x-text="level >= 2 ? @js(__('Level hemat naik!')) : @js(__('Diskon aktif'))">{{ $discount_level >= 2 ? __('Level hemat naik!') : __('Diskon aktif') }}</span>
                                                @if ($total_saved > 0)
                                                    <span class="num rounded-full bg-leaf px-2 py-0.5 text-[0.6875rem] font-black text-white">{{ __('Hemat :amount', ['amount' => Rupiah::format($total_saved)]) }}</span>
                                                @endif
                                            </p>
                                            <div class="mt-2 flex items-center gap-1.5" aria-hidden="true">
                                                @for ($gem = 0; $gem < max(1, $discount_level); $gem++)
                                                    <span class="sk-level-gem is-on" style="--gem-delay: {{ $gem * 140 }}ms" wire:key="gem-{{ $gem }}-{{ $discount_level }}">
                                                        <x-icons.diamond class="size-4" :glint="false" />
                                                    </span>
                                                @endfor
                                                <span class="sk-level-gem is-next" wire:key="gem-next-{{ $discount_level }}">?</span>
                                            </div>
                                            <p class="mt-1.5 text-[0.6875rem] font-semibold text-white/75">{{ __('Masih bisa naik level lagi.') }}</p>
                                        </div>
                                    </div>

                                    <div class="relative mt-3 flex items-end justify-between gap-3 border-t border-white/15 pt-2.5">
                                        <span class="font-display text-sm font-bold text-white/90">{{ __('Total bayar') }}</span>
                                        <span class="text-end">
                                            @if ($final_total < $current->amount)
                                                <s class="num block text-xs text-white/60">{{ Rupiah::format($current->amount) }}</s>
                                            @endif
                                            <span class="num font-display text-2xl leading-none font-black text-brand-amber" x-text="'Rp' + Number(shownTotal).toLocaleString('id-ID')">{{ Rupiah::format($final_total) }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endauth

                    @if ($error)
                        <p class="mt-4 rounded-2xl bg-red-50 px-4 py-2 text-sm text-red-700" role="alert">{{ $error }}</p>
                    @endif

                    <x-pricing.payment-methods class="mt-5 justify-center" />

                    <button
                        type="button"
                        wire:click="checkout"
                        wire:loading.attr="disabled"
                        x-on:click="loading = true"
                        x-on:livewire:error.window="loading = false"
                        data-test="premium-checkout"
                        class="sk-btn-3d sk-btn--primary sk-cta-shine relative mt-3 inline-flex min-h-13 w-full items-center justify-center gap-2 overflow-hidden rounded-full px-6 font-display text-base font-black text-brand-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal disabled:opacity-60"
                    >
                        {{ __('Ambil :months bulan', ['months' => $current?->months]) }}
                        <x-icons.app-icon name="arrow-right" class="size-4" />
                    </button>

                    <a
                        href="{{ $whatsapp_url }}"
                        target="_blank"
                        rel="noopener"
                        class="mt-2.5 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-full border border-zinc-200 bg-white px-6 text-sm font-bold text-zinc-800 transition hover:border-emerald-500 hover:text-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-teal"
                    >
                        <x-icons.app-icon name="chat-bubble-oval-left-ellipsis" class="size-5 text-emerald-600" />
                        {{ __('Tanya lewat WhatsApp') }}
                    </a>

                    {{-- Revisi 2026-12-05: a real quote right at the moment of paying (only active + permitted rows). --}}
                    <x-premium.testimonial-rotator :items="array_slice($testimonials, 0, 6)" class="mt-4" />

                    <p class="mt-3 text-center text-xs leading-relaxed text-zinc-500" data-test="premium-consent">
                        {{ __('Dengan membayar, kamu menyetujui') }}
                        <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener" class="font-semibold underline underline-offset-2">{{ __('Syarat & Ketentuan') }}</a>
                        {{ __('dan') }}
                        <a href="{{ route('legal.refund') }}" target="_blank" rel="noopener" class="font-semibold underline underline-offset-2">{{ __('Kebijakan Pengembalian Dana') }}</a>.
                    </p>
                </div>

                @endunless

                @auth
                    <a href="{{ route('payment.index') }}" wire:navigate class="mx-auto mt-4 flex w-fit items-center gap-2 rounded-full border border-zinc-200 bg-white px-5 py-2.5 text-sm font-semibold text-zinc-700 transition hover:border-brand-teal hover:text-brand-teal">
                        <x-icons.app-icon name="receipt-percent" class="size-4" />
                        {{ __('Riwayat Transaksi') }}
                    </a>
                @endauth
            </div>
            </div>

            @unless ($has_pro)
            {{-- What Pro unlocks: one card, one row per feature with its illustration as a thumbnail --}}
            <div class="lg:col-start-1 lg:row-start-2">
                {{-- The headline feature: its own card with a slanted "FITUR UNGGULAN" ribbon. --}}
                <article class="relative mb-8 overflow-hidden rounded-[28px] border-2 border-brand-teal/30 bg-white p-5 shadow-[0_6px_0_var(--color-brand-teal-deep)] sm:p-6" x-tilt data-test="premium-featured">
                    <span class="sk-ribbon">{{ __('FITUR UNGGULAN') }}</span>
                    <div class="grid items-center gap-5 sm:grid-cols-[10rem_1fr]">
                        <img src="{{ asset('images/pro/isi-sekali.webp') }}" alt="" width="600" height="380" loading="lazy" decoding="async" class="aspect-[600/380] w-full rounded-2xl object-cover" />
                        <div class="pe-10">
                            <p class="sk-grad-text font-display text-[1.75rem] leading-tight font-black tracking-tight sm:text-3xl">{{ __('ISI SEKALI, DAFTAR BANYAK') }}</p>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-700">{{ __('Satu profil dan berkas untuk semua beasiswa.') }}</p>
                            <ul class="mt-3 flex flex-wrap gap-1.5">
                                @foreach ([__('Profil sekali isi'), __('Berkas sekali setor'), __(':n beasiswa sekaligus', ['n' => $limits['pro']])] as $chip)
                                    <li class="inline-flex items-center gap-1 rounded-full bg-brand-teal-soft px-2.5 py-1 font-display text-xs font-extrabold text-brand-teal-deep"><x-icons.app-icon name="check" class="size-3.5" />{{ $chip }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </article>

                <h2 class="text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">{{ __('Yang kebuka di Pro') }}</h2>
                @if ($has_coming_soon)
                    <p class="mt-1 text-sm text-zinc-600">{{ __('Coming Soon terbuka otomatis saat rilis.') }}</p>
                @endif

                {{-- Revisi 2026-12-05 (Farhan): each Pro feature is a card; hovering (or tapping on phones) grows the card and
                     plays a sneak peek of the real screen with the same CSS scene engine as the Game gallery (.sk-gp,
                     transform/opacity only, still under prefers-reduced-motion). The scenes only show sample content. --}}
                <ul class="mt-5 grid gap-4 sm:grid-cols-2" data-test="premium-benefits">
                    @foreach ($benefits as $benefit)
                        <li
                            x-data="{ peek: false }"
                            x-on:mouseenter="peek = true"
                            x-on:mouseleave="peek = false"
                            x-on:focusin="peek = true"
                            x-on:focusout="peek = false"
                            x-on:click="peek = ! peek"
                            tabindex="0"
                            x-bind:class="peek ? 'z-10 scale-[1.04] border-brand-teal/40 shadow-[0_28px_60px_-28px_rgb(28_95_115/0.55)]' : 'border-zinc-200 shadow-none'"
                            class="sk-pro-peek group relative cursor-pointer overflow-hidden rounded-3xl border bg-white outline-none transition-[transform,box-shadow,border-color] duration-300 ease-out focus-visible:ring-2 focus-visible:ring-brand-teal motion-reduce:transition-none"
                            data-test="premium-benefit-{{ $benefit['image'] }}"
                        >
                            <div class="relative aspect-[16/9] overflow-hidden bg-brand-teal-soft">
                                <img
                                    src="{{ asset('images/pro/'.$benefit['image'].'.webp') }}"
                                    alt=""
                                    width="600"
                                    height="380"
                                    loading="lazy"
                                    decoding="async"
                                    x-bind:class="peek ? 'opacity-0 scale-105' : 'opacity-100'"
                                    class="absolute inset-0 size-full object-cover transition-[opacity,transform] duration-300"
                                />
                                <div class="absolute inset-0 transition-opacity duration-300" x-bind:class="peek ? 'opacity-100' : 'opacity-0'" aria-hidden="true">
                                    <template x-if="peek">
                                        <div class="size-full">@include('livewire.premium.partials.pro-peek', ['scene' => $benefit['image']])</div>
                                    </template>
                                </div>
                                <span class="absolute end-3 top-3 inline-flex items-center gap-1 rounded-full bg-white/90 px-2.5 py-1 font-display text-[11px] font-black text-brand-teal-deep shadow-sm" x-bind:class="peek && 'opacity-0'">
                                    <x-icons.app-icon name="play" variant="s" class="size-3" />{{ __('Intip') }}
                                </span>
                            </div>
                            <div class="p-4">
                                <h3 class="flex flex-wrap items-center gap-x-2 gap-y-1 text-base font-bold text-zinc-900">
                                    {{ $benefit['title'] }}
                                    @if ($benefit['soon'])
                                        <x-ui.pill variant="peach">{{ __('Coming Soon') }}</x-ui.pill>
                                    @endif
                                </h3>
                                <p class="mt-0.5 text-sm leading-relaxed text-zinc-600">{{ $benefit['text'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
                {{-- Revisi 2026-12-06 malam (Farhan): "hemat 2x" is its own card like the other Pro features, with a moving
                     scene that cycles real prices (Pro price from config, non-Pro = EntitlementService::diamondPrice()). --}}
                @php
                    $multiplier = (float) config('coins.non_pro_multiplier', 2);
                    $hemat = [
                        ['label' => __('Rapikan AI'), 'pro' => (int) config('journey.ai.diamond_cost', 3)],
                        ['label' => __('Live Mentor'), 'pro' => (int) config('live_mentor.price.base', 1)],
                        ['label' => __('Ulangi Sesi Try Out'), 'pro' => (int) config('coins.retake.tryout', 65), 'free' => (int) config('coins.retake.tryout_non_pro', 296)],
                    ];
                @endphp
                <article
                    x-data="{ i: 0, items: @js(array_map(fn ($item) => [...$item, 'free' => $item['free'] ?? (int) ceil($item['pro'] * $multiplier)], $hemat)) }"
                    x-init="setInterval(() => i = (i + 1) % items.length, 2600)"
                    x-tilt="4"
                    class="sk-pro-peek relative mt-4 overflow-hidden rounded-3xl border border-brand-teal/30 bg-white"
                    data-test="premium-diamond-perk"
                >
                    <div class="sk-grad-ocean relative flex aspect-[16/7] items-center justify-center gap-4 overflow-hidden px-4 text-white sm:gap-6">
                        <span class="sk-gacha-rays pointer-events-none absolute -start-16 -top-24 size-72 opacity-20" aria-hidden="true"></span>
                        <template x-for="(item, n) in items" :key="n">
                            <div x-show="i === n" x-transition.opacity.duration.300ms class="absolute inset-0 flex flex-col items-center justify-center gap-2">
                                <p class="font-display text-sm font-extrabold text-white/80" x-text="item.label"></p>
                                <div class="flex items-center gap-3 sm:gap-5">
                                    <span class="num relative inline-flex items-center gap-1 rounded-2xl bg-white/15 px-3 py-2 font-display text-xl font-black text-white/70">
                                        <x-icons.diamond class="size-5" :glint="false" /><span x-text="item.free"></span>
                                        <span class="sk-hemat-strike absolute inset-x-1 top-1/2 h-0.5 origin-left rounded bg-coral"></span>
                                    </span>
                                    <x-icons.app-icon name="arrow-right" class="size-6 text-white/70" />
                                    <span class="sk-hemat-pop num inline-flex items-center gap-1 rounded-2xl bg-white px-4 py-2 font-display text-3xl font-black text-brand-teal-deep shadow-lg">
                                        <x-icons.diamond class="size-7" /><span x-text="item.pro"></span>
                                    </span>
                                </div>
                            </div>
                        </template>
                        <span class="absolute end-3 top-3 rounded-full bg-gold px-2.5 py-1 font-display text-[11px] font-black text-brand-ink">{{ __('HEMAT 2X') }}</span>
                    </div>
                    <div class="p-4">
                        <h3 class="text-base font-bold text-zinc-900">{{ __('Semua pemakaian Diamond hemat 2x') }}</h3>
                        <p class="mt-0.5 text-sm leading-relaxed text-zinc-600">{{ __('Bantuan AI, Mentor, Ulangi Sesi, dan Tukar Diamond pakai harga Pro.') }}</p>
                    </div>
                </article>
            </div>
            @endunless

            {{-- Revisi 2026-12-05 (Farhan): "Isi Diamond" spans the full width (landscape), so no empty space beside it. --}}
            @auth
                <div class="lg:col-span-2 lg:row-start-3">
                    <livewire:wallet.diamond-events place="toko" />
                    @include('livewire.premium.partials.coins')
                    @if ($coin_packs->isNotEmpty())
                        {{-- Revisi 2026-12-06: its own Lucky Draw, the win only discounts Diamond. --}}
                        <div class="mt-4" data-test="diamond-gacha">
                            @include('livewire.premium.partials.gacha', [
                                'gacha_target' => 'diamond',
                                'gacha_spins_left' => $diamond_spins_left,
                                'gacha_boost' => $diamond_boost,
                                'gacha_boost_discount' => 0,
                                'gacha_final_total' => 0,
                            ])
                        </div>
                    @endif
                </div>
            @endauth
        </div>
    </section>

    {{-- Revisi 2026-12-06: "Apa yang sudah kamu kerjakan di Skular?" with the mentee's real progress (loss aversion),
         a generic path for guests. --}}
    <section class="mx-auto w-full max-w-5xl px-4 pb-12 sm:px-6" data-test="premium-effort" x-reveal:up>
        <h2 class="text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">{{ $effort ? __('Apa yang sudah kamu kerjakan di Skular?') : __('Apa yang bakal kamu kerjakan di Skular?') }}</h2>

        @if ($effort)
            <p class="mt-1 text-sm text-zinc-600">{{ __('Selama :days hari ini, ini usahamu. Sayang banget kalau berhenti di tengah jalan.', ['days' => $effort['days']]) }}</p>
            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-5">
                @foreach ($effort['items'] as $item)
                    <div class="sk-card sk-lift flex flex-col items-center gap-2 border-2 border-brand-line bg-white px-3 py-4 text-center" x-data x-tilt="7" style="animation-delay: {{ $loop->index * 80 }}ms">
                        <span @class(['sk-z-1 grid size-11 place-items-center rounded-2xl text-white shadow-sm', ['sk-grad-ocean', 'sk-grad-coral', 'sk-grad-leaf', 'sk-grad-berry', 'sk-grad-night'][$loop->index % 5]])><x-icons.app-icon :name="$item['icon']" class="size-6" /></span>
                        <span class="sk-z-1 num font-display text-3xl font-black text-brand-ink" x-data="skularCountUp({{ (int) $item['value'] }}, 900)">{{ $item['value'] }}</span>
                        <span class="sk-z-1 font-display text-xs font-bold text-zinc-500">{{ $item['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 flex flex-col gap-3 rounded-[24px] bg-brand-ink px-5 py-4 text-white sm:flex-row sm:items-center sm:justify-between">
                <p class="font-display text-base font-extrabold">
                    @if ($effort['nearest'])
                        {{ __('Dikit lagi! :name tinggal :n lagi.', ['name' => $effort['nearest']['name'], 'n' => $effort['nearest']['left']]) }}
                        <span class="block text-sm font-semibold text-white/70">{{ $has_pro ? __('Beresin yang ini dulu, gas!') : __('Pro bikin sisanya lebih cepat.') }}</span>
                    @else
                        {{ __('Mantap, langkahmu udah rapi. Tambah beasiswa biar peluangmu makin gede.') }}
                    @endif
                </p>
                <x-actions.link-button :href="$effort['nearest']['url'] ?? route('dashboard')" wire:navigate variant="outline" iconTrailing="arrow-right" class="shrink-0">{{ __('Lanjut langkahku') }}</x-actions.link-button>
            </div>
        @else
            <ol class="relative mt-8 grid gap-8 md:grid-cols-3 md:gap-6">
                <span class="absolute top-6 bottom-6 start-6 w-0.5 bg-brand-teal-light/60 md:top-6 md:start-12 md:end-12 md:bottom-auto md:h-0.5 md:w-auto" aria-hidden="true"></span>

                @foreach ($journey as $step)
                    <li class="sk-lift relative flex gap-4 rounded-2xl p-2 md:flex-col md:gap-0">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-full border-4 border-warm-cream shadow-sm {{ $step['tone'] }}">
                            <x-icons.app-icon :name="$step['icon']" class="size-5" />
                        </span>
                        <span class="md:mt-4">
                            <span class="block text-xs font-bold text-zinc-500">{{ $step['when'] }}</span>
                            <span class="mt-1 block text-lg leading-snug font-extrabold text-zinc-900 sm:text-xl">{{ $step['text'] }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    {{-- How it works: an illustrative example, not real data --}}
    @unless ($has_pro)
    <section class="mx-auto w-full max-w-5xl px-4 pb-12 sm:px-6">
        <h2 class="text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">{{ __('Gini cara kerjanya') }}</h2>

        <div class="mt-6 rounded-[2rem] border border-zinc-200 bg-white p-5 shadow-card sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-lg font-bold text-zinc-900">{{ __('Satu profil, banyak beasiswa') }}</h3>
                <span class="text-xs font-bold text-zinc-500">{{ __('CONTOH') }}</span>
            </div>

            <div class="mt-4 grid items-center gap-3 rounded-3xl bg-brand-amber-soft/50 p-3 sm:grid-cols-[9rem_1fr] sm:gap-4 sm:p-4">
                <div class="sk-lift flex items-center gap-3 rounded-2xl border border-zinc-200 bg-white p-4 shadow-xs sm:flex-col sm:items-start" x-data x-tilt="6">
                    <x-icons.app-icon name="user-circle" class="sk-z-1 size-7 text-brand-teal" />
                    <p class="sk-z-1 text-sm leading-tight font-bold text-zinc-800">{{ __('Profil dan berkasmu') }}</p>
                </div>

                <div class="flex flex-col gap-2.5">
                    <div class="sk-lift rounded-2xl border border-zinc-200 bg-white px-4 py-3 shadow-xs">
                        <p class="flex items-center gap-2 text-sm text-zinc-600"><x-icons.app-icon name="clipboard-document-check" class="size-4 text-brand-teal" /> {{ __('Checklist berkas') }}</p>
                        <p class="mt-0.5 text-sm font-bold text-zinc-900">{{ __('Beasiswa S2 luar negeri') }}</p>
                        <span class="mt-2 flex items-center gap-2 text-xs font-semibold text-brand-teal-deep">
                            <span class="h-2 flex-1 overflow-hidden rounded-full bg-zinc-100"><span class="sk-bar-fill sk-grad-ocean block h-full origin-left rounded-full" style="transform: scaleX(0.67)"></span></span>
                            {{ __('4 dari 6 siap') }}
                        </span>
                    </div>
                    <div class="sk-lift rounded-2xl border border-zinc-200 bg-white px-4 py-3 shadow-xs">
                        <p class="flex items-center gap-2 text-sm text-zinc-600"><x-icons.app-icon name="folder-open" class="size-4 text-leaf" /> {{ __('Setoran Berkas') }}</p>
                        <p class="mt-0.5 text-sm font-bold text-zinc-900">{{ __('CV, ijazah, transkrip') }}</p>
                        <p class="mt-1 flex items-center gap-1.5 text-xs font-semibold text-emerald-700"><x-icons.app-icon name="check" class="size-3.5" /> {{ __('Dipakai ulang untuk beasiswa lain') }}</p>
                    </div>
                    <div class="sk-lift rounded-2xl border border-zinc-200 bg-white px-4 py-3 shadow-xs">
                        <p class="flex items-center gap-2 text-sm text-zinc-600"><x-icons.app-icon name="bell-alert" class="size-4 text-brand-orange" /> {{ __('Pengingat') }}</p>
                        <p class="mt-0.5 flex items-center gap-2 text-sm font-bold text-zinc-900">
                            {{ __('Deadline beasiswa S1 dalam negeri') }}
                            <span class="shrink-0 animate-pulse rounded-full bg-brand-peach-soft px-2 py-0.5 text-xs font-bold whitespace-nowrap text-brand-orange">H-7</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endunless

    {{-- Free vs Pro --}}
    @unless ($has_pro)
    <section class="mx-auto w-full max-w-4xl px-4 pb-12 sm:px-6">
        <h2 class="text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">{{ __('Gratis vs Pro') }}</h2>

        {{-- The whole Pro column carries a tint from header to last row --}}
        <div class="mt-6 overflow-hidden rounded-[28px] border border-zinc-200 bg-white shadow-[0_24px_40px_-28px_rgb(27_27_24/0.4)]">
            <table class="w-full table-fixed">
                <thead>
                    <tr class="border-b border-zinc-100">
                        <th class="px-4 py-5 text-start text-sm font-bold text-zinc-900 sm:px-6 sm:text-base">{{ __('Fitur') }}</th>
                        <th class="w-22 px-2 py-5 text-center text-sm font-bold text-zinc-900 sm:w-36 sm:text-base">{{ __('Gratis') }}</th>
                        <th class="w-28 bg-brand-teal-soft/50 px-2 py-5 text-center text-sm font-bold text-brand-teal-deep sm:w-52 sm:text-base">{{ __('Pro') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ($compare as [$feature, $free, $pro, $soon])
                        <tr class="transition-colors hover:bg-brand-cream/45">
                            <td class="px-4 py-5 text-sm text-zinc-800 sm:px-6 sm:text-base">
                                {{ $feature }}
                                @if ($soon)
                                    <x-ui.pill variant="peach" class="ms-1">{{ __('Coming Soon') }}</x-ui.pill>
                                @endif
                            </td>
                            @foreach ([$free, $pro] as $index => $value)
                                <td @class(['px-2 py-5 text-center', 'bg-brand-teal-soft/50 text-xs font-semibold text-zinc-800 sm:text-sm' => $index === 1, 'text-sm text-zinc-500' => $index === 0])>
                                    @if ($value === true)
                                        <x-icons.app-icon name="check" class="mx-auto size-6 text-brand-ink" />
                                        <span class="sr-only">{{ __('Ya') }}</span>
                                    @elseif ($value === false)
                                        {{ __('Terkunci') }}
                                    @else
                                        {{ $value }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endunless

    {{-- Testimonials: only real quotes posted with permission in Filament (Testimoni); hidden while the table is empty.
         Two copies of the list scroll as a marquee (transform only); under reduced motion it becomes a plain scroll row. --}}
    @if ($testimonials !== [])
        @php
            $rows = count($testimonials) >= 6 ? array_chunk($testimonials, (int) ceil(count($testimonials) / 2)) : [$testimonials];
            $tones = ['sk-grad-ocean', 'sk-grad-coral', 'sk-grad-leaf', 'sk-grad-berry', 'sk-grad-sunrise', 'sk-grad-night'];
        @endphp
        <section id="testimoni" class="w-full scroll-mt-24 pb-12" data-test="premium-testimonials">
            <h2 class="mx-auto w-full max-w-5xl px-4 text-2xl font-extrabold tracking-tight text-zinc-900 sm:px-6 sm:text-3xl">{{ __('Kata mereka yang udah pakai') }}</h2>

            <div class="mt-6 flex flex-col gap-4">
                @foreach ($rows as $row_index => $row)
                    <div @class(['sk-marquee', 'sk-marquee--reverse' => $row_index % 2 === 1])>
                        <div class="sk-marquee__track">
                            @foreach ([false, true] as $is_copy)
                                @foreach ($row as $testimonial)
                                    <figure class="sk-marquee__item sk-testi flex w-72 shrink-0 flex-col justify-between gap-4 rounded-3xl border-2 border-brand-line bg-white p-5 shadow-[0_5px_0_var(--color-brand-line)] sm:w-80" @if ($is_copy) aria-hidden="true" @endif>
                                        <blockquote class="text-sm leading-relaxed text-zinc-700"><span class="font-display text-2xl leading-none font-black text-brand-orange">&ldquo;</span>{{ $testimonial['quote'] }}</blockquote>
                                        <figcaption class="flex items-center gap-3 text-sm">
                                            <span class="grid size-10 shrink-0 place-items-center rounded-full font-display text-sm font-black text-white {{ $tones[($loop->index + $row_index) % count($tones)] }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($testimonial['name'], 0, 1)) }}</span>
                                            <span class="min-w-0">
                                                <span class="block truncate font-bold text-zinc-900">{{ $testimonial['name'] }}</span>
                                                @if ($testimonial['context'])
                                                    {{-- The source column is an internal note (e.g. which form row), so only the context is public. --}}
                                                    <span class="block truncate text-xs text-zinc-500">{{ $testimonial['context'] }}</span>
                                                @endif
                                            </span>
                                        </figcaption>
                                    </figure>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- FAQ --}}
    <section class="mx-auto w-full max-w-3xl px-4 pb-12 sm:px-6">
        <h2 class="text-2xl font-extrabold tracking-tight text-zinc-900 sm:text-3xl">{{ __('Pertanyaan soal Pro') }}</h2>

        <div class="mt-6 flex flex-col gap-3">
            @foreach ($faqs as [$question, $answer])
                <details class="sk-accordion group rounded-3xl border border-zinc-200 bg-white px-5 py-4 open:border-brand-teal-light/60">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-bold text-zinc-900">
                        {{ $question }}
                        <x-icons.app-icon name="chevron-down" class="size-4 shrink-0 text-zinc-500 transition-transform duration-200 group-open:rotate-180" />
                    </summary>
                    <p class="mt-3 text-sm leading-relaxed text-zinc-600">{{ $answer }}</p>
                </details>
            @endforeach
        </div>
    </section>

    {{-- Closing call --}}
    <section class="px-4 sm:px-6">
        <div class="sk-grad-ocean shadow-card relative mx-auto flex w-full max-w-3xl flex-col items-start gap-5 overflow-hidden rounded-[2.5rem] px-6 py-10 text-white sm:px-12" x-data x-tilt="4">
            <span class="sk-bob pointer-events-none absolute -top-10 -end-10 size-44 rounded-full bg-white/12" aria-hidden="true"></span>
            <h2 class="sk-z-1 relative text-3xl font-extrabold tracking-tight text-balance sm:text-4xl">{{ __('Deadline beasiswa nggak nunggu. Kamu siap?') }}</h2>
            <p class="sk-z-1 relative text-brand-teal-soft">{{ __('Paket yang kamu pilih ada di kartu harga. Lanjut dari sini juga bisa, ya.') }}</p>
            <button type="button" wire:click="checkout" class="sk-btn-3d sk-btn--primary sk-cta-shine sk-z-1 relative inline-flex min-h-13 items-center gap-2 overflow-hidden rounded-full px-6 font-display text-base font-black text-brand-ink">
                {{ __('Ambil :months bulan', ['months' => $current?->months]) }}
                <x-icons.app-icon name="arrow-right" class="size-4" />
            </button>
            <p class="sk-z-1 relative text-xs text-brand-teal-soft" data-test="premium-consent">
                {{ __('Dengan membayar, kamu menyetujui') }}
                <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener" class="font-semibold underline underline-offset-2">{{ __('Syarat & Ketentuan') }}</a>
                {{ __('dan') }}
                <a href="{{ route('legal.refund') }}" target="_blank" rel="noopener" class="font-semibold underline underline-offset-2">{{ __('Kebijakan Pengembalian Dana') }}</a>.
            </p>
        </div>
    </section>

    {{-- Revisi 2026-12-06: "surprise" notification that drops in from the top when a voucher arrives
         (Index::surpriseVoucher). It is a real voucher, already picked for this checkout. --}}
    <div
        x-data="{ show: false, percent: 0, timer: null }"
        x-on:voucher-arrived.window="percent = $event.detail.percent; show = true; window.skularSfx?.play?.('fanfare'); setTimeout(() => window.skularSfx?.play?.('coins'), 350); clearTimeout(timer); timer = setTimeout(() => show = false, 6000)"
        x-show="show"
        x-cloak
        x-transition:enter="transition duration-500 ease-[cubic-bezier(.2,.9,.3,1.3)]"
        x-transition:enter-start="-translate-y-24 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition duration-300 ease-in"
        x-transition:leave-end="-translate-y-24 opacity-0"
        class="fixed inset-x-3 top-3 z-[95] mx-auto max-w-sm"
        role="status"
        data-test="voucher-arrived"
    >
        <button type="button" x-on:click="show = false; document.getElementById('voucher')?.scrollIntoView({ behavior: 'smooth', block: 'center' })" data-sfx="select" class="flex w-full items-center gap-3 rounded-3xl border border-brand-line bg-white p-3 text-start shadow-[0_24px_50px_-20px_rgb(27_27_24/0.55)]">
            <span class="sk-grad-sunrise grid size-12 shrink-0 place-items-center rounded-2xl text-brand-ink"><x-icons.app-icon name="gift" variant="s" class="size-6" /></span>
            <span class="min-w-0">
                <span class="block font-display text-[0.6875rem] font-black tracking-wide text-brand-orange">{{ __('NOTIFIKASI BARU') }}</span>
                <span class="block font-display text-base leading-tight font-black text-brand-ink">{{ __('Voucher datang tiba-tiba!') }}</span>
                <span class="block text-xs text-zinc-600" x-text="@js(__('Diskon')) + ' ' + percent + '% ' + @js(__('sudah kepasang di totalmu.'))"></span>
            </span>
        </button>
    </div>

    {{-- Bottom bar (all widths) once the price card has scrolled away --}}
    <div
        x-cloak
        x-show="stickyBar"
        x-transition.opacity
        @class([
            'fixed z-40 border-zinc-200 bg-white/95 px-4 pt-2 pb-3 backdrop-blur',
            'inset-x-0 bottom-0 border-t' => ! $in_app,
            'inset-x-3 bottom-24 rounded-3xl border shadow-lg lg:start-auto lg:end-8 lg:bottom-6 lg:w-[30rem]' => $in_app,
        ])
    >
        <div class="mx-auto flex max-w-xl flex-col gap-2">
            <x-pricing.payment-methods class="justify-center" />

            <div class="flex items-center gap-3">
                <a
                    href="{{ $whatsapp_url }}"
                    target="_blank"
                    rel="noopener"
                    aria-label="{{ __('Tanya lewat WhatsApp') }}"
                    class="flex size-12 shrink-0 items-center justify-center rounded-full border border-zinc-200 bg-white text-emerald-600 transition hover:border-emerald-500"
                >
                    <x-icons.app-icon name="chat-bubble-oval-left-ellipsis" class="size-6" />
                </a>
                <button type="button" wire:click="checkout" class="sk-btn-3d sk-btn--primary sk-cta-shine relative inline-flex min-h-12 flex-1 items-center justify-center gap-2 overflow-hidden rounded-full px-5 font-display text-base font-black text-brand-ink">
                    {{ __('Ambil :months bulan', ['months' => $current?->months]) }}
                    <span class="hidden font-semibold text-brand-ink/70 sm:inline">&middot; {{ $current ? Rupiah::format($current->monthly) : '' }}/bln</span>
                    <x-icons.app-icon name="arrow-right" class="size-4" />
                </button>
            </div>

            <p class="text-center text-[0.6875rem] text-zinc-500">
                {{ __('Dengan membayar, kamu menyetujui') }}
                <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener" class="underline">{{ __('S&K') }}</a>
                &amp;
                <a href="{{ route('legal.refund') }}" target="_blank" rel="noopener" class="underline">{{ __('Kebijakan Pengembalian Dana') }}</a>.
            </p>
        </div>
    </div>
</div>
