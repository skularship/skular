{{-- Submitting and the results of one Jalur, inside their dropdowns on Daftar (App\Livewire\Track\Show, 2 halaman 2026-12-08).
     part "kirim": the mini flow ambil paket → situs resmi → tandai; once sent, a short "sudah terkirim" line.
     part "hasil" (the last step, after the stages that follow submitting): the result per real selection stage.
     Data: part, application, scholarship, stages, results, submitted, berkas_left, passed, failed. --}}
<div class="relative overflow-hidden rounded-[22px] bg-navy p-5 text-white" data-test="{{ $part === 'hasil' ? 'result-card' : 'submit-card' }}">
    @if ($passed && $part === 'hasil')
        <x-ui.confetti />
    @endif
    @error('submit') <p class="relative mb-3 rounded-xl bg-white/15 px-3 py-2 text-[0.8125rem] font-semibold" role="alert">{{ $message }}</p> @enderror

    @if ($part === 'kirim')
        @if (! $submitted)
            <p class="font-display text-lg font-bold">{{ __('Submit di situs resmi') }}</p>
            <p class="mt-1 text-[0.8125rem] text-white/65">{{ __('Kamu yang mendaftar. Kami ingatkan jadwalnya.') }}</p>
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
                    <x-actions.link-button class="w-full" variant="outline" icon-trailing="arrow-top-right-on-square" :href="route('scholarships.official', $scholarship)" target="_blank" rel="noopener">{{ __('Situs resmi') }}</x-actions.link-button>
                @endif
                @if (! $confirming)
                    <x-actions.button class="w-full" wire:click="$set('confirming', true)" data-test="submit-start">{{ __('Aku sudah submit') }}</x-actions.button>
                @else
                    @if ($berkas_left > 0)
                        <p class="rounded-xl bg-white/12 px-3 py-2 text-[0.8125rem]" data-test="submit-berkas-hint">{{ __(':count berkas belum dicentang.', ['count' => $berkas_left]) }}</p>
                    @endif
                    <div class="flex gap-2">
                        <x-actions.button class="flex-1" wire:click="submit" loading="scholarship.confirm" data-test="submit-confirm">{{ __('Ya, sudah') }}</x-actions.button>
                        <x-actions.button variant="outline" wire:click="$set('confirming', false)">{{ __('Belum') }}</x-actions.button>
                    </div>
                @endif
            </div>
        @else
            <p class="flex items-center gap-2 font-display text-lg font-bold" data-test="submit-done">
                <x-icons.app-icon name="check-badge" variant="s" class="size-6 text-gold" />{{ __('Pendaftaranmu sudah terkirim') }}
            </p>
            <p class="mt-1 text-[0.8125rem] text-white/70">{{ __('Siapkan tahap berikutnya, lalu catat hasilnya begitu keluar.') }}</p>
        @endif
    @elseif (! $submitted)
        <p class="font-display text-lg font-bold">{{ __('Hasilnya dicatat di sini') }}</p>
        <p class="mt-1 text-[0.8125rem] text-white/70" data-test="result-after-submit">{{ __('Kirim pendaftaranmu dulu, nanti hasil tiap tahap tinggal kamu tap.') }}</p>
    @else
        <p class="relative font-display text-lg font-bold">{{ $passed ? __('Selamat, kamu lolos') : __('Lapor hasil tiap tahap') }}</p>
        <ul class="relative mt-3 space-y-2">
            @foreach ($stages as $stage)
                <li class="flex items-center justify-between gap-2 rounded-2xl bg-white/8 px-3 py-2.5" data-test="stage-row">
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
            <x-actions.link-button class="mt-4 w-full" variant="outline" :href="route('scholarships.index').'#rekomendasi'" wire:navigate>{{ __('Cari beasiswa berikutnya') }}</x-actions.link-button>
        @endif
    @endif

    <p class="relative mt-4 text-xs text-white/60">{{ __('Skular tidak berafiliasi dengan penyelenggara. Daftar di situs resminya.') }}</p>
</div>
