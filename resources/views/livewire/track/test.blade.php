{{-- Language test plan of one track (App\Livewire\Track\Test), port of the ESTAFET TesView. --}}
@php
    $tones = ['bg-sky', 'bg-tangerine', 'bg-coral', 'bg-leaf'];
    $closing = $application->scholarship->closing_date;
@endphp

<div @class(['mx-auto w-full space-y-5', 'max-w-[760px]' => ! $inline]) data-test="track-test">
    @unless ($inline)
    <x-ui.page-hero
        tone="leaf"
        :back="route('jalur.show', $application)"
        :center="$application->scholarship->scholarship_name"
        :xp="10"
        :title="__('Rencana tes bahasa')"
        :sub="$closing ? __('Mundur dari :date', ['date' => $closing->locale('id')->translatedFormat('j F Y')]) : __('Mulai sekitar 3 bulan sebelum tenggat')"
    />

    <x-journey.why step="tes" />
    @endunless

    <ol class="relative space-y-3 pl-8">
        @foreach ($plan as $index => $row)
            <li class="sk-rise sk-rise-{{ min(4, $index + 1) }} relative">
                <span class="absolute top-4 -left-8 grid size-8 place-items-center rounded-full font-display text-[13px] font-bold text-white {{ $tones[$index % 4] }}">{{ $index + 1 }}</span>
                <div class="rounded-[22px] border border-line bg-white p-4">
                    <p class="num font-display text-xs font-bold text-muted"><x-edit.text :key="'journey.test:'.$index.':week'" :value="$row['week']" :label="__('Minggu rencana tes')" /></p>
                    <p class="mt-0.5 font-display text-base font-bold text-ink"><x-edit.text :key="'journey.test:'.$index.':task'" :value="$row['task']" :label="__('Tugas rencana tes')" /></p>
                </div>
            </li>
        @endforeach
    </ol>

    <section class="sk-rise rounded-[26px] bg-navy p-5 text-white">
        {{-- Revisi 2026-12-10: the minimum score of this scholarship (scholarships.language_minimums). --}}
        @if ($target)
            <p class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 font-display text-[13px] font-bold" data-test="test-target">
                <x-icons.app-icon name="flag" class="size-4 text-gold" />{{ __('Target: :target', ['target' => $target]) }}
            </p>
        @endif
        <p class="font-display text-base font-bold">{{ __('Sudah punya skor?') }}</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <label class="sr-only" for="test-score">{{ __('Skor tes') }}</label>
            <input id="test-score" wire:model="score" maxlength="40" class="num h-12 w-40 rounded-2xl border-2 border-white/15 bg-white/10 px-4 text-base text-white outline-none placeholder:text-white/40 focus:border-gold" placeholder="IELTS 6.5" data-test="test-score" />
            <x-actions.button wire:click="save" loading="save">{{ __('Simpan') }}</x-actions.button>
        </div>
        @error('score') <p class="mt-2 text-[13px] font-semibold text-gold" role="alert">{{ $message }}</p> @enderror
        @if ($saved)
            <p class="sk-pop mt-3 inline-flex items-center gap-1.5 font-display text-[13px] font-bold text-gold"><x-icons.app-icon name="check-circle" class="size-4" /> {{ __('Masuk ke checklist berkas') }}</p>
        @endif
        @if ($target_met === false)
            <p class="mt-2 text-[13px] font-semibold text-white/80" data-test="test-target-short">{{ __('Belum sampai target. Masih ada waktu buat tes ulang.') }}</p>
        @elseif ($target_met === true)
            <p class="mt-2 text-[13px] font-semibold text-white/80" data-test="test-target-met">{{ __('Sudah sampai target.') }}</p>
        @endif
    </section>

    {{-- Revisi 2026-12-06: the primary button guides. No score yet → practise in Latihan; score saved → next step.
         Inside the Daftar sheet (P3) only the practice link stays: the next step is right below on the same page. --}}
    {{-- Revisi 2026-12-10 (keputusan Farhan): practise this test with Skular, then book the real certificate. --}}
    <x-journey.prep-practice :scholarship="$application->scholarship" focus="bahasa" />

    @if ($inline)
        @unless ($saved)
            <a href="{{ route('practice.index') }}" wire:navigate class="inline-flex min-h-8 items-center gap-1.5 font-display text-sm font-extrabold text-brand-teal-deep hover:underline" data-test="test-practice">
                <x-icons.app-icon name="pencil-square" class="size-4" />{{ __('Belum punya skor? Latihan dulu') }}
            </a>
        @endunless
    @else
    <x-ui.cta-bar>
        @if ($saved)
            <x-actions.link-button size="lg" class="flex-1" icon-trailing="arrow-right" :href="route('jalur.show', $application)" wire:navigate data-test="test-next">{{ __('Lanjut ke langkah berikutnya') }}</x-actions.link-button>
        @else
            <x-actions.link-button size="lg" class="flex-1" icon="pencil-square" :href="route('practice.index')" wire:navigate data-test="test-practice">{{ __('Belum punya skor? Latihan dulu') }}</x-actions.link-button>
        @endif
    </x-ui.cta-bar>
    @endif
</div>
