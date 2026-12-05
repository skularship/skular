{{-- Public landing page (route home), revision 2026-12 (Farhan + Aqilah): Duolingo-style simplicity with one strong
     message. A full-width quick-link bar that morphs into a floating liquid-glass pill on scroll, the hero (custom
     illustration, one h1, two stacked buttons), a strip of scholarship kinds, three alternating steps (find, prepare,
     practise), the "more doors" band, Profiling Kilat, then the compact "Cara kerja" and "Bedanya" near the bottom,
     FAQ, final call to action and the footer with the scholarship disclaimer. No prices here: they live on /premium. --}}
@php
    /**
     * Landing page copy.
     *
     * Every statement describes something that exists in the app today
     * (8-step profiling, up to 5 scholarships, Kenali diri reused across essays,
     * Jalur per scholarship, practice feedback shown as labels, Try Out IELTS,
     * interview practice modules). No numbers, ratings, testimonials or user
     * counts are invented, and nothing promises a pass.
     */
    $navLinks = [
        ['href' => '#manfaat', 'label' => 'Langkah'],
        ['href' => '#cara-kerja', 'label' => 'Cara kerja'],
        ['href' => '#beda', 'label' => 'Bedanya'],
        ['href' => '#cek-kesiapan', 'label' => 'Cek kesiapan'],
        ['href' => route('faq.index'), 'label' => 'FAQ'],
    ];

    // Sections the quick-link bar watches to move its highlight ("beranda" = no highlight).
    $navSections = ['beranda', 'manfaat', 'cara-kerja', 'beda', 'cek-kesiapan', 'mulai'];

    // The strip under the hero: kinds of scholarships, descriptive only (no names, no logos).
    $scholarshipKinds = collect([\App\Enums\EducationLevel::S1, \App\Enums\EducationLevel::S2, \App\Enums\EducationLevel::S3])
        ->map(fn (\App\Enums\EducationLevel $level): string => 'Beasiswa '.$level->value)
        ->merge(collect(\App\Enums\LocationScope::studyDestinations())->map(fn (\App\Enums\LocationScope $scope): string => 'Kuliah '.strtolower($scope->getLabel())))
        ->all();

    // The three Duolingo-style steps. Together they carry the implicit message:
    // more scholarships, prepared faster, practised until ready.
    $features = [
        [
            'art' => 'find',
            'eyebrow' => 'Langkah 1',
            'title' => 'Temukan beberapa beasiswa yang pas buatmu',
            'text' => 'Jawab 8 pertanyaan santai. Skular langsung kasih beasiswa yang cocok sama profilmu, lengkap dengan alasannya. Simpan beberapa sekaligus, nggak cuma satu.',
            'ink' => 'text-tangerine-ink',
            'wash' => 'sk-grad-mist',
        ],
        [
            'art' => 'prepare',
            'eyebrow' => 'Langkah 2',
            'title' => 'Siapkan berkasnya bareng kami',
            'text' => 'Ceritakan pengalamanmu sekali aja. Bahannya kepakai lagi buat esai dan berkas di semua beasiswa pilihanmu, jadi kamu nggak mulai dari nol tiap daftar.',
            'ink' => 'text-coral-ink',
            'wash' => 'sk-grad-dawn',
        ],
        [
            'art' => 'practice',
            'eyebrow' => 'Langkah 3',
            'title' => 'Latihan sampai pede wawancara',
            'text' => 'Susun esai blok demi blok, lalu latihan jawab pertanyaan wawancara pakai ceritamu sendiri. Mau lebih? Ada Try Out IELTS juga.',
            'ink' => 'text-leaf-ink',
            'wash' => 'sk-grad-mist',
        ],
    ];

    // "Cara kerja": the five Langkah of the Daftar path (same as the app), kept short.
    $fiveSteps = [
        ['title' => 'Jejak pengalaman', 'line' => 'Tulis 5 pengalaman, lalu pilih yang paling kuat.', 'grad' => 'sk-grad-coral'],
        ['title' => 'SWOT & Ikigai', 'line' => 'Kenali kekuatan dan arahmu dari ceritamu sendiri.', 'grad' => 'sk-grad-ocean'],
        ['title' => 'Rancang kontribusi', 'line' => 'Rencana nyata yang bikin esaimu beda.', 'grad' => 'sk-grad-sunrise'],
        ['title' => 'Susun esai', 'line' => 'Blok demi blok, ikut panduan struktur.', 'grad' => 'sk-grad-leaf'],
        ['title' => 'Latihan wawancara', 'line' => 'Jawab pertanyaan yang paling sering keluar.', 'grad' => 'sk-grad-ocean'],
    ];

    // Before/after rows of "Bedanya"; every "after" is a feature that exists today.
    $compare = [
        ['Mulai dari nol untuk tiap beasiswa', 'Sekali siap, dipakai ulang untuk banyak beasiswa'],
        ['Info beasiswa tercecer di mana-mana', 'Rekomendasi sesuai profilmu, lengkap dengan alasannya'],
        ['Esai ditulis AI, terasa bukan kamu', 'AI bantu merapikan, kamu tulis ulang dengan gayamu'],
    ];

    $scoreLabels = collect(\App\Enums\AiScoreLabel::cases())
        ->map(fn (\App\Enums\AiScoreLabel $label): array => [
            'label' => $label->label(),
            'hint' => $label->hint(),
        ])
        ->all();

    $disclaimer = 'Skular adalah platform persiapan beasiswa dan tidak berafiliasi dengan penyelenggara beasiswa mana pun. Pendaftaran beasiswa selalu gratis dan dilakukan di situs resmi penyelenggaranya.';

    /*
     * JSON-LD contains only facts that exist in this codebase: the brand, the
     * public URL, the logo, the square icon and the official social profiles
     * (config/seo.php same_as). No ratings, awards, addresses or success
     * statistics are invented.
     */
    $homeUrl = \App\Support\Seo::url('/');

    $structuredData = [
        [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $homeUrl.'#organization',
            'name' => 'Skular',
            'url' => $homeUrl,
            'logo' => \App\Support\Seo::url('/skular-logo.png'),
            'image' => \App\Support\Seo::url(config('seo.square_logo_path')),
            'description' => config('seo.defaults.description'),
            ...(filled(config('seo.same_as')) ? ['sameAs' => config('seo.same_as')] : []),
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $homeUrl.'#website',
            'name' => 'Skular',
            'url' => $homeUrl,
            'description' => config('seo.defaults.description'),
            'inLanguage' => 'id-ID',
            'publisher' => ['@id' => $homeUrl.'#organization'],
        ],
    ];
