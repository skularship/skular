{{-- Public landing page (route home), ESTAFET style: floating glass navbar, hero with illustration cards that follow
     the mouse and spread on scroll, a scroll-pinned "Cara kerja" stage (vertical cards on phones and with reduced
     motion), Profiling Kilat, three principles, pricing (only while Premium is on), FAQ, final call to action and
     the footer with the scholarship disclaimer. --}}
@php
    /**
     * Landing page copy.
     *
     * Every statement describes something that exists in the app today
     * (8-step profiling, up to 5 scholarships, module steps, AI feedback shown
     * as labels, application tracker). No numbers, ratings, testimonials or
     * user counts are invented, and mentees are only ever shown labels.
     */
    $navLinks = [
        ['href' => '#cara-kerja', 'label' => 'Cara kerja'],
        ['href' => '#cek-kesiapan', 'label' => 'Cek kesiapan'],
        ['href' => route('faq.index'), 'label' => 'FAQ'],
    ];

    // The price section only exists while Premium is switched on (config/pricing.php).
    if (config('pricing.enabled')) {
        $navLinks[] = ['href' => '#harga', 'label' => 'Harga'];
    }

    /*
     * Rotating hero phrases. "Lebih besar peluang lolos" is deliberately left
     * out: Skular has no data that proves it, and the landing page makes no
     * claims about selection results.
     */
    $heroRotatingWords = ['Lebih Banyak.', 'Lebih Cepat.', 'Lebih Pede.'];

    $veryGood = \App\Enums\MatchTier::VeryGood->label();
    $good = \App\Enums\MatchTier::Good->label();

    $moduleSteps = [
        ['label' => 'Pembukaan', 'state' => 'done'],
        ['label' => 'Praktik', 'state' => 'current'],
        ['label' => 'Quick Question', 'state' => 'locked'],
        ['label' => 'Checkpoint', 'state' => 'locked'],
    ];

    // The four stages of "Cara kerja"; titles 2 and 3 name the two core features.
    $stages = [
        ['title' => 'Isi Profil Diri sekali', 'text' => '8 pertanyaan singkat soal jenjang, usia, IPK, dan rencana studimu. Mau ubah kapan aja juga bisa.', 'tint' => 'bg-brand-peach-soft'],
        ['title' => 'Informasi Beasiswa', 'text' => 'Lihat beasiswa yang cocok sama profilmu, lengkap dengan alasannya. Pilih sampai 5. Fokus ke satu dulu juga boleh.', 'tint' => 'bg-brand-teal-soft'],
        ['title' => 'Step-by-step Daftar', 'text' => 'Pembukaan, Praktik, Quick Question, Checkpoint. AI kasih masukan berupa label, bukan angka.', 'tint' => 'bg-brand-mint-soft'],
        ['title' => 'Submit di situs resmi', 'text' => 'Daftar langsung di situs penyelenggara, lalu simpan bukti dan catat hasilnya di Beasiswa Saya.', 'tint' => 'bg-brand-amber-soft'],
    ];

    $scoreLabels = collect(\App\Enums\AiScoreLabel::cases())
        ->map(fn (\App\Enums\AiScoreLabel $label): array => [
            'label' => $label->label(),
            'hint' => $label->hint(),
            'current' => $label === \App\Enums\AiScoreLabel::Baik,
        ])
        ->all();

    $principles = [
        [
            'icon' => 'pencil-square',
            'title' => 'Jawabanmu tetap tulisanmu',
            'text' => 'AI di Skular menjelaskan materi, menilai latihan, dan kasih saran. AI tidak menuliskan jawaban akhir untukmu.',
            'tint' => 'bg-brand-teal-soft',
        ],
        [
            'icon' => 'tag',
            'title' => 'Label, bukan angka',
            'text' => 'Setiap latihan dinilai pakai rubrik modul. Kamu lihat satu label plus saran perbaikan, supaya fokus ke langkah berikutnya.',
            'tint' => 'bg-brand-amber-soft',
        ],
        [
            'icon' => 'scale',
            'title' => 'Daftar selalu di situs resmi',
            'text' => 'Hasil seleksi ditentukan penyelenggara beasiswa. Skular bantu persiapanmu, bukan menentukan hasilnya.',
            'tint' => 'bg-brand-mint-soft',
        ],
    ];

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

        {{-- No page-wide fixed backdrop here: on this long page it cost seconds of raster time on phones. The hero carries its own blobs. --}}

        {{-- 1. Navbar: a floating glass bar --}}
        <header
            x-data="{ open: false }"
            @keydown.escape.window="open = false"
            class="sticky top-0 z-50 px-3 pt-3 sm:px-6"
        >
            <div class="sk-glass-lite mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-3 rounded-[22px] ps-3 pe-2 sm:ps-5">
                <x-brand.app-logo href="{{ route('home') }}" class="me-0 min-h-11 rounded-lg" />

                <nav
                    x-data="{ active: '' }"
                    x-init="
                        if ('IntersectionObserver' in window) {
                            const observer = new IntersectionObserver((entries) => {
                                entries.forEach((entry) => {
                                    if (entry.isIntersecting) active = entry.target.dataset.navSection;
                                });
                            }, { rootMargin: '-45% 0px -50% 0px' });

                            document.querySelectorAll('[data-nav-section]').forEach((section) => observer.observe(section));
                        }
                    "
                    class="hidden items-center gap-1 md:flex"
                    aria-label="{{ __('Navigasi utama') }}"
                >
                    @foreach ($navLinks as $link)
                        @php $target = str_starts_with($link['href'], '#') ? ltrim($link['href'], '#') : ''; @endphp
                        <a
                            href="{{ $link['href'] }}"
                            @if ($target !== '') :class="active === '{{ $target }}' ? 'sk-glass-pill text-brand-ink' : 'text-zinc-600 hover:bg-white/50'" @endif
                            class="flex min-h-11 items-center rounded-xl px-3.5 font-display text-sm font-bold text-zinc-600 transition-colors hover:bg-white/50"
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
                            <x-actions.link-button :href="route('dashboard')" wire:navigate size="sm" iconTrailing="arrow-right">
                                {{ __('Dashboard') }}
                            </x-actions.link-button>
                        </span>
                    @else
                        <span class="hidden sm:flex">
                            <x-actions.link-button :href="route('login')" variant="outline" size="sm">
                                {{ __('Masuk') }}
                            </x-actions.link-button>
                        </span>

                        {{-- Below sm the same calls to action move into the menu panel, so the
                             header never squeezes three controls onto a 320px screen. --}}
                        <span class="hidden sm:flex">
                            <x-actions.link-button :href="route('register')" size="sm">
                                {{ __('Daftar gratis') }}
                            </x-actions.link-button>
                        </span>
                    @endauth

                    <button
                        type="button"
                        @click="open = ! open"
                        :aria-expanded="open ? 'true' : 'false'"
                        aria-expanded="false"
                        aria-controls="landing-mobile-menu"
                        class="inline-flex size-11 items-center justify-center rounded-xl border border-brand-line bg-white text-brand-ink md:hidden"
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
                x-transition.opacity.duration.150ms
                class="sk-glass mx-auto mt-2 max-h-[calc(100dvh-6rem)] w-full max-w-6xl overflow-y-auto overscroll-contain rounded-[22px] md:hidden"
            >
                <nav class="flex flex-col gap-1 p-3" aria-label="{{ __('Navigasi seluler') }}">
                    @foreach ($navLinks as $link)
                        <a
                            href="{{ $link['href'] }}"
                            @click="open = false"
                            class="flex min-h-11 items-center rounded-xl px-4 font-display text-base font-bold text-zinc-800 transition-colors hover:bg-white/60"
                        >
                            {{ __($link['label']) }}
                        </a>
                    @endforeach

                    <div class="mt-2 flex flex-col gap-3 border-t border-brand-line px-1 pt-4 pb-1">
                        <x-ui.sound-toggle class="self-start sm:hidden" />

                        <div class="flex flex-col gap-3 sm:hidden">
                            @auth
                                <x-actions.link-button :href="route('dashboard')" wire:navigate iconTrailing="arrow-right" class="w-full">
                                    {{ __('Dashboard') }}
                                </x-actions.link-button>
                            @else
                                <x-actions.link-button :href="route('register')" class="w-full">
                                    {{ __('Daftar gratis') }}
                                </x-actions.link-button>

                                <x-actions.link-button :href="route('login')" variant="outline" class="w-full">
                                    {{ __('Masuk') }}
                                </x-actions.link-button>
                            @endauth
                        </div>
                    </div>
                </nav>
            </div>
        </header>

        <main id="konten">
            {{-- 2. Hero (anchor "manfaat"). x-scrub:top writes --p (0..1) while the hero scrolls away,
                 which spreads the illustration cards apart on desktop. --}}
            <section
                id="manfaat"
                data-nav-section="manfaat"
                x-data
                x-scrub:top
                class="relative isolate scroll-mt-28 pt-12 pb-20 sm:pt-20 lg:pb-28"
                aria-labelledby="hero-heading"
            >
                @include('partials.backdrop', ['local' => true])
                <div class="mx-auto grid w-full max-w-6xl gap-14 px-4 sm:px-6 lg:grid-cols-12 lg:items-center lg:gap-10">
                    <div class="lg:col-span-6">
                        <p class="sk-fade-up inline-flex min-h-8 items-center gap-2 rounded-full bg-white/80 px-3.5 font-display text-xs font-bold text-brand-teal-deep sm:text-sm">
                            <span class="size-2 rounded-full bg-brand-orange" aria-hidden="true"></span>
                            {{ __('Untuk pelajar Indonesia yang mau daftar beasiswa') }}
                        </p>

                        {{-- The two lines rise in once; the third line cycles through the phrases.
                             Screen readers get the full sentence once from the sr-only copy. --}}
                        <h1 id="hero-heading" class="mt-6 text-[2.5rem] leading-[1.04] font-extrabold sm:text-6xl lg:text-[4rem]">
                            <span class="block"><span class="sk-word-in" style="--i: 0">{{ __('Banyak Beasiswa.') }}</span></span>
                            <span class="block"><span class="sk-word-in" style="--i: 2">{{ __('Dalam Satu Website.') }}</span></span>
                            <span class="sr-only">{{ __('Lebih banyak, lebih cepat, lebih pede.') }}</span>
                            <span class="mt-3 block" aria-hidden="true">
                                <span class="sk-rotator rounded-[1.25rem] bg-brand-gold px-4 pt-1 pb-2 shadow-[0_5px_0_0_var(--color-brand-gold-edge)] sm:px-5">
                                    @foreach ($heroRotatingWords as $word)
                                        <span class="sk-rotator__word">{{ __($word) }}</span>
                                    @endforeach
                                </span>
                            </span>
                        </h1>

                        <p class="sk-fade-up mt-7 max-w-xl text-base leading-relaxed text-zinc-700 sm:text-lg">
                            {{ __('Dari bingung sampai submit, untuk beberapa beasiswa sekaligus.') }}
                            {{ __('Isi profil sekali, sisanya kami bantu urutkan.') }}
                        </p>

                        <div class="sk-fade-up sk-fade-up--late mt-8 flex flex-wrap items-center gap-3">
                            @auth
                                <x-actions.link-button :href="route('dashboard')" wire:navigate size="lg" iconTrailing="arrow-right" x-magnet>
                                    {{ __('Buka Dashboard') }}
                                </x-actions.link-button>
                            @else
                                <x-actions.link-button :href="route('register')" size="lg" iconTrailing="arrow-right" x-magnet>
                                    {{ __('Daftar gratis') }}
                                </x-actions.link-button>
                            @endauth

                            <x-actions.link-button href="#cara-kerja" size="lg" variant="outline">
                                {{ __('Lihat cara kerjanya') }}
                            </x-actions.link-button>
                        </div>

                        <p class="mt-6 max-w-md text-sm leading-relaxed text-zinc-600">
                            {{ __('Daftar akun Skular gratis. Pendaftaran beasiswanya sendiri selalu gratis di situs resmi penyelenggara.') }}
                        </p>
                    </div>

                    {{-- Hero visual: four product cards, clearly marked as an illustration. On desktop they
                         follow the mouse (x-parallax) and drift apart while scrolling (--p from x-scrub). --}}
                    <figure class="lg:col-span-6" aria-label="{{ __('Ilustrasi tampilan Skular') }}">
                        <div class="grid gap-4 sm:grid-cols-2 lg:relative lg:block lg:h-[30rem]">
                            <div class="sk-hero-card sk-card hidden w-full p-4 lg:absolute lg:top-0 lg:left-0 lg:block lg:w-60" x-parallax="10" style="--sk-card-x: -46px; --sk-card-y: -40px; --sk-card-r: -3deg;">
                                <p class="font-display text-sm font-extrabold">{{ __('Profil Diri') }}</p>
                                <div class="mt-3 rounded-2xl bg-brand-cream px-3 py-2.5 text-sm">{{ __('Kamu sekarang di jenjang apa?') }}</div>
                                <div class="mt-2 flex gap-2">
                                    <span class="rounded-xl border-2 border-brand-gold bg-brand-amber-soft px-3 py-1.5 font-display text-xs font-bold">S1</span>
                                    <span class="rounded-xl border-2 border-brand-line px-3 py-1.5 font-display text-xs font-bold text-zinc-500">SMA</span>
                                </div>
                                <div class="mt-3 h-2 overflow-hidden rounded-full bg-brand-cream-deep"><div class="h-full w-3/8 rounded-full bg-brand-gold"></div></div>
                            </div>

                            <div class="sk-hero-card sk-card w-full p-4 lg:absolute lg:top-16 lg:right-0 lg:w-72" x-parallax="18" style="--sk-card-x: 44px; --sk-card-y: -24px; --sk-card-r: 2deg;">
                                <p class="sk-label">{{ __('Rekomendasi') }}</p>
                                <div class="mt-2 flex items-start justify-between gap-3">
                                    <p class="font-display text-[0.9375rem] leading-snug font-extrabold">{{ __('Beasiswa S1 dalam negeri') }}</p>
                                    <span class="shrink-0 rounded-full bg-brand-mint-soft px-2.5 py-1 font-display text-xs font-bold text-emerald-800">{{ $veryGood }}</span>
                                </div>
                                <ul class="mt-3 flex flex-col gap-1.5 text-xs text-zinc-700">
                                    <li class="flex gap-1.5"><x-icons.app-icon name="check-circle" class="size-4 text-emerald-700" />{{ __('Jenjang pendidikanmu sesuai syarat') }}</li>
                                    <li class="flex gap-1.5"><x-icons.app-icon name="check-circle" class="size-4 text-emerald-700" />{{ __('Usiamu masih dalam batas pendaftaran') }}</li>
                                </ul>
                            </div>

                            <div class="sk-hero-card sk-card w-full p-4 lg:absolute lg:bottom-8 lg:left-2 lg:w-64" x-parallax="14" style="--sk-card-x: -36px; --sk-card-y: 46px; --sk-card-r: 1.5deg;">
                                <p class="sk-label">{{ __('Langkah di setiap modul') }}</p>
                                <ol class="mt-2 flex flex-col gap-1.5">
                                    @foreach ($moduleSteps as $step)
                                        <li @class([
                                            'flex items-center gap-2 rounded-xl px-2.5 py-1.5 font-display text-xs font-bold',
                                            'bg-brand-teal-soft text-brand-teal-deep' => $step['state'] === 'done',
                                            'bg-brand-gold text-brand-ink' => $step['state'] === 'current',
                                            'bg-brand-cream text-zinc-500' => $step['state'] === 'locked',
                                        ])>
                                            <x-icons.app-icon :name="match ($step['state']) { 'done' => 'check-circle', 'current' => 'pencil-square', default => 'lock-closed' }" class="size-4" />
                                            {{ __($step['label']) }}
                                        </li>
                                    @endforeach
                                </ol>
                            </div>

                            <div class="sk-hero-card sk-card hidden w-full p-4 lg:absolute lg:right-0 lg:bottom-0 lg:block lg:w-60" x-parallax="22" style="--sk-card-x: 40px; --sk-card-y: 56px; --sk-card-r: -2deg;">
                                <p class="sk-label">{{ __('Beasiswa Saya') }}</p>
                                <div class="mt-2 flex items-center justify-between gap-2">
                                    <p class="font-display text-sm font-extrabold">{{ __('Beasiswa prestasi') }}</p>
                                    <span class="rounded-full bg-brand-amber-soft px-2.5 py-1 font-display text-xs font-bold">{{ __('Sudah Submit') }}</span>
                                </div>
                                <p class="mt-2 flex items-center gap-1 font-display text-xs font-bold text-brand-teal-deep">
                                    {{ __('Situs resmi') }} <x-icons.app-icon name="arrow-top-right-on-square" class="size-3.5" />
                                </p>
                            </div>
                        </div>
                        <figcaption class="mt-4 text-xs text-zinc-600 lg:text-end">{{ __('Ilustrasi tampilan, bukan data pengguna.') }}</figcaption>
                    </figure>
                </div>
            </section>

            {{-- 3. Cara kerja. The anchor sits on the short intro so links and the tour land on the heading;
                 the scroll-pinned stage follows (desktop with motion), the card list otherwise. --}}
            <section class="bg-brand-cream-deep/60" aria-labelledby="cara-kerja-heading" data-nav-section="cara-kerja">
                <div id="cara-kerja" class="mx-auto w-full max-w-6xl scroll-mt-28 px-4 pt-20 sm:px-6 sm:pt-28">
                    <div class="max-w-2xl" data-reveal>
                        <x-ui.pill variant="peach">{{ __('Cara kerja') }}</x-ui.pill>
                        <h2 id="cara-kerja-heading" class="mt-4 text-3xl leading-tight font-extrabold text-balance sm:text-5xl">
                            {{ __('Satu kali persiapan untuk banyak beasiswa.') }}
                        </h2>
                        <p class="mt-4 text-base leading-relaxed text-zinc-700 sm:text-lg">
                            {{ __('Banyak beasiswa minta hal yang mirip: esai, CV, wawancara. Di Skular kamu siapin sekali, lalu sesuaikan untuk tiap beasiswa.') }}
                        </p>
                    </div>
                </div>

                {{-- Desktop stage: --p runs 0..1 while the inner panel is pinned; the stage index follows it both ways. --}}
                <div
                    class="relative hidden h-[320vh] lg:block motion-reduce:lg:hidden"
                    x-data="{ stage: 0 }"
                    x-scrub
                    x-on:scrub="stage = Math.min({{ count($stages) - 1 }}, Math.floor($event.detail.progress * {{ count($stages) }}))"
                >
                    <div class="sticky top-0 flex h-dvh items-center">
                        <div class="mx-auto grid w-full max-w-6xl grid-cols-12 items-center gap-10 px-6">
                            <div class="relative col-span-5 ps-8">
                                {{-- Progress rail on the left of the stage list. --}}
                                <span class="absolute inset-y-2 start-0 w-1 rounded-full bg-brand-line" aria-hidden="true"></span>
                                <span class="absolute start-0 top-2 h-[calc(100%-1rem)] w-1 origin-top scale-y-[var(--p,0)] rounded-full bg-brand-gold" aria-hidden="true"></span>

                                <ol class="flex flex-col gap-8">
                                    @foreach ($stages as $index => $stage)
                                        <li
                                            class="transition-[opacity,transform] duration-500"
                                            x-bind:class="stage === {{ $index }} ? 'opacity-100 translate-x-0' : 'opacity-35 -translate-x-1'"
                                            x-bind:aria-current="stage === {{ $index }} ? 'step' : 'false'"
                                        >
                                            <p class="num font-display text-sm font-extrabold text-brand-orange">{{ sprintf('%02d', $index + 1) }}</p>
                                            <h3 class="mt-1 text-2xl font-extrabold">{{ __($stage['title']) }}</h3>
                                            <p class="mt-1.5 max-w-sm leading-relaxed text-zinc-700">{{ __($stage['text']) }}</p>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>

                            <figure class="relative col-span-7 h-[28rem]" aria-label="{{ __('Ilustrasi tampilan Skular') }}">
                                @foreach ($stages as $index => $stage)
                                    <div
                                        class="absolute inset-0 flex items-center justify-center rounded-[36px] p-8 transition-[opacity,transform,filter] duration-500 {{ $stage['tint'] }}"
                                        x-bind:class="stage === {{ $index }} ? 'opacity-100 scale-100 blur-0' : 'pointer-events-none opacity-0 scale-95 blur-sm'"
                                        x-bind:aria-hidden="stage === {{ $index }} ? 'false' : 'true'"
                                    >
                                        @include('partials.landing-stage-screen', ['index' => $index])
                                    </div>
                                @endforeach
                                <figcaption class="absolute -bottom-8 end-0 text-xs text-zinc-600">{{ __('Ilustrasi tampilan, bukan data pengguna.') }}</figcaption>
                            </figure>
                        </div>
                    </div>
                </div>

                {{-- Phones, tablets and reduced motion: the same four stages as cards. --}}
                <ol class="mx-auto grid w-full max-w-6xl gap-5 px-4 pt-12 pb-20 sm:grid-cols-2 sm:px-6 sm:pb-28 lg:hidden motion-reduce:lg:grid motion-reduce:lg:grid-cols-4">
                    @foreach ($stages as $index => $stage)
                        <li class="flex flex-col rounded-[28px] p-5 {{ $stage['tint'] }}" x-data x-reveal="{{ $index }}">
                            <p class="num font-display text-sm font-extrabold text-brand-orange">{{ sprintf('%02d', $index + 1) }}</p>
                            <h3 class="mt-1 text-xl font-extrabold">{{ __($stage['title']) }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-zinc-800">{{ __($stage['text']) }}</p>
                            <div class="mt-4 rounded-[22px] bg-white/80 p-3">
                                @include('partials.landing-stage-screen', ['index' => $index, 'compact' => true])
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- 4. Profiling Kilat: login-free readiness mini assessment (id cek-kesiapan) --}}
            <livewire:profiling.quick-assessment />

            {{-- 5. Principles: what mentees and their parents can hold us to. --}}
            <section id="persiapan" data-nav-section="persiapan" class="scroll-mt-28 py-20 sm:py-28" aria-labelledby="persiapan-heading">
                <div class="mx-auto w-full max-w-6xl px-4 sm:px-6">
                    <div class="max-w-2xl" data-reveal>
                        <x-ui.pill variant="success">{{ __('Prinsip') }}</x-ui.pill>
                        <h2 id="persiapan-heading" class="mt-4 text-3xl leading-tight font-extrabold sm:text-5xl">
                            {{ __('Yang kami pegang') }}
                        </h2>
                    </div>

                    <dl class="mt-10 grid gap-5 md:grid-cols-3">
                        @foreach ($principles as $index => $principle)
                            <div class="rounded-[28px] p-6 {{ $principle['tint'] }}" data-reveal style="--sk-reveal-delay: {{ $index * 70 }}ms">
                                <dt class="flex items-center gap-3 font-display text-lg font-extrabold">
                                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-white">
                                        <x-icons.app-icon :name="$principle['icon']" class="size-5" />
                                    </span>
                                    {{ __($principle['title']) }}
                                </dt>
                                <dd class="mt-3 text-[0.9375rem] leading-relaxed text-zinc-800">{{ __($principle['text']) }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    {{-- The four labels a mentee can get on a practice answer: never a number. --}}
                    <dl class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4" data-reveal>
                        @foreach ($scoreLabels as $item)
                            <div class="sk-card p-4">
                                <dt class="font-display font-extrabold">{{ __($item['label']) }}</dt>
                                <dd class="mt-1 text-sm text-zinc-700">{{ __($item['hint']) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </section>

            {{-- 6a. Harga: prices come from PricingService; hidden while PREMIUM_ENABLED is off. Order: Gratis, 12 bulan (featured), 1 bulan. --}}
            @if (config('pricing.enabled'))
                @inject('pricing', 'App\Contracts\PricingServiceInterface')
                @php
                    $quotes = $pricing->quotes()->sortByDesc('months');
                    $pro_features = [
                        [__('Vault dokumen dan checklist berkas tiap beasiswa'), false],
                        [__('Pengingat deadline email untuk semua beasiswa pilihanmu'), false],
                        [__('Live class khusus Pro dan semua rekamannya'), false],
                        [__('Pembahasan, mentor AI, dan teori Try Out IELTS'), false],
                        [__('Hasil lengkap Tes IQ Latihan'), false],
                    ];
                    $pro_peek = [
                        ['isi-sekali', __('Isi sekali, daftar banyak')],
                        ['tracker', __('Tracker beasiswa')],
                        ['video-live', __('Live class & rekaman')],
                        ['tryout-ielts', __('Pembahasan Try Out IELTS')],
                        ['tes-iq', __('Hasil Tes IQ Latihan')],
                    ];
                @endphp

                <section id="harga" data-nav-section="harga" class="scroll-mt-28 bg-brand-cream-deep/60 py-20 sm:py-28" aria-labelledby="harga-heading">
                    <div class="mx-auto w-full max-w-6xl px-4 sm:px-6">
                        <div class="mx-auto max-w-2xl text-center" data-reveal>
                            <x-ui.pill variant="brand" icon="sparkles">{{ __('Harga') }}</x-ui.pill>
                            <h2 id="harga-heading" class="mt-4 text-3xl leading-tight font-extrabold text-balance sm:text-5xl">
                                {{ __('Mulai gratis. Naik ke Pro saat kamu butuh.') }}
                            </h2>
                            <p class="mt-4 leading-relaxed text-zinc-600">
                                {{ __('Info semua beasiswa tetap gratis. Pro menambah alat untuk menyiapkan banyak beasiswa sekaligus, dan semua fitur Pro baru langsung terbuka selama paketmu aktif.') }}
                            </p>
                        </div>

                        <div class="mt-14 grid gap-8 md:grid-cols-2 lg:grid-cols-3 lg:items-stretch lg:gap-6" data-reveal data-test="landing-pricing">
                            <div class="flex flex-col rounded-[28px] border-2 border-brand-line bg-white p-6 sm:p-7">
                                <p class="font-display text-lg font-extrabold text-zinc-900">{{ __('Gratis') }}</p>
                                <p class="text-sm text-zinc-500">{{ __('Untuk mulai kenalan') }}</p>
                                <p class="num mt-4 font-display text-4xl font-extrabold text-zinc-900">Rp0</p>
                                <p class="mt-1 text-sm text-zinc-600">{{ __('Selamanya, tanpa kartu.') }}</p>

                                <ul class="mt-5 flex flex-col gap-2.5 border-t border-dashed border-brand-line pt-5 text-sm text-zinc-700">
                                    @foreach ([__('Info semua beasiswa'), __('Profiling, rekomendasi, dan roadmap belajar'), __('Pengingat deadline untuk 1 beasiswa')] as $point)
                                        <li class="flex items-start gap-2">
                                            <x-icons.app-icon name="check" class="mt-0.5 size-4 text-brand-teal" />
                                            {{ $point }}
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="mt-auto pt-6">
                                    <x-landing.cta :href="route('register')" variant="quiet" class="w-full">{{ __('Mulai gratis') }}</x-landing.cta>
                                </div>
                            </div>

                            @foreach ($quotes as $quote)
                                <x-pricing.price-card
                                    :quote="$quote"
                                    :featured="$quote->months > 1"
                                    :features="$pro_features"
                                    :href="route('premium', ['paket' => $quote->code])"
                                    :cta="__('Ambil :months bulan', ['months' => $quote->months])"
                                />
                            @endforeach
                        </div>

                        <div class="mt-10 flex flex-col items-center gap-3 text-sm text-zinc-600 sm:flex-row sm:justify-center sm:gap-6" data-reveal>
                            <x-pricing.payment-methods class="justify-center" />
                            <a href="https://wa.me/{{ config('services.support.whatsapp') }}?text={{ rawurlencode('Halo Skular, saya mau tanya soal paket Pro.') }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-1.5 font-semibold text-emerald-700 hover:underline">
                                <x-icons.app-icon name="chat-bubble-oval-left-ellipsis" class="size-4" />
                                {{ __('Tanya lewat WhatsApp') }}
                            </a>
                        </div>

                        {{-- Peek at what Pro unlocks --}}
                        <div class="mt-16" data-reveal>
                            <div class="flex flex-wrap items-end justify-between gap-3">
                                <h3 class="text-xl font-extrabold text-zinc-900 sm:text-2xl">{{ __('Yang kebuka di Pro') }}</h3>
                                <a href="{{ route('premium') }}" class="text-sm font-semibold text-brand-teal hover:underline">{{ __('Lihat semua manfaat dan perbandingan') }} &rarr;</a>
                            </div>

                            <div class="-mx-4 mt-5 flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-3 sm:overflow-visible sm:px-0 lg:grid-cols-5">
                                @foreach ($pro_peek as [$image, $label])
                                    <a href="{{ route('premium') }}" class="group w-40 shrink-0 snap-start sm:w-auto">
                                        <img src="{{ asset('images/pro/'.$image.'.webp') }}" alt="" width="600" height="380" loading="lazy" decoding="async" class="aspect-[600/380] w-full rounded-[22px] object-cover transition group-hover:-translate-y-1" />
                                        <span class="mt-2 block font-display text-sm leading-snug font-bold text-zinc-800">{{ $label }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            {{-- 6b. FAQ: only the admin-selected published questions, never the full list. --}}
            <livewire:faq.landing-section />

            {{-- 7. Final call to action: one teal-deep panel, one sentence, one button. --}}
            <section id="mulai" class="scroll-mt-28 px-4 py-16 sm:px-6 sm:py-24" aria-labelledby="mulai-heading">
                <div class="mx-auto w-full max-w-6xl rounded-[36px] bg-brand-teal-deep px-6 py-14 text-white sm:px-12 sm:py-16" data-reveal="scale">
                    <div class="grid gap-8 lg:grid-cols-12 lg:items-end">
                        <div class="lg:col-span-8">
                            <h2 id="mulai-heading" class="text-3xl leading-tight font-extrabold text-balance text-white sm:text-5xl">
                                {{ __('Mulai dari profil, sisanya pelan-pelan.') }}
                            </h2>
                            <p class="mt-4 max-w-xl leading-relaxed text-brand-teal-soft">
                                {{ __('Isi Profil Diri, lihat beasiswa yang cocok, lalu ikuti langkahnya satu per satu.') }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 lg:col-span-4 lg:justify-end">
                            @auth
                                <x-actions.link-button :href="route('dashboard')" wire:navigate size="lg" iconTrailing="arrow-right" x-magnet>
                                    {{ __('Buka Dashboard') }}
                                </x-actions.link-button>
                            @else
                                <x-actions.link-button :href="route('register')" size="lg" iconTrailing="arrow-right" x-magnet>
                                    {{ __('Daftar gratis') }}
                                </x-actions.link-button>
                            @endauth

                            @if (config('pricing.enabled'))
                                <x-landing.cta :href="route('premium')" size="lg" variant="inverse">
                                    {{ __('Lihat paket Pro') }}
                                </x-landing.cta>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        </main>

        {{-- 8. Footer: disclaimer, links, legal --}}
        <footer class="bg-brand-ink text-zinc-300">
            <div class="mx-auto w-full max-w-6xl px-4 sm:px-6">
                <div class="grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="lg:col-span-2">
                        <x-brand.app-logo href="{{ route('home') }}" class="me-0 min-h-11 w-fit rounded-lg" />

                        <p class="mt-4 max-w-sm text-sm leading-relaxed text-zinc-400">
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
