{{-- "Daftar" (App\Livewire\Dashboard), the "Langkah" page of the 2 halaman design (keputusan Farhan 2026-12-08:
     Info beasiswa = scholarships.show, Langkah = here).
     1. "Lagi kamu kejar": ONE stacked card of the shown scholarship (benefit, deadline, progress) with the other picks
        peeking behind it; only the up/down buttons switch scholarship (revisi 2026-12-09: no swipe). "Langkah hari ini" opens
        the current step; "Info beasiswa" goes to page 1.
     2. The steps of that scholarship in their real timeline (JourneyService::path()): Cek Syarat with the real
        match, berkas checklist inline (Track\Berkas), what is sent with the application (esai, tes), Paket Daftar,
        Kirim inline (Track\Show), then the stages after submitting (wawancara, Tahap Lainnya) and Catat Hasil inline.
        Two views with a toggle (keputusan Farhan 2026-12-08): "Jalan" (partials.daftar-lane, Duolingo nodes + sheets,
        default) and "Simpel" (partials.daftar-list, dropdowns), both with partials.daftar-step-body. Esai, tes,
        wawancara and Paket Daftar keep their own page. A "Hanya informasi" scholarship without stages shows a waiting
        card while the AI studies it.
     3. A slim side column: every pick with its progress and next step, Rumah Data, next event, Pro.
     Every copy line is editable by Admin Product (<x-edit.text>, "ui:daftar.*" and "ui:langkah.{key}.*"). --}}
@php
    $first_name = \Illuminate\Support\Str::before($user->name, ' ');
    $scholarship = $primary?->scholarship;
    // Revisi 2026-12-11 (Farhan): open vs not open, registration dates only (Scholarship::registrationTiming()).
    $timing = $scholarship?->registrationTiming();

    // 2 halaman (keputusan Farhan 2026-12-08): every step of this scholarship, in its real timeline. While the AI
    // studies a "Hanya informasi" scholarship, its own stages become the waiting card.
    $intro_legs = [...($path['intro'] ?? []), ...$path['shared']];
    $special_legs = $analysis_pending ? [] : $path['special'];
    $legs = [...$intro_legs, ...$special_legs];
    // "Langkah hari ini" (Langkah v2): the one step to do now, open by default and one tap away on the card.
    $today_leg = collect($legs)->first(fn (array $leg): bool => $leg['state'] === 'current');
    // Step titles edited by Admin Product (ui:langkah.{key}.title) win here too.
    $content_overrides = app(\App\Contracts\ContentOverrideServiceInterface::class);
    $leg_title = fn (array $leg): string => $content_overrides->get('ui:langkah.'.$leg['key'].'.title', (string) $leg['title']);
    // Steps done inside their sheet/dropdown; the others lead to a page of their own (esai, tes, wawancara, paket).
    $inline_keys = ['syarat', 'berkas', 'tes', 'export', 'lainnya', 'seleksi', 'kirim', 'hasil'];

    $node_class = [
        'done' => 'sk-grad-leaf text-white shadow-[0_6px_0_var(--color-leaf-ink)]',
        'current' => 'sk-grad-sunrise text-brand-ink shadow-[0_6px_0_var(--color-brand-gold-edge)]',
        'open' => 'bg-white text-brand-teal-deep ring-2 ring-brand-teal/30 shadow-[0_6px_0_var(--color-brand-line)]',
        'locked' => 'bg-brand-cream-deep text-zinc-400 shadow-[0_6px_0_var(--color-brand-line)]',
    ];
@endphp

