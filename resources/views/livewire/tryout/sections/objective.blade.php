{{-- Listening / Reading subtest (App\Livewire\Tryout\Sections\ObjectiveSection). Listening: sticky audio card,
     attachment table/map, then one question. Reading: passage panel (55%) beside the question (45%); on phones a
     "Teks | Soal" tab switch. Answers lock once sent, so the number panel only shows progress (D9).
     "Lewati dulu" (can_skip, exams that allow it) sets a question aside; skipped numbers in the panel open it again.
     Revisi 2026-12-05: in those exams an answered number opens the question again to change its answer ($revising).
     Data: question (view array, no key), answered, total, skill, type, mode, show_block_intro, can_skip, slots,
     skipped_count, revising + header data. --}}
@php
    $unit = $question['unit'] ?? null;
    // Reading layout also for a Tes Bakat Skolastik Verbal reading text (a unit with a passage).
    $is_reading = $skill === \App\Enums\TryoutSkill::Reading
        || ($skill === \App\Enums\TryoutSkill::Verbal && filled($unit['passage'] ?? null));
    $is_listening = $skill === \App\Enums\TryoutSkill::Listening;
    $skill_label ??= $skill->getLabel();
    $sequence = $question['sequence'] ?? ($answered + 1);
    $progress = $total > 0 ? (int) round($answered / $total * 100) : 0;
    $unanswered = max(0, $total - $answered);
@endphp

