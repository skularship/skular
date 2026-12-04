{{-- Scholarship detail (App\Livewire\Scholarships\Show), revisi 2026-12-05: a visual board instead of a text page.
     1. Hero: card image, name, benefit line, deadline ring and the add/continue button.
     2. "Sekilas": big tiles (pendanaan, jenjang, cakupan, kuota, dibuka/ditutup).
     3. Syarat: requirement chips grouped (tes, dokumen, seleksi) plus IPK/usia/SKTM tiles.
     4. Tahapan seleksi: the special steps (team or AI, shown the same) as a timeline.
     Then the match reasons, benefits, values, note and "Informasi Tidak Akurat?". --}}
@php
    $days = $scholarship->daysRemaining();
    $is_open = $scholarship->isOpen();
    $urgent = $is_open && $days !== null && $days <= 14;
    $benefit = $scholarship->benefitLine();
    $total_days = ($scholarship->opening_date && $scholarship->closing_date) ? max(1, (int) $scholarship->opening_date->diffInDays($scholarship->closing_date)) : null;
    $time_left = ($total_days !== null && $days !== null) ? (int) round(min(1, $days / $total_days) * 100) : null;
    $tiles = array_filter([
        ['icon' => 'banknotes', 'label' => __('Pendanaan'), 'value' => $scholarship->funding_type?->label(), 'tone' => 'leaf'],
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

    <section class="sk-grad-ocean relative overflow-hidden rounded-[28px] text-white shadow-[0_6px_0_var(--color-brand-teal-deep)]" data-test="scholarship-detail">
        <div class="relative h-36 overflow-hidden sm:h-44">
            <x-scholarship.card-image :url="$scholarship->image_url" :muted="! $is_open" />
            <span class="absolute inset-0 bg-brand-teal-deep/30" aria-hidden="true"></span>
            <div class="absolute top-4 left-4 flex flex-wrap gap-1.5">
                <span @class(['rounded-full px-3 py-1 font-display text-xs font-extrabold', 'bg-brand-gold text-brand-ink' => $is_open, 'bg-white/85 text-brand-ink' => ! $is_open])>{{ $scholarship->status->label() }}</span>
                @if ($urgent)
                    <span class="inline-flex items-center gap-1 rounded-full bg-coral px-3 py-1 font-display text-xs font-extrabold text-white"><x-icons.app-icon name="fire" class="size-3.5" />{{ __(':count hari lagi', ['count' => $days]) }}</span>
                @endif
            </div>
        </div>

        <div class="relative flex flex-col gap-5 p-6 sm:flex-row sm:items-end sm:justify-between sm:p-8">
            <div class="min-w-0">
                <h1 class="text-[1.75rem] leading-tight font-black break-words sm:text-4xl">{{ $scholarship->scholarship_name }}</h1>
                @if (filled($scholarship->institution))
                    <p class="mt-1 text-sm text-white/80">{{ $scholarship->institution }}</p>
                @endif
                @if ($benefit)
                    <p class="mt-3 inline-flex items-center gap-2 rounded-2xl bg-white/15 px-3.5 py-2 font-display text-base font-extrabold text-brand-gold" data-test="detail-benefit">
                        <x-icons.app-icon name="gift" class="size-5" />{{ $benefit }}
                    </p>
                @endif
            </div>

            <div class="flex shrink-0 items-center gap-3 rounded-[22px] bg-white/12 px-4 py-3" data-test="deadline-ring">
                <x-ui.ring-progress :value="$time_left ?? ($is_open ? 100 : 0)" :size="64" :stroke="7" tone="gold" :label="__('Sisa waktu pendaftaran')">
                    <span class="num text-sm font-black text-white">{{ $days ?? '-' }}</span>
                </x-ui.ring-progress>
                <div>
                    <p class="font-display text-xs font-bold text-white/75">{{ __('Ditutup') }}</p>
                    <p class="font-display text-sm font-extrabold">{{ $scholarship->closing_date?->translatedFormat('d M Y') ?? __('Belum ditentukan') }}</p>
                    <p class="text-xs text-white/75">{{ $days === null ? __('tanpa tenggat') : __(':days hari lagi', ['days' => $days]) }}</p>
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
                    <x-actions.link-button :href="route('dashboard')" wire:navigate iconTrailing="arrow-right" data-test="continue-preparation">
                        {{ __('Lanjutkan Persiapan') }}
                    </x-actions.link-button>
                @elseif (! $is_open)
                    <x-actions.button type="button" disabled icon="lock-closed">
                        {{ __('Pendaftaran ditutup') }}
                    </x-actions.button>
                @elseif ($at_limit)
                    <x-actions.button type="button" disabled icon="lock-closed" data-test="limit-reached">
                        {{ __('Kuota :count beasiswa penuh', ['count' => $max_selections]) }}
                    </x-actions.button>
                @else
                    <x-actions.button type="button" icon="plus" wire:click="addToSelection" loading="scholarship.save" data-test="add-selection">
                        {{ __('Masukkan ke Pilihanku') }}
                    </x-actions.button>
                    <span class="text-xs text-white/80">{{ __('Sisa :count slot pilihan.', ['count' => $remaining_slots]) }}</span>
                @endif

                @if (filled($scholarship->link))
                    <a href="{{ $scholarship->link }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl border-2 border-white/40 px-4 py-2 font-display text-sm font-extrabold text-white transition hover:bg-white/10">
                        <x-icons.app-icon name="arrow-up-right" class="size-4" />
                        {{ __('Situs resmi') }}
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- Sekilas: the facts as big tiles. --}}
    @if ($tiles !== [])
        <section aria-label="{{ __('Sekilas') }}" class="grid grid-cols-2 gap-3 sm:grid-cols-3" data-test="detail-tiles">
            @foreach ($tiles as $tile)
                <div class="sk-card flex items-center gap-3 border border-brand-line bg-white p-4">
                    <span @class(['grid size-12 shrink-0 place-items-center rounded-2xl', 'sk-grad-'.$tile['tone'], 'text-white' => ! in_array($tile['tone'], ['sunrise', 'mist', 'dawn'], true), 'text-brand-ink' => in_array($tile['tone'], ['sunrise', 'mist', 'dawn'], true)])>
                        <x-icons.app-icon :name="$tile['icon']" class="size-6" />
                    </span>
                    <div class="min-w-0">
                        <p class="font-display text-xs font-bold text-zinc-500">{{ $tile['label'] }}</p>
                        <p class="truncate font-display text-base font-extrabold text-brand-ink">{{ $tile['value'] }}</p>
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    {{-- Syarat --}}
    <x-ui.card class="flex flex-col gap-4" data-test="requirements">
        <div class="flex items-center gap-3">
            <x-ui.icon-badge icon="clipboard-document-check" tone="peach" />
            <h2 class="text-lg font-black text-brand-ink">{{ __('Persyaratan') }}</h2>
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

        @foreach ($requirement_groups as $group => $tags)
            <div>
                <p class="font-display text-xs font-bold text-zinc-500">{{ $group }}</p>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                    @foreach ($tags as $tag)
                        <span class="inline-flex items-center gap-1 rounded-full bg-sky-soft px-3 py-1 font-display text-[0.8125rem] font-bold text-sky-ink"><x-icons.app-icon name="check" class="size-3.5" />{{ $tag->label() }}</span>
                    @endforeach
                </div>
            </div>
        @endforeach

        @if ($scholarship->verification_date)
            <p class="text-xs text-zinc-500">{{ __('Tanggal verifikasi: :date', ['date' => $scholarship->verification_date->translatedFormat('d M Y')]) }}</p>
        @endif
    </x-ui.card>

    {{-- Tahapan seleksi: special steps; a scholarship still being studied says when they appear. --}}
    @if ($scholarship->steps->isNotEmpty())
        <x-ui.card class="flex flex-col gap-4" data-test="detail-steps">
            <div class="flex items-center gap-3">
                <x-ui.icon-badge icon="map" tone="teal" />
                <h2 class="text-lg font-black text-brand-ink">{{ __('Tahapan seleksi') }}</h2>
            </div>
            <ol class="relative space-y-4 border-s-2 border-dashed border-brand-line ps-6">
                @foreach ($scholarship->steps as $step)
                    <li class="relative">
                        <span class="sk-grad-ocean absolute top-0 -left-[37px] grid size-6 place-items-center rounded-full text-white ring-4 ring-white"><span class="num font-display text-xs font-black">{{ $loop->iteration }}</span></span>
                        <p class="font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ $step->title }}</p>
                        @if ($step->timing)
                            <p class="text-xs text-zinc-500">{{ $step->timing }}</p>
                        @endif
                        @if ($step->body)
                            <x-ui.more :text="$step->body" class="mt-0.5 text-sm text-zinc-700" />
                        @endif
                    </li>
                @endforeach
            </ol>
        </x-ui.card>
    @elseif (! $scholarship->isLearned())
        <div class="flex items-center gap-3 rounded-[22px] border-2 border-dashed border-brand-line bg-white/70 px-5 py-4" data-test="detail-steps-soon">
            <x-icons.app-icon name="sparkles" class="size-5 shrink-0 text-brand-orange" />
            <p class="text-sm text-zinc-600">{{ __('Tahapan seleksi beasiswa ini disusun begitu kamu memasukkannya ke Pilihanku.') }}</p>
        </div>
    @endif

    {{-- Match label and reasons for the signed-in mentee (moved off the recommendation card). Label only, never the score. --}}
    @if ($match)
        @php
            $tier_variant = match ($match->tier->getColor()) {
                'success' => 'success',
                'warning' => 'warning',
                default => 'info',
            };
        @endphp

        <x-ui.card class="flex flex-col gap-4" data-test="match-reasons">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <x-ui.icon-badge icon="sparkles" tone="teal" />
                    <h2 class="text-lg font-black text-brand-ink">{{ __('Kecocokan dengan profilmu') }}</h2>
                </div>

                <x-ui.pill :variant="$tier_variant" icon="sparkles">{{ $match->tier->label() }}</x-ui.pill>
            </div>

            <ul class="grid gap-2 sm:grid-cols-2">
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
        </x-ui.card>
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
                {{ __('Karakteristik yang dihargai penyelenggara. Ini bukan syarat mutlak yang menggugurkan.') }}
            </p>

            <div class="flex flex-wrap gap-2">
                @foreach ($scholarship->valuesSought() as $value)
                    <x-ui.pill variant="info" icon="sparkles">{{ $value }}</x-ui.pill>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    @if (filled($scholarship->note))
        <x-ui.card variant="teal" class="flex flex-col gap-2">
            <h2 class="text-lg font-black text-brand-ink">{{ __('Catatan') }}</h2>
            <p class="text-sm leading-relaxed whitespace-pre-line text-zinc-600">{{ $scholarship->note }}</p>
        </x-ui.card>
    @endif

    {{-- "Informasi Tidak Akurat?": mentees flag wrong data; admins review it in Filament (ScholarshipInfoReports). --}}
    <div class="flex flex-col gap-3 rounded-3xl border border-dashed border-brand-teal/25 bg-white/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between" data-test="report-info">
        <div class="flex items-start gap-3">
            <x-icons.app-icon name="flag" class="mt-0.5 size-5 text-brand-orange" />
            <div>
                <p class="text-sm font-semibold text-zinc-900">{{ __('Ada info yang tidak sesuai?') }}</p>
                <p class="text-xs text-zinc-500">{{ __('Bantu kami menjaga data beasiswa tetap akurat. Laporanmu akan dicek tim Skular.') }}</p>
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
                    {{ __('Ceritakan bagian mana yang menurutmu salah di halaman :name. Tim Skular akan mengeceknya sebelum mengubah data.', ['name' => $scholarship->scholarship_name]) }}
                </p>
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

            <p class="text-xs text-zinc-500">{{ __('Tautan bukti hanya dilihat tim Skular dan tidak ditampilkan ke mentee lain.') }}</p>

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
</div>
