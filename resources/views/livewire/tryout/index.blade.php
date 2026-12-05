{{-- Try Out list (App\Livewire\Tryout\Index). Step 1 (no ?ujian=): hero + one card per exam (IELTS, TOEFL iBT, SAT,
     TOEFL ITP, Tes Bakat Skolastik) with its package count. Step 2 (?ujian=): the exam's packages, one card each with
     subtests, total duration, labels (Versi uji / Pro) and the mentee's attempt status.
     Data: selected (TryoutExamType|null), exams (type, packages, done), cards (tryout, attempt, in_progress). --}}
<div class="mx-auto flex w-full max-w-5xl flex-col gap-8">
    <section class="relative overflow-hidden rounded-[28px] bg-brand-teal-deep px-6 py-8 text-white shadow-lift sm:px-10 sm:py-10" data-tour="tryout-hero">

        <div class="relative max-w-2xl">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold backdrop-blur">
                <x-icons.app-icon name="academic-cap" class="size-3.5" />
                {{ __('Simulasi tes bahasa & bakat skolastik') }}
            </span>
            <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ $selected ? __('Try Out :exam', ['exam' => $selected->getLabel()]) : __('Try Out IELTS, TOEFL, SAT & TBS') }}</h1>
            <p class="mt-3 text-base text-white/85">
                {{ $selected ? __('Pilih paket soalnya. Skor estimasi bisa kamu lihat gratis.') : __('Pilih jenis tesnya dulu, nanti paket soalnya muncul.') }}
            </p>
            <div x-data="{ open: false }" class="mt-3">
                <button type="button" x-on:click="open = ! open" class="inline-flex items-center gap-1 text-sm font-semibold text-white/80 hover:text-white" data-sfx="select">
                    {{ __('Gimana cara kerjanya?') }}
                    <x-icons.app-icon name="chevron-down" class="size-4 transition-transform" x-bind:class="open && 'rotate-180'" />
                </button>
                <p x-show="open" x-cloak x-transition.opacity class="mt-2 text-sm text-white/85">
                    {{ __('Simulasi lengkap dengan format mirip aslinya. Soal pilihan ganda dan isian langsung dikoreksi, Writing dan Speaking dinilai AI, dan tiap soal punya pembahasan berbahasa Indonesia. Soal yang sulit boleh dilewati dulu kalau tes aslinya juga mengizinkan.') }}
                </p>
            </div>
        </div>
    </section>

    @if ($selected === null)
        <ul class="grid gap-4 sm:grid-cols-2" data-test="exam-list">
            @foreach ($exams as $exam)
                @php $type = $exam['type']; @endphp
                <li wire:key="exam-{{ $type->value }}" x-reveal:up="{{ $loop->index }}">
                    <button
                        type="button"
                        wire:click="$set('exam', '{{ $type->value }}')"
                        @disabled($exam['packages'] === 0)
                        @class([
                            'sk-card group flex h-full w-full flex-col gap-3 border-2 border-brand-line bg-white p-5 text-start',
                            'transition hover:-translate-y-0.5 hover:border-brand-teal/40' => $exam['packages'] > 0,
                            'opacity-70' => $exam['packages'] === 0,
                        ])
                        data-sfx="next"
                        data-test="exam-{{ $type->value }}"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <span class="grid size-12 place-items-center rounded-2xl sk-grad-ocean text-white">
                                <x-icons.app-icon name="academic-cap" variant="s" class="size-6" />
                            </span>
                            <span class="sk-glass-pill rounded-full px-3 py-1 font-display text-xs font-extrabold text-brand-teal-deep">
                                {{ $exam['packages'] > 0 ? trans_choice(':n paket|:n paket', $exam['packages'], ['n' => $exam['packages']]) : __('Segera hadir') }}
                            </span>
                        </div>
                        <h2 class="text-xl font-black text-brand-ink">{{ $type->getLabel() }}</h2>
                        <p class="text-sm text-zinc-600">{{ collect($type->requiredSkills())->map(fn ($skill) => $skill->labelFor($type))->implode(' · ') }}</p>
                        @if ($exam['done'] > 0)
                            <p class="text-xs font-bold text-emerald-700">{{ __(':n paket sudah kamu kerjakan', ['n' => $exam['done']]) }}</p>
                        @endif
                        @if ($exam['packages'] > 0)
                            <span class="mt-auto inline-flex items-center gap-1.5 font-display text-sm font-black text-brand-teal-deep">
                                {{ __('Lihat paket') }}
                                <x-icons.app-icon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5" />
                            </span>
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>
    @else
        <button type="button" wire:click="$set('exam', '')" class="inline-flex w-fit items-center gap-1.5 text-sm font-semibold text-zinc-500 hover:text-brand-teal" data-sfx="back" data-test="exam-back">
            <x-icons.app-icon name="arrow-left" class="size-4" />
            {{ __('Semua jenis Try Out') }}
        </button>

    @if ($cards->isEmpty())
        <x-ui.empty-state
            icon="academic-cap"
            :title="__('Belum ada Try Out')"
            :description="__('Try Out baru akan muncul di sini. Cek lagi nanti ya.')"
            data-test="tryout-empty"
        />
    @else
        <div class="grid gap-5 md:grid-cols-2" data-test="tryout-list">
            @foreach ($cards as $card)
                @php
                    $tryout = $card['tryout'];
                    $attempt = $card['attempt'];
                    $completed = $card['completed'];
                @endphp

                <x-ui.card padding="none" hover class="flex flex-col overflow-hidden" wire:key="tryout-{{ $tryout->id }}" data-test="tryout-card">
                    <div class="flex flex-col gap-4 p-6">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.pill variant="info">{{ $tryout->exam_type->getLabel() }}</x-ui.pill>
                            @if ($tryout->is_trial)
                                <x-ui.pill variant="warning">{{ __('Versi uji') }}</x-ui.pill>
                            @endif
                            @if ($tryout->requires_pro)
                                <x-ui.pill variant="peach" icon="star">{{ __('Pro') }}</x-ui.pill>
                            @endif
                            @if ($card['in_progress'])
                                <x-ui.pill variant="brand" icon="clock">{{ __('Sedang dikerjakan') }}</x-ui.pill>
                            @elseif ($completed)
                                <x-ui.pill variant="success" icon="check-badge">{{ __('Sudah dikerjakan') }}</x-ui.pill>
                            @endif
                        </div>

                        <div>
                            <h2 class="text-xl font-extrabold text-zinc-900">{{ $tryout->title }}</h2>
                            <p class="mt-1 flex items-center gap-1.5 text-sm text-zinc-500">
                                <x-icons.app-icon name="clock" class="size-4" />
                                {{ __('Sekitar :minutes menit', ['minutes' => $tryout->totalMinutes()]) }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach ($tryout->sections as $section)
                                <div class="rounded-2xl bg-brand-cream px-3 py-2.5">
                                    <x-icons.app-icon :name="$section->skill->icon()" class="size-4 text-brand-teal" />
                                    <p class="mt-1 text-sm font-bold text-zinc-800">{{ $section->skill->labelFor($tryout->exam_type) }}</p>
                                    <p class="text-xs text-zinc-500">{{ $section->durationLabel() }}</p>
                                </div>
                            @endforeach
                        </div>

                        @if ($can_result && $completed?->overall_band !== null)
                            @php($attempt = $completed)
                            <p class="rounded-2xl bg-brand-mint-soft px-4 py-3 text-sm text-emerald-800">
                                @php($scorer = app(\App\Contracts\TryoutScoringServiceInterface::class)->strategyFor($tryout->exam_type))
                                {{ __('Hasil terakhirmu: :name', ['name' => $tryout->exam_type->scoreName()]) }} <strong class="text-base">{{ $scorer->overallDisplay((float) $attempt->overall_band, $attempt->sections->pluck('band')->filter()->map(fn ($value) => (float) $value)->values()->all()) }}</strong>
                                <span class="text-emerald-700/80">({{ __('estimasi latihan') }})</span>
                            </p>
                        @endif
                    </div>

                    <div class="mt-auto flex flex-wrap gap-2 border-t border-brand-teal/10 bg-brand-cream/60 p-4">
                        @if ($card['in_progress'])
                            <x-actions.link-button :href="route('tryout.runner', $card['attempt'])" variant="teal" size="lg" icon="play" class="flex-1" data-test="tryout-continue">
                                {{ __('Lanjutkan') }}
                            </x-actions.link-button>
                        @elseif (! $completed)
                            <x-actions.link-button :href="route('tryout.show', $tryout)" wire:navigate variant="teal" size="lg" icon="play" class="flex-1">
                                {{ __('Mulai Try Out') }}
                            </x-actions.link-button>
                        @endif

                        @if ($completed)
                            <x-actions.link-button :href="route('tryout.result', $completed)" wire:navigate :variant="$card['in_progress'] ? 'outline' : 'teal'" size="lg" :icon="$can_result ? 'chart-bar' : 'lock-closed'" class="flex-1" data-test="tryout-result-link">
                                {{ __('Cek hasil') }}
                            </x-actions.link-button>
                        @endif

                        @if ($card['attempt'])
                            <button
                                type="button"
                                wire:click="restart({{ $tryout->id }})"
                                wire:loading.attr="disabled"
                                wire:confirm="{{ $card['restart_cost'] > 0 ? __('Ulangi sesi ini dengan :n Diamond? Progres sesi yang sedang berjalan disimpan sebagai riwayat.', ['n' => $card['restart_cost']]) : __('Ulangi sesi ini dari awal? Progres sesi yang sedang berjalan disimpan sebagai riwayat.') }}"
                                class="inline-flex h-12 items-center justify-center gap-2 rounded-2xl border-2 border-brand-teal/20 bg-white px-4 text-sm font-extrabold text-brand-teal-deep transition hover:border-brand-teal/50 disabled:opacity-50"
                                data-sfx="unlock"
                                data-test="tryout-restart"
                            >
                                <x-icons.app-icon name="arrow-path" class="size-4" />
                                {{ __('Ulangi Sesi') }}
                                @if ($card['restart_cost'] > 0)
                                    <x-ui.diamond-cost :cost="$card['restart_cost']" />
                                @endif
                            </button>
                        @endif

                        <a href="{{ route('tryout.study', $tryout) }}" wire:navigate class="inline-flex h-12 items-center justify-center gap-2 rounded-2xl px-3 text-sm font-bold text-brand-teal hover:underline" data-test="tryout-study-link">
                            <x-icons.app-icon :name="$can_study ? 'book-open' : 'lock-closed'" class="size-4" />
                            {{ __('Pelajari soal') }}
                            @unless ($can_study)
                                <x-ui.pill variant="peach" icon="star">{{ __('Pro') }}</x-ui.pill>
                            @endunless
                        </a>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
    @endif

    <x-tryout.disclaimer />

    <livewire:onboarding.product-tour tour="tryout" />
</div>
