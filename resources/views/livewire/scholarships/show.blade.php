{{-- Scholarship detail (App\Livewire\Scholarships\Show), revisi 2026-12-05: a visual board instead of a text page.
     1. Hero: card image, name, benefit line, deadline ring and the add/continue button.
     2. "Sekilas": big tiles (pendanaan, jenjang, cakupan, kuota, dibuka/ditutup).
     3. Syarat Pendaftar (right under the hero): requirement chips grouped (tes, dokumen, seleksi) plus IPK/usia/SKTM tiles.
     4. Tahapan seleksi: the special steps (team or AI, shown the same) as a timeline.
     Then the match reasons, benefits, values, note and "Informasi Tidak Akurat?".
     Masukan mentee 2026-12-06: "Syarat Berkas" moved to the bottom, folded; the match shows only after "Cek kecocokan"
     with the matching animation; test chips lead to Latihan.
     2 halaman (keputusan Farhan 2026-12-08): this is page 1, "Info beasiswa" (the landing page of one scholarship:
     general info, requirements, stages, the berkas the AI found, the material video). Everything the mentee does
     (ticking berkas, submitting, reporting results) happens on page 2, the steps on Daftar. --}}
@php
    $days = $scholarship->daysRemaining();
    $is_open = $scholarship->isOpen();
    // Keputusan Farhan 2026-12-09: a closed cycle is "Belum dibuka" (greyed) and can still be chosen to prepare early.
    $is_lit = $scholarship->windowState()['state'] === 'open';
    $waits_next_cycle = $scholarship->hasClosedThisCycle();
    $can_pick = $scholarship->isSelectable();
    $urgent = $is_open && $days !== null && $days <= 14;
    $benefit = $scholarship->benefitLine();
    $total_days = ($scholarship->opening_date && $scholarship->closing_date) ? max(1, (int) $scholarship->opening_date->diffInDays($scholarship->closing_date)) : null;
    $time_left = ($total_days !== null && $days !== null) ? (int) round(min(1, $days / $total_days) * 100) : null;
    $tiles = array_filter([
        ['icon' => 'banknotes', 'label' => __('Pendanaan'), 'value' => $funding['amount'] ?? $scholarship->funding_type?->label(), 'tone' => 'leaf'],
        ['icon' => 'academic-cap', 'label' => __('Jenjang'), 'value' => $scholarship->level->label(), 'tone' => 'ocean'],
        ['icon' => 'globe-alt', 'label' => __('Cakupan'), 'value' => $scholarship->scope?->isStudyDestination() ? $scholarship->scope->label() : null, 'tone' => 'mist'],
        ['icon' => 'map-pin', 'label' => __('Lokasi'), 'value' => $scholarship->location, 'tone' => 'dawn'],
        ['icon' => 'users', 'label' => __('Perkiraan kuota'), 'value' => $scholarship->estimated_quota ? number_format($scholarship->estimated_quota, 0, ',', '.') : null, 'tone' => 'coral'],
        ['icon' => 'calendar-days', 'label' => __('Dibuka'), 'value' => $scholarship->opening_date?->translatedFormat('d M Y'), 'tone' => 'sunrise'],
    ], fn (array $tile): bool => filled($tile['value']));
    $requirement_groups = collect($scholarship->requirements())->groupBy(fn ($tag): string => $tag->group());
@endphp