@endphp

<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    class="scroll-smooth motion-reduce:scroll-auto"
>
    <head>
        @include('partials.head', ['structuredData' => $structuredData])
    </head>
    <body class="sk-landing min-h-screen overflow-x-clip bg-brand-cream text-brand-ink antialiased">
        <a
            href="#konten"
            class="sr-only z-[100] min-h-11 rounded-xl bg-brand-ink px-4 py-3 text-sm font-semibold text-white focus:not-sr-only focus:fixed focus:start-4 focus:top-4"
        >
            {{ __('Lewati ke konten utama') }}
        </a>

        @include('partials.cookie-consent')

        {{-- 0. Rotating announcement bar, managed by the team in Filament (hidden while there is no message). --}}
        @include('partials.landing-ticker')

        {{-- 1. Quick-link bar. Static and full width at the top of the page; after a short scroll it morphs into a
             floating liquid-glass pill (.sk-nav.is-pill). The highlight slides to the section on screen. The header
             box itself ignores the pointer so the transparent area around the pill never blocks the page. --}}
        <header
            x-data="{
                open: false,
                scrolled: false,
                active: '',
                indicator: { x: 0, w: 0, show: false },
                init() {
                    const onScroll = () => { this.scrolled = window.scrollY > 24 };
                    onScroll();
                    window.addEventListener('scroll', onScroll, { passive: true });
                    window.addEventListener('resize', () => this.move(), { passive: true });

                    if (! ('IntersectionObserver' in window)) return;

                    const observer = new IntersectionObserver((entries) => {
                        entries.forEach((entry) => {
                            if (entry.isIntersecting) {
                                this.active = entry.target.id;
                                this.move();
                            }
                        });
                    }, { rootMargin: '-45% 0px -50% 0px' });

                    @js($navSections).forEach((id) => {
                        const section = document.getElementById(id);
                        if (section) observer.observe(section);
                    });
                },
                move() {
                    const link = this.$refs.links?.querySelector(`[data-target='${this.active}']`);
                    this.indicator = link
                        ? { x: link.offsetLeft, w: link.offsetWidth, show: true }
                        : { ...this.indicator, show: false };
                },
            }"
            @keydown.escape.window="open = false"
            class="pointer-events-none sticky z-50 h-20 px-3 sm:px-6"
            style="top: var(--sk-ticker-h, 0px)"
            data-test="landing-nav"
        >
            <div
                class="sk-nav pointer-events-auto flex items-center justify-between gap-3"
                :class="scrolled && 'is-pill'"
                @transitionend.self="move()"
            >
                <x-brand.app-logo href="{{ route('home') }}" class="me-0 min-h-11 rounded-lg" />

                <nav class="relative hidden items-center lg:flex" x-ref="links" aria-label="{{ __('Halaman cepat') }}">
                    <span
                        class="sk-nav-indicator sk-glass-pill pointer-events-none absolute inset-y-0 start-0 rounded-full"
                        :style="`transform: translateX(${indicator.x}px); width: ${indicator.w}px; opacity: ${indicator.show ? 1 : 0}`"
                        style="opacity: 0"
                        aria-hidden="true"
                    ></span>

                    @foreach ($navLinks as $link)
                        @php $target = str_starts_with($link['href'], '#') ? ltrim($link['href'], '#') : ''; @endphp
                        <a
                            href="{{ $link['href'] }}"
                            data-target="{{ $target }}"
                            @if ($target !== '') :aria-current="active === '{{ $target }}' ? 'true' : 'false'" @endif
                            class="relative flex min-h-11 items-center rounded-full px-4 font-display text-[15px] font-extrabold text-zinc-700 transition-colors hover:text-brand-ink"
                        >
                            {{ __($link['label']) }}
                        </a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-2">
                    <x-ui.sound-toggle compact class="hidden sm:inline-flex" />

                    @auth
                        {{-- The wrapper carries the responsive display utility so the
                             component's own inline-flex never overrides `hidden`. --}}
                        <span class="hidden sm:flex">
                            <x-actions.link-button :href="route('dashboard')" wire:navigate size="sm" iconTrailing="arrow-right" class="rounded-full">
                                {{ __('Dashboard') }}
                            </x-actions.link-button>
                        </span>
                    @else
                        <span class="hidden sm:flex">
                            <x-actions.link-button :href="route('login')" variant="outline" size="sm" class="rounded-full">
                                {{ __('Masuk') }}
                            </x-actions.link-button>
                        </span>

                        <x-actions.link-button :href="route('register')" size="sm" class="rounded-full">
                            {{ __('Daftar gratis') }}
                        </x-actions.link-button>
                    @endauth

                    <button
                        type="button"
                        @click="open = ! open"
                        :aria-expanded="open ? 'true' : 'false'"
                        aria-expanded="false"
                        aria-controls="landing-mobile-menu"
                        class="inline-flex size-11 items-center justify-center rounded-full border border-brand-line bg-white/80 text-brand-ink lg:hidden"
                    >
                        <span class="sr-only">{{ __('Buka menu navigasi') }}</span>
                        <x-icons.app-icon x-show="! open" name="bars-3" class="size-5" />
                        <x-icons.app-icon x-show="open" x-cloak name="x-mark" class="size-5" />
                    </button>
                </div>
            </div>

            <div
                id="landing-mobile-menu"
                x-show="open"
                x-cloak
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition duration-150 ease-in"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="sk-glass pointer-events-auto mx-auto mt-5 max-h-[calc(100dvh-7rem)] w-full max-w-md origin-top overflow-y-auto overscroll-contain rounded-[28px] lg:hidden"
            >
                <nav class="flex flex-col gap-1 p-3" aria-label="{{ __('Navigasi seluler') }}">
                    @foreach ($navLinks as $link)
                        <a
                            href="{{ $link['href'] }}"
                            @click="open = false"
                            class="flex min-h-12 items-center rounded-2xl px-4 font-display text-lg font-extrabold text-zinc-800 transition-colors hover:bg-white/70"
                        >
                            {{ __($link['label']) }}
                        </a>
                    @endforeach

                    <div class="mt-2 flex flex-col gap-3 border-t border-brand-line px-1 pt-4 pb-1">
                        <x-ui.sound-toggle class="self-start sm:hidden" />

                        @auth
                            <x-actions.link-button :href="route('dashboard')" wire:navigate iconTrailing="arrow-right" class="w-full">
                                {{ __('Dashboard') }}
                            </x-actions.link-button>
                        @else
                            <x-actions.link-button :href="route('login')" variant="outline" class="w-full">
                                {{ __('Aku sudah punya akun') }}
                            </x-actions.link-button>
                        @endauth
                    </div>
                </nav>
            </div>
        </header>

        <main id="konten">
            {{-- 2. Hero, Duolingo composition: big illustration on one side, one message and two stacked buttons on the
                 other. The section starts behind the bar (-mt-20) so the dawn gradient fills the top of the page. --}}
            <section
                id="beranda"
                class="sk-grad-dawn relative isolate -mt-20 overflow-hidden pt-24 pb-14 sm:pt-28 lg:flex lg:min-h-[44rem] lg:items-center lg:pb-20"
                aria-labelledby="hero-heading"
            >
                <div class="mx-auto grid w-full max-w-6xl items-center gap-8 px-5 sm:px-6 lg:grid-cols-2 lg:gap-12">
                    <figure class="sk-fade-up mx-auto w-full max-w-[19rem] sm:max-w-sm lg:order-first lg:max-w-none">
                        @include('partials.landing-art', ['art' => 'hero'])
                    </figure>

                    <div class="text-center lg:text-start">
                        <h1 id="hero-heading" class="text-[2.5rem] leading-[1.05] font-black tracking-[-0.025em] text-ink sm:text-6xl">
                            <span class="sk-word-in" style="--i: 0">{{ __('Satu persiapan,') }}</span>
                            <span class="sk-word-in sk-grad-text whitespace-nowrap" style="--i: 2">{{ __('banyak beasiswa.') }}</span>
                        </h1>

                        <p class="sk-fade-up mx-auto mt-5 max-w-md text-lg leading-relaxed font-medium text-zinc-700 sm:text-xl lg:mx-0">
                            {{ __('Cara seru dan terarah buat siap daftar lebih banyak beasiswa, lebih cepat.') }}
                        </p>

                        <div class="sk-fade-up sk-fade-up--late mx-auto mt-8 flex w-full max-w-sm flex-col gap-3 lg:mx-0">
                            @auth
                                <x-actions.link-button :href="route('dashboard')" wire:navigate size="lg" iconTrailing="arrow-right" class="w-full" x-magnet>
                                    {{ __('Lanjut persiapan') }}
                                </x-actions.link-button>
                            @else
                                <x-actions.link-button :href="route('register')" size="lg" class="w-full" x-magnet>
                                    {{ __('Mulai sekarang') }}
                                </x-actions.link-button>

                                <x-actions.link-button :href="route('login')" size="lg" variant="outline" class="w-full">
                                    {{ __('Aku sudah punya akun') }}
                                </x-actions.link-button>
                            @endauth
                        </div>

                        <p class="mx-auto mt-5 max-w-sm text-sm leading-relaxed text-zinc-600 lg:mx-0">
                            {{ __('Akun Skular gratis. Pendaftaran beasiswanya sendiri selalu gratis di situs resmi penyelenggara.') }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- 2b. Strip of scholarship kinds (the Duolingo language bar): descriptive, no names or logos. --}}
            <div class="border-y border-brand-line bg-white">
                <div class="mx-auto flex w-full max-w-6xl items-center gap-4 px-5 py-4 sm:px-6">
                    <p class="shrink-0 font-display text-sm font-extrabold text-zinc-500">{{ __('Buat kamu yang incar') }}</p>
                    <ul class="sk-no-scrollbar -me-5 flex snap-x gap-2 overflow-x-auto pe-5 sm:me-0 sm:pe-0">
                        @foreach ($scholarshipKinds as $kind)
                            <li class="shrink-0 snap-start rounded-full border-2 border-brand-line px-4 py-2 font-display text-sm font-extrabold text-zinc-700">{{ __($kind) }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- 3. The three steps, alternating text and illustration like Duolingo's "gratis. seru. efektif." --}}
            {{-- A relay line (ESTAFET) runs down the three steps and fills as you scroll (x-scrub, transform only). --}}
            <section id="manfaat" class="scroll-mt-28 py-16 sm:py-24" aria-labelledby="manfaat-heading">
                <h2 id="manfaat-heading" class="sr-only">{{ __('Tiga langkah bersama Skular') }}</h2>

                <div class="relative mx-auto flex w-full max-w-6xl flex-col gap-16 px-5 sm:gap-24 sm:px-6" x-data x-scrub:pass>
                    <span class="sk-rail start-[2.375rem] sm:start-[2.625rem] md:start-1/2" aria-hidden="true"><span class="sk-rail__fill"></span></span>

                    @foreach ($features as $index => $feature)
                        <article class="relative grid items-center gap-8 ps-12 md:grid-cols-2 md:gap-24 md:ps-0" data-test="landing-step">
                            <span class="sk-grad-sunrise absolute start-0 top-1 z-10 grid size-9 place-items-center rounded-full font-display text-sm font-black text-brand-ink shadow-[0_4px_0_var(--color-brand-gold-edge)] ring-4 ring-white md:start-1/2 md:top-1/2 md:size-12 md:-translate-x-1/2 md:-translate-y-1/2 md:text-lg" x-data x-reveal:scale aria-hidden="true">{{ $index + 1 }}</span>
                            <div @class(['md:order-last' => $index % 2 === 1]) x-data x-reveal:{{ $index % 2 === 1 ? 'left' : 'right' }}>
                                <p class="font-display text-sm font-black {{ $feature['ink'] }}">{{ __($feature['eyebrow']) }}</p>
                                <h3 class="mt-2 text-[2rem] leading-[1.08] font-black tracking-[-0.02em] text-balance text-ink sm:text-5xl">{{ __($feature['title']) }}</h3>
                                <p class="mt-4 max-w-lg text-[1.0625rem] leading-relaxed font-medium text-zinc-700 sm:text-lg">{{ __($feature['text']) }}</p>
                            </div>

                            <figure class="mx-auto w-full max-w-sm rounded-[36px] p-6 sm:max-w-md sm:p-8 {{ $feature['wash'] }}" x-data x-reveal:scale x-tilt="6">
                                @include('partials.landing-art', ['art' => $feature['art']])
                            </figure>
                        </article>
                    @endforeach
                </div>
            </section>

            {{-- 3b. The implicit message: more doors knocked, more doors that can open. No pass-rate claim. --}}
            <section class="px-4 pb-16 sm:px-6 sm:pb-24" aria-labelledby="pintu-heading">
                <div class="sk-grad-ocean mx-auto w-full max-w-6xl overflow-hidden rounded-[36px] px-6 py-12 text-center text-white sm:px-12 sm:py-16" x-data x-reveal:scale>
                    <ul class="mx-auto flex max-w-md justify-center gap-2.5 sm:gap-4" aria-hidden="true">
                        @foreach (range(1, 5) as $door)
                            <li
                                class="sk-door-frame h-16 w-11 sm:h-20 sm:w-14 {{ $door <= 2 ? 'sk-door-frame--dim' : '' }}"
                                x-data
                                x-reveal:up="{{ $door }}"
                            >
                                <span
                                    class="sk-door {{ $door <= 2 ? 'bg-white/15' : 'sk-door--open sk-grad-sunrise shadow-[0_6px_0_0_var(--color-brand-gold-edge)]' }}"
                                    style="--door-delay: {{ 160 + $door * 110 }}ms"
                                >
                                    <span class="size-2 rounded-full {{ $door <= 2 ? 'bg-white/40' : 'bg-brand-ink/70' }}"></span>
                                </span>
                            </li>
                        @endforeach
                    </ul>

                    <h2 id="pintu-heading" class="mx-auto mt-8 max-w-3xl text-3xl leading-tight font-black text-balance sm:text-5xl">
                        {{ __('Makin banyak pintu yang kamu ketuk, makin banyak yang bisa terbuka.') }}
                    </h2>
                    <p class="mx-auto mt-4 max-w-xl text-base leading-relaxed font-medium text-white/85 sm:text-lg">
                        {{ __('Skular bikin persiapanmu lebih cepat, jadi kamu bisa ikut lebih banyak seleksi tanpa begadang tiap deadline.') }}
                    </p>
                </div>
            </section>

            {{-- 4. Profiling Kilat: login-free readiness mini assessment (id cek-kesiapan) --}}
            <livewire:profiling.quick-assessment />

            {{-- 5. Cara kerja, compact and near the bottom (Farhan): the five Langkah of the Daftar path. --}}
            <section id="cara-kerja" class="scroll-mt-28 py-16 sm:py-24" aria-labelledby="cara-kerja-heading">
                <div class="mx-auto w-full max-w-6xl px-5 sm:px-6">
                    <div class="max-w-2xl" x-data x-reveal>
                        <p class="font-display text-sm font-black text-tangerine-ink">{{ __('Cara kerja') }}</p>
                        <h2 id="cara-kerja-heading" class="mt-2 text-3xl leading-tight font-black text-ink sm:text-5xl">{{ __('Lima langkah, satu lintasan') }}</h2>
                        <p class="mt-3 text-base leading-relaxed font-medium text-zinc-700 sm:text-lg">{{ __('Isi Profil Diri, pilih beasiswamu, lalu cicil lima langkah ini. Ceritamu dipakai ulang buat semua beasiswa.') }}</p>
                    </div>

                    <ol class="mt-10 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        @foreach ($fiveSteps as $index => $step)
                            <li class="sk-card sk-lift flex gap-4 p-5 lg:flex-col lg:gap-3" x-data x-reveal="{{ $index }}" x-tilt="7">
                                <span class="sk-z-1 num grid size-11 shrink-0 place-items-center rounded-2xl font-display text-lg font-black text-white {{ $step['grad'] }}" aria-hidden="true">{{ $index + 1 }}</span>
                                <div class="sk-z-1">
                                    <h3 class="font-display text-lg leading-tight font-black text-ink">{{ __($step['title']) }}</h3>
                                    <p class="mt-1 text-[0.9375rem] leading-relaxed text-zinc-700">{{ __($step['line']) }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>

            {{-- 6. Bedanya: before (struck through) and after, the four labels a practice answer can get (never a
                 number), then one promise about writing. --}}
            <section id="beda" class="scroll-mt-28 bg-white py-16 sm:py-24" aria-labelledby="beda-heading">
                <div class="mx-auto w-full max-w-5xl px-5 sm:px-6">
                    <div x-data x-reveal>
                        <p class="font-display text-sm font-black text-leaf-ink">{{ __('Bedanya') }}</p>
                        <h2 id="beda-heading" class="mt-2 text-3xl leading-tight font-black text-ink sm:text-5xl">{{ __('Kenapa Skular beda') }}</h2>
                    </div>

                    <ul class="mt-10 flex flex-col gap-3">
                        @foreach ($compare as $index => [$before, $after])
                            <li class="sk-compare-row grid items-center gap-2 sm:grid-cols-[1fr_auto_1fr] sm:gap-3" x-data x-reveal="{{ $index }}">
                                <p class="rounded-[20px] bg-brand-cream px-5 py-4 text-[0.9375rem] text-zinc-600 line-through decoration-brand-sand">{{ __($before) }}</p>
                                <span class="sk-compare-arrow sk-grad-sunrise mx-auto grid size-10 place-items-center rounded-full text-ink" aria-hidden="true">
                                    <x-icons.app-icon name="arrow-right" class="size-[18px] rotate-90 sm:rotate-0" />
                                </span>
                                <p class="sk-lift rounded-[20px] bg-leaf-soft px-5 py-4 font-display font-extrabold text-leaf-ink">{{ __($after) }}</p>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-10" x-data x-reveal>
                        <p class="font-display text-lg font-black text-ink">{{ __('Latihanmu dinilai pakai label, bukan angka') }}</p>
                        <dl class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($scoreLabels as $item)
                                <div class="sk-lift rounded-[20px] border-2 border-brand-line bg-white p-4" x-data x-tilt="6">
                                    <dt class="sk-z-1 font-display font-black text-ink">{{ __($item['label']) }}</dt>
                                    <dd class="sk-z-1 mt-1 text-sm text-zinc-700">{{ __($item['hint']) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>

                    <div class="sk-grad-ocean mt-8 flex items-center gap-4 rounded-[26px] p-6 text-white" x-data x-reveal x-tilt="4">
                        <span class="sk-z-1 sk-grad-sunrise grid size-12 shrink-0 place-items-center rounded-2xl text-ink" aria-hidden="true">
                            <x-icons.app-icon name="pencil-square" class="size-6" />
                        </span>
                        <p class="sk-z-1 font-display text-lg font-black sm:text-xl">{{ __('AI boleh bantu merapikan. Ceritanya tetap kamu yang tulis.') }}</p>
                    </div>
                </div>
            </section>

            {{-- 7. FAQ: only the admin-selected published questions, never the full list. --}}
            <livewire:faq.landing-section />

            {{-- 8. Final call to action, Duolingo style: one big line and one button. --}}
            <section id="mulai" class="scroll-mt-28 px-4 py-16 sm:px-6 sm:py-24" aria-labelledby="mulai-heading">
                <div class="sk-grad-sunrise mx-auto w-full max-w-6xl rounded-[36px] px-6 py-14 text-center sm:px-12 sm:py-20" x-data x-reveal:scale>
                    <h2 id="mulai-heading" class="mx-auto max-w-3xl text-[2.25rem] leading-[1.05] font-black text-balance text-ink sm:text-6xl">
                        {{ __('Siap ketuk lebih banyak pintu?') }}
                    </h2>
                    <p class="mx-auto mt-4 max-w-xl text-lg leading-relaxed font-semibold text-ink/80">
                        {{ __('Mulai dari Profil Diri. Gratis, dan cuma butuh beberapa menit.') }}
                    </p>

                    <div class="mt-8 flex justify-center">
                        @auth
                            <x-actions.link-button :href="route('dashboard')" wire:navigate size="lg" variant="dark" iconTrailing="arrow-right" class="w-full max-w-xs" x-magnet>
                                {{ __('Lanjut persiapan') }}
                            </x-actions.link-button>
                        @else
                            <x-actions.link-button :href="route('register')" size="lg" variant="dark" class="w-full max-w-xs" x-magnet>
                                {{ __('Mulai sekarang') }}
                            </x-actions.link-button>
                        @endauth
                    </div>
                </div>
            </section>
        </main>

        {{-- 8. Footer: disclaimer, links, legal --}}
        <footer class="bg-navy-dark text-zinc-300">
            <div class="mx-auto w-full max-w-6xl px-4 sm:px-6">
                <div class="grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="lg:col-span-2">
                        <x-brand.app-logo href="{{ route('home') }}" class="me-0 min-h-11 w-fit rounded-lg" />

                        <p class="mt-3 font-display text-sm font-bold text-gold">{{ __('Satu persiapan, banyak beasiswa.') }}</p>
                        <p class="mt-2 max-w-sm text-sm leading-relaxed text-zinc-400">
                            {{ __('Platform persiapan beasiswa untuk pelajar dan mahasiswa Indonesia.') }}
                        </p>
                    </div>

                    <nav aria-label="{{ __('Jelajahi') }}">
                        <p class="font-display text-sm font-bold text-white">{{ __('Jelajahi') }}</p>

                        <ul class="mt-3 flex flex-col">
                            @foreach ($navLinks as $link)
                                <li>
                                    <a href="{{ $link['href'] }}" class="flex min-h-11 items-center text-sm transition-colors hover:text-brand-amber">
                                        {{ __($link['label']) }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>

                    <nav aria-label="{{ __('Akun') }}">
                        <p class="font-display text-sm font-bold text-white">{{ __('Akun') }}</p>

                        <ul class="mt-3 flex flex-col">
                            @auth
                                <li>
                                    <a href="{{ route('dashboard') }}" wire:navigate class="flex min-h-11 items-center text-sm transition-colors hover:text-brand-amber">
                                        {{ __('Dashboard') }}
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('profiling') }}" wire:navigate class="flex min-h-11 items-center text-sm transition-colors hover:text-brand-amber">
                                        {{ __('Profil Diri') }}
                                    </a>
                                </li>
                            @else
                                <li>
                                    <a href="{{ route('register') }}" class="flex min-h-11 items-center text-sm transition-colors hover:text-brand-amber">
                                        {{ __('Daftar akun') }}
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('login') }}" class="flex min-h-11 items-center text-sm transition-colors hover:text-brand-amber">
                                        {{ __('Masuk') }}
                                    </a>
                                </li>
                            @endauth
                        </ul>
                    </nav>
                </div>

                <div class="flex flex-col gap-3 border-t border-white/10 py-6 text-xs leading-relaxed text-zinc-400">
                    <p class="max-w-3xl" data-test="landing-disclaimer">
                        {{ __($disclaimer) }}
                        {{ __('Nama beasiswa kami tulis secara deskriptif, dan setiap beasiswa punya tautan ke sumber resminya.') }}
                    </p>
                    <x-legal.links class="text-xs" link-class="flex min-h-11 items-center text-zinc-300 transition-colors hover:text-brand-amber" />
                    <p>&copy; {{ now()->year }} {{ config('app.name', 'Skular') }}. {{ __('Seluruh hak cipta dilindungi.') }}</p>
                </div>
            </div>
        </footer>

        @include('partials.landing-tour')
    </body>
</html>
