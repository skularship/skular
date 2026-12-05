{{-- "Persiapkan Berkasnya" (App\Livewire\Track\Berkas), the first scholarship-specific step of Daftar (revisi
     2026-12-04 malam): the "Kenapa langkah ini penting?" fold, two closed folds about the scholarship itself
     (general information, and the material video when admin set one), the scholarship's own selection steps
     ("Tahapan khusus", from the team or the AI analysis; mentees never see which), then the berkas checklist.
     Revisi 2026-12-06: the checklist comes first with the administrative berkas on top (tick right here, a sample of
     a good document per item, "Setor" to Setoran Berkas); the info folds sit below. The primary button always points
     at the next berkas still open, then at the next step.
     Revisi 2026-12-05 (Farhan): the deep preparation (sample of a good document, tip and detail per berkas) is Pro
     ($deep); free mentees keep the list and the ticks, with a sample under the Pro cloud. --}}
@php
    $tones = [
        'otomatis' => ['text-leaf-ink', 'bg-leaf-soft text-leaf'],
        'unggah' => ['text-tangerine-ink', 'bg-tangerine-soft text-tangerine'],
        'khusus' => ['text-sky-ink', 'bg-sky-soft text-sky'],
    ];
    $total = max(1, count($items));
    $order = ['unggah' => 0, 'otomatis' => 1, 'khusus' => 2];
    usort($groups, fn (array $a, array $b): int => ($order[$a['type']] ?? 9) <=> ($order[$b['type']] ?? 9));
    $next_open = collect($items)->first(fn (array $item): bool => $item['status'] !== 'siap' && $item['type'] === 'unggah');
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

    @foreach ($groups as $group)
        @php
            $group_ready = count(array_filter($group['items'], fn (array $item): bool => $item['status'] === 'siap'));
            $group_total = count($group['items']);
        @endphp
        <section @class(['sk-rise', 'mt-5' => $loop->first, 'mt-7' => ! $loop->first]) data-test="berkas-group-{{ $group['type'] }}">
            <div class="mb-2 flex items-end justify-between gap-3">
                <div>
                    <p class="font-display text-[15px] font-black {{ $tones[$group['type']][0] ?? 'text-muted' }}">{{ $group['title'] }}</p>
                    <p class="text-xs text-muted">{{ $group['note'] ?? '' }}</p>
                </div>
                @if ($group_total > 0)
                    <span class="num shrink-0 rounded-full bg-white px-2.5 py-1 font-display text-xs font-extrabold text-ink ring-1 ring-line">{{ $group_ready }}/{{ $group_total }}</span>
                @endif
            </div>
            @if ($group_total > 0)
                <div class="mb-3 h-2 overflow-hidden rounded-full bg-white ring-1 ring-line" aria-hidden="true">
                    <div class="h-full rounded-full bg-leaf transition-[width] duration-500" style="width: {{ (int) round($group_ready / $group_total * 100) }}%"></div>
                </div>
            @endif
            @if ($group['type'] === 'unggah' && $group['items'] === [])
                <div class="flex flex-wrap items-center gap-3 rounded-[20px] border-2 border-dashed border-sand bg-white p-4">
                    <p class="min-w-0 flex-1 text-sm text-body">
                        {{ __('Daftar berkas administrasinya disusun dari halaman beasiswa. Buka dulu, centang yang udah kamu punya, lalu simpan.') }}
                    </p>
                    <x-actions.link-button size="sm" :href="route('scholarships.show', $application->scholarship).'#checklist-berkas'" wire:navigate>{{ __('Susun daftar berkas') }}</x-actions.link-button>
                </div>
            @else
                <ul class="space-y-2">
                    @foreach ($group['items'] as $item)
                        @php
                            $sample = $research[mb_strtolower(trim($item['label']))] ?? null;
                            $visual = $visuals[$item['id']] ?? null;
                            $has_sample = $deep && (($sample !== null && filled($sample['example'])) || $visual !== null);
                            $is_ready = $item['status'] === 'siap';
                        @endphp
                        <li wire:key="berkas-{{ $item['id'] }}" id="berkas-{{ $item['id'] }}" x-data="{ sample: false }" @class(['scroll-mt-28 rounded-[20px] border-2 bg-white p-3.5 transition', 'border-leaf/40' => $is_ready, 'border-line' => ! $is_ready]) data-test="berkas-item">
                            <div class="flex items-center gap-3">
                                @if ($item['item_id'] !== null)
                                    {{-- Administrative item: tick right here. --}}
                                    <button type="button" wire:click="toggleItem({{ $item['item_id'] }})" data-sfx="none" aria-pressed="{{ $is_ready ? 'true' : 'false' }}" aria-label="{{ $is_ready ? __('Tandai belum siap') : __('Tandai siap') }}" @class(['grid size-11 shrink-0 place-items-center rounded-xl transition', 'sk-pop bg-leaf text-white' => $is_ready, 'border-2 border-dashed border-tangerine/50 text-tangerine hover:bg-tangerine-soft' => ! $is_ready]) data-test="berkas-toggle">
                                        <x-icons.app-icon :name="$is_ready ? 'check' : 'document-text'" class="size-5" />
                                    </button>
                                @else
                                    <span @class(['grid size-11 shrink-0 place-items-center rounded-xl', $tones[$group['type']][1] ?? ''])>
                                        <x-icons.app-icon name="document-text" class="size-5" />
                                    </span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p @class(['font-display text-[15px] font-bold text-ink', 'line-through decoration-leaf/60' => $is_ready && $item['item_id'] !== null])>{{ $item['label'] }}</p>
                                    <p class="truncate text-xs text-muted">{{ $deep ? ($sample['detail'] ?? $item['source']) : $item['source'] }}</p>
                                </div>
                                @if ($has_sample)
                                    <button type="button" x-on:click="sample = ! sample" data-sfx="select" class="shrink-0 rounded-full bg-honey-soft px-2.5 py-1 font-display text-[11px] font-extrabold text-honey-ink" data-test="berkas-sample">{{ __('Contoh') }}</button>
                                @endif
                                @if ($item['item_id'] !== null && ! $is_ready)
                                    <x-actions.link-button size="sm" variant="outline" :href="route($is_pro ? 'checklist.show' : 'vault.index', $is_pro ? $application : [])" wire:navigate data-sfx="upload">{{ __('Setor') }}</x-actions.link-button>
                                @elseif ($is_ready && $item['item_id'] === null)
                                    <span class="sk-pop grid size-9 place-items-center rounded-full bg-leaf text-white"><x-icons.app-icon name="check" variant="m" class="size-[18px]" /><span class="sr-only">{{ __('Siap') }}</span></span>
                                @elseif ($item['step'])
                                    <a href="{{ route('jalur.'.$item['step'], $application) }}" wire:navigate class="grid size-9 place-items-center rounded-xl bg-background text-ink hover:bg-gold" aria-label="{{ __('Siapkan :label', ['label' => $item['label']]) }}"><x-icons.app-icon name="arrow-right" class="size-[18px]" /></a>
                                @elseif (! $is_ready)
                                    <x-ui.pill variant="honey">{{ __('Menunggu') }}</x-ui.pill>
                                @endif
                            </div>
                            @if ($has_sample)
                                {{-- A sample of a good document: the shared fictional picture (Contoh Berkas) and the tip from the
                                     scholarship research, so the mentee knows what "done" looks like. --}}
                                <div x-cloak x-show="sample" x-transition.opacity class="mt-3 flex flex-col gap-3 rounded-2xl bg-honey-soft/50 p-3 sm:flex-row">
                                    @if ($visual !== null)
                                        <a href="{{ $visual['image_url'] }}" target="_blank" rel="noopener" class="shrink-0" data-test="berkas-visual">
                                            <img src="{{ $visual['image_url'] }}" alt="{{ $visual['alt'] }}" loading="lazy" class="max-h-48 w-auto rounded-lg border border-line bg-white sm:max-w-56">
                                        </a>
                                    @else
                                        <span class="grid h-14 w-11 shrink-0 place-items-center rounded-md border border-line bg-white shadow-sm" aria-hidden="true"><x-icons.app-icon name="document-text" class="size-5 text-honey-ink" /></span>
                                    @endif
                                    <div class="min-w-0 text-sm text-body">
                                        <p class="font-display text-xs font-extrabold text-honey-ink">{{ __('Contoh berkas yang oke') }}</p>
                                        @if ($sample !== null && filled($sample['example']))
                                            <p class="mt-0.5">{{ $sample['example'] }}</p>
                                        @endif
                                        @if ($visual !== null && filled($visual['note']))
                                            <p class="mt-0.5 text-xs text-muted">{{ $visual['note'] }} {{ __('(Gambar fiktif, hanya contoh.)') }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach

    @unless ($deep)
        {{-- Sample only: a made-up document tip, never the mentee's data. --}}
        <x-premium.cloud-lock
            class="relative mt-6 min-h-[17rem] overflow-hidden"
            :title="__('Persiapan berkas mendalam ada di Pro')"
            :text="__('Contoh berkas yang oke, detail format dan legalisir tiap berkas, plus setor sekali dipakai di semua jalur.')"
            :cta="__('Buka Pro')"
        >
            <p class="font-display text-sm font-black text-honey-ink">{{ __('Contoh berkas yang oke · Transkrip nilai') }}</p>
            <p class="mt-1 text-sm text-body">{{ __('Scan berwarna, 300 dpi, legalisir basah kampus maksimal 6 bulan terakhir. Nama file: Transkrip_NamaLengkap.pdf, di bawah 2 MB.') }}</p>
            <p class="mt-3 font-display text-sm font-black text-honey-ink">{{ __('Contoh berkas yang oke · Surat rekomendasi') }}</p>
            <p class="mt-1 text-sm text-body">{{ __('Dari dosen yang kenal kerjamu, sebut satu proyek nyata, ditandatangani dan berkop resmi...') }}</p>
        </x-premium.cloud-lock>
    @endunless

    <div class="mt-8 space-y-2.5" data-tour="berkas-intro">
        <p class="font-display text-[13px] font-bold text-muted">{{ __('Kenalan dulu sama beasiswanya') }}</p>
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

            <x-ui.disclaimer align="start" class="mt-3" :label="__('Catatan sumber')">
                {{ __('Ringkasan ini bisa berubah. Selalu cek syarat terbaru di sumbernya. Skular tidak berafiliasi dengan penyelenggara beasiswa.') }}
                @if (filled($scholarship->link))
                    <a href="{{ $scholarship->link }}" target="_blank" rel="noopener noreferrer" class="font-display font-bold text-brand-teal-deep hover:underline">{{ __('Situs resmi') }}</a>
                @endif
            </x-ui.disclaimer>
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

    <x-ui.cta-bar>
        {{-- The primary button always points at the next thing to finish. --}}
        @if ($next_open !== null)
            <x-actions.link-button size="lg" class="flex-1" icon-trailing="arrow-down" href="#berkas-{{ $next_open['id'] }}" data-test="berkas-next-open">{{ __('Beresin: :label', ['label' => \Illuminate\Support\Str::limit($next_open['label'], 28)]) }}</x-actions.link-button>
            @if ($scholarship->requires_essay)
                <x-actions.link-button size="lg" variant="outline" :href="route('jalur.esai', $application)" wire:navigate>{{ __('Esai') }}</x-actions.link-button>
            @endif
        @elseif ($scholarship->requires_essay)
            <x-actions.link-button size="lg" class="flex-1" icon-trailing="arrow-right" :href="route('jalur.esai', $application)" wire:navigate>{{ __('Lanjut ke esai') }}</x-actions.link-button>
        @elseif ($scholarship->requires_language_test)
            <x-actions.link-button size="lg" class="flex-1" icon-trailing="arrow-right" :href="route('jalur.tes', $application)" wire:navigate>{{ __('Lanjut ke tes bahasa') }}</x-actions.link-button>
        @else
            <x-actions.link-button size="lg" class="flex-1" icon-trailing="arrow-right" :href="route('jalur.show', $application)" wire:navigate>{{ __('Lanjut: submit & catat hasil') }}</x-actions.link-button>
        @endif
    </x-ui.cta-bar>

    <livewire:onboarding.product-tour tour="berkas" />
</div>
