{{-- "Persiapkan Berkasnya" (App\Livewire\Track\Berkas), the first scholarship-specific step of Daftar (revisi
     2026-12-04 malam): the "Kenapa langkah ini penting?" fold, two closed folds about the scholarship itself
     (general information, and the material video when admin set one), the scholarship's own selection steps
     ("Tahapan khusus", from the team or the AI analysis; mentees never see which), then the berkas checklist. --}}
@php
    $tones = [
        'otomatis' => ['text-leaf-ink', 'bg-leaf-soft text-leaf'],
        'unggah' => ['text-tangerine-ink', 'bg-tangerine-soft text-tangerine'],
        'khusus' => ['text-sky-ink', 'bg-sky-soft text-sky'],
    ];
    $total = max(1, count($items));
    $scholarship = $application->scholarship;
    $video = $scholarship->videoEmbedUrl();
    $facts = array_filter([
        __('Jenjang') => $scholarship->level->getLabel(),
        __('Cakupan') => $scholarship->scope?->isStudyDestination() ? $scholarship->scope->label() : null,
        __('Pendanaan') => $scholarship->benefitLine(),
        __('Lokasi studi') => $scholarship->location,
        __('Pendaftaran dibuka') => $scholarship->opening_date?->locale('id')->translatedFormat('j F Y'),
        __('Pendaftaran ditutup') => $scholarship->closing_date?->locale('id')->translatedFormat('j F Y'),
        __('Perkiraan kuota') => $scholarship->estimated_quota ? number_format($scholarship->estimated_quota, 0, ',', '.') : null,
    ], fn ($value): bool => filled($value));
@endphp

