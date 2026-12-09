{{-- "Beasiswa" (App\Livewire\Scholarships\Index), one page for every scholarship (revisi 2026-12-04 malam):
     1. a slim header with the "x/5" counter, one search field and one "Filter" button (the filters stay folded in a
        panel: bottom sheet on phones, drop-down on larger screens), active filters as removable chips;
     2. "Pilihanku": the chosen scholarships (plan cap 2/7/12), always on top;
     3. "Rekomendasi": matches for Profil Diri with a gradient border (hidden while searching or filtering), or the
        "Cari beasiswa yang cocok untukku" card before profiling;
     4. every other scholarship, nine per page.
     The round check on each card moves it in or out of Pilihanku with an out/in animation (x-scholarships.pick-card).
     Revisi 2026-12-05: the profile filters are on when the page opens ("Sesuai profilmu" chips, "Lihat semua"),
     Pendanaan and Syarat filters, sorts by benefit and requirements, and "Sesuaikan ulang" (back to profiling).
     Revisi 2026-12-06: "Filter" and "Urutkan" are two buttons; "Syarat" lists every requirement checked (uncheck what
     you do not have); same-name scholarships share one card with jenjang badges; recommendations open with
     "Cocokkan dengan profilku" and a matching animation; the x/max counter follows the plan. --}}
@php
    $filter_count = count($active_filters);
@endphp

<div
    class="relative mx-auto flex w-full max-w-6xl flex-col gap-7"
    x-data="{
        filters: false,
        sorting: false,
        matching: false,
        celebrate: false,
        async match() {
            this.matching = true;
            // Revisi 2026-12-05: a short animation that runs WHILE the server answers (not after it), and never longer
            // than the cap, so it always ends: results pop with congrats as soon as both are done.
            const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
            await Promise.race([
                Promise.all([wait({{ (int) config('loading.matching_ms', 2500) }}), $wire.revealRecommendations()]),
                wait(12000),
            ]);
            this.matching = false;
            this.$nextTick(() => document.querySelectorAll('#rekomendasi .sk-congrats-target').forEach((el, i) => setTimeout(() => window.skularCongrats?.(el), 200 + i * 120)));
        },
        init() {
            try {
                this.celebrate = window.sessionStorage.getItem('skular.profiling.celebrate') === '1';
                window.sessionStorage.removeItem('skular.profiling.celebrate');
            } catch (error) {
                this.celebrate = false;
            }
        },
    }"