<div x-data="{ tab: 'soal' }" x-on:tryout-question-changed.window="if ($event.detail.new_block) { tab = 'teks'; $refs.passage?.scrollTo({ top: 0, behavior: 'smooth' }) }">
    <x-tryout.header
        :title="$tryout_code.' · '.$skill_label"
        :mobile-title="$skill_label.' · '.min($sequence, $total).'/'.$total"
        :progress-label="__('Soal :n dari :total', ['n' => min($sequence, $total), 'total' => $total])"
        :progress="$progress"
        :deadline="$deadline"
        :server-now="$server_now"
        :grace="$grace"
        :skills="$skills"
        :finish-label="__('Selesaikan subtes')"
        :confirm-text="$skipped_count > 0
            ? __('Masih ada :n soal yang kamu lewati dan :m soal belum dijawab. Soal yang belum dijawab dihitung 0.', ['n' => $skipped_count, 'm' => $unanswered])
            : ($unanswered > 0
            ? __('Masih ada :n soal yang belum dijawab. Soal yang belum dijawab dihitung 0.', ['n' => $unanswered])
            : __('Semua soal sudah dijawab. Kirim subtes ini?'))"
    />

    @if ($question === null)
        <div class="flex min-h-[50vh] items-center justify-center">
            <x-icons.app-icon name="spinner" class="size-8 animate-spin text-brand-teal" />
        </div>
    @elseif ($show_block_intro && $unit)
        {{-- New Listening block: ready card, audio never autoplays --}}
        <div class="mx-auto flex max-w-xl flex-col items-center gap-5 px-4 py-16 text-center" data-test="block-intro">
            <span class="rounded-full bg-brand-teal-soft px-4 py-1.5 text-sm font-extrabold text-brand-teal-deep">
                {{ __('Bagian :n dari :total', ['n' => $unit['block_number'], 'total' => $unit['block_total']]) }}
            </span>
            <h1 class="text-2xl font-extrabold text-zinc-900 sm:text-3xl">{{ $unit['title'] }}</h1>
            @if (filled($unit['context']))
                <p class="text-base text-zinc-600">{{ $unit['context'] }}</p>
            @endif
            <p class="text-sm text-zinc-500">
                {{ $mode === \App\Enums\TryoutMode::Exam
                    ? __('Mode ujian: audio hanya bisa diputar sekali. Siapkan headset dan baca soal pertama dulu.')
                    : __('Mode latihan: audio bisa diputar maksimal :n kali.', ['n' => $unit['plays_allowed']]) }}
            </p>
            <button type="button" wire:click="dismissBlockIntro" class="h-14 w-full max-w-xs rounded-2xl bg-brand-teal text-base font-extrabold text-white shadow-card hover:bg-brand-teal-deep" data-test="begin-block">
                {{ __('Saya siap') }}
            </button>
        </div>
    @else
        @if ($is_reading)
            {{-- Phone tabs --}}
            <div class="sticky top-29 z-30 grid grid-cols-2 gap-2 bg-white px-4 py-3 shadow-card lg:hidden">
                <button type="button" x-on:click="tab = 'teks'" :class="tab === 'teks' ? 'bg-brand-teal text-white' : 'bg-zinc-100 text-zinc-700'" class="h-11 rounded-xl text-sm font-bold">{{ __('Teks') }}</button>
                <button type="button" x-on:click="tab = 'soal'" :class="tab === 'soal' ? 'bg-brand-teal text-white' : 'bg-zinc-100 text-zinc-700'" class="h-11 rounded-xl text-sm font-bold">{{ __('Soal') }}</button>
            </div>
        @endif

        <div @class([
            'mx-auto w-full max-w-7xl gap-6 px-4 py-6 sm:px-6',
            'grid lg:grid-cols-[55fr_45fr]' => $is_reading,
            'grid lg:grid-cols-[1fr_18rem]' => ! $is_reading,
        ])>
            @if ($is_reading && $unit)
                <article
                    x-ref="passage"
                    :class="tab === 'teks' ? 'block' : 'hidden lg:block'"
                    class="rounded-[28px] border border-brand-teal/10 bg-white p-6 shadow-card lg:sticky lg:top-32 lg:max-h-[calc(100vh-9rem)] lg:overflow-y-auto sm:p-8"
                    wire:key="passage-{{ $unit['code'] }}"
                    data-test="reading-passage"
                >
                    <p class="text-xs font-extrabold text-brand-teal">{{ __('Teks :n dari :total', ['n' => $unit['block_number'], 'total' => $unit['block_total']]) }}</p>
                    <h2 class="mt-1 text-2xl font-extrabold text-zinc-900">{{ $unit['title'] }}</h2>
                    <div class="mt-4 text-[17px] leading-[1.7] text-zinc-800">
                        <x-learning.rich-content :content="$unit['passage']" />
                    </div>
                </article>
            @endif

            <div @if ($is_reading) :class="tab === 'teks' ? 'hidden lg:flex' : 'flex'" @endif class="flex flex-col gap-5">
                @if (! $is_reading && $unit)
                    @if ($is_listening)
                        <div class="sticky top-29 z-20">
                            <x-tryout.audio-player :unit="$unit" :label="__('Bagian :n · Audio', ['n' => $unit['block_number']])" />
                        </div>
                    @elseif (filled($unit['passage'] ?? null))
                        {{-- SAT Math reference sheet / TOEFL ITP and TBS directions, folded like in the real app. --}}
                        <details class="rounded-3xl border border-brand-teal/10 bg-white p-5 shadow-card" data-test="math-reference">
                            <summary class="cursor-pointer font-display text-sm font-extrabold text-brand-teal">{{ $unit['title'] }}</summary>
                            <div class="mt-3 text-[15px] leading-[1.7] text-zinc-800"><x-learning.rich-content :content="$unit['passage']" /></div>
                        </details>
                    @endif

                    @if (! empty($unit['attachment']))
                        <x-tryout.data-table :table="$unit['attachment']" class="shadow-card" />
                    @endif

                    @if (filled($unit['image_url']))
                        <img src="{{ $unit['image_url'] }}" alt="{{ __('Peta atau gambar soal') }}" class="w-full rounded-3xl border border-brand-teal/10 bg-white object-contain shadow-card">
                    @endif
                @endif

                @if ($revising)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border-2 border-brand-amber bg-brand-amber-soft px-4 py-3" data-test="revising-banner">
                        <p class="text-sm font-bold text-amber-900">{{ __('Kamu sedang mengubah jawaban soal :n. Soal aktifmu menunggu.', ['n' => $sequence]) }}</p>
                        <button type="button" wire:click="cancelRevision" class="rounded-xl bg-white px-3.5 py-2 font-display text-sm font-extrabold text-amber-900 hover:bg-white/80" data-sfx="back" data-test="cancel-revision">{{ __('Kembali ke soal aktif') }}</button>
                    </div>
                @endif

                <section class="rounded-[28px] border border-brand-teal/10 bg-white p-6 shadow-card sm:p-7" wire:key="question-{{ $question['code'] }}-{{ $revising ? 'revise' : 'active' }}" data-test="question-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-sm font-extrabold text-brand-teal">{{ __('Soal :n', ['n' => $sequence]) }}</span>
                        <span class="text-xs font-semibold text-zinc-500">
                            {{ $question['source_type'] ?: ($type?->hasOptions() ? __('Pilih satu jawaban') : __('Isi jawaban')) }}
                        </span>
                    </div>

                    <h3 class="mt-3 text-lg leading-snug font-extrabold whitespace-pre-line text-zinc-900 sm:text-xl">{{ $question['prompt'] }}</h3>

                    <div class="mt-5">
                        @if ($type?->hasOptions())
                            <x-tryout.choice-options :options="$question['options']" />
                        @else
                            <label class="block">
                                <span class="sr-only">{{ __('Jawabanmu') }}</span>
                                <input
                                    type="text"
                                    wire:model="answer"
                                    wire:keydown.enter="submit"
                                    autocomplete="off"
                                    class="h-14 w-full rounded-2xl border-2 border-zinc-200 px-4 text-base font-medium focus:border-brand-teal focus:ring-brand-teal/20"
                                    placeholder="{{ __('Tulis jawabanmu') }}"
                                    data-test="short-answer"
                                >
                            </label>
                            @if ($question['word_limit'])
                                <p class="mt-2 text-xs text-zinc-500">{{ __('Maksimal :n kata.', ['n' => $question['word_limit']]) }}</p>
                            @endif
                        @endif
                    </div>

                    @error('answer')
                        <p class="mt-3 text-sm font-semibold text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="mt-6 flex flex-col-reverse items-stretch gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="flex items-center gap-1.5 text-xs text-zinc-500">
                            <x-icons.app-icon :name="$can_skip ? 'pencil-square' : 'lock-closed'" class="size-3.5" />
                            {{ $can_skip ? __('Jawaban bisa diubah dari panel nomor selama subtes berjalan') : __('Jawaban terkunci setelah dikirim') }}
                        </p>
                        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center">
                        @if ($can_skip && ! $revising)
                            <button
                                type="button"
                                wire:click="skip"
                                wire:loading.attr="disabled"
                                class="h-12 rounded-2xl border-2 border-brand-amber bg-white px-5 text-sm font-extrabold text-amber-900 transition hover:bg-brand-amber-soft"
                                data-sfx="skip"
                                data-test="skip-question"
                            >{{ __('Lewati dulu') }}</button>
                        @endif
                        <button
                            type="button"
                            wire:click="submit"
                            wire:loading.attr="disabled"
                            class="h-12 rounded-2xl bg-brand-teal px-8 text-base font-extrabold text-white shadow-card transition hover:bg-brand-teal-deep disabled:bg-zinc-200 disabled:text-zinc-500 disabled:shadow-none"
                            data-test="submit-answer"
                        >
                            <span wire:loading.remove wire:target="submit">{{ $revising ? __('Simpan perubahan') : __('Kirim dan lanjut') }}</span>
                            <span wire:loading wire:target="submit">{{ __('Mengirim...') }}</span>
                        </button>
                        </div>
                    </div>
                </section>

                @if ($is_reading)
                    <button type="button" x-on:click="tab = 'teks'; window.scrollTo({ top: 0 })" class="w-fit rounded-full bg-brand-amber-soft px-5 py-2.5 text-sm font-bold text-zinc-800 lg:hidden">
                        {{ __('Lihat teks') }}
                    </button>
                @endif

                @if ($is_reading)
                    @include('livewire.tryout.sections.partials.progress-grid', ['slots' => $slots, 'total' => $total, 'columns' => 10, 'can_skip' => $can_skip, 'revising' => $revising])
                @endif
            </div>

            @unless ($is_reading)
                <aside class="flex flex-col gap-4 lg:sticky lg:top-32 lg:self-start">
                    @include('livewire.tryout.sections.partials.progress-grid', ['slots' => $slots, 'total' => $total, 'columns' => 8, 'can_skip' => $can_skip, 'revising' => $revising])
                    <x-ui.fold :title="$can_skip ? __('Bisa lewati dan ubah jawaban?') : __('Kenapa tidak bisa kembali?')" tone="ocean" icon="question-mark-circle">
                        <p class="text-sm text-zinc-700">
                            {{ $can_skip
                                ? __('Seperti tes aslinya, soal yang sulit boleh kamu lewati dulu, dan soal yang sudah dijawab boleh kamu buka lagi untuk diubah, cukup ketuk nomornya di panel. Selama subtesnya belum dikirim dan waktunya masih jalan.')
                                : __('Di tes aslinya soal tidak bisa dilewati. Soal berikutnya dipilih dari jawabanmu, jadi soal yang sudah dikirim tidak bisa diubah.') }}
                        </p>
                    </x-ui.fold>
                </aside>
            @endunless
        </div>
    @endif
</div>
