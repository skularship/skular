{{-- One scholarship track (App\Livewire\Track\Show), port of the ESTAFET JalurView: tangerine ticket with the
     selection stages, steps for this scholarship, submit/report card and the non-affiliation disclaimer. --}}
@php
    $days = $scholarship->daysRemaining();
    $weeks = $days !== null ? max(0, (int) round($days / 7)) : null;
@endphp

<div class="mx-auto w-full max-w-[920px] space-y-5">
    <section class="sk-rise overflow-hidden rounded-[32px] bg-white" data-tour="ticket">
        <div class="relative overflow-hidden bg-tangerine px-6 pt-5 pb-6 sm:px-7">
            <span class="absolute -right-10 -bottom-16 size-48 rounded-full bg-white/15" aria-hidden="true"></span>
            <div class="relative flex items-center justify-between gap-3">
                <a href="{{ route('dashboard') }}" wire:navigate data-sfx="back" class="grid size-10 place-items-center rounded-xl bg-white/80 text-ink hover:bg-white" aria-label="{{ __('Kembali') }}"><x-icons.app-icon name="chevron-left" variant="m" class="size-5" /></a>
                <x-ui.pill variant="navy">{{ $application->is_primary ? __('Jalur utama') : __('Jalur antre') }}</x-ui.pill>
            </div>
            <p class="relative mt-4 font-display text-[13px] font-bold text-tangerine-ink">{{ __('Ringkasan jalur · catat kirim & hasilnya') }}</p>
            <h1 class="relative mt-1 text-[30px] leading-tight font-bold text-ink">{{ $scholarship->scholarship_name }}</h1>
            <p class="num relative mt-1 text-sm font-semibold text-tangerine-ink">
                {{ $scholarship->level->getLabel() }}
                @if ($scholarship->closing_date) · {{ __('tutup :date', ['date' => $scholarship->closing_date->locale('id')->translatedFormat('j M Y')]) }}@endif
                @if ($weeks !== null) · {{ __(':weeks minggu lagi', ['weeks' => $weeks]) }}@endif
            </p>
        </div>
        <div class="relative border-t-2 border-dashed border-line px-6 py-5 sm:px-7">
            <span class="absolute -top-3 -left-3 size-6 rounded-full bg-background" aria-hidden="true"></span>
            <span class="absolute -top-3 -right-3 size-6 rounded-full bg-background" aria-hidden="true"></span>
            <ol class="flex items-start">
                @foreach ($stages as $index => $stage)
                    @php $passed_stage = ($results[$stage] ?? '') === 'lolos'; @endphp
                    <li class="flex flex-1 items-start last:flex-none">
                        <div class="flex w-20 flex-col items-center text-center">
                            <span @class([
                                'grid size-9 place-items-center rounded-full font-display text-[13px] font-bold transition-colors',
                                'bg-leaf text-white' => $passed_stage,
                                'bg-tangerine text-white ring-4 ring-tangerine/25' => ! $passed_stage && $index === $stage_index,
                                'border-2 border-line bg-white text-muted' => ! $passed_stage && $index !== $stage_index,
                            ])>
                                @if ($passed_stage)
                                    <x-icons.app-icon name="check" variant="m" class="size-4" />
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </span>
                            <span class="mt-2 font-display text-xs leading-tight font-bold text-body">{{ $stage }}</span>
                        </div>
                        @if (! $loop->last)
                            <div class="mt-[12px] min-w-0 flex-1"><x-journey.wavy-line :progress="$passed_stage ? 100 : 0" color="var(--color-leaf)" :waves="2" :amp="5" /></div>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Langkah v2: only for scholarships with an essay or interview; the story never gates the path. --}}
    @if (! $snapshot->profile_complete && $scholarship->needsStory())
        <div class="flex items-center gap-3 rounded-[22px] bg-honey-soft p-4">
            <x-icons.app-icon name="information-circle" class="size-[18px] text-honey" />
            <p class="flex-1 font-display text-sm font-bold text-honey-ink">{{ __('Bahan esai dan wawancara diambil dari ceritamu') }}</p>
            <x-actions.link-button size="xs" variant="outline" :href="route('profile.self')" wire:navigate>{{ __('Cek') }}</x-actions.link-button>
        </div>
    @endif

    <x-journey.why step="kirim" />

    <div class="grid gap-5 lg:grid-cols-[1fr_330px]">
        <section class="space-y-2.5" data-tour="steps">
            <p class="font-display text-[13px] font-bold text-muted">{{ __('Langkahmu untuk beasiswa ini') }}</p>
            @foreach ($steps as $position => $step)
                @php $tag = $step['url'] ? 'a' : 'div'; @endphp
                <{{ $tag }}
                    @if ($step['url']) href="{{ $step['url'] }}" wire:navigate @endif
                    data-test="track-step-{{ $step['key'] }}"
                    @class(['sk-rise sk-rise-'.($position + 1).' group flex items-center gap-4 rounded-[24px] border border-line bg-white p-4 transition-transform duration-200', 'hover:-translate-y-0.5' => $step['url'], 'opacity-60' => ! $step['url']])
                >
                    <x-ui.ring-progress :value="$step['value']" :size="54" :stroke="6" :tone="$step['tone']" :label="$step['title']">
                        @if ($step['icon'] && $step['label'] === '')
                            <x-icons.app-icon :name="$step['icon']" class="size-[18px] text-muted" />
                        @else
                            {{ $step['label'] }}
                        @endif
                    </x-ui.ring-progress>
                    <div class="min-w-0 flex-1">
                        <p class="font-display text-base font-bold text-ink">{{ $step['title'] }}</p>
                        <p class="text-[13px] text-muted">{{ $step['note'] }}</p>
                    </div>
                    @if ($step['url'])
                        <span class="grid size-10 place-items-center rounded-xl bg-background text-ink transition-colors group-hover:bg-gold"><x-icons.app-icon name="arrow-right" class="size-[18px]" /></span>
                    @endif
                </{{ $tag }}>
            @endforeach
        </section>

        <aside class="space-y-4" data-tour="submit">
            <section class="relative overflow-hidden rounded-[28px] bg-navy p-5 text-white" data-test="submit-card">
                @if ($passed)
                    <x-ui.confetti />
                @endif
                @error('submit') <p class="relative mb-3 rounded-xl bg-white/15 px-3 py-2 text-[13px] font-semibold" role="alert">{{ $message }}</p> @enderror
                @if (! $submitted)
                    <span class="grid size-11 place-items-center rounded-2xl bg-gold text-ink"><x-icons.app-icon name="paper-airplane" class="size-5" /></span>
                    <p class="mt-3 font-display text-lg font-bold">{{ __('Submit di situs resmi') }}</p>
                    <p class="mt-1 text-[13px] text-white/65">{{ __('Kamu yang mendaftar. Kami ingatkan jadwalnya.') }}</p>
                    {{-- Revisi 2026-12-06 malam: the three moves as a mini flow: ambil paket → situs resmi → tandai. --}}
                    <ol class="mt-4 flex items-center justify-between gap-1" aria-label="{{ __('Urutan kirim') }}" data-test="submit-flow">
                        @foreach ([['icon' => 'arrow-down-tray', 'label' => __('Ambil paket')], ['icon' => 'globe-alt', 'label' => __('Situs resmi')], ['icon' => 'check-badge', 'label' => __('Tandai')]] as $i => $move)
                            <li class="flex flex-1 flex-col items-center gap-1 text-center">
                                <span @class(['grid size-10 place-items-center rounded-full', 'bg-gold text-ink' => $i === 0 && $application->exported_at === null, 'bg-white/15 text-white' => ! ($i === 0 && $application->exported_at === null)])>
                                    <x-icons.app-icon :name="$i === 0 && $application->exported_at !== null ? 'check' : $move['icon']" class="size-5" />
                                </span>
                                <span class="font-display text-[0.6875rem] font-bold text-white/80">{{ $move['label'] }}</span>
                            </li>
                            @if (! $loop->last)<x-icons.app-icon name="chevron-right" class="mb-5 size-4 text-white/40" />@endif
                        @endforeach
                    </ol>
                    <div class="mt-4 space-y-2">
                        <x-actions.link-button class="w-full" icon="arrow-down-tray" :href="route('jalur.paket', $application)" wire:navigate data-test="open-package">{{ __('Ambil Paket Daftar') }}</x-actions.link-button>
                        @if ($scholarship->link)
                            <x-actions.link-button class="w-full" variant="outline" icon-trailing="arrow-top-right-on-square" :href="$scholarship->link" target="_blank" rel="noopener">{{ __('Situs resmi') }}</x-actions.link-button>
                        @endif
                        @if (! $confirming)
                            <x-actions.button class="w-full" wire:click="$set('confirming', true)" data-test="submit-start">{{ __('Aku sudah submit') }}</x-actions.button>
                        @else
                            @if (! $ready_to_submit)
                                <p class="rounded-xl bg-white/12 px-3 py-2 text-[13px]" data-test="submit-berkas-hint">{{ __(':count berkas belum dicentang.', ['count' => $berkas_left]) }}</p>
                            @endif
                            <div class="flex gap-2">
                                <x-actions.button class="flex-1" wire:click="submit" loading="scholarship.confirm" data-test="submit-confirm">{{ __('Ya, sudah') }}</x-actions.button>
                                <x-actions.button variant="outline" wire:click="$set('confirming', false)">{{ __('Belum') }}</x-actions.button>
                            </div>
                        @endif
                        @if (! $ready_to_submit)
                            <a href="{{ route('jalur.berkas', $application) }}" wire:navigate class="block text-center text-xs text-white/75 underline-offset-2 hover:underline">{{ __('Saran: beresin :count berkas lagi biar makin aman', ['count' => $berkas_left]) }}</a>
                        @endif
                    </div>
                @else
                    <p class="relative font-display text-lg font-bold">{{ $passed ? __('Selamat, kamu lolos') : __('Lapor hasil tiap tahap') }}</p>
                    <ul class="relative mt-3 space-y-2">
                        @foreach ($stages as $stage)
                            <li class="flex items-center justify-between gap-2 rounded-2xl bg-white/8 px-3 py-2.5">
                                <span class="font-display text-sm font-bold">{{ $stage }}</span>
                                @if (isset($results[$stage]))
                                    <x-ui.pill :variant="$results[$stage] === 'lolos' ? 'leaf' : 'white'">{{ $results[$stage] === 'lolos' ? __('Lolos') : __('Tidak lolos') }}</x-ui.pill>
                                @elseif (! $failed && ! $passed)
                                    <span class="flex gap-1">
                                        <button type="button" wire:click="report(@js($stage), 'lolos')" class="h-8 rounded-lg bg-leaf px-2.5 font-display text-xs font-bold text-white" data-sfx="none">{{ __('Lolos') }}</button>
                                        <button type="button" wire:click="report(@js($stage), 'tidak')" wire:confirm="{{ __('Yakin tidak lolos di tahap ini?') }}" class="h-8 rounded-lg bg-white/15 px-2.5 font-display text-xs font-bold" data-sfx="none">{{ __('Nggak lolos') }}</button>
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if ($passed && $application->qualifiesForTwibbon())
                        <x-actions.link-button class="relative mt-4 w-full" :href="route('twibbon.show', $application)" wire:navigate icon-trailing="arrow-right">{{ __('Bagikan kabar baik') }}</x-actions.link-button>
                    @elseif ($failed)
                        <x-actions.link-button class="mt-4 w-full" variant="outline" :href="route('scholarships.index').'#rekomendasi'" wire:navigate>{{ __('Jalur berikutnya') }}</x-actions.link-button>
                    @endif
                @endif
            </section>
            <x-ui.disclaimer :text="__('Skular tidak berafiliasi dengan penyelenggara. Daftar di situs resminya.')" align="start" />
        </aside>
    </div>

    @if ($submitted)
        <x-guide.reuse />
    @endif

    @if (! $submitted)
        {{-- Revisi 2026-12-06: the primary button is always the next unfinished step; when all is done, submit. --}}
        <x-ui.cta-bar>
            @if ($next_url)
                <x-actions.link-button size="lg" class="flex-1" icon-trailing="arrow-right" :href="$next_url" wire:navigate data-test="track-next">{{ $next_label }}</x-actions.link-button>
            @else
                <x-actions.button size="lg" class="flex-1" icon="paper-airplane" wire:click="$set('confirming', true)" data-test="track-next">{{ $next_label }}</x-actions.button>
            @endif
        </x-ui.cta-bar>
    @endif

    <livewire:onboarding.product-tour tour="jalur" />
</div>