<div class="mx-auto grid w-full max-w-5xl grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_300px]">
    <div class="min-w-0">
        {{-- Revisi 2026-12-10 (Farhan, "efisiensi & fokus"): one slim top row. On phones the streak sits here, and
             "Cara daftar pakai Skular" joins it as a small pill (minimize by default: closed until opened, per browser).
             "Kamu di sini" follows the primary scholarship. --}}
        @php
            $how_step = match (true) {
                $primary === null => 1,
                $primary->requirements_read_at === null => 2,
                in_array($primary->status, [\App\Enums\ApplicationStatus::Submitted, \App\Enums\ApplicationStatus::ResultReported], true) => 6,
                $primary->exported_at !== null => 5,
                default => 3,
            };
        @endphp
        <div x-data="{ open: localStorage.getItem('skular.how.open') === '1' }" class="mb-4" data-test="how-panel">
            <div class="flex flex-wrap items-center gap-2">
                <div class="contents lg:hidden" data-test="daftar-stats-mobile">
                    @include('partials.daftar-stats', ['journey' => $journey])
                </div>
                <button type="button" x-show="! open" x-on:click="open = true; localStorage.setItem('skular.how.open', '1')" class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 font-display text-sm font-extrabold text-brand-teal-deep ring-1 ring-brand-line transition hover:ring-brand-teal/50" data-sfx="select" data-test="how-open">
                    <x-icons.app-icon name="map" class="size-4" />{{ __('Cara daftar') }}
                </button>
            </div>
            <section x-show="open" x-cloak x-transition.opacity class="sk-card relative mt-3 border-2 border-brand-line bg-white p-5 sm:p-6">
                <button type="button" x-on:click="open = false; localStorage.removeItem('skular.how.open')" class="absolute end-3 top-3 grid size-9 place-items-center rounded-full text-zinc-400 hover:bg-brand-cream hover:text-brand-ink" aria-label="{{ __('Lipat') }}" data-sfx="back" data-test="how-fold">
                    <x-icons.app-icon name="chevron-up" class="size-5" />
                </button>
                <x-guide.how-it-works :current="$how_step" :application="$primary" />
            </section>
        </div>

        @if (! $user->hasCompletedProfile() || $queue->isEmpty())
            {{-- Banner: what to do before the path can follow a scholarship. --}}
            <section class="sk-grad-ocean relative overflow-hidden rounded-[26px] px-5 py-5 text-white shadow-[0_6px_0_var(--color-brand-teal-deep)] sm:px-7" data-tour="dashboard-hero" data-test="daftar-banner">
                <span class="absolute -top-14 -right-10 size-44 rounded-full bg-white/10" aria-hidden="true"></span>
                <span class="absolute right-24 -bottom-16 size-32 rounded-full bg-white/8" aria-hidden="true"></span>

                <div class="relative flex flex-wrap items-center justify-between gap-4">
                    <div class="min-w-0">
                        @if (! $user->hasCompletedProfile())
                            <p class="font-display text-[0.8125rem] font-bold text-white/80"><x-edit.text key="ui:daftar.banner.profile.eyebrow" :default="__('Mulai dari sini')" :label="__('Daftar: label banner (belum profiling)')" /></p>
                            <h1 class="mt-1 text-[1.375rem] leading-tight font-black sm:text-2xl"><x-edit.text key="ui:daftar.banner.profile.title" :default="__('Kenalan dulu, biar beasiswanya pas')" :label="__('Daftar: judul banner (belum profiling)')" /></h1>
                            <p class="mt-1 max-w-md text-sm text-white/85"><x-edit.text key="ui:daftar.banner.profile.text" :default="__('Jawab 8 pertanyaan santai, Skular langsung carikan beasiswa yang cocok buatmu.')" :label="__('Daftar: teks banner (belum profiling)')" /></p>
                        @else
                            <p class="font-display text-[0.8125rem] font-bold text-white/80"><x-edit.text key="ui:daftar.banner.pick.eyebrow" :default="__('Satu langkah lagi')" :label="__('Daftar: label banner (belum pilih beasiswa)')" /></p>
                            <h1 class="mt-1 text-[1.375rem] leading-tight font-black sm:text-2xl"><x-edit.text key="ui:daftar.banner.pick.title" :default="__('Pilih beasiswa targetmu')" :label="__('Daftar: judul banner (belum pilih beasiswa)')" /></h1>
                            <p class="mt-1 max-w-md text-sm text-white/85"><x-edit.text key="ui:daftar.banner.pick.text" :default="__('Jalannya menyesuaikan tiap beasiswa.')" :label="__('Daftar: teks banner (belum pilih beasiswa)')" /></p>
                        @endif
                    </div>

                    @if (! $user->hasCompletedProfile())
                        <x-actions.link-button :href="route('profiling')" wire:navigate variant="primary" iconTrailing="arrow-right" class="shrink-0" data-sfx="next">{{ __('Isi Profil Diri') }}</x-actions.link-button>
                    @else
                        <x-actions.link-button :href="route('scholarships.index')" wire:navigate variant="primary" iconTrailing="arrow-right" class="shrink-0" data-sfx="next">{{ __('Lihat rekomendasi') }}</x-actions.link-button>
                    @endif
                </div>
            </section>
        @else
            {{-- "Lagi kamu kejar": one stacked card; the other picks peek behind it. Only the up/down buttons and the
                 peek cards switch the scholarship (wraps around). Revisi 2026-12-09 (Farhan): the vertical swipe was
                 removed because scrolling the page over the card switched it by accident on phones, and a switch
                 clears the #langkah- hash so no step sheet opens by itself on the new card. --}}
            @php
                $stack_count = $queue->count();
                $benefit = $scholarship?->benefitLine();
            @endphp
            @php
                // Revisi 2026-12-05: the next picks peek behind the front card with their names, so the mentee sees
                // at a glance that there are more scholarships in the deck.
                $peeks = collect();
                for ($offset = 1; $offset <= min(2, $stack_count - 1); $offset++) {
                    $peeks->push($queue->values()[($stack_index + $offset) % $stack_count]);
                }
            @endphp
            <section
                @class(['relative', 'pb-9' => $stack_count > 2, 'pb-6' => $stack_count === 2, 'pb-4' => $stack_count < 2])
                data-tour="dashboard-hero"
                data-test="scholarship-switcher"
                x-data="{
                    leaving: '',
                    flip(delta) {
                        if ({{ $stack_count }} < 2 || this.leaving !== '') { return; }
                        this.leaving = delta < 0 ? 'up' : 'down';
                        $sfx(delta < 0 ? 'back' : 'next');
                        location.hash.startsWith('#langkah-') && history.replaceState(null, '', location.pathname + location.search);
                        setTimeout(() => $wire.switchStep(delta).then(() => { this.leaving = '' }), 220);
                    },
                }"
            >
                @foreach ($peeks->reverse() as $peek)
                    @php $depth = $peeks->count() - $loop->index; @endphp
                    <div
                        wire:key="peek-{{ $peek->id }}-{{ $depth }}"
                        @class([
                            'sk-deck-peek sk-text-lift pointer-events-none absolute flex items-end justify-center overflow-hidden rounded-[26px] pb-1.5 text-center font-display text-[0.6875rem] font-extrabold text-white',
                            'inset-x-4 bottom-1 h-16 bg-brand-teal-deep/70' => $depth === 1,
                            'inset-x-9 -bottom-2 h-16 bg-brand-teal-deep/40' => $depth === 2,
                        ])
                        style="--deck-depth: {{ $depth }}"
                        x-bind:class="leaving === 'down' ? 'is-rising' : ''"
                        aria-hidden="true"
                        data-test="stack-peek"
                    >
                        {{-- QC 2026-12-05: only the first peek is tall enough for a name; the deepest one stays a plain edge. --}}
                        <span @class(['block max-w-[85%] truncate', 'sr-only' => $depth === 2])>{{ $peek->scholarship?->scholarship_name }}</span>
                    </div>
                @endforeach

                <div
                    wire:key="stack-{{ $primary?->id }}"
                    x-tilt="4"
                    @class([
                        'sk-grad-ocean sk-text-lift relative overflow-hidden rounded-[26px] text-white shadow-[0_6px_0_var(--color-brand-teal-deep)]',
                        $switch_direction === 'up' ? 'sk-stack-up' : 'sk-stack-down',
                    ])
                    x-bind:class="{ 'sk-stack-leave-down': leaving === 'down', 'sk-stack-leave-up': leaving === 'up' }"
                    data-test="stack-card"
                >
                    <span class="absolute -top-14 -right-10 size-44 rounded-full bg-white/10" aria-hidden="true"></span>

                    {{-- Revisi 2026-12-10 (Farhan): a slim card. Name first; the benefit shows by default and folds away
                         with the gift button; no eyebrow, pick count, community line or step count. --}}
                    <div class="relative flex items-start gap-3 px-5 pt-4 sm:px-6" x-data="{ benefit: true }">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start gap-2">
                                <h1 class="min-w-0 text-xl leading-tight font-black text-balance sm:text-[1.375rem]">{{ $scholarship?->scholarship_name }}</h1>
                                @if ($benefit)
                                    <button type="button" x-on:click="benefit = ! benefit" x-bind:aria-expanded="benefit" class="mt-0.5 grid size-7 shrink-0 place-items-center rounded-full bg-white/15 text-brand-gold ring-1 ring-white/25 transition hover:bg-white/25" aria-label="{{ __('Tampilkan atau sembunyikan benefit') }}" data-sfx="select" data-test="stack-benefit-toggle">
                                        <x-icons.app-icon name="gift" class="size-4" />
                                    </button>
                                @endif
                            </div>
                            @if ($benefit)
                                <p x-show="benefit" x-transition.opacity class="mt-1.5 rounded-xl bg-white/10 px-3 py-2 text-[0.8125rem] leading-snug text-white/90" data-test="stack-benefit">{{ $benefit }}</p>
                            @endif
                        </div>

                        @if ($stack_count > 1)
                            <div class="flex shrink-0 items-center gap-1 rounded-full bg-white/12 p-1 ring-1 ring-white/25">
                                <button type="button" x-on:click="flip(-1)" data-sfx="none" class="sk-deck-btn grid size-8 place-items-center rounded-full bg-white/15 transition hover:bg-white/30 active:scale-90" aria-label="{{ __('Beasiswa sebelumnya') }}" data-test="stack-up">
                                    <x-icons.app-icon name="chevron-up" class="size-4" />
                                </button>
                                <span class="num px-0.5 font-display text-[0.6875rem] font-black text-white/90">{{ $stack_index + 1 }}/{{ $stack_count }}</span>
                                <button type="button" x-on:click="flip(1)" data-sfx="none" class="sk-deck-btn grid size-8 place-items-center rounded-full bg-white text-brand-teal-deep transition hover:bg-white/90 active:scale-90" aria-label="{{ __('Beasiswa berikutnya') }}" data-test="stack-down">
                                    <x-icons.app-icon name="chevron-down" class="size-4" />
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="relative px-5 pt-3 sm:px-6">
                        <x-ui.cute-progress :value="$path['percent']" tone="sunrise" on-dark :label="__('Progres jalan beasiswa ini')" />
                    </div>

                    @if ($today_leg)
                        <div class="relative px-5 pt-3 sm:px-6">
                            <button type="button" x-on:click="$dispatch('open-step', @js($today_leg['key']))" class="flex w-full items-center gap-3 rounded-2xl bg-white px-3.5 py-2.5 text-left text-brand-ink shadow-[0_4px_0_var(--color-brand-teal-deep)] transition hover:-translate-y-0.5 active:translate-y-0.5" data-sfx="next" data-test="today-step">
                                <span class="sk-grad-sunrise grid size-9 shrink-0 place-items-center rounded-xl"><x-icons.app-icon :name="$today_leg['icon']" class="size-5" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-display text-xs font-bold text-zinc-500">{{ __('Langkah hari ini') }}</span>
                                    <span class="block truncate font-display text-[0.9375rem] font-extrabold">{{ $leg_title($today_leg) }}</span>
                                </span>
                                <x-icons.app-icon name="arrow-right" class="size-5 text-brand-teal-deep" />
                            </button>
                        </div>
                    @endif

                    {{-- Revisi 2026-12-10: the deadline as a small chip, the actions as two light round buttons. --}}
                    <div class="relative mt-3 flex items-center justify-between gap-2 px-5 pb-4 sm:px-6">
                        @if ($timing !== null)
                            <span class="inline-flex min-w-0 items-center gap-1.5 truncate rounded-full bg-white/12 px-2.5 py-1 font-display text-xs font-bold text-white/90" data-test="stack-deadline" data-state="{{ $timing['state'] }}">
                                <span @class(['size-2 shrink-0 rounded-full', 'sk-live-dot bg-brand-mint-soft' => $timing['open'], 'bg-white/50' => ! $timing['open']]) aria-hidden="true"></span>
                                <span class="shrink-0 font-extrabold text-white">{{ $timing['open'] ? __('Sedang buka') : __('Belum buka') }}</span>
                                <span class="text-white/50" aria-hidden="true">&middot;</span>
                                <span class="num truncate">{{ $timing['text'] }}</span>
                            </span>
                        @else
                            <span></span>
                        @endif
                        <div class="flex shrink-0 items-center gap-1.5">
                            @if ($selected_count < $max_selections)
                                <a href="{{ route('scholarships.index') }}" wire:navigate class="grid size-9 place-items-center rounded-full bg-white/12 ring-1 ring-white/30 transition hover:bg-white/25" aria-label="{{ __('Tambah beasiswa') }}" title="{{ __('Tambah beasiswa') }}" data-test="switch-add">
                                    <x-icons.app-icon name="plus" class="size-4" />
                                </a>
                            @endif
                            <a href="{{ route('scholarships.show', $scholarship) }}" wire:navigate class="inline-flex h-9 items-center gap-1.5 rounded-full bg-white/12 px-3 font-display text-xs font-extrabold ring-1 ring-white/30 transition hover:bg-white/25 active:scale-[0.97]" data-test="daftar-info">
                                <x-icons.app-icon name="information-circle" class="size-4" />
                                {{ __('Info beasiswa') }}
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- Keputusan Farhan 2026-12-08: two views of the same steps, "Jalan" (Duolingo, default) and "Simpel"
             (dropdowns). The pick is saved per mentee; every Daftar visit records which view it used. --}}
        @if ($primary !== null)
            {{-- Revisi 2026-12-10: no "Langkahmu" heading, the toggle alone. --}}
            <div class="mt-4 mb-2 flex items-center justify-end" data-test="view-toggle">
                <div class="inline-flex rounded-full border-2 border-brand-line bg-white p-1" role="group" aria-label="{{ __('Pilih tampilan') }}">
                    @foreach (['jalan' => ['icon' => 'map', 'label' => __('Jalan')], 'simpel' => ['icon' => 'list-bullet', 'label' => __('Simpel')]] as $view_key => $view_option)
                        <button
                            type="button"
                            wire:click="setView('{{ $view_key }}')"
                            aria-pressed="{{ $daftar_view === $view_key ? 'true' : 'false' }}"
                            data-sfx="none"
                            @class(['inline-flex min-h-8 items-center gap-1.5 rounded-full px-3 font-display text-xs font-extrabold transition', 'sk-grad-ocean text-white shadow-sm' => $daftar_view === $view_key, 'text-zinc-500 hover:text-brand-ink' => $daftar_view !== $view_key])
                            data-test="view-{{ $view_key }}"
                        >
                            <x-icons.app-icon :name="$view_option['icon']" class="size-4" />{{ $view_option['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        @include($daftar_view === 'simpel' ? 'partials.daftar-list' : 'partials.daftar-lane')

        {{-- Papan peringkat (revisi 2026-12-10, Farhan): right after the last step and, on phones, just before
             "Beasiswa pilihanmu" (the side column follows). Lazy, so the steps load first. --}}
        <livewire:leaderboard.board />
    </div>

    {{-- Side column: small, glanceable cards only. --}}
    <aside class="flex min-w-0 flex-col gap-4 lg:sticky lg:top-8 lg:self-start">
        <div class="hidden flex-wrap items-center gap-2 lg:flex" data-test="daftar-stats">
            @include('partials.daftar-stats', ['journey' => $journey])
        </div>

        {{-- Keputusan Farhan 2026-12-08: Daftar shows only the steps (Pro and Diamond where a step needs them); free
             Diamond events, Lucky Draw, missions and Arena live in Toko and the Diamond panel. --}}

        {{-- Langkah v2 "banyak beasiswa": every pick at a glance (progress, the next step, the deadline); a tap
             switches the path to it. --}}
        <section class="sk-card border border-brand-line bg-white p-5" data-test="scholarship-queue" data-tour="tracks">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-display text-base font-extrabold text-brand-ink">{{ __('Beasiswa pilihanmu') }}</h2>
                <span class="num font-display text-sm font-extrabold text-brand-teal-deep">{{ $selected_count }}/{{ $max_selections }}</span>
            </div>

            @if ($queue->isNotEmpty())
                <ul class="mt-3 space-y-2" data-test="picks-summary">
                    @foreach ($queue as $pick)
                        @php
                            $pick_path = $paths[$pick->id] ?? null;
                            $pick_legs = $pick_path === null ? collect() : collect([...$pick_path['intro'], ...$pick_path['shared'], ...$pick_path['special']]);
                            $pick_next = $pick_legs->firstWhere('state', 'current');
                            $pick_timing = $pick->scholarship?->registrationTiming();
                            $is_shown = $pick->id === $primary?->id;
                        @endphp
                        <li wire:key="pick-{{ $pick->id }}">
                            <button
                                type="button"
                                @if (! $is_shown) x-on:click="location.hash.startsWith('#langkah-') && history.replaceState(null, '', location.pathname + location.search)" wire:click="switchTo({{ $pick->id }})" @endif
                                @class([
                                    'w-full rounded-2xl border-2 px-3 py-2.5 text-left transition',
                                    'border-brand-teal/50 bg-brand-teal-soft/40' => $is_shown,
                                    'border-brand-line hover:border-brand-teal/40' => ! $is_shown,
                                ])
                                data-sfx="select"
                                data-test="pick-{{ $pick->id }}"
                                @if ($is_shown) aria-current="true" @endif
                            >
                                <span class="flex items-start justify-between gap-2">
                                    <span class="min-w-0 truncate font-display text-sm font-extrabold text-brand-ink">{{ $pick->scholarship?->scholarship_name }}</span>
                                    @if ($pick_timing !== null && $pick_timing['short'] !== null)
                                        <span @class(['num shrink-0 rounded-full px-2 py-0.5 font-display text-[0.6875rem] font-black', 'bg-coral-soft text-coral-ink' => $pick_timing['open'] && $pick_timing['days'] !== null && $pick_timing['days'] <= 7, 'bg-leaf-soft text-leaf-ink' => $pick_timing['open'] && ($pick_timing['days'] === null || $pick_timing['days'] > 7), 'bg-brand-cream text-zinc-500' => ! $pick_timing['open']]) data-test="pick-timing-{{ $pick->id }}">
                                            {{ $pick_timing['short'] }}
                                        </span>
                                    @endif
                                </span>
                                @if ($pick_path !== null)
                                    <x-ui.cute-progress :value="$pick_path['percent']" size="sm" class="mt-1.5" :label="__('Progres :name', ['name' => $pick->scholarship?->scholarship_name])" />
                                @endif
                                <span class="mt-1 block truncate text-xs text-zinc-600">
                                    {{ $pick_next ? __('Berikutnya: :step', ['step' => $leg_title($pick_next)]) : __('Semua langkah beres') }}
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-1 text-sm text-zinc-600">
                    <x-edit.text key="ui:daftar.queue.note" :default="__('Pilih beasiswa, jalannya langsung muncul di sini.')" :label="__('Daftar: catatan kartu beasiswa')" />
                </p>
            @endif

            <x-actions.link-button :href="route('scholarships.index')" wire:navigate variant="outline" size="sm" class="mt-4 w-full justify-center">{{ $queue->isEmpty() ? __('Cari beasiswa') : __('Kelola pilihan') }}</x-actions.link-button>
        </section>

        {{-- Rumah Data (Langkah v2): the data every pick reuses, one tap away. --}}
        <a href="{{ route('data.home') }}" wire:navigate class="sk-card flex items-center gap-3 border border-brand-line bg-white p-4 transition hover:-translate-y-0.5" data-test="daftar-data-home">
            <span class="sk-grad-ocean grid size-10 shrink-0 place-items-center rounded-xl text-white"><x-icons.app-icon name="circle-stack" variant="s" class="size-5" /></span>
            <span class="min-w-0 flex-1">
                <span class="block font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ __('Rumah Data') }}</span>
                <span class="block truncate text-xs text-zinc-600">{{ __('Isi sekali, kepakai di semua beasiswa') }}</span>
            </span>
            <x-icons.app-icon name="chevron-right" class="size-4 text-zinc-400" />
        </a>

        @if ($next_event)
            <a href="{{ route('events.show', $next_event) }}" wire:navigate class="sk-card sk-grad-mist block p-5 transition hover:-translate-y-0.5" data-test="dashboard-next-event">
                <p class="font-display text-xs font-bold text-brand-teal-deep">{{ __('Acara berikutnya untukmu') }}</p>
                <p class="mt-1 font-display text-base leading-snug font-extrabold text-brand-ink">{{ $next_event->title }}</p>
                <p class="mt-0.5 text-sm text-zinc-600">{{ $next_event->startsAtLabel() }}</p>
            </a>
        @endif

        @if ($premium)
            <section class="sk-card border border-brand-line bg-white p-5" data-test="dashboard-premium">
                @if ($premium['has_pro'])
                    <x-ui.pill variant="success" icon="check">{{ __('Pro aktif') }}</x-ui.pill>
                    <p class="mt-2 text-sm text-zinc-600">{{ __('Pro aktif sampai :date.', ['date' => $premium['active_until']->translatedFormat('j F Y')]) }}</p>
                    @if ($premium['days_left'] !== null && $premium['days_left'] <= 7)
                        <p class="mt-2 text-sm font-semibold text-coral-ink">
                            {{ $premium['days_left'] <= 1 ? __('Pro kamu berakhir besok.') : __('Pro kamu berakhir :days hari lagi.', ['days' => $premium['days_left']]) }}
                        </p>
                    @endif
                    <x-actions.link-button :href="route('premium')" wire:navigate variant="outline" size="sm" class="mt-3 w-full justify-center">{{ __('Perpanjang') }}</x-actions.link-button>
                    {{-- Revisi 2026-12-10: Pro earns a commission when a friend pays with their code. --}}
                    <a href="{{ route('payment.index') }}#kode-referral" wire:navigate class="mt-3 flex items-center gap-2 rounded-2xl bg-leaf-soft px-3 py-2 text-xs text-leaf-ink hover:bg-leaf-soft/70" data-test="dashboard-referral-nudge">
                        <x-icons.app-icon name="gift" variant="s" class="size-4" />
                        <span class="flex-1">{{ __('Ajak teman: dia hemat 10%, kamu dapat :p%.', ['p' => (int) config('referral.commission_percent', 5)]) }}</span>
                        <x-icons.app-icon name="chevron-right" class="size-3.5" />
                    </a>
                @else
                    <p class="font-display text-base font-extrabold text-brand-ink">{{ __('Paket Gratis') }}</p>
                    <p class="mt-1 text-sm text-zinc-600">
                        {{ $premium['active_until'] ? __('Pro kamu sudah berakhir. Datamu tetap aman.') : __('Pro nambah alat buat nyiapin banyak beasiswa sekaligus.') }}
                    </p>
                    <x-actions.link-button :href="route('premium')" wire:navigate size="sm" iconTrailing="arrow-right" class="mt-3 w-full justify-center">
                        {{ $premium['active_until'] ? __('Aktifkan lagi') : __('Lihat paket Pro') }}
                    </x-actions.link-button>
                @endif
            </section>
        @endif
    </aside>

    <livewire:onboarding.product-tour tour="dashboard" />
</div>