<div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <x-actions.link-button :href="route('scholarships.index')" wire:navigate variant="ghost" icon="arrow-left">
            {{ __('Semua Beasiswa') }}
        </x-actions.link-button>

        <x-actions.link-button :href="route('dashboard')" wire:navigate variant="ghost" iconTrailing="arrow-right">
            {{ __('Daftar') }}
        </x-actions.link-button>
    </div>

    <section class="sk-grad-ocean sk-text-lift relative overflow-hidden rounded-[28px] text-white shadow-[0_6px_0_var(--color-brand-teal-deep)]" data-test="scholarship-detail" @if (blank($scholarship->logo_path) && filled($scholarship->link)) wire:init="loadLogo" @endif>
        {{-- Revisi 2026-12-06: the banner shows the scholarship logo (rule 10: identification only) when there is one. --}}
        <div class="relative h-36 overflow-hidden sm:h-44">
            <x-scholarship.card-image :url="$scholarship->image_url" :logo="$scholarship->logo_url" :alt="$scholarship->scholarship_name" :muted="! $is_lit" />
            @if (blank($scholarship->logo_url))
                <span class="absolute inset-0 bg-brand-teal-deep/30" aria-hidden="true"></span>
            @endif
            <div class="absolute top-4 left-4 flex flex-wrap gap-1.5">
                <span @class(['rounded-full px-3 py-1 font-display text-xs font-extrabold', 'bg-brand-gold text-brand-ink' => $is_lit, 'bg-white/85 text-brand-ink' => ! $is_lit]) data-test="openness">{{ $scholarship->opennessLabel() }}</span>
                @if ($urgent)
                    <span class="inline-flex items-center gap-1 rounded-full bg-coral px-3 py-1 font-display text-xs font-extrabold text-white"><x-icons.app-icon name="fire" class="size-3.5" />{{ __(':count hari lagi', ['count' => $days]) }}</span>
                @endif
            </div>
        </div>

        <div class="relative flex flex-col gap-5 p-6 sm:flex-row sm:items-end sm:justify-between sm:p-8">
            <div class="min-w-0">
                @if (filled($scholarship->logo_url))
                    {{-- Keputusan Farhan 2026-12-05: the organiser logo only identifies the scholarship, always with the note below. --}}
                    <span class="mb-3 grid size-14 place-items-center overflow-hidden rounded-2xl bg-white p-1.5 shadow-sm">
                        <img src="{{ $scholarship->logo_url }}" alt="{{ __('Logo :name', ['name' => $scholarship->scholarship_name]) }}" width="256" height="256" class="max-h-full max-w-full object-contain" onerror="this.parentElement.hidden = true" data-test="detail-logo">
                    </span>
                @endif
                <h1 class="text-[1.75rem] leading-tight font-black break-words sm:text-4xl">{{ $scholarship->scholarship_name }}</h1>
                @if (filled($scholarship->institution))
                    <p class="mt-1 text-sm text-white/80">{{ $scholarship->institution }}</p>
                @endif
                @if (filled($scholarship->logo_url))
                    <p class="mt-1 text-xs text-white/70" data-test="scholarship-logo-note">{{ __('Logo untuk identifikasi. Skular tidak berafiliasi dengan penyelenggara.') }}</p>
                @endif
                @if ($benefit)
                    <p class="mt-3 inline-flex items-center gap-2 rounded-2xl bg-white/15 px-3.5 py-2 font-display text-base font-extrabold text-brand-gold" data-test="detail-benefit">
                        <x-icons.app-icon name="gift" class="size-5" />{{ $benefit }}
                    </p>
                @endif
            </div>

            <div class="flex shrink-0 items-center gap-3 rounded-[22px] bg-white/12 px-4 py-3" data-test="deadline-ring">
                <x-ui.ring-progress :value="$waits_next_cycle ? 0 : ($time_left ?? ($is_open ? 100 : 0))" :size="64" :stroke="7" tone="gold" :label="__('Sisa waktu pendaftaran')">
                    <span class="num text-sm font-black text-white">{{ $waits_next_cycle ? '-' : ($days ?? '-') }}</span>
                </x-ui.ring-progress>
                <div>
                    @if ($waits_next_cycle)
                        <p class="font-display text-xs font-bold text-white/75">{{ __('Belum dibuka') }}</p>
                        <p class="font-display text-sm font-extrabold" data-test="next-cycle">{{ $scholarship->windowLabel() }}</p>
                        <p class="text-xs text-white/75">{{ __('Siapkan dari sekarang') }}</p>
                    @else
                        <p class="font-display text-xs font-bold text-white/75">{{ __('Ditutup') }}</p>
                        <p class="font-display text-sm font-extrabold">{{ $scholarship->closing_date?->translatedFormat('d M Y') ?? __('Belum ditentukan') }}</p>
                        <p class="text-xs text-white/75">{{ $days === null ? __('tanpa tenggat') : __(':days hari lagi', ['days' => $days]) }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="relative flex flex-col gap-3 border-t border-white/15 px-6 py-5 sm:px-8">
            @if ($application)
                <x-feedback.callout variant="success" :heading="__('Beasiswa ini sudah ada di Pilihanku')" data-test="already-selected">
                    {{ __('Status: :status. Lanjutkan persiapannya di Daftar.', ['status' => $application->status->label()]) }}
                </x-feedback.callout>
            @endif

            @error('selection')
                <x-feedback.callout variant="warning" :heading="__('Tidak bisa ditambahkan')" data-test="selection-error">
                    {{ $message }}
                </x-feedback.callout>
            @enderror

            <div class="flex flex-wrap items-center gap-3">
                @if ($application)
                    {{-- 2 halaman (2026-12-08): page 1 informs, the steps live on Daftar. --}}
                    <x-actions.button type="button" icon="academic-cap" wire:click="study" data-test="study-scholarship">
                        {{ __('Buka langkahnya') }}
                    </x-actions.button>
                @elseif (! $can_pick)
                    <x-actions.button type="button" disabled icon="lock-closed">
                        {{ __('Pendaftaran ditutup') }}
                    </x-actions.button>
                @elseif ($at_limit)
                    <x-actions.button type="button" disabled icon="lock-closed" data-test="limit-reached">
                        {{ __('Kuota :count beasiswa penuh', ['count' => $max_selections]) }}
                    </x-actions.button>
                    {{-- Restricted -> solusi: free a slot or get more with Pro. --}}
                    <x-actions.link-button variant="outline" :href="route('scholarships.index').'#pilihanku-title'" wire:navigate data-test="limit-manage">{{ __('Kelola pilihan') }}</x-actions.link-button>
                    @if (config('pricing.enabled'))
                        <x-actions.link-button variant="outline" icon="sparkles" :href="route('premium')" wire:navigate data-test="limit-pro">{{ __('Tambah slot dengan Pro') }}</x-actions.link-button>
                    @endif
                @else
                    <x-actions.button type="button" icon="academic-cap" wire:click="study" data-test="study-scholarship">
                        {{ __('Pelajari') }}
                    </x-actions.button>
                    <x-actions.button type="button" variant="outline" icon="plus" wire:click="addToSelection" loading="scholarship.save" data-test="add-selection">
                        {{ __('Masukkan ke Pilihanku') }}
                    </x-actions.button>
                    <span class="text-xs text-white/80">{{ __('Sisa :count slot pilihan.', ['count' => $remaining_slots]) }}</span>
                @endif

                @if ($viewable_files !== [])
                    {{-- Permintaan Farhan 2026-12-09: the booklet opens on this page (viewer sheet below). --}}
                    <button type="button" x-data x-on:click="$dispatch('booklet-open', @js(['url' => route('scholarships.file', [$scholarship, $viewable_files[0]['key']]), 'title' => $viewable_files[0]['title'], 'source' => $viewable_files[0]['url']]))" data-sfx="select" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2 font-display text-sm font-extrabold text-brand-ink transition hover:bg-white/90" data-test="read-booklet">
                        <x-icons.app-icon name="book-open" class="size-4" />
                        {{ __('Baca booklet') }}
                    </button>
                @endif

                @if (filled($scholarship->link))
                    <a href="{{ route('scholarships.official', $scholarship) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl border-2 border-white/40 px-4 py-2 font-display text-sm font-extrabold text-white transition hover:bg-white/10">
                        <x-icons.app-icon name="arrow-up-right" class="size-4" />
                        {{ __('Situs resmi') }}
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- Syarat Pendaftar (masukan mentee 2026-12-06): its own clearly named section right under the hero, so
         mentees see who may apply before anything else. --}}
    <x-ui.card id="syarat-pendaftar" class="flex scroll-mt-24 flex-col gap-4 border-2 border-brand-orange/40" data-test="requirements">
        <div class="flex items-center gap-3">
            <x-ui.icon-badge icon="clipboard-document-check" tone="peach" />
            <div>
                <h2 class="text-lg font-black text-brand-ink">{{ __('Syarat Pendaftar') }}</h2>
                <p class="text-sm text-zinc-600">{{ __('Siapa yang boleh daftar beasiswa ini.') }}</p>
            </div>
        </div>

        <dl class="grid grid-cols-3 gap-2.5">
            <div class="rounded-2xl bg-brand-cream px-3 py-3 text-center">
                <dt class="text-xs text-zinc-500">{{ __('IPK minimum') }}</dt>
                <dd class="num mt-0.5 font-display text-lg font-black text-brand-ink">{{ $scholarship->minimumGpa() === null ? __('Tidak ada') : number_format($scholarship->minimumGpa(), 2) }}</dd>
            </div>
            <div class="rounded-2xl bg-brand-cream px-3 py-3 text-center">
                <dt class="text-xs text-zinc-500">{{ __('Usia maksimal') }}</dt>
                <dd class="num mt-0.5 font-display text-lg font-black text-brand-ink">{{ $scholarship->maximum_age === null ? __('Tidak ada') : __(':age th', ['age' => $scholarship->maximum_age]) }}</dd>
            </div>
            <div class="rounded-2xl bg-brand-cream px-3 py-3 text-center">
                <dt class="text-xs text-zinc-500">{{ __('Wajib SKTM/KHI') }}</dt>
                <dd class="mt-0.5 font-display text-lg font-black text-brand-ink">{{ $scholarship->sktm_require ? __('Ya') : __('Tidak') }}</dd>
            </div>
        </dl>
        @if ($scholarship->semesterLabel() !== null)
            <p class="text-sm text-zinc-600" data-test="semester-requirement">{{ __('Untuk mahasiswa :range', ['range' => $scholarship->semesterLabel()]) }}</p>
        @endif
        {{-- Revisi 2026-12-10: the other limits matching uses, one short line each. --}}
        @if ($scholarship->schoolGradeLabel() !== null)
            <p class="text-sm text-zinc-600" data-test="grade-requirement">{{ __('Untuk :grade', ['grade' => $scholarship->schoolGradeLabel()]) }}</p>
        @endif
        @if ($scholarship->gender !== null)
            <p class="text-sm text-zinc-600" data-test="gender-requirement">{{ __('Khusus :gender', ['gender' => mb_strtolower($scholarship->gender->getLabel())]) }}</p>
        @endif
        @if ($scholarship->languageMinimums() !== [])
            <p class="text-sm text-zinc-600" data-test="language-requirement">{{ __('Skor bahasa minimal :scores', ['scores' => \App\Support\LanguageScore::line($scholarship->languageMinimums())]) }}</p>
        @endif
        @if ($scholarship->specialGroups() !== [])
            <p class="text-sm text-zinc-600" data-test="group-requirement">{{ __('Khusus :groups', ['groups' => implode(' atau ', array_map(fn ($group) => $group->label(), $scholarship->specialGroups()))]) }}</p>
        @endif
        {{-- Permintaan Farhan 2026-12-11: destination country, regional limit, double funding, disability lane. --}}
        @if ($scholarship->destinationCountries() !== [])
            <p class="text-sm text-zinc-600" data-test="country-requirement">{{ __('Kuliahnya di :countries', ['countries' => implode(', ', $scholarship->destinationCountries())]) }}</p>
        @endif
        @if ($scholarship->provinceList() !== [])
            <p class="text-sm text-zinc-600" data-test="province-requirement">{{ __('Khusus warga :provinces', ['provinces' => implode(', ', $scholarship->provinceList())]) }}</p>
        @endif
        @if ($scholarship->double_funding !== null)
            <p class="text-sm text-zinc-600" data-test="double-funding">{{ __($scholarship->double_funding->line()) }}</p>
        @endif
        @if ($scholarship->disability_lane)
            <p class="text-sm text-zinc-600" data-test="disability-lane">{{ __('Ada jalur atau kuota khusus penyandang disabilitas.') }}</p>
        @endif

        @foreach ($requirement_groups as $group => $tags)
            <div>
                <p class="font-display text-xs font-bold text-zinc-500">{{ $group }}</p>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                    @foreach ($tags as $tag)
                        @if ($tag->isTest())
                            {{-- Revisi 2026-12-06: a test requirement leads straight to Latihan. --}}
                            <a href="{{ route('practice.index') }}" wire:navigate class="inline-flex items-center gap-1 rounded-full bg-honey-soft px-3 py-1 font-display text-[0.8125rem] font-bold text-honey-ink transition hover:-translate-y-0.5" data-test="test-to-practice">
                                <x-icons.app-icon name="pencil-square" class="size-3.5" />{{ $tag->label() }} · {{ __('Latihan') }}
                                <x-icons.app-icon name="arrow-right" class="size-3" />
                            </a>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full bg-sky-soft px-3 py-1 font-display text-[0.8125rem] font-bold text-sky-ink"><x-icons.app-icon name="check" class="size-3.5" />{{ $tag->label() }}</span>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach

        {{-- Keputusan Farhan 2026-12-08: every value the AI filled names its source (folded, minimize by default). --}}
        @php $field_sources = $scholarship->fieldSourceRows(); @endphp
        @if ($field_sources !== [])
            <x-ui.fold :title="__('Sumber syarat ini')" icon="link" tone="mist" data-test="field-sources">
                <ul class="space-y-1.5 text-sm text-zinc-700">
                    @foreach ($field_sources as $row)
                        <li class="flex flex-wrap items-baseline gap-x-2" data-test="field-source">
                            <span class="font-display text-xs font-bold text-zinc-500">{{ $row['label'] }}</span>
                            @if ($row['url'])
                                <a href="{{ $row['url'] }}" target="_blank" rel="noopener noreferrer" class="font-bold text-brand-teal-deep underline">{{ parse_url($row['url'], PHP_URL_HOST) }}</a>
                                @if ($row['quote'])
                                    <span class="w-full text-xs italic text-zinc-500">"{{ $row['quote'] }}"</span>
                                @endif
                            @else
                                <span class="text-xs text-zinc-500">{{ __('Info umum, cek ulang di situs resmi') }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-ui.fold>
        @endif

        @if ($scholarship->verification_date)
            <p class="text-xs text-zinc-500">{{ __('Tanggal verifikasi: :date', ['date' => $scholarship->verification_date->translatedFormat('d M Y')]) }}</p>
        @endif
        {{-- The "Cek Syarat" step of the path (Langkah v2), done with one tap here or by checking the match. --}}
        @if ($application)
            <div class="flex flex-wrap items-center gap-3 border-t border-brand-line pt-4" data-test="requirements-read">
                @if ($application->requirements_read_at)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-leaf-soft px-3 py-1.5 font-display text-sm font-extrabold text-leaf-ink"><x-icons.app-icon name="check-badge" variant="s" class="size-4" />{{ __('Kecocokan sudah dicek') }}</span>
                    <a href="{{ route('dashboard', ['jalur' => $application->id]) }}#langkah-berkas" wire:navigate class="font-display text-sm font-extrabold text-brand-teal-deep hover:underline">{{ __('Lanjut ke berkas') }}</a>
                @else
                    <x-actions.button type="button" wire:click="markRequirementsRead" icon="check" data-sfx="check" data-test="requirements-read-button">{{ __('Oke, syaratnya sudah kucek') }}</x-actions.button>
                @endif
            </div>
        @endif
    </x-ui.card>


    <x-scholarship.community :signals="$community" />

    {{-- Sekilas: the facts as big tiles. --}}
    @if ($tiles !== [])
        <section aria-label="{{ __('Sekilas') }}" class="grid grid-cols-2 gap-3 sm:grid-cols-3" data-test="detail-tiles">
            @foreach ($tiles as $tile)
                {{-- QC mobile 2026-12-06: on phones the icon sits above the text so long values wrap instead of "Luar N...". --}}
                <div class="sk-card flex flex-col items-start gap-2 border border-brand-line bg-white p-3.5 sm:flex-row sm:items-center sm:gap-3 sm:p-4">
                    <span @class(['grid size-10 shrink-0 place-items-center rounded-2xl sm:size-12', 'sk-grad-'.$tile['tone'], 'text-white' => ! in_array($tile['tone'], ['sunrise', 'mist', 'dawn'], true), 'text-brand-ink' => in_array($tile['tone'], ['sunrise', 'mist', 'dawn'], true)])>
                        <x-icons.app-icon :name="$tile['icon']" class="size-6" />
                    </span>
                    <div class="min-w-0">
                        <p class="font-display text-xs font-bold text-zinc-500">{{ $tile['label'] }}</p>
                        <p class="font-display text-[15px] leading-snug font-extrabold break-words text-brand-ink sm:text-base">{{ $tile['value'] }}</p>
                    </div>
                </div>
            @endforeach
        </section>
    @endif


    {{-- Besaran dana (permintaan Farhan 2026-12-09): the exact total, a range or an estimate when known, else only the
         funding type; each item with its source and how many independent sites state the amount. --}}
    @if ($funding !== null || $funding_items !== [])
        @php
            $funding_kind = [
                'exact' => __('Angka pasti'),
                'range' => __('Kisaran'),
                'around' => __('Perkiraan'),
                'item' => __('Komponen utama'),
            ][$funding['kind'] ?? ''] ?? null;
            $funding_old = ($funding['year'] ?? null) !== null && $funding['year'] < now()->year;
        @endphp
        <x-ui.card id="besaran-dana" class="flex scroll-mt-24 flex-col gap-4" data-test="funding-card">
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.icon-badge icon="banknotes" tone="leaf" />
                <h2 class="text-lg font-black text-brand-ink">{{ __('Besaran dana') }}</h2>
                @if (($funding['year'] ?? null) !== null)
                    <span @class(['rounded-full px-2.5 py-0.5 font-display text-xs font-extrabold', 'bg-honey-soft text-honey-ink' => $funding_old, 'bg-leaf-soft text-leaf-ink' => ! $funding_old]) data-test="funding-year">
                        {{ $funding_old ? __('Data :year', ['year' => $funding['year']]) : $funding['year'] }}
                    </span>
                @endif
            </div>

            <div class="flex flex-col gap-1">
                @if (filled($funding['amount'] ?? null))
                    <p class="num font-display text-3xl font-black text-brand-ink sm:text-4xl" data-test="funding-amount">{{ $funding['amount'] }}</p>
                    <p class="text-sm text-zinc-600">
                        @if ($funding_kind)
                            <span class="font-display font-extrabold text-leaf-ink">{{ $funding_kind }}</span>
                        @endif
                        @if (filled($funding['basis']))
                            · {{ $funding['basis'] }}
                        @endif
                    </p>
                @elseif (filled($funding['label'] ?? null))
                    <p class="font-display text-2xl font-black text-brand-ink" data-test="funding-amount">{{ $funding['label'] }}</p>
                    <p class="text-sm text-zinc-500">{{ __('Nominal belum diumumkan penyelenggara.') }}</p>
                @endif
            </div>

            @if ($funding_items !== [])
                <ul class="divide-y divide-brand-line rounded-[18px] border-2 border-brand-line bg-white" data-test="funding-items">
                    @foreach ($funding_items as $funding_item)
                        <li class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1 px-4 py-3">
                            <div class="min-w-0 flex-1">
                                <p class="font-display text-sm font-extrabold text-brand-ink">{{ $funding_item['label'] }}</p>
                                @if (filled($funding_item['note']))
                                    <p class="text-xs text-zinc-500">{{ $funding_item['note'] }}</p>
                                @endif
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                @if (filled($funding_item['value']))
                                    <p class="num font-display text-sm font-black text-leaf-ink">{{ $funding_item['value'] }}</p>
                                @endif
                                @if (filled($funding_item['source_url']))
                                    <a href="{{ $funding_item['source_url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] font-bold text-brand-teal-deep underline" data-test="funding-source">
                                        {{ $funding_item['confirmations'] >= 2 ? __(':count sumber sepakat', ['count' => $funding_item['confirmations']]) : __('Sumber') }}
                                        <x-icons.app-icon name="arrow-up-right" class="size-3" />
                                    </a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            <p class="text-xs text-zinc-500">{{ __('Cek ulang angka di situs resmi sebelum daftar.') }}</p>
        </x-ui.card>
    @endif

    {{-- Tahapan seleksi: special steps; a scholarship still being studied says when they appear. --}}
    @if ($scholarship->steps->isNotEmpty())
        <x-ui.card id="tahapan-seleksi" class="flex scroll-mt-24 flex-col gap-4" data-test="detail-steps">
            <div class="flex items-center gap-3">
                <x-ui.icon-badge icon="map" tone="teal" />
                <h2 class="text-lg font-black text-brand-ink">{{ __('Tahapan seleksi') }}</h2>
            </div>
            <ol class="relative space-y-4 border-s-2 border-dashed border-brand-line ps-6">
                @foreach ($scholarship->steps as $step)
                    <li class="relative">
                        <span class="sk-grad-ocean absolute top-0 -left-[37px] grid size-6 place-items-center rounded-full text-white ring-4 ring-white"><span class="num font-display text-xs font-black">{{ $loop->iteration }}</span></span>
                        <p class="font-display text-[0.9375rem] font-extrabold text-brand-ink">
                            {{ $step->title }}
                            @if ($step->happensAfterSubmit())
                                <span class="ms-1 inline-block rounded-full bg-sky-soft px-2 py-0.5 align-middle font-display text-[0.6875rem] font-extrabold text-sky-ink" data-test="stage-after-submit">{{ __('Setelah kirim') }}</span>
                            @endif
                        </p>
                        @if ($step->timing)
                            <p class="text-xs text-zinc-500">{{ $step->timing }}</p>
                        @endif
                        @if ($step->body)
                            <x-ui.more :text="$step->body" class="mt-0.5 text-sm text-zinc-700" />
                        @endif
                        @if ($step->source_url)
                            <a href="{{ $step->source_url }}" target="_blank" rel="noopener noreferrer" class="mt-0.5 inline-block text-xs font-bold text-brand-teal-deep underline" data-test="stage-source">{{ __('Sumber: :host', ['host' => parse_url($step->source_url, PHP_URL_HOST)]) }}</a>
                        @elseif ($step->isFromAi())
                            <p class="mt-0.5 text-xs text-zinc-500" data-test="stage-source-general">{{ __('Info umum, cek ulang di situs resmi') }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </x-ui.card>
    @elseif (! $scholarship->isLearned())
        <div class="flex items-center gap-3 rounded-[22px] border-2 border-dashed border-brand-line bg-white/70 px-5 py-4" data-test="detail-steps-soon">
            <x-icons.app-icon name="sparkles" class="size-5 shrink-0 text-brand-orange" />
            <p class="text-sm text-zinc-600">{{ __('Tahapan seleksinya nongol begitu checklist berkasmu tersimpan.') }}</p>
        </div>
    @endif

    {{-- Match: a button first, then a short matching animation, then the label and reasons (label only, never a score).
         Revisi 2026-12-05: the result is computed with the page and only revealed in the browser after the animation,
         so it never waits behind a running AI research request ("ga selesai-selesai"). checkMatch() only remembers it. --}}
    @if ($can_match && $match)
        @php
            $tier_variant = match ($match->tier->getColor()) {
                'success' => 'success',
                'warning' => 'warning',
                default => 'info',
            };
        @endphp
        <div
            x-data="{
                revealed: @js($show_match),
                matching: false,
                match() {
                    this.matching = true;
                    window.skularSfx?.play?.('ai');
                    setTimeout(() => {
                        this.matching = false;
                        this.revealed = true;
                        this.$nextTick(() => this.$refs.tier && window.skularCongrats?.(this.$refs.tier));
                        $wire.checkMatch();
                    }, {{ (int) config('loading.matching_ms', 2500) }});
                },
            }"
            data-test="match-area"
        >
            <div x-show="! revealed && ! matching" @class(['flex flex-col gap-3 rounded-[22px] border-2 border-brand-line bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between', 'hidden' => $show_match]) data-test="match-gate">
                <div class="flex items-center gap-3">
                    <x-ui.icon-badge icon="sparkles" tone="teal" />
                    <div>
                        <p class="font-display font-extrabold text-brand-ink">{{ __('Kamu cocok nggak sama beasiswa ini?') }}</p>
                        <p class="text-sm text-zinc-600">{{ __('Data dari Profil Diri-mu dicocokin sama syaratnya.') }}</p>
                    </div>
                </div>
                <x-actions.button type="button" variant="teal" icon="sparkles" x-on:click="match()" data-sfx="none" data-test="check-match">{{ __('Cek kecocokan') }}</x-actions.button>
            </div>
            <div x-cloak x-show="matching">
                <x-ui.matching :chips="$match_chips" :name="$scholarship->scholarship_name" />
            </div>
            <div x-show="revealed" @if (! $show_match) x-cloak @endif data-test="{{ $show_match ? 'match-result-shown' : 'match-result-ready' }}">
            <x-ui.card class="flex flex-col gap-4" data-test="match-reasons">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <x-ui.icon-badge icon="sparkles" tone="teal" />
                        <h2 class="text-lg font-black text-brand-ink">{{ __('Kecocokan dengan profilmu') }}</h2>
                    </div>

                    <x-ui.pill :variant="$tier_variant" icon="sparkles" class="sk-congrats-target" x-ref="tier">{{ $match->tier->label() }}</x-ui.pill>
                </div>

                <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($match->reasons as $reason)
                        <li class="flex items-start gap-2 rounded-2xl bg-zinc-50 px-4 py-3 text-sm">
                            <x-icons.app-icon
                                :name="$reason->satisfied ? 'check-circle' : 'exclamation-triangle'"
                                class="mt-0.5 size-4 shrink-0 {{ $reason->satisfied ? 'text-emerald-500' : 'text-amber-500' }}"
                            />

                            <div>
                                <span class="text-zinc-500">{{ $reason->label }}:</span>
                                <span class="text-zinc-700">{{ $reason->detail }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>

                {{-- Revisi 2026-12-06 (restricted -> solusi): a weak match always gets a way to better ones. --}}
                @if ($match->tier === \App\Enums\MatchTier::Low)
                    <x-actions.link-button :href="route('scholarships.index', ['cocokkan' => 1]).'#rekomendasi'" wire:navigate variant="teal" icon="sparkles" class="self-start max-sm:w-full" data-test="find-better-match">
                        {{ __('Carikan beasiswa yang cocok untukku') }}
                    </x-actions.link-button>
                @endif

                <livewire:feedback.match-rating context="beasiswa" :scholarship_id="$scholarship->id" :key="'match-rating-'.$scholarship->id" />
            </x-ui.card>
            </div>
        </div>
    @elseif ($can_match)
        <div class="flex flex-col gap-3 rounded-[22px] border-2 border-dashed border-brand-line bg-white/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between" data-test="match-out-of-scope">
            <p class="flex items-center gap-3 text-sm text-zinc-600">
                <x-icons.app-icon name="information-circle" class="size-5 shrink-0 text-zinc-400" />
                {{ $out_of_scope_reason ?? __('Di luar jenjangmu.') }}
            </p>
            <x-actions.link-button :href="route('scholarships.index', ['cocokkan' => 1]).'#rekomendasi'" wire:navigate variant="teal" icon="sparkles" class="max-sm:w-full" data-test="find-better-match">
                {{ __('Carikan beasiswa yang cocok untukku') }}
            </x-actions.link-button>
        </div>
    @else
        <div class="flex flex-col gap-3 rounded-[22px] border-2 border-dashed border-brand-line bg-white/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between" data-test="match-need-profile">
            <p class="text-sm text-zinc-600">{{ __('Lengkapi Profil Diri dulu biar kecocokanmu bisa dicek.') }}</p>
            <x-actions.link-button :href="route('profiling')" wire:navigate variant="outline" iconTrailing="arrow-right">{{ __('Lengkapi profil') }}</x-actions.link-button>
        </div>
    @endif

    @if ($scholarship->hasKeyBenefits())
        <x-ui.card variant="amber" class="flex flex-col gap-4" data-test="key-benefits">
            <div class="flex items-center gap-3">
                <x-ui.icon-badge icon="gift" tone="amber" />
                <h2 class="text-lg font-black text-brand-ink">{{ __('Benefit Utama') }}</h2>
            </div>

            <ul class="grid gap-2 sm:grid-cols-2">
                @foreach ($scholarship->keyBenefits() as $benefit)
                    <li class="flex items-start gap-2.5 rounded-2xl bg-white/70 px-3.5 py-3 text-sm text-zinc-700">
                        <x-icons.app-icon name="check-circle" class="mt-0.5 size-4 shrink-0 text-brand-orange" />
                        <span>{{ $benefit }}</span>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    @if ($scholarship->hasValuesSought())
        <x-ui.card class="flex flex-col gap-3" data-test="values-sought">
            <div class="flex items-center gap-3">
                <x-ui.icon-badge icon="sparkles" tone="teal" />
                <h2 class="text-lg font-black text-brand-ink">{{ __('Nilai yang Dicari') }}</h2>
            </div>

            <p class="text-sm text-zinc-500">
                {{ __('Nilai plus, bukan syarat wajib.') }}
            </p>

            <div class="flex flex-wrap gap-2">
                @foreach ($scholarship->valuesSought() as $value)
                    <x-ui.pill variant="info" icon="sparkles">{{ $value }}</x-ui.pill>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    @if ($scholarship->videoEmbedUrl() !== null)
        {{-- 2 halaman (2026-12-08): the material video is general information, so it lives on this page. --}}
        <x-ui.fold :title="__('Video materi beasiswa')" icon="play-circle" tone="coral" data-test="scholarship-video">
            <div class="aspect-video overflow-hidden rounded-2xl bg-brand-ink/5">
                <iframe src="{{ $scholarship->videoEmbedUrl() }}" title="{{ __('Video materi :name', ['name' => $scholarship->scholarship_name]) }}" class="size-full" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
            </div>
        </x-ui.fold>
    @endif

    @if (filled($scholarship->note))
        {{-- Revisi 2026-12-05: folded by default, so the page stays clean. --}}
        <x-ui.fold :title="__('Catatan')" icon="document-text" tone="ocean" data-test="scholarship-note">
            <p class="text-sm leading-relaxed whitespace-pre-line text-zinc-600">{{ $scholarship->note }}</p>
        </x-ui.fold>
    @endif

    {{-- Syarat Berkas (masukan mentee 2026-12-06): long list, so it sits low on the page and starts folded; links to
         #checklist-berkas open it. Read-only since 2 halaman (2026-12-08): the ticks live in the berkas step on Daftar. --}}
    <div id="checklist-berkas" class="scroll-mt-24" x-data="{ open: location.hash === '#checklist-berkas' }" x-on:hashchange.window="if (location.hash === '#checklist-berkas') { open = true }" data-test="berkas-fold">
        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open ? 'true' : 'false'" data-sfx="select" class="flex w-full items-center gap-3 rounded-[20px] border border-brand-line bg-white px-4 py-3 text-start hover:bg-brand-cream/60" data-test="berkas-fold-toggle">
            <x-ui.icon-badge icon="clipboard-document-check" tone="teal" />
            <span class="min-w-0 flex-1">
                <span class="block font-display text-base font-black text-brand-ink">{{ __('Syarat Berkas') }}</span>
                <span class="block text-sm text-zinc-600">{{ __('Dokumen yang perlu kamu siapkan.') }}</span>
            </span>
            <x-icons.app-icon name="chevron-down" class="size-4 shrink-0 text-zinc-400 transition-transform" x-bind:class="open && 'rotate-180'" />
        </button>
        <div x-show="open" x-cloak x-transition.opacity class="mt-3">
        {{-- Revisi 2026-12-06: the AI reads the official source first and lists the berkas. The mentee ticks what they
             already have and saves; only then the AI studies the selection steps. One shared result for every mentee:
             "Cek sumber" per row, "Proven by tim" when the team checked it, Last updated + weekly refresh, reports. --}}
        <section class="sk-card relative flex flex-col gap-4 border-2 border-brand-line bg-white p-5 shadow-[0_5px_0_var(--color-brand-line)] sm:p-6" data-test="research-documents">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <x-ui.icon-badge icon="clipboard-document-check" tone="teal" />
                    <div>
                        <h2 class="text-lg font-black text-brand-ink">{{ __('Berkas yang dibutuhkan') }}</h2>
                        <p class="text-sm text-zinc-600">{{ __('Dirangkum dari sumber resminya.') }}</p>
                    </div>
                </div>

                @if ($scholarship->isLearned())
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-leaf-soft px-3 py-1 font-display text-xs font-extrabold text-leaf-ink" data-test="proven-by-team">
                        <x-icons.app-icon name="check-badge" variant="s" class="size-4" />{{ __('Proven by tim') }}
                    </span>
                @elseif ($documents !== [])
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-soft px-3 py-1 font-display text-xs font-extrabold text-sky-ink">
                        <x-icons.app-icon name="sparkles" variant="s" class="size-4" />{{ __('Dirangkum AI') }}
                    </span>
                @endif
            </div>

            @if ($needs_booklet && ! ($documents === [] && $researching))
                <div class="mb-3">
                    <livewire:scholarships.booklet-upload :scholarship="$scholarship" :key="'booklet-'.$scholarship->id" />
                </div>
            @endif

            @if ($documents === [] && $researching)
                <div wire:init="runResearch" wire:poll.6s.keep-alive data-test="research-waiting">
                    <x-ui.thinking lines="berkas" scene="scan" :title="__('Lagi kepoin berkas beasiswa ini…')" :note="__('Santai, kamu boleh buka tab lain. Hasilnya tetap kesimpen buat kamu.')" />
                </div>
            @elseif ($documents === [] && $research_status === \App\Contracts\ScholarshipResearchServiceInterface::STATUS_UNVERIFIED)
                {{-- Revisi 2026-12-05 malam: the AI is lenient now, so this only shows when it found nothing at all. --}}
                <div class="flex flex-col gap-3 rounded-[20px] border-2 border-dashed border-brand-teal/30 bg-brand-teal-soft/40 p-4 sm:flex-row sm:items-center sm:justify-between" data-test="research-coming-soon">
                    <div class="flex items-start gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-2xl sk-grad-ocean text-white"><x-icons.app-icon name="clock" variant="s" class="size-5" /></span>
                        <div>
                            <p class="font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ __('Berkasnya belum ketemu') }}</p>
                            <p class="mt-0.5 text-sm text-zinc-600">{{ __('Coba lagi sebentar, atau cek situs resminya.') }}</p>
                        </div>
                    </div>
                    @if ($can_refresh)
                        <x-actions.button type="button" variant="outline" icon="arrow-path" wire:click="refreshResearch" data-sfx="ai" class="shrink-0">{{ __('Coba cari lagi') }}</x-actions.button>
                    @endif
                </div>
            @elseif ($documents === [])
                <div class="flex flex-col gap-3 rounded-[20px] border-2 border-dashed border-brand-line bg-brand-cream/60 p-4 sm:flex-row sm:items-center sm:justify-between" data-test="research-empty">
                    <p class="text-sm text-zinc-600">{{ __('Daftar berkasnya belum ketemu. Sementara, intip situs resminya dulu ya.') }}</p>
                    @if ($can_refresh)
                        <x-actions.button type="button" variant="outline" icon="arrow-path" wire:click="refreshResearch" data-sfx="ai" class="shrink-0">{{ __('Coba cari lagi') }}</x-actions.button>
                    @endif
                </div>
            @else
                @php
                    $official_source = collect($research_sources)->first(fn ($source) => array_key_exists('read', $source));
                    $sourced_count = count(array_filter($documents, fn ($document) => filled($document['source_url'] ?? null)));
                @endphp
                @if ((! $scholarship->isLearned() && $official_source !== null) || $research_status === \App\Contracts\ScholarshipResearchServiceInterface::STATUS_ADMIN)
                    <div @class([
                        'flex items-start gap-2 rounded-[16px] px-3 py-2 text-xs',
                        'bg-leaf-soft text-leaf-ink' => $research_status === 'admin' || $sourced_count > 0,
                        'bg-honey-soft text-honey-ink' => ! ($research_status === 'admin' || $sourced_count > 0),
                    ]) data-test="research-basis">
                        <x-icons.app-icon :name="$research_status === 'admin' || $sourced_count > 0 ? 'check-badge' : 'exclamation-triangle'" class="mt-0.5 size-4 shrink-0" />
                        <span>
                            @if ($research_status === \App\Contracts\ScholarshipResearchServiceInterface::STATUS_ADMIN)
                                {{ __('Daftar ini disusun dan dicek tim Skular.') }}
                            @elseif ($sourced_count === count($documents))
                                {{ __('Semua dari sumber resmi.') }}
                            @elseif (! $official_source['read'])
                                {{ __('Cocokkan dengan situs resminya.') }}
                            @elseif ($sourced_count === 0)
                                {{ __('Berkas yang lazim. Cek situs resminya.') }}
                            @else
                                {{ __(':n dari :total dari situs resmi.', ['n' => $sourced_count, 'total' => count($documents)]) }}
                            @endif
                        </span>
                    </div>
                @endif
                @php
                    // Keputusan Farhan 2026-12-08: optional berkas and guesses (no source, not checked by the team) last, folded.
                    $is_guess = fn (array $document): bool => ! ($document['required'] ?? true) || (blank($document['source_url'] ?? null) && ! ($document['verified'] ?? false) && $research_status !== 'admin');
                    $sure_documents = array_values(array_filter($documents, fn (array $document): bool => ! $is_guess($document)));
                    $guess_documents = array_values(array_filter($documents, $is_guess));
                @endphp
                <ul class="grid gap-2" data-test="document-list">
                    @foreach ($sure_documents as $document)
                        @include('livewire.scholarships.partials.document-item')
                    @endforeach
                </ul>
                @if ($guess_documents !== [])
                    <x-ui.fold :title="__('Opsional / dugaan kami (:n)', ['n' => count($guess_documents)])" icon="question-mark-circle" tone="mist" data-test="document-optional">
                        <p class="mb-2 text-xs text-zinc-500">{{ __('Ini cuma dugaan kami: lebih baik ada. Selalu ikuti informasi resmi.') }}</p>
                        <ul class="grid gap-2">
                            @foreach ($guess_documents as $document)
                                @include('livewire.scholarships.partials.document-item')
                            @endforeach
                        </ul>
                    </x-ui.fold>
                @endif

                @if (! $scholarship->isLearned())
                    <p class="text-xs text-zinc-500">{{ __('Cek ulang di situs resminya sebelum submit.') }}</p>
                @endif

                {{-- 2 halaman (2026-12-08): this page only informs; the mentee ticks in the berkas step on Daftar. --}}
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-[18px] bg-brand-cream/70 px-4 py-3" data-test="berkas-cta">
                    <p class="font-display text-sm font-extrabold text-brand-ink">{{ __('Centang berkasmu di langkah persiapan.') }}</p>
                    @if ($application)
                        <x-actions.link-button :href="route('dashboard', ['jalur' => $application->id]).'#langkah-berkas'" wire:navigate iconTrailing="arrow-right" data-test="go-checklist">{{ __('Centang berkasku') }}</x-actions.link-button>
                    @elseif ($can_pick && ! $at_limit)
                        <x-actions.button type="button" icon="academic-cap" wire:click="study" data-test="study-from-berkas">{{ __('Mulai persiapan') }}</x-actions.button>
                    @endif
                </div>

                @if ($steps_pending)
                    <div wire:poll.6s.keep-alive data-test="steps-waiting">
                        <x-ui.thinking lines="scholarship" scene="orbit" :title="__('Berkas aman! Sekarang lagi nyusun tahapan seleksinya…')" :note="__('Boleh buka tab lain, prosesnya jalan terus.')" />
                    </div>
                @endif
            @endif

            @if ($report_sent)
                <x-feedback.callout variant="info" :heading="__('Laporanmu udah masuk')" data-test="report-refresh-guide">
                    {{ __('Tekan "Refresh info" untuk memperbarui.') }}
                </x-feedback.callout>
            @endif

            {{-- Official files: the AI only keeps links that were really on the official page. --}}
            <div class="flex flex-col gap-2" data-test="official-files">
                <p class="sk-label">{{ __('File resmi') }}</p>
                @php
                    $viewable_urls = collect($viewable_files)->pluck('key', 'url')->filter(fn ($key, $url): bool => filled($url))->all();
                    $stored_booklets = collect($viewable_files)->filter(fn (array $file): bool => str_starts_with($file['key'], 'b') && ! collect($research_files)->pluck('url')->contains($file['url']))->values();
                @endphp
                @if ($research_files !== [] || $stored_booklets->isNotEmpty())
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($stored_booklets as $booklet_file)
                            <button type="button" x-data x-on:click="$dispatch('booklet-open', @js(['url' => route('scholarships.file', [$scholarship, $booklet_file['key']]), 'title' => $booklet_file['title'], 'source' => $booklet_file['url']]))" data-sfx="select" class="group flex items-center gap-3 rounded-[18px] border-2 border-brand-line bg-white p-3 text-start transition hover:-translate-y-0.5 hover:border-brand-teal/40" data-test="official-file">
                                <span class="sk-grad-coral grid size-11 shrink-0 place-items-center rounded-xl text-white"><x-icons.app-icon name="book-open" class="size-6" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-display text-sm font-extrabold text-brand-ink">{{ $booklet_file['title'] }}</span>
                                    <span class="text-xs text-zinc-500">{{ __('Booklet') }}@if ($booklet_file['year']) · {{ $booklet_file['year'] }}@endif · {{ __('baca di sini') }}</span>
                                </span>
                                <x-icons.app-icon name="eye" class="size-4 text-zinc-400 group-hover:text-brand-teal-deep" />
                            </button>
                        @endforeach
                        @foreach ($research_files as $file)
                            @if (isset($viewable_urls[$file['url']]))
                                <button type="button" x-data x-on:click="$dispatch('booklet-open', @js(['url' => route('scholarships.file', [$scholarship, $viewable_urls[$file['url']]]), 'title' => $file['title'], 'source' => $file['url']]))" data-sfx="select" class="group flex items-center gap-3 rounded-[18px] border-2 border-brand-line bg-white p-3 text-start transition hover:-translate-y-0.5 hover:border-brand-teal/40" data-test="official-file">
                                    <span class="sk-grad-coral grid size-11 shrink-0 place-items-center rounded-xl text-white"><x-icons.app-icon name="book-open" class="size-6" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-display text-sm font-extrabold text-brand-ink">{{ $file['title'] }}</span>
                                        <span class="text-xs text-zinc-500">{{ ucfirst($file['kind']) }} · {{ __('baca di sini') }}</span>
                                    </span>
                                    <x-icons.app-icon name="eye" class="size-4 text-zinc-400 group-hover:text-brand-teal-deep" />
                                </button>
                            @else
                                <a href="{{ $file['url'] }}" target="_blank" rel="noopener noreferrer" class="group flex items-center gap-3 rounded-[18px] border-2 border-brand-line bg-white p-3 transition hover:-translate-y-0.5 hover:border-brand-teal/40" data-test="official-file">
                                    <span class="sk-grad-coral grid size-11 shrink-0 place-items-center rounded-xl text-white"><x-icons.app-icon name="document-text" class="size-6" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-display text-sm font-extrabold text-brand-ink">{{ $file['title'] }}</span>
                                        <span class="text-xs text-zinc-500">{{ ucfirst($file['kind']) }} · {{ __('dari situs resmi') }}</span>
                                    </span>
                                    <x-icons.app-icon name="arrow-up-right" class="size-4 text-zinc-400 group-hover:text-brand-teal-deep" />
                                </a>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="flex items-center gap-3 rounded-[18px] border-2 border-dashed border-brand-line bg-white/70 p-3">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-zinc-100 text-zinc-400"><x-icons.app-icon name="document-text" class="size-6" /></span>
                        <p class="text-sm text-zinc-500">{{ __('Guidebook atau juknis resmi bakal nongol di sini begitu ketemu.') }}</p>
                    </div>
                @endif
            </div>

            {{-- Sources + Last updated + refresh (bottom right). --}}
            <div class="flex flex-col gap-3 border-t border-brand-line pt-3 sm:flex-row sm:items-end sm:justify-between">
                <div x-data="{ open: false }" class="min-w-0">
                    @if ($research_sources !== [])
                        <button type="button" x-on:click="open = ! open" data-sfx="select" class="inline-flex items-center gap-1 font-display text-xs font-extrabold text-zinc-500 hover:text-brand-ink" data-test="all-sources">
                            <x-icons.app-icon name="magnifying-glass" class="size-3.5" />{{ __('Cek semua sumber') }}
                        </button>
                        <ul x-cloak x-show="open" x-transition.opacity class="mt-2 space-y-1 text-xs text-zinc-600">
                            @foreach ($research_sources as $source)
                                <li>
                                    @if (filled($source['url']))
                                        <a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer" class="font-bold text-brand-teal-deep underline">{{ $source['label'] }}</a>
                                    @else
                                        <span class="font-bold">{{ $source['label'] }}</span>
                                    @endif
                                    <span>· {{ $source['note'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 text-xs text-zinc-500" data-test="last-updated">
                    @if ($scholarship->researched_at)
                        <span>{{ __('Last updated :date', ['date' => $scholarship->researched_at->translatedFormat('d M Y, H:i')]) }}</span>
                    @endif
                    @if ($documents !== [])
                        @if ($can_refresh)
                            <button type="button" wire:click="refreshResearch" wire:loading.attr="disabled" data-sfx="ai" class="inline-flex items-center gap-1 rounded-full border-2 border-brand-line bg-white px-3 py-1 font-display text-xs font-extrabold text-brand-ink transition hover:border-brand-teal/40" data-test="refresh-research">
                                <x-icons.app-icon name="arrow-path" class="size-3.5" wire:loading.class="animate-spin" wire:target="refreshResearch" />{{ __('Refresh info') }}
                            </button>
                        @elseif ($next_refresh)
                            <span class="rounded-full bg-zinc-100 px-3 py-1 font-display font-extrabold">{{ __('Refresh lagi :date', ['date' => $next_refresh->translatedFormat('d M')]) }}</span>
                        @endif
                    @endif
                </div>
            </div>

            <div wire:loading.flex wire:target="refreshResearch" class="absolute inset-0 z-10 items-center justify-center rounded-[22px] bg-white/85 p-4">
                <x-ui.thinking lines="scholarship" scene="beam" :title="__('Lagi ngecek info terbarunya…')" :note="__('Laporan dari pengguna ikut dibaca.')" class="w-full max-w-md" />
            </div>
        </section>
        </div>
    </div>

    <x-ui.disclaimer align="start" :label="__('Catatan sumber')" data-test="scholarship-disclaimer">
        {{ __('Cek syarat terbaru di sumbernya. Skular tidak berafiliasi dengan penyelenggara.') }}
        @if (filled($scholarship->link))
            <a href="{{ route('scholarships.official', $scholarship) }}" target="_blank" rel="noopener noreferrer" class="font-display font-bold text-brand-teal-deep hover:underline">{{ __('Situs resmi') }}</a>
        @endif
    </x-ui.disclaimer>

    {{-- "Informasi Tidak Akurat?": mentees flag wrong data; admins review it in Filament (ScholarshipInfoReports). --}}
    <div class="flex flex-col gap-3 rounded-3xl border border-dashed border-brand-teal/25 bg-white/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between" data-test="report-info">
        <div class="flex items-start gap-3">
            <x-icons.app-icon name="flag" class="mt-0.5 size-5 text-brand-orange" />
            <div>
                <p class="text-sm font-semibold text-zinc-900">{{ __('Ada info yang tidak sesuai?') }}</p>
                <p class="text-xs text-zinc-500">{{ __('Laporin aja.') }}</p>
            </div>
        </div>

        <x-actions.button type="button" variant="outline" icon="flag" wire:click="$set('show_report_modal', true)" class="shrink-0" data-test="open-report">
            {{ __('Informasi Tidak Akurat?') }}
        </x-actions.button>
    </div>

    <x-overlay.modal name="report-info" model="show_report_modal" class="max-w-lg" focusable>
        <form wire:submit="submitReport" class="flex flex-col gap-4" data-test="report-form">
            <div class="pe-8">
                <h2 class="text-lg font-black text-brand-ink">{{ __('Laporkan informasi tidak akurat') }}</h2>
                <p class="mt-1 text-sm text-zinc-600">
                    {{ __('Ceritakan bagian mana yang menurutmu salah di halaman :name.', ['name' => $scholarship->scholarship_name]) }}
                </p>
            </div>

            {{-- A good example makes the AI (and the team) fix it faster. --}}
            <div class="rounded-2xl bg-leaf-soft/60 px-4 py-3 text-sm text-zinc-700" data-test="report-example">
                <p class="font-display text-xs font-extrabold text-leaf-ink">{{ __('Contoh laporan yang mantap') }}</p>
                <p class="mt-1">{{ __('Bagian: Persyaratan. Yang benar: "Surat rekomendasi wajib 2, bukan 1. Ada di guidebook halaman 7." Tautan: link guidebook resminya.') }}</p>
                <p class="mt-1 text-xs text-zinc-500">{{ __('Spesifik, sebut yang benar, dan kasih sumbernya.') }}</p>
            </div>

            @error('report')
                <x-feedback.callout variant="warning" :heading="__('Laporan belum terkirim')" data-test="report-error">
                    {{ $message }}
                </x-feedback.callout>
            @enderror

            <x-forms.select wire:model="report_field" :label="__('Bagian yang tidak akurat')" required>
                <option value="">{{ __('Pilih bagian') }}</option>
                @foreach ($report_fields as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-forms.select>

            <div class="w-full">
                <label for="report-suggested-value" class="mb-1.5 block text-sm font-medium text-zinc-700">{{ __('Informasi yang menurutmu benar') }}</label>
                <textarea
                    id="report-suggested-value"
                    wire:model="report_suggested_value"
                    rows="3"
                    maxlength="1000"
                    required
                    placeholder="{{ __('Contoh: Deadline diperpanjang sampai 30 November 2026.') }}"
                    @class([
                        'block w-full rounded-lg border bg-white px-3 py-2 text-base text-zinc-700 placeholder:text-zinc-400 focus:outline-hidden focus:ring-2 focus:ring-accent sm:text-sm',
                        'border-red-500' => $errors->has('report_suggested_value'),
                        'border-zinc-200' => ! $errors->has('report_suggested_value'),
                    ])
                ></textarea>
                @error('report_suggested_value')
                    <p class="mt-1.5 text-sm text-red-600" data-test="error-report_suggested_value">{{ $message }}</p>
                @enderror
            </div>

            <x-forms.input
                type="url"
                wire:model="report_source_url"
                :label="__('Tautan bukti atau sumber (opsional)')"
                placeholder="https://"
                maxlength="2048"
            />

            <div class="w-full">
                <label for="report-note" class="mb-1.5 block text-sm font-medium text-zinc-700">{{ __('Catatan tambahan (opsional)') }}</label>
                <textarea
                    id="report-note"
                    wire:model="report_note"
                    rows="2"
                    maxlength="1000"
                    class="block w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base text-zinc-700 placeholder:text-zinc-400 focus:outline-hidden focus:ring-2 focus:ring-accent sm:text-sm"
                ></textarea>
                @error('report_note')
                    <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <p class="text-xs text-zinc-500">{{ __('Tautan bukti tidak ditampilkan ke pengguna lain.') }}</p>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-actions.button type="button" variant="outline" wire:click="$set('show_report_modal', false)">
                    {{ __('Batal') }}
                </x-actions.button>
                <x-actions.button type="submit" icon="paper-airplane" data-test="submit-report">
                    {{ __('Kirim laporan') }}
                </x-actions.button>
            </div>
        </form>
    </x-overlay.modal>

    {{-- Booklet viewer sheet (permintaan Farhan 2026-12-09, resources/js/booklet-viewer.js): opens on this page from any
         "Baca booklet" / file button; wire:ignore keeps the drawn pages when Livewire re-renders the page. --}}
    <div wire:ignore x-data="bookletViewer" x-on:booklet-open.window="open($event.detail.url, $event.detail.title, $event.detail.source)" data-test="booklet-viewer">
        <template x-teleport="body">
            <div x-cloak x-show="shown" x-transition.opacity class="fixed inset-0 z-[90] flex items-stretch justify-center bg-brand-ink/70 sm:p-4" x-on:click.self="close()" role="dialog" aria-modal="true" :aria-label="title">
                <div class="flex h-full w-full max-w-4xl flex-col overflow-hidden bg-white sm:rounded-[22px]">
                    <div class="flex items-center gap-2 border-b border-brand-line px-3 py-2.5 sm:px-4">
                        <x-icons.app-icon name="book-open" class="size-5 shrink-0 text-brand-teal-deep" />
                        <p class="min-w-0 flex-1 truncate font-display text-sm font-extrabold text-brand-ink" x-text="title"></p>
                        <span x-show="status === 'ready'" class="num hidden shrink-0 font-display text-xs font-bold text-zinc-500 sm:inline" x-text="current + ' / ' + pages"></span>
                        <button type="button" x-show="status === 'ready'" x-on:click="setZoom(-0.2)" class="grid size-8 place-items-center rounded-lg text-brand-ink hover:bg-zinc-100" aria-label="{{ __('Perkecil') }}"><x-icons.app-icon name="minus" class="size-4" /></button>
                        <button type="button" x-show="status === 'ready'" x-on:click="setZoom(0.2)" class="grid size-8 place-items-center rounded-lg text-brand-ink hover:bg-zinc-100" aria-label="{{ __('Perbesar') }}"><x-icons.app-icon name="plus" class="size-4" /></button>
                        <a x-show="status === 'ready'" :href="download" download class="grid size-8 place-items-center rounded-lg text-brand-ink hover:bg-zinc-100" aria-label="{{ __('Unduh') }}"><x-icons.app-icon name="arrow-down-tray" class="size-4" /></a>
                        <button type="button" x-on:click="close()" data-sfx="back" class="grid size-8 place-items-center rounded-lg text-brand-ink hover:bg-zinc-100" aria-label="{{ __('Tutup') }}" data-test="booklet-close"><x-icons.app-icon name="x-mark" class="size-5" /></button>
                    </div>
                    <div x-ref="scroller" class="flex-1 overflow-y-auto bg-zinc-100 p-2 sm:p-4">
                        <div x-show="status === 'loading'" class="grid h-full place-items-center">
                            <p class="font-display text-sm font-bold text-zinc-500">{{ __('Membuka booklet...') }}</p>
                        </div>
                        <div x-show="status === 'error'" class="grid h-full place-items-center p-6 text-center">
                            <div class="flex flex-col items-center gap-3">
                                <p class="font-display text-sm font-bold text-zinc-600">{{ __('Booklet belum bisa dibuka di sini.') }}</p>
                                <a x-show="source" :href="source" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-display text-sm font-extrabold text-brand-teal-deep underline">{{ __('Buka di situs resmi') }}<x-icons.app-icon name="arrow-up-right" class="size-4" /></a>
                            </div>
                        </div>
                        <div x-show="status === 'ready'" class="flex flex-col gap-3">
                            <template x-for="number in pages" :key="number">
                                <div :data-page="number" class="min-h-[70vh] w-full"></div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
