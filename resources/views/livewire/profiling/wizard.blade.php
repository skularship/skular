{{-- Unified Profil Diri page (App\Livewire\Profiling\Wizard): Tab "Profiling" (summary + 8-step wizard,
     ESTAFET style: one question per screen in a 540px column, chat-bubble questions, "Menyusun rekomendasi" screen),
     Tab 2 = CV Saya. --}}
@php
    $profile = $this->profile;
    $has_profile = $profile->hasCompletedProfile();
    // Revisi 2026-12-10: "Profiling ulang" (forced once per profiling version, or opened from Profil Diri).
    $redo_forced = $profile->needsReprofiling();
@endphp

<div class="mx-auto flex w-full max-w-4xl min-w-0 flex-col gap-6 print:gap-4">
    @if (! $has_profile && $tab !== 'cv')
        {{-- QA 2026-12-08: a brand-new mentee lands here right after signing up; show the questions, not the
             Profil Diri settings chrome (title, Pengaturan Akun, tabs) that pushed the first question below the fold. --}}
        <header class="print:hidden" data-test="profiling-onboarding-header">
            <h1 class="text-2xl font-extrabold text-zinc-900 sm:text-3xl">{{ __('Cari beasiswa yang cocok buatmu') }}</h1>
            <p class="mt-1 text-sm text-zinc-500">{{ __('Jawab 8 pertanyaan singkat dulu, ya.') }}</p>
        </header>
    @else
        @include('livewire.profiling.partials.header-tabs', ['activeTab' => $tab])
    @endif

    @if ($tab === 'cv')
        @include('livewire.profiling.partials.cv-tab', [
            'profile' => $profile,
            'sections' => $this->cvSections,
        ])
    @else
        @if ($has_profile)
            {{-- Profiling ulang (revisi 2026-12-10, Farhan): editing Profil Diri feels like profiling again, with a pick of
                 the step to jump to. Forced once for every mentee profiled before config('profiling.version'). --}}
            <section class="sk-redo relative overflow-hidden rounded-[26px] sk-grad-ocean p-[2.5px] shadow-[0_5px_0_var(--color-brand-teal-edge)]" data-test="profiling-redo">
                <div class="rounded-[24px] bg-white p-5 sm:p-6">
                    <div class="flex items-start gap-4">
                        <span class="sk-redo-spin grid size-12 shrink-0 place-items-center rounded-2xl sk-grad-ocean text-white" aria-hidden="true">
                            <x-icons.app-icon name="arrow-path" variant="s" class="size-6" />
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-xl font-black text-brand-ink">{{ __('Profiling ulang') }}</h2>
                            <p class="mt-1 text-[0.9375rem] text-zinc-600">
                                {{ $redo_forced
                                    ? __('Skular baru upgrade cara nyocokin beasiswa. Cek lagi jawabanmu ya, jawaban lamamu sudah terisi.')
                                    : __('Mau ubah bagian mana? Pilih langkahnya, jawaban lain tetap aman.') }}
                            </p>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2" data-test="profiling-redo-steps">
                        @foreach ($this->steps as $index => $key)
                            <button
                                type="button"
                                x-on:click="$dispatch('profiling-jump', @js($key))"
                                class="sk-opt-in inline-flex items-center gap-1.5 rounded-full border-2 border-brand-line bg-white px-3 py-1.5 font-display text-xs font-extrabold text-zinc-700 transition hover:border-brand-teal/60 hover:text-brand-teal-deep"
                                style="--i: {{ $index }}"
                                data-sfx="next"
                                data-test="redo-step-{{ $key }}"
                            >
                                <span class="num grid size-5 place-items-center rounded-full bg-brand-teal-soft text-[0.6875rem] text-brand-teal-deep">{{ $index + 1 }}</span>
                                {{ __(\App\Livewire\Profiling\Wizard::STEP_LABELS[$key] ?? $key) }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        @if ($has_profile && ! $redo_forced)
            <section class="sk-card relative overflow-hidden p-5 sm:p-6" data-test="profile-summary-card">
                <div class="flex flex-col gap-5">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <span class="flex size-13 shrink-0 items-center justify-center rounded-2xl bg-brand-gold font-display text-lg font-extrabold text-brand-ink shadow-[0_3px_0_var(--color-brand-gold-edge)]">
                                {{ \Illuminate\Support\Str::initials($profile->name, true) }}
                            </span>
                            <div class="min-w-0">
                                <p class="break-words font-display text-lg font-extrabold text-zinc-900">{{ $profile->name }}</p>
                                <p class="break-all text-xs text-zinc-500">{{ $profile->email }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <x-actions.link-button :href="route('profiling', ['tab' => 'cv'])" wire:navigate variant="outline" size="sm" icon="document-text">
                                {{ __('Lihat CV Saya') }}
                            </x-actions.link-button>
                            <x-actions.link-button :href="route('scholarships.index').'#rekomendasi'" wire:navigate size="sm" iconTrailing="sparkles">
                                {{ __('Cek Rekomendasi') }}
                            </x-actions.link-button>
                        </div>
                    </div>

                    {{-- Revisi 2026-12-10 (Farhan: "ubah profil itu seperti profiling ulang"): every tile jumps straight to its
                         profiling step below. --}}
                    <div class="grid gap-3 border-t border-brand-line pt-4 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ([
                            [__('Jenjang saat ini'), $profile->level?->label(), 'level'],
                            [__('Usia'), $profile->age ? __(':age tahun', ['age' => $profile->age]) : null, 'age'],
                            [__('Jenis kelamin'), $profile->gender?->getLabel(), 'age'],
                            [__('Kelas'), $profile->school_grade !== null ? __('Kelas :grade', ['grade' => $profile->school_grade]) : null, 'level'],
                            [__('Tahun lulus'), $profile->graduation_year, 'level'],
                            [__('IPK terakhir'), $profile->gpa !== null ? number_format((float) $profile->gpa, 2) : null, 'gpa'],
                            [__('Rata-rata rapor'), $profile->report_average !== null ? rtrim(rtrim(number_format((float) $profile->report_average, 2, ',', ''), '0'), ',') : null, 'gpa'],
                            [__('Skor tes bahasa'), $profile->language_score, 'gpa'],
                            [__('Target jenjang'), $profile->desired_level?->label(), 'desired_level'],
                            [__('Negara'), match ($profile->desired_location) { \App\Enums\LocationScope::DalamNegeri => config('regions.home_country'), \App\Enums\LocationScope::LuarNegeri => implode(', ', \App\Models\Scholarship::knownCountries($profile->desired_countries)) ?: __('Luar negeri'), default => null }, 'desired_location'],
                            [__('Sekolah'), $profile->school_name, 'desired_location'],
                            [__('Kampus'), $profile->campus_name, 'desired_location'],
                            [__('Jurusan'), $profile->major ?: $profile->study_field?->getLabel(), 'study_field'],
                            [__('SKTM / KIS'), $profile->has_sktm === null ? null : ($profile->has_sktm ? __('Punya') : __('Belum ada')), 'has_sktm'],
                            [__('Beasiswa lain'), $profile->other_scholarship === null ? null : ($profile->other_scholarship ? __('Sedang menerima') : __('Tidak ada')), 'has_sktm'],
                            [__('Disabilitas'), $profile->has_disability === null ? null : ($profile->has_disability ? __('Ya') : __('Tidak')), 'age'],
                            [__('Nomor telepon'), $profile->phone, 'phone'],
                        ] as [$label, $value, $step_key])
                            @if (filled($value))
                                <button
                                    type="button"
                                    x-on:click="$dispatch('profiling-jump', @js($step_key))"
                                    class="group rounded-2xl bg-brand-cream px-3.5 py-2.5 text-start transition hover:bg-brand-teal-soft/60 hover:ring-2 hover:ring-brand-teal/30"
                                    data-sfx="next"
                                    data-test="profile-tile-{{ $step_key }}"
                                >
                                    <span class="sk-label flex items-center justify-between gap-2">{{ $label }}<x-icons.app-icon name="pencil-square" class="size-3.5 shrink-0 text-zinc-400 group-hover:text-brand-teal" /></span>
                                    <span class="mt-0.5 block font-display text-sm font-bold break-words text-zinc-900">{{ $value }}</span>
                                </button>
                            @endif
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <div
            class="relative mx-auto flex w-full max-w-[540px] min-w-0 scroll-mt-24 flex-col gap-5"
            data-test="profiling-wizard"
            x-on:profiling-jump.window="goTo(steps.indexOf($event.detail) + 1); $nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'start' }))"
            {{--
                Temporary frontend state + batch submission.

                Every answer lives in this Alpine object. Moving between steps and
                picking cards never reaches Livewire or the database; the draft is
                mirrored to sessionStorage so going back or refreshing the page keeps
                it. The whole profile is sent to $wire.submit() once, from the last
                step, and the backend re-validates it before writing it in one
                transaction.

                ESTAFET flow (UI only): one question per screen, single choices move
                on by themselves 420ms after a pointer pick, and the last step shows a
                short "Menyusun rekomendasi" screen whose first two rows are timed
                (650ms each) before $wire.submit() is called. A failed submit closes
                that screen and returns to the step with the problem.
            --}}
            x-data="{
                steps: @js($this->steps),
                levelMatches: @js($this->levelMatches),
                homeCountry: @js((string) config('regions.home_country', 'Indonesia')),
                suggestions: [],
                suggestTimer: null,
                campusListed: false,
                labels: @js($this->stepLabels),
                answers: @js($this->initialAnswers),
                step: @js($this->step),
                storageKey: @js($this->storageKey),
                submitting: false,
                error: '',
                fieldErrors: {},
                announcement: '',
                dir: 'fwd',
                pointerPick: 0,
                advanceTimer: null,
                composing: false,
                composeStage: 0,
                bumpDir: '',
                init() {
                    this.restore();

                    if (! Number.isInteger(this.step) || this.step < 1 || this.step > this.total) {
                        this.step = 1;
                    }

                    this.syncUrl();

                    if (this.currentKey === 'desired_location') {
                        this.preparePlace();
                    }

                    this.$nextTick(() => this.revealActiveStep());
                },
                get total() {
                    return this.steps.length;
                },
                get currentKey() {
                    return this.steps[this.step - 1] || this.steps[0];
                },
                get currentLabel() {
                    return this.labels[this.currentKey] || '';
                },
                get isLast() {
                    return this.step >= this.total;
                },
                get answeredCount() {
                    return this.steps.filter((key) => this.isAnswered(key)).length;
                },
                get progressPercent() {
                    return Math.round((this.answeredCount / this.total) * 100);
                },
                get isCollege() {
                    return ['D3', 'D4', 'S1', 'S2', 'S3'].includes(this.answers.level);
                },
                {{-- Revisi 2026-12-10: a school student says their grade (kelas), a graduate their graduation year. --}}
                get isSchool() {
                    return ['SMP', 'SMA', 'SMK'].includes(this.answers.level);
                },
                get gradeOptions() {
                    return this.answers.level === 'SMP' ? ['7', '8', '9'] : ['10', '11', '12'];
                },
                get isGraduated() {
                    return (this.isSchool && this.answers.school_grade === 'lulus')
                        || (this.isCollege && ! this.answers.semester);
                },
                {{-- Keputusan Farhan 2026-12-08: school students and first semester students answer their rapor average (mirrors ProfilingRules::usesReportGrade()). --}}
                get usesReport() {
                    return ['SMP', 'SMA', 'SMK'].includes(this.answers.level)
                        || (['D3', 'D4', 'S1'].includes(this.answers.level) && String(this.answers.semester) === '1');
                },
                get scoreKey() {
                    return this.usesReport ? 'report_average' : 'gpa';
                },
                get gpaBand() {
                    const raw = this.answers[this.scoreKey];

                    if (this.isEmpty(raw)) {
                        return '';
                    }

                    const score = Number(raw);
                    const top = this.usesReport ? 100 : 4;

                    if (! Number.isFinite(score) || score < 0 || score > top) {
                        return '';
                    }

                    const ratio = score / top;

                    return ratio >= 0.875 ? 'Sangat baik' : (ratio >= 0.75 ? 'Baik' : 'Cukup');
                },
                {{-- Revisi 2026-12-11: the place step asks the destination when the scholarship is for the next level
                     (mirrors ProfilingRules::isTransition()/placeKind()). --}}
                get isTransition() {
                    const matches = this.levelMatches[this.answers.level] || [];

                    return ! this.isEmpty(this.answers.level) && ! this.isEmpty(this.answers.desired_level) && ! matches.includes(this.answers.desired_level);
                },
                get placeKind() {
                    const target = this.isTransition ? this.answers.desired_level : this.answers.level;

                    return ['SMP', 'SMA', 'SMK'].includes(target) ? 'school' : 'university';
                },
                get placeKey() {
                    return this.placeKind === 'school' ? 'school_name' : 'campus_name';
                },
                get placeQuestion() {
                    if (this.placeKind === 'school') {
                        const level = this.isTransition ? this.answers.desired_level : this.answers.level;

                        return this.isTransition ? level + ' tujuanmu?' : 'Sekarang di ' + level + ' mana?';
                    }

                    return this.isTransition ? 'Kampus tujuanmu?' : 'Sekarang kuliah di kampus mana?';
                },
                get placePlaceholder() {
                    if (this.placeKind === 'school') {
                        return 'Tulis nama sekolahnya';
                    }

                    return this.answers.study_country === this.homeCountry ? 'Ketik, mis. UGM atau Universitas Brawijaya' : 'Ketik nama kampusnya';
                },
                get needsOwnership() {
                    return this.placeKind === 'university'
                        && this.answers.study_country === this.homeCountry
                        && ! this.isEmpty(this.answers.campus_name)
                        && ! this.campusListed;
                },
                preparePlace() {
                    if (! this.isTransition && this.isEmpty(this.answers.study_country)) {
                        this.answers.study_country = this.homeCountry;
                    }

                    this.checkListed();
                },
                placeCountryChanged() {
                    this.suggestions = [];
                    this.checkListed();
                    this.$nextTick(() => document.getElementById('input-place-name')?.focus({ preventScroll: true }));
                },
                campusTyped() {
                    this.campusListed = false;
                    this.revalidate();
                    clearTimeout(this.suggestTimer);
                    this.suggestTimer = setTimeout(() => this.suggest(), 220);
                },
                suggest() {
                    const country = this.answers.study_country;
                    const query = String(this.answers.campus_name || '').trim();

                    if (this.isEmpty(country) || query.length < 2) {
                        this.suggestions = [];

                        return;
                    }

                    this.$wire.searchInstitutions(country, query).then((items) => {
                        if (country === this.answers.study_country && query === String(this.answers.campus_name || '').trim()) {
                            this.suggestions = Array.isArray(items) ? items : [];
                        }
                    }).catch(() => {
                        this.suggestions = [];
                    });
                },
                pickCampus(item) {
                    this.answers.campus_name = item.name;
                    this.campusListed = true;
                    this.suggestions = [];

                    if (item.ownership) {
                        this.answers.campus_type = item.ownership;
                    }

                    this.save();
                    this.revalidate();
                },
                checkListed() {
                    const country = this.answers.study_country;
                    const name = String(this.answers.campus_name || '').trim();

                    this.campusListed = false;

                    if (this.placeKind !== 'university' || this.isEmpty(country) || name === '') {
                        return;
                    }

                    this.$wire.searchInstitutions(country, name).then((items) => {
                        const wanted = name.toLowerCase();

                        this.campusListed = (items || []).some((item) => item.name.toLowerCase() === wanted || String(item.short || '').toLowerCase() === wanted);
                    }).catch(() => {});
                },
                isEmpty(value) {
                    return value === null || value === undefined || String(value).trim() === '';
                },
                isAnswered(key) {
                    if (key === 'study_field') {
                        return ! this.isEmpty(this.answers.study_field) && ! this.isEmpty(this.answers.province);
                    }

                    if (key === 'desired_location') {
                        return ! this.isEmpty(this.answers.study_country) && (this.isTransition || ! this.isEmpty(this.answers[this.placeKey]));
                    }

                    if (key === 'gpa') {
                        return ! this.isEmpty(this.answers[this.scoreKey]);
                    }

                    return ! this.isEmpty(this.answers[key]);
                },
                hasError(key) {
                    return Boolean(this.fieldErrors[key]);
                },
                requiredMessage(key) {
                    const label = this.labels[key];

                    return label ? label + ' belum dijawab nih.' : 'Pertanyaan ini belum kamu jawab.';
                },
                validateStep(key) {
                    const value = key === 'gpa' ? this.answers[this.scoreKey] : this.answers[key];

                    if (key === 'desired_location') {
                        if (this.isEmpty(this.answers.study_country)) {
                            return 'Pilih negaranya dulu ya.';
                        }

                        if (! this.isTransition && this.isEmpty(this.answers[this.placeKey])) {
                            return this.placeKind === 'school' ? 'Isi nama sekolahmu dulu ya.' : 'Isi nama kampusmu dulu ya.';
                        }

                        return '';
                    }

                    if (key === 'study_field' && this.isEmpty(value)) {
                        return 'Rumpun jurusan belum dipilih nih.';
                    }

                    if (key === 'study_field' && this.isEmpty(this.answers.province)) {
                        return 'Pilih provinsimu dulu ya, ada beasiswa khusus daerah.';
                    }

                    if (key === 'gpa' && this.isEmpty(value)) {
                        return this.usesReport ? 'Isi rata-rata nilai rapormu dulu ya.' : 'Isi IPK-mu dulu ya.';
                    }

                    if (this.isEmpty(value)) {
                        return this.requiredMessage(key);
                    }

                    if (key === 'age') {
                        const age = Number(value);

                        if (! Number.isFinite(age) || age < 11 || age > 60) {
                            return 'Usia harus di antara 11 sampai 60 tahun ya.';
                        }
                    }

                    if (key === 'gpa') {
                        const score = Number(value);
                        const top = this.usesReport ? 100 : 4;

                        if (! Number.isFinite(score) || score < 0 || score > top) {
                            return this.usesReport ? 'Nilai rapor diisi dalam skala 0 sampai 100 ya.' : 'IPK diisi dalam skala 0 sampai 4 ya.';
                        }
                    }

                    if (key === 'phone') {
                        const phone = String(value).trim();

                        if (phone.length < 10 || phone.length > 15) {
                            return 'Nomor telepon harus 10 sampai 15 karakter.';
                        }

                        if (! /^[0-9+\-\s]+$/.test(phone)) {
                            return 'Nomor telepon cuma boleh berisi angka, tanda +, tanda -, dan spasi.';
                        }
                    }

                    return '';
                },
                setFieldError(key, message) {
                    this.fieldErrors = { ...this.fieldErrors, [key]: message };
                },
                revalidate() {
                    const key = this.currentKey;

                    if (this.hasError(key)) {
                        this.setFieldError(key, this.validateStep(key));
                    }
                },
                focusInvalid(key) {
                    this.$nextTick(() => {
                        const scope = this.$root.querySelector('[data-step=' + key + ']');
                        const control = scope ? (scope.querySelector('input:checked') || scope.querySelector('input')) : null;

                        if (control) {
                            control.focus({ preventScroll: false });
                        }
                    });
                },
                jumpTo(number, { focus = true } = {}) {
                    if (number < 1 || number > this.total) {
                        return;
                    }

                    clearTimeout(this.advanceTimer);
                    this.dir = number < this.step ? 'back' : 'fwd';
                    this.step = number;
                    this.announcement = 'Langkah ' + number + ' dari ' + this.total + ': ' + this.currentLabel;
                    this.syncUrl();

                    if (this.currentKey === 'desired_location') {
                        this.preparePlace();
                    }

                    this.$nextTick(() => {
                        this.revealActiveStep();

                        if (focus) {
                            const heading = document.getElementById('step-heading-' + this.currentKey);

                            if (heading) {
                                heading.focus({ preventScroll: true });
                            }
                        }
                    });
                },
                revealActiveStep() {
                    const active = this.$refs.stepper ? this.$refs.stepper.querySelector('[aria-current=step]') : null;

                    if (active && typeof active.scrollIntoView === 'function') {
                        active.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
                    }
                },
                goTo(number) {
                    this.error = '';
                    this.jumpTo(number);
                },
                next() {
                    const key = this.currentKey;
                    const problem = this.validateStep(key);

                    this.setFieldError(key, problem);

                    if (problem) {
                        this.focusInvalid(key);

                        return;
                    }

                    this.error = '';

                    if (this.isLast) {
                        this.finish();

                        return;
                    }

                    this.jumpTo(this.step + 1);
                },
                back() {
                    if (this.step > 1) {
                        this.goTo(this.step - 1);
                    }
                },
                autoAdvance() {
                    {{-- Only after a tap or click: arrow keys inside a radio group also fire change, and must not skip ahead. --}}
                    if (Date.now() - this.pointerPick > 1200 || this.isLast) {
                        return;
                    }

                    {{-- A college level still asks the semester on the same step. --}}
                    if (this.currentKey === 'level' && (this.isCollege || this.isSchool)) {
                        {{-- Revisi 2026-12-10: on a phone the follow-up select sits below the options, so bring it into view. --}}
                        this.$nextTick(() => {
                            const follow = document.getElementById(this.isSchool ? 'input-school-grade' : 'input-semester');
                            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                            follow?.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' });
                        });

                        return;
                    }

                    {{-- Permintaan Farhan 2026-12-11: the optional follow-up on the same step (other scholarship, destination
                         countries abroad) comes into view instead of skipping ahead. --}}
                    const follow_id = this.currentKey === 'has_sktm' && this.isEmpty(this.answers.other_scholarship)
                        ? 'input-other-scholarship'
                        : null;

                    if (follow_id) {
                        this.$nextTick(() => {
                            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                            document.getElementById(follow_id)?.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' });
                        });

                        return;
                    }

                    const from = this.step;

                    clearTimeout(this.advanceTimer);
                    this.advanceTimer = setTimeout(() => {
                        if (this.step === from && ! this.submitting && ! this.composing) {
                            window.skularSfx?.play('next');
                            this.next();
                        }
                    }, 420);
                },
                {{-- Revisi 2026-12-10 (Farhan "auto next setelah menjawab"): a settled wheel on the level step moves on
                     once nothing else is missing (a graduate still picks the year); another touch cancels it. --}}
                wheelSettled() {
                    if (this.currentKey !== 'level' || this.isLast) {
                        return;
                    }

                    if ((this.isSchool && ! this.answers.school_grade) || (this.isGraduated && ! this.answers.graduation_year)) {
                        return;
                    }

                    const from = this.step;

                    clearTimeout(this.advanceTimer);
                    this.advanceTimer = setTimeout(() => {
                        if (this.step === from && ! this.submitting && ! this.composing && ! this.validateStep('level')) {
                            window.skularSfx?.play('next');
                            this.next();
                        }
                    }, 1100);
                },
                bump(key, delta) {
                    const current = Number(this.answers[key]);
                    const value = this.isEmpty(this.answers[key]) || ! Number.isFinite(current)
                        ? 17
                        : Math.min(60, Math.max(11, Math.round(current) + delta));

                    this.answers[key] = String(value);
                    this.bumpDir = '';
                    this.$nextTick(() => {
                        this.bumpDir = delta > 0 ? 'up' : 'down';
                    });
                    this.save();
                    this.revalidate();
                },
                onSubmit() {
                    if (this.isLast) {
                        this.finish();
                    } else {
                        this.next();
                    }
                },
                syncUrl() {
                    try {
                        const url = new URL(window.location.href);

                        if (this.step > 1) {
                            url.searchParams.set('step', String(this.step));
                        } else {
                            url.searchParams.delete('step');
                        }

                        window.history.replaceState({}, '', url);
                    } catch (error) {
                        // A blocked history API never breaks the wizard.
                    }
                },
                payload() {
                    const data = {};

                    this.steps.forEach((key) => {
                        data[key] = this.answers[key] ?? null;
                    });

                    data.semester = this.isCollege ? (this.answers.semester || null) : null;
                    data.school_grade = this.isSchool ? (this.answers.school_grade || null) : null;
                    data.graduation_year = this.isGraduated ? (this.answers.graduation_year || null) : null;
                    data.gpa = this.usesReport ? null : (this.answers.gpa ?? null);
                    data.report_average = this.usesReport ? (this.answers.report_average ?? null) : null;

                    ['major', 'province', 'gender'].forEach((part) => {
                        data[part] = this.answers[part] || null;
                    });

                    {{-- Revisi 2026-12-11: the service derives the location, countries and campus kind from the place step. --}}
                    data.study_country = this.answers.study_country || null;
                    data.campus_name = this.placeKind === 'university' ? (this.answers.campus_name || null) : null;
                    data.school_name = this.placeKind === 'school' ? (this.answers.school_name || null) : null;
                    data.campus_type = this.needsOwnership && ['negeri', 'swasta'].includes(this.answers.campus_type) ? this.answers.campus_type : null;
                    data.desired_location = null;

                    ['other_scholarship', 'has_disability'].forEach((part) => {
                        const value = this.answers[part];

                        data[part] = value === '1' || value === true ? true : ((value === '0' || value === false) ? false : null);
                    });

                    data.desired_countries = [];

                    const sktm = this.answers.has_sktm;

                    data.has_sktm = sktm === '1' || sktm === true
                        ? true
                        : ((sktm === '0' || sktm === false) ? false : null);

                    return data;
                },
                finish() {
                    if (this.submitting) {
                        return;
                    }

                    for (let index = 0; index < this.steps.length; index++) {
                        const key = this.steps[index];
                        const problem = this.validateStep(key);

                        if (problem) {
                            this.jumpTo(index + 1, { focus: false });
                            this.setFieldError(key, problem);
                            this.focusInvalid(key);

                            return;
                        }
                    }

                    this.submitting = true;
                    this.error = '';
                    this.composing = true;
                    this.composeStage = 0;

                    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                    if (reduced) {
                        this.composeStage = 2;
                        this.send();

                        return;
                    }

                    setTimeout(() => {
                        this.composeStage = 1;
                        window.skularSfx?.play('check');
                    }, 650);

                    setTimeout(() => {
                        this.composeStage = 2;
                        window.skularSfx?.play('check');
                        this.send();
                    }, 1300);
                },
                send() {
                    this.$wire.submit(this.payload()).then((result) => {
                        this.submitting = false;

                        if (result && result.ok) {
                            this.clearSaved();
                            this.composeStage = 3;
                            window.skularSfx?.play('success');

                            try {
                                {{-- One-time flag: the recommendation page throws confetti once after profiling. --}}
                                window.sessionStorage.setItem('skular.profiling.celebrate', '1');
                            } catch (error) {
                                // Without storage the page simply skips the confetti.
                            }

                            return;
                        }

                        this.composing = false;

                        const message = (result && result.message) ? result.message : 'Jawabanmu belum bisa disimpan. Coba lagi ya.';

                        if (result && typeof result.step === 'number') {
                            this.jumpTo(result.step, { focus: false });
                            this.setFieldError(this.steps[result.step - 1], message);
                            this.focusInvalid(this.steps[result.step - 1]);

                            return;
                        }

                        this.error = message;
                    }).catch(() => {
                        this.submitting = false;
                        this.composing = false;
                        this.error = 'Koneksi lagi kurang stabil nih. Tenang, jawabanmu masih aman di halaman ini. Coba kirim ulang ya.';
                    });
                },
                save() {
                    try {
                        window.sessionStorage.setItem(this.storageKey, JSON.stringify(this.answers));
                    } catch (error) {
                        // Private mode or a full quota: the in-memory state still works.
                    }
                },
                restore() {
                    try {
                        const saved = JSON.parse(window.sessionStorage.getItem(this.storageKey) || 'null');

                        if (! saved || typeof saved !== 'object') {
                            return;
                        }

                        Object.keys(this.answers).forEach((key) => {
                            if (! Object.prototype.hasOwnProperty.call(saved, key)) {
                                return;
                            }

                            const value = saved[key];

                            if (value === null || value === undefined || String(value).trim() === '') {
                                return;
                            }

                            this.answers[key] = value;
                        });
                    } catch (error) {
                        this.clearSaved();
                    }
                },
                clearSaved() {
                    try {
                        window.sessionStorage.removeItem(this.storageKey);
                    } catch (error) {
                        // Nothing to clear.
                    }
                },
                stepState(number) {
                    if (number === this.step) {
                        return 'current';
                    }

                    if (this.hasError(this.steps[number - 1])) {
                        return 'error';
                    }

                    return this.isAnswered(this.steps[number - 1]) ? 'done' : 'todo';
                }
            }"
        >
            {{-- Soft decorative curves left and right of the column (desktop only). --}}
            <svg class="pointer-events-none absolute top-24 -left-40 hidden h-72 w-32 text-brand-gold/40 xl:block" viewBox="0 0 120 280" fill="none" aria-hidden="true">
                <path d="M110 6C40 40 10 110 30 170s70 80 50 104" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-dasharray="2 12" />
            </svg>
            <svg class="pointer-events-none absolute top-64 -right-40 hidden h-72 w-32 text-brand-teal-light/50 xl:block" viewBox="0 0 120 280" fill="none" aria-hidden="true">
                <path d="M10 6c70 34 100 104 80 164S20 250 40 274" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-dasharray="2 12" />
            </svg>

            {{-- Top bar: round back button, progress bar, sound toggle; step dots below for jumping. --}}
            <header class="flex min-w-0 flex-col gap-3" x-show="! composing">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        x-on:click="back()"
                        x-bind:disabled="step <= 1 || submitting"
                        x-bind:aria-disabled="step <= 1 ? 'true' : 'false'"
                        class="sk-btn-3d sk-btn--outline flex size-11 shrink-0 items-center justify-center rounded-full disabled:invisible"
                        aria-label="{{ __('Kembali ke pertanyaan sebelumnya') }}"
                        data-sfx="back"
                        data-test="profiling-back"
                    >
                        <x-icons.app-icon name="arrow-left" class="size-5" />
                    </button>

                    <div
                        class="h-2.5 min-w-0 flex-1 overflow-hidden rounded-full bg-brand-cream-deep"
                        role="progressbar"
                        aria-valuenow="{{ $this->progress['percentage'] }}"
                        x-bind:aria-valuenow="progressPercent"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-label="{{ __('Progres profiling') }}"
                    >
                        <div
                            class="h-full rounded-full bg-brand-gold transition-[width] duration-700 ease-out motion-reduce:transition-none"
                            style="width: {{ $this->progress['percentage'] }}%"
                            x-bind:style="'width: ' + progressPercent + '%'"
                        ></div>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 px-1">
                    <p class="font-display text-sm font-bold text-zinc-700">
                        {{ $has_profile ? __('Profiling ulang') : __('Kenalan dulu') }}
                        <span class="text-zinc-400" aria-hidden="true">·</span>
                        <span class="text-brand-teal" x-text="currentLabel">{{ $this->currentLabel }}</span>
                    </p>
                    <p class="num shrink-0 font-display text-xs font-bold text-zinc-500">
                        <span x-text="answeredCount">{{ $this->progress['completed'] }}</span>/{{ count($this->steps) }} {{ __('terisi') }}
                    </p>
                </div>

                <nav aria-label="{{ __('Progres langkah') }}" class="min-w-0">
                    <ol x-ref="stepper" class="sk-no-scrollbar flex gap-1.5 overflow-x-auto px-1 pb-1">
                        @foreach ($this->steps as $index => $key)
                            @php
                                $number = $index + 1;
                                $label = \App\Livewire\Profiling\Wizard::STEP_LABELS[$key] ?? '';
                            @endphp

                            <li class="shrink-0">
                                <button
                                    type="button"
                                    x-on:click="goTo({{ $number }})"
                                    data-test="stepper-dot-{{ $key }}"
                                    data-sfx="tap"
                                    class="num flex size-8 items-center justify-center rounded-full border-2 font-display text-xs font-extrabold transition-colors"
                                    x-bind:class="{
                                        'border-brand-gold bg-brand-gold text-brand-ink': stepState({{ $number }}) === 'current',
                                        'border-brand-teal-soft bg-brand-teal-soft text-brand-teal-deep': stepState({{ $number }}) === 'done',
                                        'border-red-300 bg-red-50 text-red-700': stepState({{ $number }}) === 'error',
                                        'border-brand-line bg-white text-zinc-500 hover:border-brand-gold': stepState({{ $number }}) === 'todo',
                                    }"
                                    aria-current="{{ $number === $step ? 'step' : 'false' }}"
                                    x-bind:aria-current="step === {{ $number }} ? 'step' : 'false'"
                                    aria-label="{{ __('Langkah :number: :label', ['number' => $number, 'label' => $label]) }}"
                                    title="{{ $label }}"
                                >
                                    <x-icons.app-icon name="check" class="size-3.5" x-show="stepState({{ $number }}) === 'done'" x-cloak />
                                    <span x-show="stepState({{ $number }}) !== 'done'">{{ $number }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ol>
                </nav>

                <p class="sr-only" role="status" aria-live="polite" x-text="announcement"></p>
            </header>

            <form
                class="flex flex-col gap-6"
                x-show="! composing"
                x-on:submit.prevent="onSubmit()"
                x-on:change="save(); revalidate()"
                x-on:input.debounce.250ms="save(); revalidate()"
                novalidate
            >
                <button type="submit" class="sr-only" tabindex="-1" aria-hidden="true">{{ __('Lanjut') }}</button>

                @php
                    $stepAttributes = 'x-bind:class="dir === \'back\' ? \'sk-step-back\' : \'sk-step-fwd\'"';
                    $errorClass = 'mt-3 flex items-start gap-1.5 text-sm font-medium text-red-700';
                    $groupEvents = 'x-on:pointerdown="pointerPick = Date.now()" x-on:change="autoAdvance()"';
                    $bigNumber = 'num h-16! text-center! font-display text-4xl! font-extrabold';
                @endphp

                <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="level" x-show="currentKey === 'level'" {!! $stepAttributes !!} @if ($this->activeStep !== 'level') x-cloak @endif>
                    <legend class="mb-5 w-full">
                        @include('livewire.profiling.partials.question', ['key' => 'level', 'question' => __('Sekarang kamu lagi di jenjang pendidikan apa?'), 'hint' => __('Ini dipakai buat nyaring beasiswa yang buka buat jenjangmu.')])
                    </legend>

                    <div role="radiogroup" aria-labelledby="step-heading-level" aria-describedby="error-level" class="grid grid-cols-2 gap-2.5 sm:grid-cols-4" {!! $groupEvents !!}>
                        @foreach ($this->levelOptions as $value => $label)
                            <x-forms.selection-card
                                grouped="single"
                                compact
                                model="answers.level"
                                :value="$value"
                                :title="$label"
                                class="sk-opt-in min-h-14"
                                style="--i: {{ $loop->index }}"
                                data-test="option-level-{{ $value }}"
                            />
                        @endforeach
                    </div>

                    {{-- Follow-ups of the level, as swipeable wheels (revisi 2026-12-10, Farhan "box swipe yang lucu"):
                         the semester for college (revisi 2026-12-07; semester 1 answers the rapor, keputusan 2026-12-08),
                         the kelas for school and the graduation year once graduated (revisi 2026-12-10, optional). A
                         settled wheel moves on by itself (wheelSettled()). --}}
                    <div class="mt-5 flex flex-wrap items-start justify-center gap-4" x-show="isCollege || isSchool" x-cloak x-on:wheel-settled="wheelSettled()" x-on:pointerdown="clearTimeout(advanceTimer)">
                        <div class="grid w-40 justify-items-center gap-1.5" x-show="isCollege">
                            <span class="font-display text-sm font-bold text-ink">{{ __('Sekarang semester') }}</span>
                            <x-forms.wheel-picker model="answers.semester" id="input-semester" test="input-semester" :label="__('Sekarang semester')"
                                :options="['' => __('Sudah lulus')] + collect(range(1, 14))->mapWithKeys(fn (int $n): array => [$n => __('Semester :n', ['n' => $n])])->all()" class="w-full" />
                        </div>

                        {{-- The kelas follows the level (SMP 7-9, SMA/SMK 10-12). --}}
                        <template x-if="isSchool">
                            <div class="grid w-40 justify-items-center gap-1.5">
                                <span class="font-display text-sm font-bold text-ink">{{ __('Sekarang kelas') }}</span>
                                <template x-if="answers.level === 'SMP'">
                                    <x-forms.wheel-picker model="answers.school_grade" id="input-school-grade" test="input-school-grade" :label="__('Sekarang kelas')"
                                        :options="['' => __('Pilih'), '7' => __('Kelas 7'), '8' => __('Kelas 8'), '9' => __('Kelas 9'), 'lulus' => __('Sudah lulus')]" class="w-full" />
                                </template>
                                <template x-if="answers.level !== 'SMP'">
                                    <x-forms.wheel-picker model="answers.school_grade" id="input-school-grade" test="input-school-grade" :label="__('Sekarang kelas')"
                                        :options="['' => __('Pilih'), '10' => __('Kelas 10'), '11' => __('Kelas 11'), '12' => __('Kelas 12'), 'lulus' => __('Sudah lulus')]" class="w-full" />
                                </template>
                            </div>
                        </template>

                        <div class="grid w-40 justify-items-center gap-1.5" x-show="isGraduated" x-cloak>
                            <span class="font-display text-sm font-bold text-ink">{{ __('Lulus tahun') }}</span>
                            <x-forms.wheel-picker model="answers.graduation_year" id="input-graduation-year" test="input-graduation-year" :label="__('Lulus tahun')"
                                :options="['' => __('Pilih')] + collect(range((int) now()->year, (int) now()->year - 10))->mapWithKeys(fn (int $year): array => [$year => (string) $year])->all()" class="w-full" />
                        </div>
                    </div>

                    <p id="error-level" class="{{ $errorClass }}" role="alert" x-show="hasError('level')" x-cloak>
                        <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                        <span x-text="fieldErrors.level"></span>
                    </p>
                </fieldset>

                <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="age" x-show="currentKey === 'age'" {!! $stepAttributes !!} @if ($this->activeStep !== 'age') x-cloak @endif>
                    <legend class="mb-5 w-full">
                        @include('livewire.profiling.partials.question', ['key' => 'age', 'question' => __('Berapa usiamu sekarang?'), 'hint' => __('Soalnya beberapa beasiswa punya batas usia maksimal pendaftar.'), 'hintId' => 'hint-age'])
                    </legend>

                    <div class="flex items-center justify-center gap-4">
                        <button type="button" x-on:click="bump('age', -1)" class="sk-btn-3d sk-btn--outline flex size-14 shrink-0 items-center justify-center rounded-2xl" aria-label="{{ __('Kurangi usia satu tahun') }}" data-sfx="tap">
                            <x-icons.app-icon name="minus" class="size-6" />
                        </button>

                        <div class="w-32 overflow-hidden">
                            <x-forms.input
                                name="age"
                                x-model="answers.age"
                                type="number"
                                inputmode="numeric"
                                min="15"
                                max="60"
                                aria-labelledby="step-heading-age"
                                aria-describedby="hint-age error-age"
                                x-bind:aria-invalid="hasError('age') ? 'true' : 'false'"
                                x-bind:class="(hasError('age') ? 'border-red-500! focus:ring-red-500! ' : '') + (bumpDir === 'up' ? 'sk-bump-up' : (bumpDir === 'down' ? 'sk-bump-down' : ''))"
                                class="{{ $bigNumber }}"
                                :placeholder="__('21')"
                                data-test="input-age"
                            />
                        </div>

                        <button type="button" x-on:click="bump('age', 1)" class="sk-btn-3d sk-btn--outline flex size-14 shrink-0 items-center justify-center rounded-2xl" aria-label="{{ __('Tambah usia satu tahun') }}" data-sfx="tap">
                            <x-icons.app-icon name="plus" class="size-6" />
                        </button>
                    </div>
                    <p class="mt-2 text-center text-sm text-zinc-500">{{ __('tahun') }}</p>

                    {{-- Revisi 2026-12-09: optional, for scholarships limited to one gender (tap again to clear). --}}
                    <div class="mt-5 flex flex-wrap items-center justify-center gap-2" role="radiogroup" aria-label="{{ __('Jenis kelamin (opsional)') }}" data-test="input-gender">
                        <span class="font-display text-sm font-bold text-zinc-600">{{ __('Kamu') }}</span>
                        @foreach (\App\Enums\Gender::cases() as $gender)
                            <button
                                type="button"
                                role="radio"
                                x-on:click="answers.gender = answers.gender === @js($gender->value) ? null : @js($gender->value)"
                                x-bind:aria-checked="answers.gender === @js($gender->value) ? 'true' : 'false'"
                                x-bind:class="answers.gender === @js($gender->value) ? 'border-brand-teal bg-brand-teal-soft text-brand-teal-deep' : 'border-brand-line bg-white text-brand-ink'"
                                class="rounded-full border-2 px-3.5 py-1.5 font-display text-sm font-bold transition"
                                data-sfx="select"
                                data-test="option-gender-{{ $gender->value }}"
                            >{{ $gender->getLabel() }}</button>
                        @endforeach
                        <span class="text-xs text-zinc-500">{{ __('opsional') }}</span>
                    </div>

                    {{-- Permintaan Farhan 2026-12-11: optional and sensitive, only to show disability lanes (tap again to clear). --}}
                    <div class="mt-3 flex flex-wrap items-center justify-center gap-2" role="radiogroup" aria-label="{{ __('Penyandang disabilitas (opsional)') }}" data-test="input-disability">
                        <span class="font-display text-sm font-bold text-zinc-600">{{ __('Penyandang disabilitas?') }}</span>
                        @foreach (['1' => __('Ya'), '0' => __('Tidak')] as $value => $label)
                            <button
                                type="button"
                                role="radio"
                                x-on:click="answers.has_disability = answers.has_disability === @js($value) ? null : @js($value)"
                                x-bind:aria-checked="answers.has_disability === @js($value) ? 'true' : 'false'"
                                x-bind:class="answers.has_disability === @js($value) ? 'border-brand-teal bg-brand-teal-soft text-brand-teal-deep' : 'border-brand-line bg-white text-brand-ink'"
                                class="rounded-full border-2 px-3.5 py-1.5 font-display text-sm font-bold transition"
                                data-sfx="select"
                                data-test="option-disability-{{ $value }}"
                            >{{ $label }}</button>
                        @endforeach
                        <x-ui.hint>{{ __('Opsional. Hanya dipakai untuk menampilkan beasiswa dan jalur khusus disabilitas, tidak dibagikan ke siapa pun. Bisa kamu hapus kapan saja.') }}</x-ui.hint>
                    </div>

                    <p id="error-age" class="{{ $errorClass }} justify-center" role="alert" x-show="hasError('age')" x-cloak>
                        <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                        <span x-text="fieldErrors.age"></span>
                    </p>
                </fieldset>

                <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="gpa" x-show="currentKey === 'gpa'" {!! $stepAttributes !!} @if ($this->activeStep !== 'gpa') x-cloak @endif>
                    <legend class="mb-5 w-full">
                        <div x-show="! usesReport">
                            @include('livewire.profiling.partials.question', ['key' => 'gpa', 'question' => __('Berapa IPK terakhirmu?'), 'hint' => __('Skala 0-4.'), 'hintId' => 'hint-gpa', 'hintOpen' => true])
                        </div>
                        <div x-show="usesReport" x-cloak>
                            @include('livewire.profiling.partials.question', ['key' => 'report_average', 'question' => __('Berapa rata-rata nilai rapormu?'), 'hint' => __('Skala 0-100, rapor semester terakhir.'), 'hintId' => 'hint-report', 'hintOpen' => true])
                        </div>
                    </legend>

                    {{-- Keputusan Farhan 2026-12-08: no IPK yet (SMP/SMA/SMK or semester 1), so the rapor average. --}}
                    <div x-show="usesReport" x-cloak>
                        <div class="flex items-center justify-center gap-4">
                            <div class="w-36">
                                <x-forms.input
                                    name="report_average"
                                    x-model="answers.report_average"
                                    type="number"
                                    inputmode="decimal"
                                    step="0.1"
                                    min="0"
                                    max="100"
                                    aria-labelledby="step-heading-report_average"
                                    aria-describedby="hint-report error-gpa"
                                    x-bind:aria-invalid="hasError('gpa') ? 'true' : 'false'"
                                    x-bind:class="hasError('gpa') ? 'border-red-500! focus:ring-red-500!' : ''"
                                    class="{{ $bigNumber }}"
                                    :placeholder="__('85')"
                                    data-test="input-report-average"
                                />
                            </div>

                            <span x-show="gpaBand" x-cloak x-text="gpaBand" class="rounded-full bg-brand-teal-soft px-3 py-1 font-display text-sm font-bold text-brand-teal-deep"></span>
                        </div>

                        <input
                            type="range"
                            min="0"
                            max="100"
                            step="0.5"
                            x-model="answers.report_average"
                            x-on:change="window.skularSfx?.play('tap')"
                            class="sk-range mt-6 w-full"
                            aria-label="{{ __('Geser untuk mengisi nilai rapor') }}"
                            data-sfx="none"
                        />
                        <div class="num mt-1 flex justify-between px-1 font-display text-xs font-bold text-zinc-400" aria-hidden="true">
                            <span>0</span><span>25</span><span>50</span><span>75</span><span>100</span>
                        </div>
                    </div>

                    <div x-show="! usesReport">
                    <div class="flex items-center justify-center gap-4">
                        <div class="w-36">
                            <x-forms.input
                                name="gpa"
                                x-model="answers.gpa"
                                type="number"
                                inputmode="decimal"
                                step="0.01"
                                min="0"
                                max="4"
                                aria-labelledby="step-heading-gpa"
                                aria-describedby="hint-gpa error-gpa"
                                x-bind:aria-invalid="hasError('gpa') ? 'true' : 'false'"
                                x-bind:class="hasError('gpa') ? 'border-red-500! focus:ring-red-500!' : ''"
                                class="{{ $bigNumber }}"
                                :placeholder="__('3.50')"
                                data-test="input-gpa"
                            />
                        </div>

                        <span x-show="gpaBand" x-cloak x-text="gpaBand" class="rounded-full bg-brand-teal-soft px-3 py-1 font-display text-sm font-bold text-brand-teal-deep"></span>
                    </div>

                    <input
                        type="range"
                        min="0"
                        max="4"
                        step="0.01"
                        x-model="answers.gpa"
                        x-on:change="window.skularSfx?.play('tap')"
                        class="sk-range mt-6 w-full"
                        aria-label="{{ __('Geser untuk mengisi IPK') }}"
                        data-sfx="none"
                    />
                    <div class="num mt-1 flex justify-between px-1 font-display text-xs font-bold text-zinc-400" aria-hidden="true">
                        <span>0</span><span>1</span><span>2</span><span>3</span><span>4</span>
                    </div>
                    </div>

                    <p id="error-gpa" class="{{ $errorClass }} justify-center" role="alert" x-show="hasError('gpa')" x-cloak>
                        <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                        <span x-text="fieldErrors.gpa"></span>
                    </p>

                    {{-- Revisi 2026-12-10: optional language score, read by the matching (scholarships.language_minimums). --}}
                    <label class="mt-6 flex flex-col gap-1.5 rounded-2xl border-2 border-dashed border-brand-line bg-white/70 px-4 py-3" data-test="profiling-language-score">
                        <span class="flex items-center gap-1.5 font-display text-sm font-extrabold text-brand-ink">
                            <x-icons.app-icon name="language" class="size-4 text-brand-teal" />
                            {{ __('Skor tes bahasa (opsional)') }}
                        </span>
                        <input type="text" x-model="answers.language_score" maxlength="120" class="sk-field h-11 w-full rounded-2xl px-4" placeholder="{{ __('Mis. IELTS 6.5 atau TOEFL ITP 550') }}" autocomplete="off" />
                        <span class="text-xs text-zinc-500">{{ __('Biar cocok dengan syarat bahasa beasiswa. Kosongkan kalau belum punya.') }}</span>
                    </label>
                </fieldset>

                <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="has_sktm" x-show="currentKey === 'has_sktm'" {!! $stepAttributes !!} @if ($this->activeStep !== 'has_sktm') x-cloak @endif>
                    <legend class="mb-5 w-full">
                        @include('livewire.profiling.partials.question', ['key' => 'has_sktm', 'question' => __('Apakah kamu punya SKTM, KIS, atau KIP?'), 'hint' => __('Buat nyocokin beasiswa afirmasi.')])
                    </legend>

                    <div role="radiogroup" aria-labelledby="step-heading-has_sktm" aria-describedby="error-has_sktm" class="grid gap-3" {!! $groupEvents !!}>
                        <x-forms.selection-card
                            grouped="single"
                            model="answers.has_sktm"
                            value="1"
                            :title="__('Ya, punya')"
                            :description="__('Punya Surat Keterangan Tidak Mampu, KIS, atau sejenisnya.')"
                            icon="document-text"
                            class="sk-opt-in"
                            style="--i: 0"
                            data-test="option-sktm-1"
                        />

                        <x-forms.selection-card
                            grouped="single"
                            model="answers.has_sktm"
                            value="0"
                            :title="__('Belum / nggak ada')"
                            :description="__('Aman kok, mayoritas beasiswa tetap terbuka lebar tanpa dokumen ini.')"
                            icon="x-circle"
                            class="sk-opt-in"
                            style="--i: 1"
                            data-test="option-sktm-0"
                        />
                    </div>

                    {{-- Permintaan Farhan 2026-12-11: optional, for scholarships that forbid double funding (tap again to clear). --}}
                    <div id="input-other-scholarship" class="mt-4 flex flex-wrap items-center gap-2" role="radiogroup" aria-label="{{ __('Sedang menerima beasiswa lain (opsional)') }}" data-test="input-other-scholarship">
                        <span class="font-display text-sm font-bold text-zinc-600">{{ __('Sekarang lagi menerima beasiswa lain?') }}</span>
                        @foreach (['1' => __('Ya'), '0' => __('Tidak')] as $value => $label)
                            <button
                                type="button"
                                role="radio"
                                x-on:click="answers.other_scholarship = answers.other_scholarship === @js($value) ? null : @js($value)"
                                x-bind:aria-checked="answers.other_scholarship === @js($value) ? 'true' : 'false'"
                                x-bind:class="answers.other_scholarship === @js($value) ? 'border-brand-teal bg-brand-teal-soft text-brand-teal-deep' : 'border-brand-line bg-white text-brand-ink'"
                                class="rounded-full border-2 px-3.5 py-1.5 font-display text-sm font-bold transition"
                                data-sfx="select"
                                data-test="option-other-scholarship-{{ $value }}"
                            >{{ $label }}</button>
                        @endforeach
                        <x-ui.hint>{{ __('Opsional. Ada beasiswa yang tidak boleh diterima bersamaan dengan beasiswa lain (double funding).') }}</x-ui.hint>
                    </div>

                    <p id="error-has_sktm" class="{{ $errorClass }}" role="alert" x-show="hasError('has_sktm')" x-cloak>
                        <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                        <span x-text="fieldErrors.has_sktm"></span>
                    </p>
                </fieldset>

                <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="desired_level" x-show="currentKey === 'desired_level'" {!! $stepAttributes !!} @if ($this->activeStep !== 'desired_level') x-cloak @endif>
                    <legend class="mb-5 w-full">
                        @include('livewire.profiling.partials.question', ['key' => 'desired_level', 'question' => __('Kamu cari beasiswa untuk jenjang apa?'), 'hint' => __('Biar yang muncul cuma beasiswa yang kamu tuju.')])
                    </legend>

                    <div role="radiogroup" aria-labelledby="step-heading-desired_level" aria-describedby="error-desired_level" class="grid grid-cols-2 gap-2.5" {!! $groupEvents !!}>
                        @foreach ($this->levelOptions as $value => $label)
                            <x-forms.selection-card
                                grouped="single"
                                compact
                                model="answers.desired_level"
                                :value="$value"
                                :title="$label"
                                class="sk-opt-in min-h-14"
                                style="--i: {{ $loop->index }}"
                                data-test="option-desired-level-{{ $value }}"
                            />
                        @endforeach
                    </div>

                    <p id="error-desired_level" class="{{ $errorClass }}" role="alert" x-show="hasError('desired_level')" x-cloak>
                        <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                        <span x-text="fieldErrors.desired_level"></span>
                    </p>
                </fieldset>

                {{-- Revisi 2026-12-11 (permintaan Farhan, "logika profiling awal-awal"): the place step. When the scholarship is for
                     the next level (e.g. SMA -> S1) it asks the destination country, then the school or campus there;
                     otherwise it asks the country they study in now (Indonesia by default), then their school or campus.
                     This replaces the old "lokasi beasiswa" and "kuliah di mana" questions: the service derives the
                     location, the destination country and the campus kind (ProfilingService::placeAnswers()). --}}
                <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="desired_location" x-show="currentKey === 'desired_location'" {!! $stepAttributes !!} @if ($this->activeStep !== 'desired_location') x-cloak @endif>
                    <legend class="mb-5 w-full">
                        <template x-if="isTransition">
                            <div>@include('livewire.profiling.partials.question', ['key' => 'desired_location', 'question' => __('Mau lanjut ke negara mana?'), 'hint' => __('Biar yang muncul beasiswa untuk negara tujuanmu.')])</div>
                        </template>
                        <template x-if="! isTransition">
                            <div>@include('livewire.profiling.partials.question', ['key' => 'desired_location', 'question' => __('Sekarang kamu sekolah atau kuliah di negara mana?'), 'hint' => __('Biar yang muncul beasiswa yang bisa kamu pakai di tempatmu sekarang.')])</div>
                        </template>
                    </legend>

                    <div class="grid gap-4" x-on:wheel-settled="placeCountryChanged()">
                        <div class="grid justify-items-center gap-1.5">
                            <span class="font-display text-sm font-bold text-ink" x-text="isTransition ? @js(__('Negara tujuan')) : @js(__('Negara'))">{{ __('Negara') }}</span>
                            <x-forms.wheel-picker model="answers.study_country" id="input-study-country" test="input-study-country" :label="__('Negara')"
                                :options="['' => __('Pilih negara')] + $this->countryChoices" class="w-56" />
                        </div>

                        <div x-show="! isEmpty(answers.study_country)" x-cloak class="relative">
                            <label for="input-place-name" class="mb-1 block font-display text-sm font-bold text-zinc-800">
                                <span x-text="placeQuestion"></span>
                                <span class="font-normal text-zinc-500" x-show="isTransition">{{ __('(opsional)') }}</span>
                            </label>

                            <template x-if="placeKind === 'school'">
                                <input id="input-place-name" type="text" maxlength="120" x-model="answers.school_name" x-on:input="revalidate()" class="sk-field h-12 w-full px-4" x-bind:placeholder="placePlaceholder" autocomplete="off" data-test="input-school-name" />
                            </template>

                            <template x-if="placeKind === 'university'">
                                <div>
                                    <input id="input-place-name" type="text" maxlength="120" x-model="answers.campus_name" x-on:input="campusTyped()" x-on:keydown.escape="suggestions = []" class="sk-field h-12 w-full px-4" x-bind:placeholder="placePlaceholder"
                                        autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="place-suggestions" x-bind:aria-expanded="suggestions.length > 0 ? 'true' : 'false'" data-test="input-campus-name" />
                                    <ul id="place-suggestions" role="listbox" x-show="suggestions.length > 0" x-cloak class="mt-1 max-h-60 overflow-y-auto rounded-2xl border-2 border-brand-line bg-white p-1 shadow-card" data-test="place-suggestions">
                                        <template x-for="item in suggestions" x-bind:key="item.name">
                                            <li>
                                                <button type="button" role="option" x-on:click="pickCampus(item)" class="flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2 text-start text-sm text-zinc-800 hover:bg-brand-teal-soft/60" data-sfx="select">
                                                    <span x-text="item.name"></span>
                                                    <span class="shrink-0 text-xs text-zinc-500" x-text="item.short || ''"></span>
                                                </button>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </template>

                            {{-- An Indonesian campus that is not on the list: the mentee says whether it is negeri or swasta. --}}
                            <div x-show="needsOwnership" x-cloak class="mt-3" data-test="input-campus-ownership">
                                <p class="mb-1.5 font-display text-sm font-bold text-zinc-600">{{ __('Kampus negeri atau swasta?') }}</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach (['negeri' => __('Negeri (PTN)'), 'swasta' => __('Swasta (PTS)')] as $value => $label)
                                        <button type="button" role="radio" x-on:click="answers.campus_type = @js($value)"
                                            x-bind:aria-checked="answers.campus_type === @js($value) ? 'true' : 'false'"
                                            x-bind:class="answers.campus_type === @js($value) ? 'border-brand-teal bg-brand-teal-soft text-brand-teal-deep' : 'border-brand-line bg-white text-brand-ink'"
                                            class="rounded-full border-2 px-3 py-1 font-display text-[0.8125rem] font-bold transition" data-sfx="select" data-test="option-campus-ownership-{{ $value }}">{{ $label }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <p id="error-desired_location" class="{{ $errorClass }}" role="alert" x-show="hasError('desired_location')" x-cloak>
                        <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                        <span x-text="fieldErrors.desired_location"></span>
                    </p>
                </fieldset>

                {{-- Data beasiswa 2026-12-08 (masukan mentee): many scholarships limit the study field or the province. Rumpun +
                     province are required (keputusan Farhan 2026-12-08: beasiswa daerah); the major is optional. The campus
                     moved to the place step (revisi 2026-12-11). --}}
                <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="study_field" x-show="currentKey === 'study_field'" {!! $stepAttributes !!} @if ($this->activeStep !== 'study_field') x-cloak @endif>
                    <legend class="mb-5 w-full">
                        @include('livewire.profiling.partials.question', ['key' => 'study_field', 'question' => __('Jurusan apa yang kamu ambil atau tuju?'), 'hint' => __('Belum kuliah? Isi jurusan tujuanmu.'), 'hintOpen' => true])
                    </legend>

                    <div class="grid gap-4">
                        <div>
                            <label for="input-study-field" class="mb-1 block font-display text-sm font-bold text-zinc-800">{{ __('Rumpun jurusan') }}</label>
                            <select id="input-study-field" x-model="answers.study_field" class="sk-field h-12 w-full px-3" aria-describedby="error-study_field" data-test="input-study-field">
                                <option value="">{{ __('Pilih rumpun jurusan') }}</option>
                                @foreach ($this->studyFieldOptions as $value => $option)
                                    <option value="{{ $value }}">{{ $option['label'] }} ({{ $option['examples'] }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="input-major" class="mb-1 block font-display text-sm font-bold text-zinc-800">{{ __('Jurusan') }} <span class="font-normal text-zinc-500">{{ __('(opsional)') }}</span></label>
                                <input id="input-major" type="text" maxlength="120" x-model="answers.major" class="sk-field h-12 w-full px-4" placeholder="{{ __('mis. Teknik Sipil') }}" data-test="input-major" />
                            </div>
                            <div>
                                <p class="mb-1 block font-display text-sm font-bold text-zinc-800">{{ __('Provinsi domisili') }}</p>
                                {{-- Revisi 2026-12-10: a swipeable wheel instead of a long dropdown. --}}
                                <x-forms.wheel-picker model="answers.province" id="input-province" test="input-province" :label="__('Provinsi domisili')"
                                    :options="['' => __('Pilih provinsi')] + collect($this->provinceOptions)->mapWithKeys(fn (string $province): array => [$province => $province])->all()" />
                            </div>
                        </div>
                    </div>

                    <p id="error-study_field" class="{{ $errorClass }}" role="alert" x-show="hasError('study_field')" x-cloak>
                        <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                        <span x-text="fieldErrors.study_field"></span>
                    </p>
                </fieldset>

                <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="phone" x-show="currentKey === 'phone'" {!! $stepAttributes !!} @if ($this->activeStep !== 'phone') x-cloak @endif>
                    <legend class="mb-5 w-full">
                        @include('livewire.profiling.partials.question', ['key' => 'phone', 'question' => __('Nomor WhatsApp atau telepon aktifmu?'), 'hint' => __('Cuma dipakai buat info penting dan pengingat deadline beasiswamu. Anti spam.'), 'hintId' => 'hint-phone'])
                    </legend>

                    {{-- The number is stored exactly as typed (no country prefix is added), so the field shows an icon, not "+62". --}}
                    <div class="relative">
                        <x-icons.app-icon name="phone" class="pointer-events-none absolute start-4 top-1/2 z-10 size-5 -translate-y-1/2 text-brand-teal" />
                        <x-forms.input
                            name="phone"
                            x-model="answers.phone"
                            type="tel"
                            inputmode="tel"
                            aria-labelledby="step-heading-phone"
                            aria-describedby="hint-phone error-phone"
                            x-bind:aria-invalid="hasError('phone') ? 'true' : 'false'"
                            x-bind:class="hasError('phone') ? 'border-red-500! focus:ring-red-500!' : ''"
                            class="h-14! ps-12! font-display text-lg! font-bold"
                            :placeholder="__('081234567890')"
                            autocomplete="tel"
                            data-test="input-phone"
                        />
                    </div>

                    <p id="error-phone" class="{{ $errorClass }}" role="alert" x-show="hasError('phone')" x-cloak>
                        <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                        <span x-text="fieldErrors.phone"></span>
                    </p>
                </fieldset>

                @if ($errors->any())
                    <x-feedback.callout variant="warning" icon="exclamation-triangle" :heading="__('Cek lagi bentar ya')">
                        {{ $errors->first() }}
                    </x-feedback.callout>
                @endif

                <div
                    x-show="error"
                    x-cloak
                    role="alert"
                    class="rounded-2xl border-2 border-amber-300 bg-amber-50 p-3 text-sm text-amber-900"
                >
                    <span class="font-medium" x-text="error"></span>
                </div>

                {{-- Sticky action: one big 3D button, grey (outline) until the current question has an answer. It stays clickable
                     then too, so validation can explain what is missing. --}}
                <div data-scroll-hide class="sk-sticky-fade sticky bottom-[calc(5.5rem+env(safe-area-inset-bottom))] z-10 flex flex-col gap-2 lg:bottom-4">
                    <x-actions.button
                        type="button"
                        size="lg"
                        iconTrailing="arrow-right"
                        x-on:click="next()"
                        x-show="! isLast"
                        x-bind:disabled="submitting"
                        x-bind:class="isAnswered(currentKey) ? '' : 'sk-btn--outline text-zinc-500'"
                        class="w-full"
                        data-test="profiling-next"
                    >
                        {{ __('Lanjut') }}
                    </x-actions.button>

                    <x-actions.button
                        type="button"
                        size="lg"
                        iconTrailing="sparkles"
                        x-on:click="finish()"
                        x-show="isLast"
                        x-cloak
                        x-bind:disabled="submitting"
                        x-bind:class="isAnswered(currentKey) ? '' : 'sk-btn--outline text-zinc-500'"
                        class="w-full"
                        data-test="profiling-finish"
                    >
                        <span x-show="! submitting">{{ $has_profile ? __('Simpan dan cek rekomendasi') : __('Lihat rekomendasiku') }}</span>
                        <span x-show="submitting" x-cloak>{{ __('Lagi nyimpan datamu…') }}</span>
                    </x-actions.button>

                    <p class="hidden text-center text-xs text-zinc-500 sm:block">
                        {{ __('Pertanyaan') }} <span class="num" x-text="step">{{ $step }}</span> {{ __('dari') }} {{ count($this->steps) }}
                        <span aria-hidden="true">·</span>
                        {{ __('tekan Enter untuk lanjut') }}
                    </p>
                </div>
            </form>

            {{-- "Menyusun rekomendasi": two timed rows, then the real request; closes again when saving fails. --}}
            <section
                x-show="composing"
                x-cloak
                class="sk-rise sk-card flex flex-col items-center gap-6 px-6 py-10 text-center"
                role="status"
                aria-live="polite"
                data-test="profiling-composing"
            >
                <div class="relative size-28">
                    <svg class="size-28 -rotate-90" viewBox="0 0 120 120" aria-hidden="true">
                        <circle cx="60" cy="60" r="52" fill="none" stroke="var(--color-brand-cream-deep)" stroke-width="10" />
                        <circle
                            cx="60" cy="60" r="52" fill="none"
                            stroke="var(--color-brand-gold)" stroke-width="10" stroke-linecap="round"
                            stroke-dasharray="326.7"
                            x-bind:stroke-dashoffset="326.7 - (326.7 * Math.min(composeStage, 3) / 3)"
                            class="transition-[stroke-dashoffset] duration-500 ease-out motion-reduce:transition-none"
                        />
                    </svg>
                    <span class="absolute inset-0 flex items-center justify-center text-brand-orange" aria-hidden="true">
                        <x-icons.app-icon name="sparkles" class="size-9" />
                    </span>
                </div>

                <h2 class="text-xl font-extrabold text-zinc-900 sm:text-2xl">{{ __('Lagi nyusun beasiswa yang cocok buatmu') }}</h2>

                <ol class="flex w-full max-w-sm flex-col gap-2.5 text-start">
                    @foreach ([__('Nyocokin profilmu dengan beasiswa yang ada'), __('Ngurutin dari yang paling cocok'), __('Nyiapin langkah belajarmu di Daftar')] as $index => $row)
                        <li class="flex items-center gap-3 rounded-2xl border-2 border-brand-line bg-white px-4 py-3">
                            <span class="flex size-7 shrink-0 items-center justify-center" aria-hidden="true">
                                <span x-show="composeStage > {{ $index }}" x-cloak class="sk-tick flex size-7 items-center justify-center rounded-full bg-brand-gold text-brand-ink">
                                    <x-icons.app-icon name="check" class="size-4" />
                                </span>
                                <span x-show="composeStage === {{ $index }}" class="size-6 animate-spin rounded-full border-[3px] border-brand-line border-t-brand-teal motion-reduce:animate-none"></span>
                                <span x-show="composeStage < {{ $index }}" x-cloak class="size-6 rounded-full border-[3px] border-brand-line"></span>
                            </span>
                            <span class="font-display text-sm font-bold" x-bind:class="composeStage >= {{ $index }} ? 'text-zinc-900' : 'text-zinc-400'">{{ $row }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <p class="px-1 text-xs leading-relaxed text-zinc-600" x-show="! composing">
                <x-icons.app-icon name="lock-closed" class="me-1 inline size-3.5 align-[-2px] text-brand-teal" />
                {{ __('Tersimpan setelah langkah terakhir.') }}
            </p>
        </div>

        {{-- Text size slider and tour switch, also in Pengaturan (revisi 2026-12-05). --}}
        <div class="mx-auto w-full max-w-[540px]">
            <livewire:settings.display-preferences />
        </div>

        {{-- Onboarding coach marks for this page (opens once; replay from /panduan). --}}
        <livewire:onboarding.product-tour tour="profiling" />
    @endif
</div>
