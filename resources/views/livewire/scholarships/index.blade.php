{{-- Info Beasiswa (App\Livewire\Scholarships\Index): the first page after sign-up. "Cari beasiswa yang cocok untukku" card (or "Lihat rekomendasiku" once profiled), large filters with "Hapus filter", and the scholarship grid. --}}
@php
    $has_search = filled($search);
    $has_filters = filled($level) || filled($scope) || filled($location) || $include_closed;
@endphp

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <x-ui.section-heading
        :eyebrow="__('Eksplor beasiswa')"
        eyebrow-icon="magnifying-glass"
        level="1"
        :title="__('Semua Beasiswa')"
        :description="__('Kepoin peluang beasiswa yang lagi buka, lalu masukin ke daftar targetmu!')"
    >
        <x-ui.pill :variant="$at_limit ? 'warning' : 'success'" icon="academic-cap" data-test="selection-count">
            {{ __(':count dari :max beasiswa dipilih', ['count' => $selected_count, 'max' => $max_selections]) }}
        </x-ui.pill>

        <x-actions.link-button :href="route('scholarships.tracker')" wire:navigate variant="outline" icon="document-arrow-up">
            {{ __('Beasiswa Saya') }}
        </x-actions.link-button>
    </x-ui.section-heading>

    @if ($at_limit)
        <x-feedback.callout variant="warning" :heading="__('Kuota pilihan penuh')" data-test="limit-callout">
            {{ __('Kamu sudah memilih :max beasiswa. Selesaikan atau hapus salah satu dulu sebelum menambah yang baru.', ['max' => $max_selections]) }}
        </x-feedback.callout>
    @endif

    @if (! $has_profile)
        <section class="sk-rise rounded-4xl border-2 border-brand-teal/25 bg-white p-6 shadow-soft sm:p-8 dark:bg-zinc-800/60" data-tour="match-cta" data-test="match-cta">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-4">
                    <x-ui.icon-badge icon="sparkles" tone="amber" size="lg" solid />

                    <div class="max-w-xl">
                        <h2 class="text-xl font-extrabold text-zinc-900 sm:text-2xl dark:text-white">{{ __('Bingung pilih yang mana?') }}</h2>
                        <p class="mt-2 text-base leading-relaxed text-zinc-700 dark:text-zinc-300">
                            {{ __('Jawab beberapa pertanyaan singkat, nanti Skular carikan beasiswa yang paling cocok untukmu.') }}
                        </p>
                    </div>
                </div>

                <x-actions.button
                    type="button"
                    size="lg"
                    icon-trailing="arrow-right"
                    wire:click="findMatches"
                    class="w-full shrink-0 sm:w-auto"
                    data-test="find-matches"
                >
                    {{ __('Cari beasiswa yang cocok untukku') }}
                </x-actions.button>
            </div>
        </section>
    @else
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-brand-teal/15 bg-white px-5 py-4 dark:bg-zinc-800/60" data-tour="match-cta" data-test="my-recommendations">
            <p class="text-base text-zinc-700 dark:text-zinc-300">{{ __('Skular sudah mencarikan beasiswa yang cocok dengan profilmu.') }}</p>

            <x-actions.button type="button" size="lg" variant="outline" icon="sparkles" wire:click="findMatches">
                {{ __('Lihat rekomendasiku') }}
            </x-actions.button>
        </div>
    @endif

    <x-ui.card variant="teal" class="flex flex-col gap-4" data-tour="scholarship-filters">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <x-ui.icon-badge icon="funnel" tone="teal" size="sm" />
                <p class="text-base font-bold text-zinc-900 dark:text-white">{{ __('Filter & pencarian') }}</p>
            </div>

            @if ($has_search || $has_filters)
                <x-actions.button type="button" variant="outline" icon="x-mark" wire:click="resetFilters" class="min-h-11" data-test="clear-filters">
                    {{ __('Hapus filter') }}
                </x-actions.button>
            @endif
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <label class="flex flex-col gap-1.5 lg:col-span-2">
                <span class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">{{ __('Cari') }}</span>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Nama beasiswa atau institusi...') }}"
                    class="block h-12 w-full rounded-xl border border-zinc-300 bg-white px-4 text-base text-zinc-800 focus:outline-hidden focus:ring-2 focus:ring-accent dark:border-zinc-600 dark:bg-white/10 dark:text-zinc-200"
                    data-test="search-input"
                >
            </label>

            <label class="flex flex-col gap-1.5">
                <span class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">{{ __('Jenjang') }}</span>
                <select wire:model.live="level" class="block h-12 w-full rounded-xl border border-zinc-300 bg-white px-4 text-base text-zinc-800 focus:outline-hidden focus:ring-2 focus:ring-accent dark:border-zinc-600 dark:bg-white/10 dark:text-zinc-200">
                    <option value="">{{ __('Semua jenjang') }}</option>
                    @foreach ($levels as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </select>
            </label>

            <label class="flex flex-col gap-1.5">
                <span class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">{{ __('Cakupan') }}</span>
                <select wire:model.live="scope" class="block h-12 w-full rounded-xl border border-zinc-300 bg-white px-4 text-base text-zinc-800 focus:outline-hidden focus:ring-2 focus:ring-accent dark:border-zinc-600 dark:bg-white/10 dark:text-zinc-200">
                    <option value="">{{ __('Semua cakupan') }}</option>
                    @foreach ($scopes as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </select>
            </label>

            <label class="flex flex-col gap-1.5">
                <span class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">{{ __('Lokasi') }}</span>
                <select wire:model.live="location" class="block h-12 w-full rounded-xl border border-zinc-300 bg-white px-4 text-base text-zinc-800 focus:outline-hidden focus:ring-2 focus:ring-accent dark:border-zinc-600 dark:bg-white/10 dark:text-zinc-200">
                    <option value="">{{ __('Semua lokasi') }}</option>
                    @foreach ($locations as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
            </label>

            <label class="flex flex-col gap-1.5">
                <span class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">{{ __('Urutkan') }}</span>
                <select wire:model.live="sort" class="block h-12 w-full rounded-xl border border-zinc-300 bg-white px-4 text-base text-zinc-800 focus:outline-hidden focus:ring-2 focus:ring-accent dark:border-zinc-600 dark:bg-white/10 dark:text-zinc-200">
                    <option value="deadline">{{ __('Deadline terdekat') }}</option>
                    <option value="name">{{ __('Nama A-Z') }}</option>
                </select>
            </label>

            <label class="flex min-h-11 cursor-pointer items-center gap-3 self-end sm:col-span-2">
                <input type="checkbox" wire:model.live="include_closed" class="size-5 rounded border-zinc-300 text-brand-teal focus:ring-brand-teal">
                <span class="text-base text-zinc-700 dark:text-zinc-300">{{ __('Tampilkan yang sudah ditutup') }}</span>
            </label>
        </div>

        <div class="min-h-5">
            <x-loading.inline loading="scholarship.search" target="search,level,scope,location,sort,include_closed,resetFilters" />
        </div>
    </x-ui.card>

    @if ($scholarships->isEmpty())
        <x-ui.empty-state
            :variant="$has_search ? 'search' : ($has_filters ? 'filter' : 'initial')"
            :icon="$has_search ? 'magnifying-glass' : ($has_filters ? 'funnel' : 'academic-cap')"
            :title="$has_search
                ? __('Yah, belum ketemu!')
                : ($has_filters ? __('Tidak ada hasil untuk filter ini') : __('Belum ada beasiswa yang tersedia'))"
            :description="$has_search
                ? __('Coba gunakan kata kunci lain atau periksa kembali penulisan pencarianmu.')
                : ($has_filters
                    ? __('Coba ubah atau reset filter agar kamu bisa menemukan lebih banyak pilihan.')
                    : __('Katalog akan terisi begitu admin menambahkan beasiswa. Cek lagi nanti ya.'))"
            data-test="scholarship-empty"
        >
            @if ($has_search || $has_filters)
                <x-actions.button type="button" variant="outline" icon="x-mark" wire:click="resetFilters">
                    {{ __('Hapus filter') }}
                </x-actions.button>
            @endif
        </x-ui.empty-state>
    @else
        <div
            class="grid gap-4 transition-opacity sm:grid-cols-2 lg:grid-cols-3"
            wire:loading.class="opacity-60"
            wire:target="search,level,scope,location,sort,include_closed,resetFilters"
            data-test="scholarship-grid"
        >
            @foreach ($scholarships as $scholarship)
                @php
                    $is_selected = in_array($scholarship->id, $selected_ids, true);
                    $is_open = $scholarship->isOpen();
                    $days = $scholarship->daysRemaining();
                    $urgent = $is_open && $days !== null && $days <= 7;
                @endphp

                <x-ui.card :variant="$is_selected ? 'mint' : 'plain'" hover class="flex h-full flex-col gap-4" data-test="scholarship-card">
                    <div class="relative -mx-6 -mt-6 aspect-2/1 overflow-hidden rounded-t-3xl">
                        <x-scholarship.card-image :url="$scholarship->image_url" :muted="! $is_open" />

                        <div class="absolute top-3 right-3 flex flex-wrap justify-end gap-2">
                            @if ($is_selected)
                                <x-ui.pill variant="success" icon="check-badge">{{ __('Dipilih') }}</x-ui.pill>
                            @elseif (! $is_open)
                                <x-ui.pill variant="warning">{{ __('Ditutup') }}</x-ui.pill>
                            @elseif ($urgent)
                                <x-ui.pill variant="danger" icon="fire">{{ __(':days hari lagi', ['days' => $days]) }}</x-ui.pill>
                            @endif
                        </div>
                    </div>

                    <div class="flex-1">
                        <h3 class="text-base font-bold break-words text-zinc-900 dark:text-white">{{ $scholarship->scholarship_name }}</h3>
                        @if (filled($scholarship->institution))
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $scholarship->institution }}</p>
                        @endif

                        <div class="mt-3 flex flex-wrap gap-2">
                            <x-ui.pill>{{ $scholarship->level->label() }}</x-ui.pill>

                            @if ($scholarship->scope)
                                <x-ui.pill :icon="$scholarship->scope->isStudyDestination() ? 'globe-alt' : 'banknotes'">{{ $scholarship->scope->label() }}</x-ui.pill>
                            @endif

                            @if ($scholarship->location)
                                <x-ui.pill icon="map-pin">{{ $scholarship->location }}</x-ui.pill>
                            @endif
                        </div>

                        @if ($scholarship->hasKeyBenefits())
                            <ul class="mt-3 flex flex-col gap-1.5">
                                @foreach (array_slice($scholarship->keyBenefits(), 0, 2) as $benefit)
                                    <li class="flex items-start gap-2 text-xs text-zinc-600 dark:text-zinc-300">
                                        <x-icons.app-icon name="gift" class="mt-0.5 size-3.5 shrink-0 text-brand-orange" />
                                        <span>{{ $benefit }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="flex items-center justify-between gap-2 border-t border-brand-teal/10 pt-3 dark:border-white/10">
                        <div class="text-xs">
                            <p class="font-semibold tracking-wide text-zinc-400 uppercase dark:text-zinc-500">{{ __('Tutup') }}</p>
                            <p class="font-bold text-zinc-700 dark:text-zinc-200">
                                {{ $scholarship->closing_date?->translatedFormat('d M Y') ?? __('Belum ditentukan') }}
                            </p>
                        </div>

                        <x-actions.link-button :href="route('scholarships.show', $scholarship)" wire:navigate size="sm" variant="outline" iconTrailing="arrow-right">
                            {{ __('Lihat Detail') }}
                        </x-actions.link-button>
                    </div>
                </x-ui.card>
            @endforeach
        </div>

        <div>
            {{ $scholarships->links() }}
        </div>
    @endif

    {{-- Onboarding coach marks for this page (opens once; replay from /panduan). --}}
    <livewire:onboarding.product-tour tour="scholarships" />
</div>
