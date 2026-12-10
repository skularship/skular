{{-- The body of one Daftar step, shared by both views (keputusan Farhan 2026-12-08): the "jalan" sheet and the "simpel"
     dropdown. The work happens right here (Cek Kecocokan match, berkas checklist, skor tes, Paket Daftar, Kirim, Catat
     Hasil; P3 2026-12-08 added tes + Paket); esai and wawancara (long writing) keep their own page; other steps
     link to their own page. What the step gives and why it matters stay in the folded "Kenapa langkah ini penting?"
     (minimize by default: a step this simple needs no explanation up front).
     Needs from the parent: $leg, $is_locked, $own_steps, $primary, $scholarship, $match, $can_match, $path,
     $step_verdicts, $inline_keys. Taps that finish the step dispatch "close-step". --}}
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

    <p class="mt-4 flex items-center gap-2 rounded-2xl bg-brand-cream px-4 py-3 font-display text-sm font-bold text-brand-ink">
        <x-icons.app-icon name="lock-closed" class="size-4 text-zinc-400" />
        {{ $leg['unlock'] ?? __('Langkah ini terbuka setelah langkah sebelumnya selesai.') }}
    </p>
@else
    {{-- 2 halaman (2026-12-08): the work of these steps happens right here, first thing in the dropdown. --}}
    @if ($leg['key'] === 'berkas' && $primary !== null)
        <div class="mt-4"><livewire:track.berkas :application="$primary" lazy :key="'berkas-'.$primary->id" /></div>
    @elseif (in_array($leg['key'], ['kirim', 'hasil'], true) && $primary !== null)
        <div class="mt-4"><livewire:track.show :application="$primary" :part="$leg['key']" lazy :key="$leg['key'].'-'.$primary->id" /></div>
    @elseif (in_array($leg['key'], ['tes', 'export'], true) && $primary !== null)
        {{-- P3 2026-12-08 (objektif 1, minim pindah halaman): skor tes and Paket Daftar are done inside the sheet too. --}}
        <div class="mt-4">
            @if ($leg['key'] === 'tes')
                <livewire:track.test :application="$primary" :inline="true" lazy :key="'tes-'.$primary->id" />
            @else
                <livewire:track.package :application="$primary" :inline="true" lazy :key="'export-'.$primary->id" />
            @endif
        </div>
        <a href="{{ $leg['url'] }}" wire:navigate class="mt-3 inline-flex min-h-8 items-center gap-1.5 font-display text-xs font-extrabold text-zinc-500 hover:text-brand-teal-deep" data-test="sheet-fullscreen-{{ $leg['key'] }}">
            <x-icons.app-icon name="arrows-pointing-out" class="size-4" />{{ __('Buka layar penuh') }}
        </a>
    @endif

    {{-- Keputusan Farhan 2026-12-08 malam: no selection stage known yet. One line, the official site, and the booklet
         upload: once a booklet is read, the real stages (esai, tes, wawancara, ...) replace this step. --}}
    @if ($leg['key'] === 'seleksi' && $primary !== null)
        <div class="mt-4 space-y-3" data-test="sheet-seleksi">
            <p class="text-sm text-zinc-700">{{ __('Tahapan seleksi beasiswa ini belum ketemu. Cek situs resminya, atau bantu unggah booklet tahun lalu.') }}</p>
            <livewire:scholarships.booklet-upload :scholarship="$scholarship" :compact="true" :key="'booklet-sheet-'.$scholarship->id" />
            @if (filled($scholarship->link))
                <a href="{{ route('scholarships.official', $scholarship) }}" target="_blank" rel="noopener" class="inline-flex min-h-8 items-center gap-1.5 font-display text-sm font-extrabold text-brand-teal-deep hover:underline" data-test="sheet-seleksi-official">
                    <x-icons.app-icon name="arrow-top-right-on-square" class="size-4" />{{ __('Situs resmi') }}
                </a>
            @endif
        </div>
    @endif

    {{-- Langkah v2 "Cek Kecocokan" (2026-12-07): the real match of this scholarship right in the
         sheet (rule-based, label only), its benefit in one line, and a solution for every gap. --}}
    {{-- Revisi 2026-12-10 (keputusan Farhan): other selection tests (psikotes, TPA, tes bakat) and a scholarship whose
         stages are not known yet both show the Skular practice that fits, with a button straight to it. --}}
    @if (in_array($leg['key'], ['lainnya', 'seleksi'], true) && $primary !== null)
        <x-journey.prep-practice :scholarship="$scholarship" :focus="$leg['key'] === 'lainnya' ? 'potensi' : 'semua'" class="mt-4" />
    @endif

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


    @if ($own_steps->isNotEmpty())
        @if (in_array($leg['key'], ['berkas', 'kirim', 'hasil'], true))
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

    @include('partials.step-videos', ['step_key' => $leg['key']])

    <x-journey.why :step="$leg['key']" :with-example="! in_array($leg['key'], ['syarat', 'berkas', 'kirim', 'hasil'], true)" class="mt-4" />

    @if ($leg['key'] === 'syarat' && $primary !== null && $leg['state'] !== 'done' && $match && $match->tier === \App\Enums\MatchTier::Low)
        {{-- "Tepat" first: a low match leads with the fix; carrying on stays one small tap away. --}}
        <x-actions.link-button :href="route('scholarships.index', ['cocokkan' => 1]).'#rekomendasi'" wire:navigate size="lg" icon="sparkles" class="mt-5 w-full justify-center" data-sfx="next" data-test="sheet-find-better">
            {{ __('Carikan yang lebih cocok') }}
        </x-actions.link-button>
        <button type="button" wire:click="confirmRequirements({{ $primary->id }})" x-on:click="$dispatch('close-step')" class="mt-3 block w-full text-center font-display text-sm font-extrabold text-brand-teal-deep hover:underline" data-sfx="check" data-test="sheet-confirm-syarat">{{ __('Tetap lanjut di beasiswa ini') }}</button>
    @elseif ($leg['key'] === 'syarat' && $primary !== null && $leg['state'] !== 'done' && $match)
        {{-- Langkah v2: the match is already here, so finishing the step needs no page hop. --}}
        <x-actions.button type="button" wire:click="confirmRequirements({{ $primary->id }})" x-on:click="$dispatch('close-step')" size="lg" icon="check" class="mt-5 w-full justify-center" data-sfx="check" data-test="sheet-confirm-syarat">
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

    {{-- P3 2026-12-08 (objektif 1, "Bantuan AI" satu titik per langkah): the Mentor AI opens knowing this step and this
         scholarship's own stages (data-mentor-focus below, LiveMentorContextService::dashboard()). --}}
    @if ($primary !== null && $leg['key'] !== 'pilih')
        <div data-mentor-focus="langkah:{{ $leg['key'] }}" data-mentor-label="{{ $leg['title'] }}">
            <button type="button" x-on:click="$dispatch('live-mentor-open')" class="mt-4 flex w-full items-center justify-center gap-2 rounded-2xl border-2 border-brand-line bg-white px-4 py-2.5 font-display text-sm font-extrabold text-brand-ink transition hover:border-brand-teal" data-sfx="ai" data-test="step-ask-mentor-{{ $leg['key'] }}">
                <x-icons.app-icon name="sparkles" class="size-4 text-brand-teal" />{{ __('Tanya Mentor AI soal langkah ini') }}
            </button>
        </div>
    @endif

    {{-- Feedback T1 (2026-12-08): one tap tells the team whether this step is clear. --}}
    @if ($primary !== null && $leg['key'] !== 'pilih')
        @php $verdict = $step_verdicts[$leg['key']] ?? null; @endphp
        <div class="mt-5 flex items-center justify-center gap-2 border-t border-brand-line pt-3 text-xs text-zinc-500" data-test="step-feedback-{{ $leg['key'] }}">
            <span>{{ __('Langkah ini jelas?') }}</span>
            <button type="button" wire:click="rateStep({{ $primary->id }}, '{{ $leg['key'] }}', 'clear')" data-sfx="select" @class(['inline-flex min-h-8 items-center gap-1 rounded-full border px-3 font-display font-extrabold transition', 'border-leaf bg-leaf-soft text-leaf-ink' => $verdict === 'clear', 'border-brand-line text-zinc-600 hover:border-leaf' => $verdict !== 'clear']) data-test="step-clear-{{ $leg['key'] }}">👍 {{ __('Jelas') }}</button>
            <button type="button" wire:click="rateStep({{ $primary->id }}, '{{ $leg['key'] }}', 'confused')" x-on:click="$dispatch('close-step')" data-sfx="select" @class(['inline-flex min-h-8 items-center gap-1 rounded-full border px-3 font-display font-extrabold transition', 'border-coral bg-coral-soft text-coral-ink' => $verdict === 'confused', 'border-brand-line text-zinc-600 hover:border-brand-orange' => $verdict !== 'confused']) data-test="step-confused-{{ $leg['key'] }}">😕 {{ __('Bingung') }}</button>
        </div>
    @endif
@endif
