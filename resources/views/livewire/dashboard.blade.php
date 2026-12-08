{{-- "Daftar" (App\Livewire\Dashboard), the "Langkah" page of the 2 halaman design (keputusan Farhan 2026-12-08:
     Info beasiswa = scholarships.show, Langkah = here).
     1. "Lagi kamu kejar": ONE stacked card of the shown scholarship (benefit, deadline, progress) with the other picks
        peeking behind it; up/down (or a vertical swipe) goes to the previous/next scholarship. "Langkah hari ini" opens
        the current step; "Info beasiswa" goes to page 1.
     2. The steps of that scholarship as numbered dropdowns (JourneyService::path()): Cek Kecocokanmu with the real match,
        Seleksi administrasi with the berkas checklist inline (Track\Berkas), its own selection stages in their real
        order (Tahap Lainnya is info only), Paket Daftar and Kirim & catat hasil inline (Track\Show). Esai, tes,
        wawancara and Paket Daftar keep their own page. A "Hanya informasi" scholarship without stages shows a waiting
        card while the AI studies it.
     3. A slim side column: every pick with its progress and next step, Rumah Data, next event, Pro.
     Every copy line is editable by Admin Product (<x-edit.text>, "ui:daftar.*" and "ui:langkah.{key}.*"). --}}
@php
    $first_name = \Illuminate\Support\Str::before($user->name, ' ');
    $scholarship = $primary?->scholarship;
    $days_left = $scholarship?->daysRemaining();

    // 2 halaman (keputusan Farhan 2026-12-08): every step of this scholarship is a numbered dropdown. While the AI
    // studies a "Hanya informasi" scholarship, its own stages become the waiting card.
    $intro_legs = [...($path['intro'] ?? []), ...$path['shared']];
    $special_legs = $analysis_pending ? [] : $path['special'];
    $legs = [...$intro_legs, ...$special_legs];
    // "Langkah hari ini" (Langkah v2): the one step to do now, open by default and one tap away on the card.
    $today_leg = collect($legs)->first(fn (array $leg): bool => $leg['state'] === 'current');
    // Step titles edited by Admin Product (ui:langkah.{key}.title) win here too.
    $content_overrides = app(\App\Contracts\ContentOverrideServiceInterface::class);
    $leg_title = fn (array $leg): string => $content_overrides->get('ui:langkah.'.$leg['key'].'.title', (string) $leg['title']);
    // Steps done inside their dropdown; the others lead to a page of their own (esai, tes, wawancara, paket).
    $inline_keys = ['syarat', 'berkas', 'lainnya', 'kirim'];

    $node_class = [
        'done' => 'sk-grad-leaf text-white shadow-[0_6px_0_var(--color-leaf-ink)]',
        'current' => 'sk-grad-sunrise text-brand-ink shadow-[0_6px_0_var(--color-brand-gold-edge)]',
        'open' => 'bg-white text-brand-teal-deep ring-2 ring-brand-teal/30 shadow-[0_6px_0_var(--color-brand-line)]',
        'locked' => 'bg-brand-cream-deep text-zinc-400 shadow-[0_6px_0_var(--color-brand-line)]',
    ];
@endphp