<div class="mx-auto w-full max-w-[760px]">
    <x-ui.page-hero tone="gold" :back="route('jalur.show', $application)" :center="$application->scholarship->scholarship_name" :xp="10" :title="__('Checklist berkas')" data-tour="ring">
        <div class="mt-4 flex items-center gap-4">
            <x-ui.ring-progress :value="(int) round($ready / $total * 100)" :size="72" :stroke="8" tone="teal" :label="__('Berkas siap')">{{ $ready }}/{{ count($items) }}</x-ui.ring-progress>
            <p class="font-display text-[15px] font-bold text-honey-ink">
                {{ $others > 0 ? __(':ready berkas ini juga siap untuk :others jalur lain', ['ready' => $ready, 'others' => $others]) : __('Sekali unggah, dipakai di semua jalur') }}
            </p>
        </div>
    </x-ui.page-hero>

    <div class="mt-5 space-y-2.5" data-tour="berkas-intro">
        <x-journey.why step="berkas" />

        <x-ui.fold :title="__('Informasi umum beasiswa')" icon="information-circle" tone="ocean" data-test="berkas-info">
            @if ($facts !== [])
                <dl class="grid gap-2 sm:grid-cols-2">
                    @foreach ($facts as $label => $value)
                        <div class="rounded-2xl bg-brand-cream/70 px-3 py-2">
                            <dt class="font-display text-xs font-bold text-zinc-500">{{ $label }}</dt>
                            <dd class="text-sm font-semibold text-brand-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif

            @if (filled($scholarship->key_benefits))
                <p class="mt-3 font-display text-sm font-bold text-brand-ink">{{ __('Yang ditanggung') }}</p>
                <ul class="mt-1 list-disc space-y-0.5 ps-5 text-sm">
                    @foreach ($scholarship->key_benefits as $benefit)
                        <li>{{ $benefit }}</li>
                    @endforeach
                </ul>
            @endif

            @if (filled($scholarship->values_sought))
                <p class="mt-3 font-display text-sm font-bold text-brand-ink">{{ __('Nilai yang dicari') }}</p>
                <div class="mt-1 flex flex-wrap gap-1.5">
                    @foreach ($scholarship->values_sought as $value)
                        <x-ui.pill variant="sky">{{ $value }}</x-ui.pill>
                    @endforeach
                </div>
            @endif

            <p class="mt-3 text-xs text-zinc-500">
                {{ __('Ringkasan ini bisa berubah. Selalu cek syarat terbaru di sumbernya. Skular tidak berafiliasi dengan penyelenggara beasiswa.') }}
                @if (filled($scholarship->link))
                    <a href="{{ $scholarship->link }}" target="_blank" rel="noopener noreferrer" class="font-display font-bold text-brand-teal-deep hover:underline">{{ __('Situs resmi') }}</a>
                @endif
            </p>
        </x-ui.fold>

        @if ($video !== null)
            <x-ui.fold :title="__('Video materi beasiswa')" icon="play-circle" tone="coral" data-test="berkas-video">
                <div class="aspect-video overflow-hidden rounded-2xl bg-brand-ink/5">
                    <iframe src="{{ $video }}" title="{{ __('Video materi :name', ['name' => $scholarship->scholarship_name]) }}" class="size-full" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                </div>
            </x-ui.fold>
        @endif

        @if ($scholarship->steps->isNotEmpty())
            <x-ui.fold :title="__('Tahapan seleksi beasiswa ini')" icon="map" tone="leaf" data-test="berkas-steps">
                <ol class="relative space-y-3 border-s-2 border-dashed border-brand-line ps-5">
                    @foreach ($scholarship->steps as $step)
                        <li class="relative">
                            <span class="absolute top-0.5 -left-[31px] grid size-5 place-items-center rounded-full bg-white ring-2 ring-leaf"><span class="num font-display text-[0.6875rem] font-black text-leaf-ink">{{ $loop->iteration }}</span></span>
                            <p class="font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ $step->title }}</p>
                            @if ($step->timing)
                                <p class="text-xs text-zinc-500">{{ $step->timing }}</p>
                            @endif
                            @if ($step->body)
                                <x-ui.more :text="$step->body" class="mt-0.5 text-sm text-zinc-700" />
                            @endif
                            @if ($step->example)
                                <div class="mt-1.5 rounded-xl bg-leaf-soft/60 px-3 py-2 text-sm text-brand-ink">
                                    <span class="font-display text-xs font-extrabold text-leaf-ink">{{ __('Contoh:') }}</span>
                                    <x-ui.more :text="$step->example" class="inline" />
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </x-ui.fold>
        @endif
    </div>

    @foreach ($groups as $group)
        <section class="sk-rise mt-6">
            <p class="mb-2 font-display text-[13px] font-bold {{ $tones[$group['type']][0] ?? 'text-muted' }}">{{ $group['title'] }} · {{ count($group['items']) }}</p>
            @if ($group['type'] === 'unggah' && $group['items'] === [] && ! $is_pro)
                <x-premium.cloud-lock class="min-h-64" :title="__('Checklist unggah per beasiswa')" :text="__('Tandai berkas yang siap dan tempel dokumen dari Vault, khusus beasiswa ini.')">
                    <ul class="space-y-2">
                        @foreach ([__('Transkrip nilai terakhir'), __('Surat rekomendasi'), __('Sertifikat bahasa'), __('Esai atau motivation letter')] as $sample)
                            <li class="flex items-center gap-3 rounded-[16px] border border-line p-3">
                                <span class="grid size-9 place-items-center rounded-xl border-2 border-dashed border-tangerine/50 text-tangerine"><x-icons.app-icon name="document-text" class="size-4" /></span>
                                <span class="flex-1 font-display text-sm font-bold text-ink">{{ $sample }}</span>
                                <span class="size-5 rounded-md border-2 border-line"></span>
                            </li>
                        @endforeach
                    </ul>
                </x-premium.cloud-lock>
            @elseif ($group['type'] === 'unggah' && $group['items'] === [])
                <div class="flex flex-wrap items-center gap-3 rounded-[20px] border-2 border-dashed border-sand bg-white p-4">
                    <p class="min-w-0 flex-1 text-sm text-body">
                        {{ $is_pro ? __('Belum ada dokumen yang perlu diunggah untuk jalur ini.') : __('Daftar dokumen yang perlu diunggah per beasiswa ada di checklist Pro.') }}
                    </p>
                    @if ($is_pro)
                        <x-actions.link-button size="sm" variant="outline" :href="route('checklist.show', $application)" wire:navigate>{{ __('Buka checklist') }}</x-actions.link-button>
                    @else
                        <x-actions.link-button size="sm" variant="outline" :href="route('premium')" wire:navigate>{{ __('Lihat Pro') }}</x-actions.link-button>
                    @endif
                </div>
            @else
                <ul class="space-y-2">
                    @foreach ($group['items'] as $item)
                        <li class="flex items-center gap-3 rounded-[20px] border border-line bg-white p-3.5" data-test="berkas-item">
                            <span @class([
                                'grid size-11 shrink-0 place-items-center rounded-xl',
                                'border-2 border-dashed border-tangerine/50 text-tangerine' => $item['type'] === 'unggah' && $item['status'] !== 'siap',
                                $tones[$group['type']][1] ?? '' => ! ($item['type'] === 'unggah' && $item['status'] !== 'siap'),
                            ])>
                                <x-icons.app-icon name="document-text" class="size-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-display text-[15px] font-bold text-ink">{{ $item['label'] }}</p>
                                <p class="truncate text-xs text-muted">{{ $item['source'] }}</p>
                            </div>
                            @if ($item['status'] === 'siap')
                                <span class="sk-pop grid size-9 place-items-center rounded-full bg-leaf text-white"><x-icons.app-icon name="check" variant="m" class="size-[18px]" /><span class="sr-only">{{ __('Siap') }}</span></span>
                            @elseif ($item['type'] === 'unggah')
                                <x-actions.link-button size="sm" :href="route('checklist.show', $application)" wire:navigate data-sfx="upload">{{ __('Unggah') }}</x-actions.link-button>
                            @elseif ($item['step'])
                                <a href="{{ route('jalur.'.$item['step'], $application) }}" wire:navigate class="grid size-9 place-items-center rounded-xl bg-background text-ink hover:bg-gold" aria-label="{{ __('Siapkan :label', ['label' => $item['label']]) }}"><x-icons.app-icon name="arrow-right" class="size-[18px]" /></a>
                            @else
                                <x-ui.pill variant="honey">{{ __('Menunggu') }}</x-ui.pill>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach

    <x-ui.cta-bar>
        @if ($scholarship->requires_essay)
            <x-actions.link-button size="lg" class="flex-1" icon-trailing="arrow-right" :href="route('jalur.esai', $application)" wire:navigate>{{ __('Lanjut ke esai') }}</x-actions.link-button>
        @else
            <x-actions.link-button size="lg" class="flex-1" icon-trailing="arrow-right" :href="route('dashboard')" wire:navigate>{{ __('Kembali ke Daftar') }}</x-actions.link-button>
        @endif
    </x-ui.cta-bar>

    <livewire:onboarding.product-tour tour="berkas" />
</div>