>
    <template x-if="celebrate">
        <x-ui.confetti />
    </template>

    {{-- Header: title, counter, search and the folded filters. --}}
    <header class="flex flex-col gap-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-[1.75rem] leading-tight font-black text-brand-ink sm:text-[2rem]"><x-edit.text key="ui:beasiswa.title" :default="__('Beasiswa')" :label="__('Beasiswa: judul halaman')" /></h1>
                <p class="mt-1 text-[0.9375rem] text-zinc-600"><x-edit.text key="ui:beasiswa.subtitle" :default="__('Centang beasiswa targetmu.')" :label="__('Beasiswa: subjudul halaman')" /></p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.pill :variant="$at_limit ? 'warning' : 'success'" icon="check-badge" data-test="selection-count">
                    {{ __(':count dari :max beasiswa dipilih', ['count' => $selected_count, 'max' => $max_selections]) }}
                </x-ui.pill>
                @if ($premium_enabled && ! $is_pro)
                    <a href="{{ route('premium') }}" wire:navigate class="inline-flex items-center gap-1 rounded-full sk-grad-sunrise px-3 py-1 font-display text-[0.8125rem] font-black text-brand-ink" data-test="more-slots">
                        <x-icons.app-icon name="star" variant="s" class="size-3.5" />{{ __('Mau sampai :n? Pro', ['n' => (int) config('plans.pro.max_scholarships', 7)]) }}
                    </a>
                @endif
                @if ($has_profile)
                    <a href="{{ route('profiling') }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-full border-2 border-brand-line bg-white px-3 py-1 font-display text-[0.8125rem] font-extrabold text-brand-ink transition hover:border-brand-teal/50" data-test="reprofile">
                        <x-icons.app-icon name="arrow-path" class="size-4 text-brand-teal" />{{ __('Sesuaikan ulang') }}
                    </a>
                @endif
            </div>
        </div>

        {{-- Revisi 2026-12-08 (Farhan: "tombol search tertutup filter"): on every phone the search takes its own full row,
             the Filter / Cara daftar / Urutkan buttons sit below it, so nothing can squeeze or cover the field. --}}
        <div class="relative flex flex-wrap items-center gap-2" data-tour="scholarship-filters">
            <label class="relative min-w-0 flex-1 max-sm:basis-full">
                <span class="sr-only">{{ __('Cari beasiswa') }}</span>
                <x-icons.app-icon name="magnifying-glass" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-zinc-400" />
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Cari beasiswa') }}"
                    title="{{ __('Cari nama beasiswa atau penyelenggara') }}"
                    class="sk-field block h-12 w-full rounded-full ps-11 pe-3 sm:pe-4"
                    data-test="search-input"
                >
            </label>

            <button
                type="button"
                x-on:click="filters = ! filters; sorting = false"
                x-bind:aria-expanded="filters ? 'true' : 'false'"
                @class([
                    'relative flex h-12 shrink-0 items-center gap-2 rounded-full border-2 px-3 font-display text-sm font-extrabold transition sm:px-4',
                    'border-brand-teal bg-brand-teal-soft text-brand-teal-deep' => $filter_count > 0,
                    'border-brand-line bg-white text-brand-ink hover:border-brand-teal/50' => $filter_count === 0,
                ])
                data-sfx="select"
                data-test="filter-toggle"
            >
                <x-icons.app-icon name="adjustments-horizontal" class="size-5" />
                <span class="hidden sm:inline">{{ __('Filter') }}</span>
                @if ($filter_count > 0)
                    <span class="num grid size-5 place-items-center rounded-full bg-brand-teal text-[0.6875rem] text-white">{{ $filter_count }}</span>
                @endif
            </button>

            {{-- "Cara daftar" (revisi 2026-12-06 malam): the six-stop flow in a sheet. --}}
            <div x-data="{ how: false }" class="contents">
                <button type="button" x-on:click="how = true" class="inline-flex size-10 shrink-0 items-center justify-center gap-1.5 rounded-full border-2 border-brand-line bg-white font-display text-sm font-bold text-brand-ink hover:border-brand-teal/50 sm:w-auto sm:px-4" aria-label="{{ __('Cara daftar') }}" data-sfx="select" data-test="open-how">
                    <x-icons.app-icon name="map" class="size-4" /><span class="hidden sm:inline">{{ __('Cara daftar') }}</span>
                </button>
                <template x-teleport="body">
                    <div x-show="how" x-cloak x-on:keydown.escape.window="how = false" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6" role="dialog" aria-modal="true" aria-label="{{ __('Cara daftar beasiswa pakai Skular') }}">
                        <div class="absolute inset-0 bg-brand-ink/45" x-show="how" x-transition.opacity x-on:click="how = false"></div>
                        <div x-show="how" x-transition class="relative max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-t-[26px] bg-white p-6 shadow-xl sm:rounded-[26px]">
                            <button type="button" x-on:click="how = false" class="absolute end-4 top-4 grid size-9 place-items-center rounded-xl text-zinc-400 hover:bg-brand-cream hover:text-brand-ink" aria-label="{{ __('Tutup') }}" data-sfx="back"><x-icons.app-icon name="x-mark" class="size-5" /></button>
                            <x-guide.how-it-works :application="$primary_application" />
                        </div>
                    </div>
                </template>
            </div>

            {{-- Kalender Beasiswa (masukan mentee 2026-12-06). --}}
            <a href="{{ route('scholarships.calendar') }}" wire:navigate class="inline-flex h-10 shrink-0 items-center justify-center gap-1.5 rounded-full border-2 border-brand-line bg-white px-4 font-display text-sm font-bold text-brand-ink hover:border-brand-teal/50" data-sfx="next" data-test="open-calendar">
                <x-icons.app-icon name="calendar-days" class="size-4" /><span>{{ __('Kalender') }}</span>
            </a>

            {{-- "Urutkan" on its own (revisi 2026-12-06): one tap, no panel to scroll through. --}}
            <div class="relative" x-on:click.outside="sorting = false" x-on:keydown.escape.window="sorting = false">
                <button
                    type="button"
                    x-on:click="sorting = ! sorting; filters = false"
                    x-bind:aria-expanded="sorting ? 'true' : 'false'"
                    @class([
                        'flex h-12 shrink-0 items-center gap-2 rounded-full border-2 px-3 font-display text-sm font-extrabold transition sm:px-4',
                        'border-brand-orange bg-brand-peach-soft text-tangerine-ink' => $sort !== 'opening',
                        'border-brand-line bg-white text-brand-ink hover:border-brand-teal/50' => $sort === 'opening',
                    ])
                    data-sfx="select"
                    data-test="sort-toggle"
                >
                    <x-icons.app-icon name="arrows-up-down" class="size-5" />
                    <span class="hidden sm:inline">{{ __($sorts[$sort] ?? 'Urutkan') }}</span>
                </button>
                <ul
                    x-show="sorting"
                    x-cloak
                    x-transition.origin.top.right
                    class="absolute top-[calc(100%+8px)] right-0 z-40 w-56 overflow-hidden rounded-[20px] border-2 border-brand-line bg-white p-1.5 shadow-[0_6px_0_var(--color-brand-line),0_24px_50px_-20px_rgb(9_9_11/0.35)]"
                    role="menu"
                    data-test="sort-panel"
                >
                    @foreach ($sorts as $value => $label)
                        <li>
                            <button type="button" role="menuitemradio" aria-checked="{{ $sort === $value ? 'true' : 'false' }}" wire:click="$set('sort', '{{ $value }}')" x-on:click="sorting = false" @class(['flex w-full items-center justify-between gap-2 rounded-2xl px-3 py-2.5 text-start font-display text-sm font-bold transition', 'bg-brand-teal-soft text-brand-teal-deep' => $sort === $value, 'text-brand-ink hover:bg-brand-cream' => $sort !== $value]) data-sfx="select" data-test="sort-{{ $value }}">
                                {{ __($label) }}
                                @if ($sort === $value)
                                    <x-icons.app-icon name="check" class="size-4" />
                                @endif
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Folded filters: bottom sheet on phones, drop-down panel from sm up. --}}
            {{-- The phone sheet sits above the bottom nav (z-30) and the Mentor / Tanya dock (z-40). --}}
            <div x-show="filters" x-cloak class="fixed inset-0 z-[55] bg-brand-ink/40 sm:hidden" x-transition.opacity x-on:click="filters = false"></div>
            <div
                x-show="filters"
                x-cloak
                x-on:keydown.escape.window="filters = false"
                x-on:click.outside="if (window.matchMedia('(min-width: 640px)').matches) filters = false"
                x-transition:enter="transition duration-250 ease-out"
                x-transition:enter-start="translate-y-6 opacity-0 sm:-translate-y-2"
                x-transition:enter-end="translate-y-0 opacity-100"
                x-transition:leave="transition duration-150 ease-in"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="translate-y-4 opacity-0 sm:-translate-y-1"
                class="fixed inset-x-0 bottom-0 z-[60] max-h-[82vh] overflow-y-auto rounded-t-[26px] bg-white p-5 pb-[max(2rem,env(safe-area-inset-bottom))] shadow-xl sm:absolute sm:z-50 sm:inset-x-auto sm:top-[calc(100%+10px)] sm:right-0 sm:bottom-auto sm:w-[420px] sm:rounded-[22px] sm:border-2 sm:border-brand-line sm:pb-5"
                role="dialog"
                aria-label="{{ __('Filter beasiswa') }}"
                data-test="filter-panel"
            >
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-black text-brand-ink">{{ __('Filter') }}</h2>
                    <button type="button" x-on:click="filters = false" class="grid size-9 place-items-center rounded-xl text-zinc-400 hover:bg-brand-cream hover:text-brand-ink" aria-label="{{ __('Tutup filter') }}" data-sfx="back">
                        <x-icons.app-icon name="x-mark" class="size-5" />
                    </button>
                </div>

                <fieldset class="mt-4">
                    <legend class="sk-label">{{ __('Jenjang') }}</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($levels as $option)
                            <button type="button" wire:click="$set('level', '{{ $level === $option->value ? '' : $option->value }}')" @class(['rounded-full border-2 px-3.5 py-1.5 font-display text-sm font-bold transition', 'border-brand-teal bg-brand-teal text-white' => $level === $option->value, 'border-brand-line bg-white text-brand-ink hover:border-brand-teal/50' => $level !== $option->value]) data-sfx="select">{{ $option->label() }}</button>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset class="mt-4">
                    <legend class="sk-label">{{ __('Cakupan') }}</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($scopes as $option)
                            <button type="button" wire:click="$set('scope', '{{ $scope === $option->value ? '' : $option->value }}')" @class(['rounded-full border-2 px-3.5 py-1.5 font-display text-sm font-bold transition', 'border-brand-teal bg-brand-teal text-white' => $scope === $option->value, 'border-brand-line bg-white text-brand-ink hover:border-brand-teal/50' => $scope !== $option->value]) data-sfx="select">{{ $option->label() }}</button>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset class="mt-4">
                    <legend class="sk-label">{{ __('Pendanaan') }}</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($fundings as $option)
                            <button type="button" wire:click="$set('funding', '{{ $funding === $option->value ? '' : $option->value }}')" @class(['rounded-full border-2 px-3.5 py-1.5 font-display text-sm font-bold transition', 'border-leaf bg-leaf text-white' => $funding === $option->value, 'border-brand-line bg-white text-brand-ink hover:border-leaf/50' => $funding !== $option->value]) data-sfx="select" data-test="funding-{{ $option->value }}">{{ $option->label() }}</button>
                        @endforeach
                    </div>
                </fieldset>

                <div class="mt-4 flex items-center gap-3">
                    <label for="filter-semester" class="sk-label">{{ __('Semestermu') }}</label>
                    <select id="filter-semester" wire:model.live="semester" class="sk-field h-10 w-32 px-3" data-test="semester-filter">
                        <option value="">{{ __('Semua') }}</option>
                        @foreach (range(1, 14) as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                </div>

                <fieldset class="mt-4" data-test="requirement-filter">
                    <div class="flex items-center justify-between gap-2">
                        <legend class="sk-label">{{ __('Syarat yang kamu punya') }}</legend>
                        @if ($lacking !== [])
                            <button type="button" wire:click="checkAllRequirements" class="font-display text-xs font-extrabold text-brand-teal-deep hover:underline" data-test="check-all-requirements">{{ __('Centang semua') }}</button>
                        @endif
                    </div>
                    <p class="text-xs text-zinc-500">{{ __('Hapus centang syarat yang belum kamu punya.') }}</p>
                    @foreach ($requirement_groups as $group => $tags)
                        <p class="mt-2.5 font-display text-xs font-bold text-zinc-500">{{ $group }}</p>
                        <div class="mt-1 flex flex-wrap gap-1.5">
                            @foreach ($tags as $tag)
                                @php $have = ! in_array($tag->value, $lacking, true); @endphp
                                <button type="button" role="checkbox" aria-checked="{{ $have ? 'true' : 'false' }}" wire:click="toggleRequirement('{{ $tag->value }}')" @class(['inline-flex items-center gap-1 rounded-full border-2 px-3 py-1 font-display text-[0.8125rem] font-bold transition', 'border-sky bg-sky text-white' => $have, 'border-brand-line bg-white text-zinc-400 line-through hover:border-sky/50' => ! $have]) data-sfx="select" data-test="req-{{ $tag->value }}">
                                    <x-icons.app-icon :name="$have ? 'check' : 'x-mark'" class="size-3.5" />{{ $tag->label() }}
                                </button>
                            @endforeach
                        </div>
                    @endforeach
                </fieldset>

                <label class="mt-4 block">
                    <span class="sk-label">{{ __('Lokasi') }}</span>
                    <select wire:model.live="location" class="sk-field mt-2 block h-11 w-full font-sans font-normal">
                        <option value="">{{ __('Semua lokasi') }}</option>
                        @foreach ($locations as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="mt-4 flex min-h-11 cursor-pointer items-center gap-3">
                    <input type="checkbox" wire:model.live="include_closed" class="size-5 rounded border-zinc-300 text-brand-teal focus:ring-brand-teal">
                    <span class="text-[0.9375rem] text-zinc-700">{{ __('Tampilkan yang sudah ditutup') }}</span>
                </label>

                <div class="mt-5 flex gap-2">
                    @if ($filter_count > 0 || filled($search))
                        <x-actions.button type="button" variant="outline" icon="x-mark" wire:click="resetFilters" class="flex-1 justify-center" data-test="clear-filters">{{ __('Hapus filter') }}</x-actions.button>
                    @endif
                    <x-actions.button type="button" x-on:click="filters = false" class="flex-1 justify-center">{{ __('Lihat hasil') }}</x-actions.button>
                </div>
            </div>
        </div>

        @if ($active_filters !== [] || ($has_profile_filters && ! $on_profile))
            <div class="flex flex-wrap items-center gap-2" data-test="active-filters">
                @if ($on_profile)
                    <span class="inline-flex items-center gap-1 font-display text-[0.8125rem] font-bold text-zinc-500" data-test="profile-filters"><x-icons.app-icon name="user-circle" class="size-4 text-brand-teal" />{{ __('Sesuai profilmu:') }}</span>
                @endif
                @foreach ($active_filters as $chip)
                    <button type="button" wire:click="clearFilter('{{ $chip['property'] }}')" class="sk-fade-up inline-flex items-center gap-1.5 rounded-full bg-brand-teal-soft px-3 py-1 font-display text-[0.8125rem] font-bold text-brand-teal-deep hover:bg-brand-teal/20" data-sfx="back">
                        {{ $chip['label'] }}
                        <x-icons.app-icon name="x-mark" class="size-3.5" />
                    </button>
                @endforeach
                @if ($active_filters !== [])
                    <button type="button" wire:click="showEverything" class="inline-flex min-h-7 items-center font-display text-[0.8125rem] font-extrabold text-brand-teal-deep hover:underline" data-test="show-everything">{{ __('Lihat semua beasiswa') }}</button>
                @endif
                @if ($has_profile_filters && ! $on_profile)
                    <button type="button" wire:click="applyProfileFilters" class="inline-flex items-center gap-1 rounded-full border-2 border-dashed border-brand-teal/50 px-3 py-0.5 font-display text-[0.8125rem] font-extrabold text-brand-teal-deep hover:bg-brand-teal-soft" data-test="apply-profile">
                        <x-icons.app-icon name="user-circle" class="size-4" />{{ __('Sesuai profilku') }}
                    </button>
                @endif
            </div>
        @endif

        <x-loading.inline loading="scholarship.search" target="search,level,scope,location,funding,semester,toggleRequirement,checkAllRequirements,sort,include_closed,resetFilters,clearFilter,showEverything,applyProfileFilters" />
    </header>

    {{-- Pilihanku: always on top. --}}
    {{-- Revisi 2026-12-08: scrolling through Pilihanku counts for the daily mission (EXP, capped on the server). --}}
    <section aria-labelledby="pilihanku-title" data-test="mine-section" data-tour="mine" x-data x-intersect.half.once="window.dispatchEvent(new CustomEvent('skular:mission', { detail: 'browse' }))">
        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
            <h2 id="pilihanku-title" class="flex items-center gap-2 text-xl font-black text-brand-ink">
                <span class="grid size-8 place-items-center rounded-xl sk-grad-leaf text-white"><x-icons.app-icon name="check-badge" variant="s" class="size-4" /></span>
                <x-edit.text key="ui:beasiswa.mine.title" :default="__('Pilihanku')" :label="__('Beasiswa: judul Pilihanku')" />
                <span class="num font-display text-base font-extrabold text-zinc-400">{{ $selected_count }}/{{ $max_selections }}</span>
            </h2>
            @if ($mine->isNotEmpty())
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                    <a href="{{ route('scholarships.tracker') }}" wire:navigate class="inline-flex min-h-7 items-center font-display text-sm font-extrabold text-zinc-500 hover:text-brand-ink hover:underline" data-test="open-tracker">{{ __('Bukti daftar & hasil') }}</a>
                    <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex min-h-7 items-center font-display text-sm font-extrabold text-brand-teal-deep hover:underline">{{ __('Lihat jalannya di Daftar') }}</a>
                </div>
            @endif
        </div>

        @if ($mine->isEmpty())
            <p class="mt-3 rounded-[20px] border-2 border-dashed border-brand-line bg-white/60 px-5 py-4 text-[0.9375rem] text-zinc-600" data-test="mine-empty">
                <x-edit.text key="ui:beasiswa.mine.empty" :default="__('Belum ada. Tekan + di kartu beasiswa.')" :label="__('Beasiswa: Pilihanku kosong')" />
            </p>
        @else
            <ul class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" data-test="mine-grid">
                @foreach ($mine as $application)
                    <x-scholarships.pick-card :scholarship="$application->scholarship" :selected="true" :primary="$application->is_primary" :just-moved="$just_moved === $application->scholarship_id" :variants="$variants->get(\App\Models\Scholarship::nameKey($application->scholarship?->scholarship_name), [])" :selected-ids="$selected_ids">
                        {{-- Revisi 2026-12-05: a plain "Detail" link, so the details are one tap away without the preview. --}}
                        <span class="flex flex-wrap items-center justify-end gap-x-3 gap-y-1">
                        <a href="{{ route('scholarships.show', $application->scholarship) }}" wire:navigate class="inline-flex min-h-8 items-center font-display font-extrabold text-zinc-500 hover:text-brand-ink hover:underline" data-test="mine-detail">{{ __('Detail') }}</a>
                        @if ($application->is_primary)
                            <a href="{{ route('dashboard', ['jalur' => $application->id]) }}" wire:navigate class="inline-flex min-h-7 items-center font-display font-extrabold text-brand-teal-deep hover:underline">{{ __('Buka langkahnya') }}</a>
                        @else
                            <button type="button" wire:click="makePrimary({{ $application->scholarship_id }})" class="inline-flex min-h-8 items-center font-display font-extrabold text-brand-teal-deep hover:underline" data-test="make-primary">{{ __('Jadikan utama') }}</button>
                        @endif
                        </span>
                    </x-scholarships.pick-card>
                @endforeach
            </ul>
        @endif

        @if ($at_limit)
            <p class="mt-3 text-sm text-zinc-600" data-test="limit-callout">{{ __('Pilihanmu sudah :max. Lepas salah satu yang belum kamu siapkan kalau mau ganti.', ['max' => $max_selections]) }}</p>
        @endif
    </section>

    {{-- Rekomendasi, or the profiling invitation. --}}
    @if (! $has_profile)
        <section class="rounded-[26px] sk-grad-sunrise p-[2.5px] shadow-[0_5px_0_var(--color-brand-gold-edge)]" data-tour="list" data-test="match-cta">
            <div class="flex flex-col gap-4 rounded-[24px] bg-white p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="flex items-start gap-4">
                    <x-ui.icon-badge icon="sparkles" tone="amber" size="lg" solid />
                    <div class="max-w-xl">
                        <h2 class="text-xl font-black text-brand-ink">{{ __('Bingung pilih yang mana?') }}</h2>
                        <p class="mt-1 text-[0.9375rem] text-zinc-600">{{ __('Jawab singkat, dapat beasiswa yang cocok.') }}</p>
                    </div>
                </div>
                <x-actions.button type="button" size="lg" icon-trailing="arrow-right" wire:click="findMatches" class="w-full shrink-0 sm:w-auto" data-test="find-matches">
                    {{ __('Cari beasiswa yang cocok untukku') }}
                </x-actions.button>
            </div>
        </section>
    @elseif ($can_match && ! $show_recommendations)
        {{-- Personal results open on request (revisi 2026-12-06): a button, then the matching animation. --}}
        <section id="rekomendasi" x-show="! matching" class="rounded-[26px] sk-grad-sunrise p-[2.5px] shadow-[0_5px_0_var(--color-brand-gold-edge)]" data-test="match-gate" data-tour="list">
            <div class="rounded-[24px] bg-white p-5 sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-4">
                        <x-ui.icon-badge icon="sparkles" tone="amber" size="lg" solid />
                        <div class="max-w-xl">
                            <h2 class="text-xl font-black text-brand-ink">{{ __('Beasiswa mana yang paling klop sama kamu?') }}</h2>
                            <p class="mt-1 text-[0.9375rem] text-zinc-600">{{ __('Dicocokkan dengan Profil Dirimu.') }}</p>
                        </div>
                    </div>
                    <x-actions.button type="button" size="lg" icon="sparkles" x-on:click="match()" class="w-full shrink-0 sm:w-auto" data-test="reveal-recommendations">
                        {{ __('Cocokkan dengan profilku') }}
                    </x-actions.button>
                </div>
            </div>
        </section>
    @elseif ($show_recommendations && $recommended->isNotEmpty())
        <section id="rekomendasi" aria-labelledby="rekomendasi-title" data-test="recommendation-section" data-tour="list" x-show="! matching" x-transition.opacity.duration.400ms>
            {{-- Data beasiswa 2026-12-08: mentees profiled before the "Kampus & jurusan" step are asked once, in one tap. --}}
            @if (auth()->user()?->hasCompletedProfile() && (auth()->user()->campus_type === null || auth()->user()->study_field === null))
                <a href="{{ route('profiling', ['step' => array_search('study_field', \App\Services\ProfilingService::STEPS, true) + 1]) }}" wire:navigate class="mb-3 flex items-center gap-3 rounded-2xl border-2 border-brand-line bg-white px-4 py-3 text-sm text-zinc-700 hover:border-brand-teal/50" data-test="complete-campus">
                    <x-icons.app-icon name="academic-cap" class="size-5 shrink-0 text-brand-teal" />
                    <span class="min-w-0 flex-1"><span class="font-display font-bold text-brand-ink">{{ __('Isi kampus & jurusanmu') }}</span> {{ __('biar rekomendasinya lebih tepat.') }}</span>
                    <x-icons.app-icon name="chevron-right" class="size-4 shrink-0 text-zinc-400" />
                </a>
            @endif
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="rekomendasi-title" class="flex items-center gap-2 text-xl font-black text-brand-ink">
                    <span class="grid size-8 place-items-center rounded-xl sk-grad-sunrise text-brand-ink"><x-icons.app-icon name="sparkles" variant="s" class="size-4" /></span>
                    <x-edit.text key="ui:beasiswa.recommended.title" :default="__('Rekomendasi buatmu')" :label="__('Beasiswa: judul Rekomendasi')" />
                </h2>
                <a href="{{ route('profiling') }}" wire:navigate class="font-display text-sm font-extrabold text-brand-teal-deep hover:underline">{{ __('Ubah Profil Diri') }}</a>
            </div>
            <p class="mt-1 text-sm text-zinc-600"><x-edit.text key="ui:beasiswa.recommended.note" :default="__('Dicocokkan dari jenjang, IPK, usia, dan target studimu.')" :label="__('Beasiswa: catatan Rekomendasi')" /></p>

            {{-- Revisi 2026-12-06 malam (Farhan): a fresh random pick and layout on every visit, popping in each time. --}}
            <ul @class([
                'sk-rec-pop mt-3',
                'grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3' => $recommend_layout === 'grid',
                'grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 sm:[&>*:first-child]:col-span-2 sm:[&>*:first-child]:row-span-1' => $recommend_layout === 'spotlight',
                'flex snap-x gap-4 overflow-x-auto pb-3 [&>*]:w-[85%] [&>*]:shrink-0 [&>*]:snap-start sm:[&>*]:w-[46%] lg:[&>*]:w-[31%]' => $recommend_layout === 'carousel',
            ]) data-test="recommendation-grid" data-layout="{{ $recommend_layout }}" wire:key="rec-{{ implode('-', $recommended_ids) }}">
                @foreach ($recommended as $match)
                    <x-scholarships.pick-card :scholarship="$match['scholarship']" :recommended="$match['tier']" :tier-variant="$match['tier_variant']" :disabled="$at_limit" :just-moved="$just_moved === $match['scholarship']->id" :variants="$variants->get(\App\Models\Scholarship::nameKey($match['scholarship']->scholarship_name), [])" :selected-ids="$selected_ids">
                        <a href="{{ route('scholarships.show', $match['scholarship']) }}" wire:navigate class="font-display font-extrabold text-brand-teal-deep hover:underline">{{ __('Detail') }}</a>
                    </x-scholarships.pick-card>
                @endforeach
            </ul>

            <div class="mt-4">
                <livewire:feedback.match-rating context="rekomendasi" :key="'match-rating-rekomendasi'" />
            </div>
        </section>
    @elseif ($show_recommendations)
        {{-- QC 2026-12-06: every match is already in Pilihanku (or none fits yet): say so instead of showing nothing. --}}
        <section id="rekomendasi" class="flex flex-col gap-3 rounded-[22px] border-2 border-dashed border-brand-line bg-white/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between" data-test="recommendation-empty">
            <p class="text-sm text-zinc-600">{{ $mine->isNotEmpty() ? __('Yang paling pas buatmu udah ada di Pilihanku.') : __('Belum ada beasiswa baru yang pas sama profilmu.') }}</p>
            <div class="flex flex-wrap gap-2">
                <x-actions.button type="button" wire:click="showEverything" variant="teal" icon="academic-cap" class="max-sm:flex-1" data-test="recommendation-empty-all">{{ __('Lihat semua beasiswa') }}</x-actions.button>
                <x-actions.link-button :href="route('profiling')" wire:navigate variant="outline" icon="user-circle" class="max-sm:flex-1">{{ __('Perbarui profil') }}</x-actions.link-button>
            </div>
        </section>
    @endif

    @if ($can_match)
        <div x-show="matching" x-cloak x-transition.opacity data-test="matching-stage">
            <x-ui.matching :chips="$match_chips" :name="__('Semua beasiswa')" />
        </div>
    @endif

    {{-- Every other scholarship. --}}
    <section aria-labelledby="semua-title" data-test="all-section">
        <h2 id="semua-title" class="text-xl font-black text-brand-ink">
            {{ $filtering ? __('Hasil pencarian') : __('Semua beasiswa') }}
        </h2>

        @if ($scholarships->isEmpty())
            <x-ui.empty-state
                class="mt-3"
                :variant="filled($search) ? 'search' : ($filtering ? 'filter' : 'initial')"
                :icon="filled($search) ? 'magnifying-glass' : ($filtering ? 'funnel' : 'academic-cap')"
                :title="filled($search)
                    ? __('Yah, belum ketemu!')
                    : ($filtering ? __('Tidak ada hasil untuk filter ini') : ($mine->isNotEmpty() || $recommended->isNotEmpty() ? __('Semua beasiswa sudah tampil di atas') : ($others_beyond_profile ? __('Belum ada lagi yang pas sama profilmu') : __('Belum ada beasiswa yang tersedia'))))"
                :description="filled($search)
                    ? __('Coba gunakan kata kunci lain atau periksa kembali penulisan pencarianmu.')
                    : ($filtering
                        ? __('Coba ubah atau reset filter agar kamu bisa menemukan lebih banyak pilihan.')
                        : ($others_beyond_profile ? __('Intip semua beasiswa, siapa tahu ada yang tetap bisa kamu kejar.') : __('Katalog akan bertambah begitu admin menambahkan beasiswa. Cek lagi nanti ya.')))"
                data-test="scholarship-empty"
            >
                @if ($lacking !== [])
                    <x-actions.button type="button" variant="teal" icon="check" wire:click="checkAllRequirements" data-test="empty-check-all">{{ __('Centang lagi semua syarat') }}</x-actions.button>
                @endif
                @if ($filtering)
                    <x-actions.button type="button" variant="outline" icon="x-mark" wire:click="resetFilters">{{ __('Hapus filter') }}</x-actions.button>
                @elseif ($others_beyond_profile)
                    <x-actions.button type="button" variant="outline" icon="academic-cap" wire:click="showEverything" data-test="empty-show-everything">{{ __('Lihat semua beasiswa') }}</x-actions.button>
                @endif
            </x-ui.empty-state>
        @else
            <ul
                class="mt-3 grid gap-4 transition-opacity sm:grid-cols-2 lg:grid-cols-3"
                wire:loading.class="opacity-60"
                wire:target="search,level,scope,location,funding,toggleRequirement,checkAllRequirements,sort,include_closed,resetFilters,clearFilter,showEverything,applyProfileFilters"
                data-test="scholarship-grid"
            >
                @foreach ($scholarships as $scholarship)
                    <x-scholarships.pick-card :scholarship="$scholarship" :disabled="$at_limit || ! $scholarship->isSelectable()" :just-moved="$just_moved === $scholarship->id" :variants="$variants->get(\App\Models\Scholarship::nameKey($scholarship->scholarship_name), [])" :selected-ids="$selected_ids">
                        <a href="{{ route('scholarships.show', $scholarship) }}" wire:navigate class="font-display font-extrabold text-brand-teal-deep hover:underline">{{ __('Detail') }}</a>
                    </x-scholarships.pick-card>
                @endforeach
            </ul>

            <div class="mt-4">
                {{ $scholarships->links() }}
            </div>
        @endif

        {{-- Revisi 2026-12-05: cards may show the organiser logo, so the page always says what it means. --}}
        <x-ui.disclaimer class="mt-4" :text="__('Logo untuk identifikasi. Skular tidak berafiliasi dengan penyelenggara.')" align="start" data-test="scholarship-logo-disclaimer" />
    </section>

    {{-- Onboarding coach marks for this page (opens once; replay from /panduan). --}}
    <livewire:onboarding.product-tour tour="scholarships" />
</div>