<div class="mx-auto grid w-full max-w-5xl gap-8 lg:grid-cols-[minmax(0,1fr)_300px]">
    <div class="min-w-0">
        {{-- Phones: the stats sit on top, like Duolingo's top bar. --}}
        <div class="mb-4 flex flex-wrap items-center gap-2 lg:hidden" data-test="daftar-stats-mobile">
            @include('partials.daftar-stats', ['journey' => $journey])
        </div>

        {{-- "Cara daftar pakai Skular" (revisi 2026-12-06 malam): open until the mentee folds it (per browser), then a
             small pill brings it back. "Kamu di sini" follows the primary scholarship. --}}
        @php
            $how_step = match (true) {
                $primary === null => 1,
                $primary->requirements_read_at === null => 2,
                in_array($primary->status, [\App\Enums\ApplicationStatus::Submitted, \App\Enums\ApplicationStatus::ResultReported], true) => 6,
                $primary->exported_at !== null => 5,
                default => 3,
            };
        @endphp
        {{-- Minimize by default: open only before the first pick or when the mentee opened it; "Langkah hari ini" leads. --}}
        <div x-data="{ open: localStorage.getItem('skular.how.folded') !== '1' && (localStorage.getItem('skular.how.open') === '1' || @js($primary === null)) }" class="mb-4" data-test="how-panel">
            <section x-show="open" x-cloak x-transition.opacity class="sk-card relative border-2 border-brand-line bg-white p-5 sm:p-6">
                <button type="button" x-on:click="open = false; localStorage.setItem('skular.how.folded', '1'); localStorage.removeItem('skular.how.open')" class="absolute end-3 top-3 grid size-9 place-items-center rounded-full text-zinc-400 hover:bg-brand-cream hover:text-brand-ink" aria-label="{{ __('Lipat') }}" data-sfx="back" data-test="how-fold">
                    <x-icons.app-icon name="chevron-up" class="size-5" />
                </button>
                <x-guide.how-it-works :current="$how_step" />
            </section>
            <button type="button" x-show="! open" x-cloak x-on:click="open = true; localStorage.removeItem('skular.how.folded'); localStorage.setItem('skular.how.open', '1')" class="inline-flex items-center gap-1.5 rounded-full border-2 border-brand-line bg-white px-3 py-1.5 font-display text-xs font-extrabold text-brand-teal-deep hover:border-brand-teal/50" data-sfx="select" data-test="how-open">
                <x-icons.app-icon name="map" class="size-4" />{{ __('Cara daftar pakai Skular') }}
            </button>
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
                            <p class="mt-1 max-w-md text-sm text-white/85"><x-edit.text key="ui:daftar.banner.profile.text" :default="__('Jawab 9 pertanyaan santai, Skular langsung carikan beasiswa yang cocok buatmu.')" :label="__('Daftar: teks banner (belum profiling)')" /></p>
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
            {{-- "Lagi kamu kejar": one stacked card; the other picks peek behind it. Up/down or a vertical swipe
                 goes to the previous/next scholarship (wraps around). --}}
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
                    start: null,
                    leaving: '',
                    flip(delta) {
                        if ({{ $stack_count }} < 2 || this.leaving !== '') { return; }
                        this.leaving = delta < 0 ? 'up' : 'down';
                        $sfx(delta < 0 ? 'back' : 'next');
                        setTimeout(() => $wire.switchStep(delta).then(() => { this.leaving = '' }), 220);
                    },
                }"
                x-on:touchstart.passive="start = $event.touches[0].clientY"
                x-on:touchend="if (start !== null && Math.abs($event.changedTouches[0].clientY - start) > 48) { flip($event.changedTouches[0].clientY < start ? 1 : -1) } start = null"
            >
                @foreach ($peeks->reverse() as $peek)
                    @php $depth = $peeks->count() - $loop->index; @endphp
                    <button
                        type="button"
                        x-on:click="flip(1)"
                        wire:key="peek-{{ $peek->id }}-{{ $depth }}"
                        @class([
                            'sk-deck-peek sk-text-lift absolute flex items-end justify-center overflow-hidden rounded-[26px] pb-1.5 text-center font-display text-[0.6875rem] font-extrabold text-white',
                            'inset-x-4 bottom-1 h-16 bg-brand-teal-deep/70' => $depth === 1,
                            'inset-x-9 -bottom-2 h-16 bg-brand-teal-deep/40' => $depth === 2,
                        ])
                        style="--deck-depth: {{ $depth }}"
                        x-bind:class="leaving === 'down' ? 'is-rising' : ''"
                        aria-label="{{ __('Lihat beasiswa berikutnya') }}"
                        data-sfx="none"
                        data-test="stack-peek"
                    >
                        {{-- QC 2026-12-05: only the first peek is tall enough for a name; the deepest one stays a plain edge. --}}
                        <span @class(['block max-w-[85%] truncate', 'sr-only' => $depth === 2])>{{ $peek->scholarship?->scholarship_name }}</span>
                    </button>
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

                    <div class="relative flex items-start gap-3 px-5 pt-5 sm:px-6">
                        <div class="min-w-0 flex-1">
                            <p class="font-display text-[0.8125rem] font-bold text-white/80">
                                <x-edit.text key="ui:daftar.switcher.eyebrow" :default="__('Lagi kamu kejar')" :label="__('Daftar: label kartu ganti beasiswa')" />
                                @if ($stack_count > 1)
                                    <span class="num ms-1 rounded-full bg-white/15 px-2 py-0.5 text-xs" data-test="stack-count">{{ __(':count pilihanmu', ['count' => $stack_count]) }}</span>
                                @endif
                            </p>
                            <h1 class="mt-1 text-[1.375rem] leading-tight font-black text-balance sm:text-2xl">{{ $scholarship?->scholarship_name }}</h1>
                            @if ($benefit)
                                <p class="mt-1 flex items-center gap-1.5 font-display text-sm font-bold text-brand-gold" data-test="stack-benefit">
                                    <x-icons.app-icon name="gift" class="size-4" />{{ $benefit }}
                                </p>
                            @endif
                        </div>

                        @if ($stack_count > 1)
                            {{-- Revisi 2026-12-05: bigger, labelled controls so it is clear there are more picks. --}}
                            <div class="flex shrink-0 flex-col items-center gap-1 rounded-2xl bg-white/12 p-1 ring-1 ring-white/25">
                                <button type="button" x-on:click="flip(-1)" data-sfx="none" class="sk-deck-btn grid size-11 place-items-center rounded-xl bg-white/20 transition hover:bg-white/35 active:scale-90" aria-label="{{ __('Beasiswa sebelumnya') }}" data-test="stack-up">
                                    <x-icons.app-icon name="chevron-up" class="size-6" />
                                </button>
                                <span class="num font-display text-[0.6875rem] font-black text-white/90">{{ $stack_index + 1 }}/{{ $stack_count }}</span>
                                <button type="button" x-on:click="flip(1)" data-sfx="none" class="sk-deck-btn grid size-11 place-items-center rounded-xl bg-white text-brand-teal-deep shadow-[0_3px_0_var(--color-brand-teal-deep)] transition hover:bg-white/90 active:scale-90" aria-label="{{ __('Beasiswa berikutnya') }}" data-test="stack-down">
                                    <x-icons.app-icon name="chevron-down" class="size-6" />
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="relative px-5 pt-4 sm:px-6">
                        <x-ui.cute-progress :value="$path['percent']" tone="sunrise" on-dark :label="__('Progres jalan beasiswa ini')" />
                    </div>

                    @if ($today_leg)
                        <div class="relative px-5 pt-4 sm:px-6">
                            <button type="button" x-on:click="$dispatch('open-step', @js($today_leg['key']))" class="flex w-full items-center gap-3 rounded-2xl bg-white px-4 py-3 text-left text-brand-ink shadow-[0_4px_0_var(--color-brand-teal-deep)] transition hover:-translate-y-0.5 active:translate-y-0.5" data-sfx="next" data-test="today-step">
                                <span class="sk-grad-sunrise grid size-10 shrink-0 place-items-center rounded-xl"><x-icons.app-icon :name="$today_leg['icon']" class="size-5" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-display text-xs font-bold text-zinc-500">{{ __('Langkah hari ini') }}</span>
                                    <span class="block truncate font-display text-[0.9375rem] font-extrabold">{{ $leg_title($today_leg) }}</span>
                                </span>
                                <x-icons.app-icon name="arrow-right" class="size-5 text-brand-teal-deep" />
                            </button>
                        </div>
                    @endif

                    <div class="relative mt-3 flex flex-wrap items-center justify-between gap-3 px-5 pb-5 sm:px-6">
                        <p class="num text-sm text-white/85">
                            {{ __(':done/:total langkah', ['done' => $path['done'], 'total' => $path['total']]) }}@if ($days_left !== null) · {{ $days_left > 0 ? __('tutup :count hari lagi', ['count' => $days_left]) : __('sudah tutup') }}@endif
                        </p>
                        <div class="flex items-center gap-2">
                            @if ($selected_count < $max_selections)
                                <a href="{{ route('scholarships.index') }}" wire:navigate class="grid size-10 place-items-center rounded-xl border-2 border-dashed border-white/40 transition hover:bg-white/10" aria-label="{{ __('Tambah beasiswa') }}" data-test="switch-add">
                                    <x-icons.app-icon name="plus" class="size-5" />
                                </a>
                            @endif
                            <a href="{{ route('scholarships.show', $scholarship) }}" wire:navigate class="flex items-center gap-2 rounded-xl border-2 border-white/40 px-3.5 py-2 font-display text-sm font-extrabold transition hover:bg-white/10 active:scale-[0.97]" data-test="daftar-info">
                                <x-icons.app-icon name="information-circle" class="size-4" />
                                {{ __('Info beasiswa') }}
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- The steps of the selected scholarship as numbered dropdowns (2 halaman, keputusan Farhan 2026-12-08). The
             "Langkah hari ini" step is open; #langkah-{key} or the card button opens another one. Keyed by scholarship. --}}
        <section
            class="mt-5 space-y-3"
            aria-label="{{ __('Langkah persiapanmu') }}"
            data-tour="lane"
            data-test="daftar-path"
            data-no-reveal
            wire:key="path-{{ $primary?->id ?? 'none' }}"
            x-data="{
                open: @js($today_leg['key'] ?? null),
                show(key) {
                    this.open = key;
                    this.$nextTick(() => document.getElementById('langkah-' + key)?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
                },
            }"
            x-init="if (location.hash.startsWith('#langkah-')) { show(location.hash.slice(9)) }"
            x-on:open-step.window="show($event.detail)"
            x-on:hashchange.window="if (location.hash.startsWith('#langkah-')) { show(location.hash.slice(9)) }"
        >
            @foreach ($legs as $leg)
                @php
                    $is_locked = $leg['state'] === 'locked';
                    $own_steps = $special_steps->get($leg['key'], collect());
                @endphp

                @if ($leg['key'] === 'berkas' && $scholarship !== null)
                    {{-- This scholarship's selection stages follow, starting with the administrative one (berkas), in their real order. --}}
                    <p class="flex items-center gap-2 pt-3 font-display text-xs font-extrabold text-brand-orange" data-test="stages-label">
                        <x-icons.app-icon name="map" class="size-4" />{{ __('Tahapan seleksi :name', ['name' => $scholarship->scholarship_name]) }}
                    </p>
                @endif

                <article id="langkah-{{ $leg['key'] }}" wire:key="leg-{{ $leg['key'] }}" @class(['scroll-mt-24 rounded-[22px] border-2 bg-white transition', 'border-brand-orange/50 shadow-[0_4px_0_var(--color-brand-gold-edge)]' => $leg['state'] === 'current', 'border-brand-line' => $leg['state'] !== 'current']) data-test="langkah-{{ $leg['key'] }}" data-state="{{ $leg['state'] }}">
                    <button
                        type="button"
                        x-on:click="open = open === @js($leg['key']) ? null : @js($leg['key'])"
                        x-bind:aria-expanded="open === @js($leg['key']) ? 'true' : 'false'"
                        aria-controls="sheet-{{ $leg['key'] }}"
                        data-sfx="select"
                        class="flex w-full items-center gap-3 p-4 text-left"
                    >
                        <span @class(['num grid size-11 shrink-0 place-items-center rounded-2xl font-display text-base font-black', $node_class[$leg['state']]])>
                            @if ($leg['state'] === 'done')
                                <x-icons.app-icon name="check" variant="m" class="size-5" />
                            @elseif ($is_locked)
                                <x-icons.app-icon name="lock-closed" class="size-5" />
                            @else
                                {{ $leg['number'] }}
                            @endif
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="sr-only">{{ __('Langkah :number:', ['number' => $leg['number']]) }}</span>
                            <span @class(['block font-display text-[0.9375rem] leading-snug font-extrabold', 'text-brand-ink' => ! $is_locked, 'text-zinc-400' => $is_locked])>
                                <x-edit.text :key="'ui:langkah.'.$leg['key'].'.title'" :default="$leg['title']" :label="__('Judul langkah :title', ['title' => $leg['title']])" />
                                @if ($leg['pro'] ?? false)
                                    <span class="ms-1 rounded-full bg-honey-soft px-1.5 py-0.5 align-middle text-[0.65rem] font-bold text-honey-ink" data-test="leg-pro">{{ __('Pro') }}</span>
                                @endif
                            </span>
                            @if ($leg['state'] === 'current')
                                <span class="block font-display text-xs font-bold text-brand-orange">{{ $leg['progress'] > 0 ? __('Lanjut di sini') : __('Mulai di sini') }}</span>
                            @elseif (! $is_locked && $leg['state'] !== 'done' && $leg['progress'] > 0)
                                <x-ui.cute-progress :value="$leg['progress']" size="sm" class="mt-1 w-28" :label="__('Progres langkah :number', ['number' => $leg['number']])" />
                            @endif
                        </span>
                        <x-icons.app-icon name="chevron-down" class="size-5 shrink-0 text-zinc-400 transition-transform" x-bind:class="open === '{{ $leg['key'] }}' && 'rotate-180'" />
                    </button>

                    <div id="sheet-{{ $leg['key'] }}" x-show="open === @js($leg['key'])" x-cloak x-transition.opacity class="border-t border-brand-line px-4 pt-1 pb-5 sm:px-5" data-test="sheet-{{ $leg['key'] }}">
                        <p class="mt-3 text-[0.9375rem] text-zinc-600">
                            <x-edit.text :key="'ui:langkah.'.$leg['key'].'.subtitle'" :default="$leg['subtitle']" :label="__('Subjudul langkah :title', ['title' => $leg['title']])" />
                        </p>

                            @if ($is_locked)
                                {{-- Teaser: the filled example sinks under a cloud, so the step looks worth opening. --}}
                                <div class="sk-teaser mt-5 rounded-[22px] border-2 border-brand-line bg-white" data-test="peek-{{ $leg['key'] }}">
                                    <div class="sk-teaser__body p-4">
                                        <p class="flex items-center gap-1.5 font-display text-sm font-extrabold text-brand-ink"><x-icons.app-icon name="eye" class="size-4 text-brand-teal" />{{ __('Intip isinya') }}</p>
                                        <p class="mt-2 font-display text-xs font-bold text-zinc-500">{{ __('Nanti hasilmu kira-kira begini') }}</p>
                                        <p class="mt-1 text-[0.9375rem] leading-relaxed text-brand-ink"><x-edit.text :key="'ui:langkah.'.$leg['key'].'.example'" :default="$leg['example']" :label="__('Contoh hasil langkah :title', ['title' => $leg['title']])" multiline /></p>
                                    </div>
                                    <span class="sk-teaser__cloud" aria-hidden="true"></span>
                                    <span class="sk-float absolute right-4 bottom-4 grid size-12 place-items-center rounded-2xl bg-brand-ink text-white shadow-[0_4px_0_var(--color-brand-line)]" aria-hidden="true">
                                        <x-icons.app-icon name="lock-closed" variant="s" class="size-5" />
                                    </span>
                                </div>

                                <p class="mt-3 text-sm text-zinc-700"><span class="font-display font-bold text-leaf-ink">{{ __('Kamu dapat:') }}</span> <x-edit.text :key="'ui:langkah.'.$leg['key'].'.result'" :default="$leg['result']" :label="__('Hasil langkah :title', ['title' => $leg['title']])" multiline /></p>

                                <p class="mt-4 flex items-center gap-2 rounded-2xl bg-brand-cream px-4 py-3 font-display text-sm font-bold text-brand-ink">
                                    <x-icons.app-icon name="lock-closed" class="size-4 text-zinc-400" />
                                    {{ $leg['unlock'] ?? __('Langkah ini terbuka setelah langkah sebelumnya selesai.') }}
                                </p>
                            @else
                                {{-- Revisi 2026-12-06 malam: what the mentee walks away with, always visible. --}}
                                <p class="mt-4 flex items-start gap-2 rounded-2xl bg-leaf-soft px-3 py-2.5 text-sm text-brand-ink" data-test="result-{{ $leg['key'] }}">
                                    <x-icons.app-icon name="gift" class="mt-0.5 size-4 shrink-0 text-leaf-ink" />
                                    <span><span class="font-display font-extrabold text-leaf-ink">{{ __('Hasilnya:') }}</span> <x-edit.text :key="'ui:langkah.'.$leg['key'].'.result'" :default="$leg['result']" :label="__('Hasil langkah :title', ['title' => $leg['title']])" multiline /></span>
                                </p>

                                {{-- 2 halaman (2026-12-08): the work of these steps happens right here, first thing in the dropdown. --}}
                                @if ($leg['key'] === 'berkas' && $primary !== null)
                                    <div class="mt-4"><livewire:track.berkas :application="$primary" lazy :key="'berkas-'.$primary->id" /></div>
                                @elseif ($leg['key'] === 'kirim' && $primary !== null)
                                    <div class="mt-4"><livewire:track.show :application="$primary" lazy :key="'kirim-'.$primary->id" /></div>
                                @endif

                                {{-- Langkah v2 "Cek Kecocokan" (2026-12-07): the real match of this scholarship right in the
                                     sheet (rule-based, label only), its benefit in one line, and a solution for every gap. --}}
                                @if ($leg['key'] === 'syarat' && $primary !== null)
                                    <div class="mt-4 rounded-[22px] border-2 border-brand-line p-4" data-test="sheet-match">
                                        @if ($match)
                                            @php $gaps = $match->warnings(); @endphp
                                            <x-ui.pill :variant="match ($match->tier->getColor()) { 'success' => 'success', 'warning' => 'warning', default => 'info' }" icon="sparkles" data-test="sheet-match-tier">{{ $match->tier->label() }}</x-ui.pill>
                                            @if ($gaps === [])
                                                <p class="mt-2 text-sm text-zinc-700">{{ __('Syarat utamanya pas sama profilmu.') }}</p>
                                            @else
                                                <ul class="mt-2 space-y-1.5" data-test="sheet-match-gaps">
                                                    @foreach (array_slice($gaps, 0, 3) as $gap)
                                                        <li class="flex items-start gap-2 text-sm text-zinc-700"><x-icons.app-icon name="exclamation-triangle" class="mt-0.5 size-4 text-amber-500" /><span><span class="font-display font-bold">{{ $gap->label }}:</span> {{ $gap->detail }}</span></li>
                                                    @endforeach
                                                </ul>
                                                <div class="mt-3 flex flex-wrap gap-2">
                                                    <a href="{{ route('profiling') }}" wire:navigate class="font-display text-sm font-extrabold text-brand-teal-deep hover:underline" data-test="sheet-fix-profile">{{ __('Datamu salah? Perbarui Profil Diri') }}</a>
                                                </div>
                                            @endif
                                        @elseif ($can_match)
                                            <p class="text-sm text-zinc-700">{{ __('Beasiswa ini di luar jenjangmu.') }}</p>
                                            <a href="{{ route('scholarships.index', ['cocokkan' => 1]) }}#rekomendasi" wire:navigate class="mt-2 inline-block font-display text-sm font-extrabold text-brand-teal-deep hover:underline" data-test="sheet-find-better">{{ __('Carikan yang lebih cocok') }}</a>
                                        @else
                                            <p class="text-sm text-zinc-700">{{ __('Lengkapi Profil Diri dulu biar kecocokanmu bisa dicek.') }}</p>
                                            <a href="{{ route('profiling') }}" wire:navigate class="mt-2 inline-block font-display text-sm font-extrabold text-brand-teal-deep hover:underline" data-test="sheet-need-profile">{{ __('Lengkapi profil') }}</a>
                                        @endif

                                        @if (filled($scholarship?->benefitLine()))
                                            <p class="mt-3 flex items-start gap-2 border-t border-brand-line pt-3 text-sm text-brand-ink" data-test="sheet-benefit"><x-icons.app-icon name="gift" class="mt-0.5 size-4 text-leaf-ink" /><span><span class="font-display font-extrabold">{{ __('Benefit:') }}</span> {{ $scholarship->benefitLine() }}</span></p>
                                        @endif
                                    </div>
                                @endif

                                {{-- Example first: a filled, good result instead of a long explanation. --}}
                                @if ($leg['example'] !== '' && ! in_array($leg['key'], ['syarat', 'berkas', 'kirim'], true))
                                    <div class="mt-5 rounded-[22px] bg-leaf-soft/60 p-4" data-test="example-{{ $leg['key'] }}">
                                        <p class="flex items-center gap-1.5 font-display text-xs font-extrabold text-leaf-ink"><x-icons.app-icon name="check-badge" class="size-4" />{{ __('Contoh hasil yang bagus') }}</p>
                                        <p class="mt-1.5 text-[0.9375rem] leading-relaxed text-brand-ink"><x-edit.text :key="'ui:langkah.'.$leg['key'].'.example'" :default="$leg['example']" :label="__('Contoh hasil langkah :title', ['title' => $leg['title']])" multiline /></p>
                                    </div>
                                @endif

                                @if ($own_steps->isNotEmpty())
                                    @if (in_array($leg['key'], ['berkas', 'kirim'], true))
                                        {{-- The checklist / submit card leads; the stage description stays folded. --}}
                                        <x-ui.fold :title="__('Khusus beasiswa ini')" icon="map" tone="leaf" class="mt-4" data-test="own-steps-{{ $leg['key'] }}">@include('partials.daftar-own-steps', ['own_steps' => $own_steps])</x-ui.fold>
                                    @else
                                        <div class="mt-4" data-test="own-steps-{{ $leg['key'] }}">
                                            <p class="font-display text-xs font-extrabold text-brand-orange">{{ __('Khusus beasiswa ini') }}</p>
                                            @include('partials.daftar-own-steps', ['own_steps' => $own_steps])
                                        </div>
                                    @endif
                                @endif

                                {{-- Langkah v2 (2026-12-07): the story material is a helper here, never a lock. One line; it
                                     disappears once Kenali Diri is done. --}}
                                @if (in_array($leg['key'], ['esai', 'wawancara'], true) && isset($path['story']) && ! $path['story']['done'])
                                    <a href="{{ $path['story']['url'] }}" wire:navigate class="mt-4 flex items-center gap-3 rounded-2xl border-2 border-dashed border-brand-teal/40 px-3 py-2.5 hover:border-brand-teal" data-sfx="next" data-test="story-helper-{{ $leg['key'] }}">
                                        <x-icons.app-icon name="light-bulb" class="size-5 text-brand-teal-deep" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-display text-sm font-extrabold text-brand-ink">{{ __('Butuh bahan cerita?') }}</span>
                                            <span class="block text-xs text-zinc-600">{{ __('Kumpulkan pengalamanmu sekali, kepakai di semua esai & wawancara.') }}</span>
                                            @if ($path['story']['percent'] > 0)
                                                <x-ui.cute-progress :value="$path['story']['percent']" size="sm" class="mt-1 w-28" :label="__('Progres bahan cerita')" />
                                            @endif
                                        </span>
                                        <x-icons.app-icon name="chevron-right" class="size-4 text-zinc-400" />
                                    </a>
                                @endif

                                <x-journey.why :step="$leg['key']" class="mt-4" />

                                @if ($leg['key'] === 'syarat' && $primary !== null && $leg['state'] !== 'done' && $match && $match->tier === \App\Enums\MatchTier::Low)
                                    {{-- "Tepat" first: a low match leads with the fix; carrying on stays one small tap away. --}}
                                    <x-actions.link-button :href="route('scholarships.index', ['cocokkan' => 1]).'#rekomendasi'" wire:navigate size="lg" icon="sparkles" class="mt-5 w-full justify-center" data-sfx="next" data-test="sheet-find-better">
                                        {{ __('Carikan yang lebih cocok') }}
                                    </x-actions.link-button>
                                    <button type="button" wire:click="confirmRequirements({{ $primary->id }})" class="mt-3 block w-full text-center font-display text-sm font-extrabold text-brand-teal-deep hover:underline" data-sfx="check" data-test="sheet-confirm-syarat">{{ __('Tetap lanjut di beasiswa ini') }}</button>
                                @elseif ($leg['key'] === 'syarat' && $primary !== null && $leg['state'] !== 'done' && $match)
                                    {{-- Langkah v2: the match is already here, so finishing the step needs no page hop. --}}
                                    <x-actions.button type="button" wire:click="confirmRequirements({{ $primary->id }})" size="lg" icon="check" class="mt-5 w-full justify-center" data-sfx="check" data-test="sheet-confirm-syarat">
                                        {{ __('Sip, lanjut siapin berkas') }}
                                    </x-actions.button>
                                    <a href="{{ route('scholarships.show', $scholarship) }}#syarat-pendaftar" wire:navigate class="mt-3 block text-center font-display text-sm font-extrabold text-brand-teal-deep hover:underline" data-test="sheet-full-requirements">{{ __('Lihat syarat lengkap') }}</a>
                                @elseif (! in_array($leg['key'], $inline_keys, true))
                                <x-actions.link-button :href="$leg['url']" wire:navigate size="lg" iconTrailing="arrow-right" class="mt-5 w-full justify-center" data-sfx="next" data-test="sheet-go-{{ $leg['key'] }}">
                                    {{ match ($leg['state']) {
                                        'done' => __('Buka lagi'),
                                        default => $leg['progress'] > 0 ? __('Lanjutkan') : __('Mulai langkah ini'),
                                    } }}
                                </x-actions.link-button>
                                @endif

                                {{-- Feedback T1 (2026-12-08): one tap tells the team whether this step is clear. --}}
                                @if ($primary !== null && $leg['key'] !== 'pilih')
                                    @php $verdict = $step_verdicts[$leg['key']] ?? null; @endphp
                                    <div class="mt-5 flex items-center justify-center gap-2 border-t border-brand-line pt-3 text-xs text-zinc-500" data-test="step-feedback-{{ $leg['key'] }}">
                                        <span>{{ __('Langkah ini jelas?') }}</span>
                                        <button type="button" wire:click="rateStep({{ $primary->id }}, '{{ $leg['key'] }}', 'clear')" data-sfx="select" @class(['inline-flex min-h-8 items-center gap-1 rounded-full border px-3 font-display font-extrabold transition', 'border-leaf bg-leaf-soft text-leaf-ink' => $verdict === 'clear', 'border-brand-line text-zinc-600 hover:border-leaf' => $verdict !== 'clear']) data-test="step-clear-{{ $leg['key'] }}">👍 {{ __('Jelas') }}</button>
                                        <button type="button" wire:click="rateStep({{ $primary->id }}, '{{ $leg['key'] }}', 'confused')" data-sfx="select" @class(['inline-flex min-h-8 items-center gap-1 rounded-full border px-3 font-display font-extrabold transition', 'border-coral bg-coral-soft text-coral-ink' => $verdict === 'confused', 'border-brand-line text-zinc-600 hover:border-brand-orange' => $verdict !== 'confused']) data-test="step-confused-{{ $leg['key'] }}">😕 {{ __('Bingung') }}</button>
                                    </div>
                                @endif
                            @endif
                    </div>
                </article>
            @endforeach

            @if ($analysis_pending)
                {{-- The AI is studying this "Hanya informasi" scholarship: its own stages appear when it is done. --}}
                <div class="pt-2" wire:init="analyzeScholarship" wire:poll.8s.keep-alive data-test="analysis-waiting">
                    <x-ui.thinking lines="scholarship" :title="__('Lagi kepoin :name…', ['name' => $scholarship?->scholarship_name])" :note="__('Sambil nunggu, lanjut langkah lain aja.')" />
                </div>
            @endif
        </section>
    </div>

    {{-- Side column: small, glanceable cards only. --}}
    <aside class="flex flex-col gap-4 lg:sticky lg:top-8 lg:self-start">
        <div class="hidden flex-wrap items-center gap-2 lg:flex" data-test="daftar-stats">
            @include('partials.daftar-stats', ['journey' => $journey])
        </div>

        {{-- Free Diamond events the team placed on Daftar (Event Diamond gratis). --}}
        <livewire:wallet.diamond-events place="daftar" />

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
                            $pick_days = $pick->scholarship?->daysRemaining();
                            $is_shown = $pick->id === $primary?->id;
                        @endphp
                        <li wire:key="pick-{{ $pick->id }}">
                            <button
                                type="button"
                                @if (! $is_shown) wire:click="switchTo({{ $pick->id }})" @endif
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
                                    @if ($pick_days !== null)
                                        <span @class(['num shrink-0 rounded-full px-2 py-0.5 font-display text-[0.6875rem] font-black', 'bg-coral-soft text-coral-ink' => $pick_days <= 7, 'bg-brand-cream text-zinc-600' => $pick_days > 7])>
                                            {{ $pick_days > 0 ? __(':count hari', ['count' => $pick_days]) : __('tutup') }}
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
