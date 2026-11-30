{{-- Unified Profil Diri page (App\Livewire\Profiling\Wizard): Tab 1 = Profil & Target Beasiswa (summary + 8-step wizard), Tab 2 = CV Saya. --}}
@php
    $profile = $this->profile;
    $has_profile = $profile->hasCompletedProfile();
@endphp

<div class="mx-auto flex w-full max-w-4xl min-w-0 flex-col gap-6 print:gap-4">
    @include('livewire.profiling.partials.header-tabs', ['activeTab' => $tab])

    @if ($tab === 'cv')
        @include('livewire.profiling.partials.cv-tab', [
            'profile' => $profile,
            'sections' => $this->cvSections,
        ])
    @else
        @if ($has_profile)
            <section class="relative overflow-hidden rounded-4xl border border-brand-teal/15 bg-white p-5 shadow-soft sm:p-6" data-test="profile-summary-card">
                <div class="flex flex-col gap-5">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <span class="flex size-13 shrink-0 items-center justify-center rounded-2xl brand-gradient text-lg font-extrabold text-brand-ink shadow-pop">
                                {{ \Illuminate\Support\Str::initials($profile->name, true) }}
                            </span>
                            <div class="min-w-0">
                                <p class="break-words text-lg font-extrabold text-zinc-900">{{ $profile->name }}</p>
                                <p class="break-all text-xs text-zinc-500">{{ $profile->email }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <x-actions.link-button :href="route('profiling', ['tab' => 'cv'])" wire:navigate variant="outline" size="sm" icon="document-text">
                                {{ __('Lihat CV Saya') }}
                            </x-actions.link-button>
                            <x-actions.link-button :href="route('profiling.recommendation')" wire:navigate size="sm" iconTrailing="sparkles">
                                {{ __('Cek Rekomendasi') }}
                            </x-actions.link-button>
                        </div>
                    </div>

                    <dl class="grid gap-3 border-t border-brand-teal/10 pt-4 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ([
                            __('Jenjang saat ini') => $profile->level?->label(),
                            __('Usia') => $profile->age ? __(':age tahun', ['age' => $profile->age]) : null,
                            __('IPK terakhir') => $profile->gpa !== null ? number_format((float) $profile->gpa, 2) : null,
                            __('Target jenjang') => $profile->desired_level?->label(),
                            __('Tujuan studi') => $profile->desired_location?->label(),
                            __('Bidang studi') => $profile->cluster?->label,
                            __('SKTM / KIS') => $profile->has_sktm === null ? null : ($profile->has_sktm ? __('Punya') : __('Belum ada')),
                            __('Nomor telepon') => $profile->phone,
                        ] as $label => $value)
                            @if (filled($value))
                                <div class="rounded-2xl bg-brand-teal/5 px-3.5 py-2.5">
                                    <dt class="text-[0.6875rem] font-semibold tracking-wide text-zinc-500 uppercase">{{ $label }}</dt>
                                    <dd class="mt-0.5 text-sm font-bold text-zinc-900">{{ $value }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </div>
            </section>
        @endif

        <div
            class="flex w-full min-w-0 flex-col gap-5 sm:gap-6"
            data-test="profiling-wizard"
            {{--
                Temporary frontend state + batch submission.

                Every answer lives in this Alpine object. Moving between steps and
                picking cards never reaches Livewire or the database; the draft is
                mirrored to sessionStorage so going back or refreshing the page keeps
                it. The whole profile is sent to $wire.submit() once, from the last
                step, and the backend re-validates it before writing it in one
                transaction.
            --}}
            x-data="{
                steps: @js($this->steps),
                labels: @js($this->stepLabels),
                answers: @js($this->initialAnswers),
                step: @js($this->step),
                storageKey: @js($this->storageKey),
                submitting: false,
                error: '',
                fieldErrors: {},
                announcement: '',
                init() {
                    this.restore();

                    if (! Number.isInteger(this.step) || this.step < 1 || this.step > this.total) {
                        this.step = 1;
                    }

                    this.syncUrl();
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
                isEmpty(value) {
                    return value === null || value === undefined || String(value).trim() === '';
                },
                isAnswered(key) {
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
                    const value = this.answers[key];

                    if (this.isEmpty(value)) {
                        return this.requiredMessage(key);
                    }

                    if (key === 'age') {
                        const age = Number(value);

                        if (! Number.isFinite(age) || age < 15 || age > 60) {
                            return 'Usia harus di antara 15 sampai 60 tahun ya.';
                        }
                    }

                    if (key === 'gpa') {
                        const gpa = Number(value);

                        if (! Number.isFinite(gpa) || gpa < 0 || gpa > 4) {
                            return 'IPK diisi dalam skala 0 sampai 4 ya.';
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

                    this.step = number;
                    this.announcement = 'Langkah ' + number + ' dari ' + this.total + ': ' + this.currentLabel;
                    this.syncUrl();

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

                    this.$wire.submit(this.payload()).then((result) => {
                        this.submitting = false;

                        if (result && result.ok) {
                            this.clearSaved();

                            return;
                        }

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
                        this.error = 'Koneksi lagi kurang stabil nih. Tenang, jawabanmu masih aman di halaman ini—coba kirim ulang ya.';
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
            <header class="flex min-w-0 flex-col gap-5 rounded-3xl border border-brand-amber/30 bg-linear-135 from-brand-amber/15 via-white/60 to-brand-teal/5 p-5 sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <x-ui.pill variant="brand" icon="sparkles">
                            {{ $has_profile ? __('Update Target & Data Diri') : __('Kenalan Dulu') }}
                        </x-ui.pill>
                        <x-display.heading level="2" size="xl" class="mt-2.5">
                            {{ $has_profile ? __('Mau ubah profil atau ganti target studi?') : __('Kenalan bentar, yuk!') }}
                        </x-display.heading>
                        <x-display.text class="mt-1 text-zinc-600">
                            {{ $has_profile
                                ? __('Klik langkah mana aja di bawah buat perbarui datamu, lalu simpan di langkah terakhir buat nyegerin rekomendasi beasiswamu.')
                                : __('Jawab 8 pertanyaan singkat ini biar Skular bisa nyariin beasiswa yang paling pas buat kamu.') }}
                        </x-display.text>
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    <div class="flex items-end justify-between gap-3">
                        <p class="text-sm font-semibold text-zinc-700">
                            {{ __('Langkah') }}
                            <span class="tabular-nums" x-text="step">{{ $step }}</span>
                            {{ __('dari') }} {{ count($this->steps) }}
                            <span class="text-zinc-400" aria-hidden="true">·</span>
                            <span class="text-brand-teal" x-text="currentLabel">{{ $this->currentLabel }}</span>
                        </p>

                        <p class="shrink-0 text-xs font-semibold text-zinc-600 tabular-nums">
                            <span x-text="answeredCount">{{ $this->progress['completed'] }}</span>/{{ count($this->steps) }} {{ __('terisi') }}
                        </p>
                    </div>

                    <div
                        class="h-2.5 w-full overflow-hidden rounded-full bg-white/80 ring-1 ring-brand-amber/20"
                        role="progressbar"
                        aria-valuenow="{{ $this->progress['percentage'] }}"
                        x-bind:aria-valuenow="progressPercent"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-label="{{ __('Progres profiling') }}"
                    >
                        <div
                            class="h-full rounded-full brand-gradient transition-[width] duration-500 ease-out motion-reduce:transition-none"
                            style="width: {{ $this->progress['percentage'] }}%"
                            x-bind:style="'width: ' + progressPercent + '%'"
                        ></div>
                    </div>
                </div>

                <nav aria-label="{{ __('Progres langkah') }}" class="-mx-5 min-w-0 sm:-mx-7">
                    <ol
                        x-ref="stepper"
                        class="flex snap-x gap-2 overflow-x-auto scroll-smooth px-5 pb-1 [scrollbar-width:none] sm:px-7 lg:grid lg:grid-cols-8 lg:overflow-visible [&::-webkit-scrollbar]:hidden"
                    >
                        @foreach ($this->steps as $index => $key)
                            @php
                                $number = $index + 1;
                                $label = \App\Livewire\Profiling\Wizard::STEP_LABELS[$key] ?? '';
                            @endphp

                            <li class="shrink-0 snap-center lg:min-w-0">
                                <button
                                    type="button"
                                    x-on:click="goTo({{ $number }})"
                                    data-test="stepper-dot-{{ $key }}"
                                    class="group flex min-h-11 w-full items-center gap-2 rounded-full border px-2.5 py-1.5 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-ink lg:flex-col lg:gap-1 lg:rounded-2xl lg:px-1 lg:py-2"
                                    x-bind:class="{
                                        'border-brand-orange bg-white text-brand-ink shadow-sm ring-2 ring-brand-orange/30': stepState({{ $number }}) === 'current',
                                        'border-transparent bg-white/70 text-brand-teal hover:bg-white': stepState({{ $number }}) === 'done',
                                        'border-red-300 bg-red-50 text-red-700 hover:bg-red-100': stepState({{ $number }}) === 'error',
                                        'border-zinc-200 bg-white/50 text-zinc-600 hover:border-brand-orange/50 hover:text-brand-ink': stepState({{ $number }}) === 'todo',
                                    }"
                                    aria-current="{{ $number === $step ? 'step' : 'false' }}"
                                    x-bind:aria-current="step === {{ $number }} ? 'step' : 'false'"
                                    aria-label="{{ __('Langkah :number: :label', ['number' => $number, 'label' => $label]) }}"
                                >
                                    <span
                                        class="flex size-7 shrink-0 items-center justify-center rounded-full text-[0.6875rem] font-bold transition"
                                        x-bind:class="{
                                            'brand-gradient text-brand-ink': stepState({{ $number }}) === 'current' || stepState({{ $number }}) === 'done',
                                            'bg-red-100 text-red-700': stepState({{ $number }}) === 'error',
                                            'bg-zinc-100 text-zinc-600': stepState({{ $number }}) === 'todo',
                                        }"
                                        aria-hidden="true"
                                    >
                                        <x-icons.app-icon name="check" class="size-3.5" x-show="stepState({{ $number }}) === 'done'" x-cloak />
                                        <span x-show="stepState({{ $number }}) !== 'done'">{{ $number }}</span>
                                    </span>
                                    <span class="whitespace-nowrap pe-1 lg:max-w-full lg:truncate lg:pe-0">{{ $label }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ol>
                </nav>

                <p class="sr-only" role="status" aria-live="polite" x-text="announcement"></p>
            </header>

            <x-ui.card padding="none" class="min-w-0 border-brand-teal/15 p-4 sm:p-6">
                <form class="flex flex-col gap-6" x-on:submit.prevent="onSubmit()" x-on:change="save(); revalidate()" x-on:input.debounce.250ms="save(); revalidate()" novalidate>
                    <button type="submit" class="sr-only" tabindex="-1" aria-hidden="true">{{ __('Lanjut') }}</button>

                    @php
                        $enter = [
                            'x-transition:enter' => 'transition duration-300 ease-out motion-reduce:transition-none',
                            'x-transition:enter-start' => 'opacity-0 translate-y-3',
                            'x-transition:enter-end' => 'opacity-100 translate-y-0',
                        ];
                        $legendClass = 'mb-4 flex flex-col gap-1 outline-none';
                        $headingClass = 'text-lg font-bold text-zinc-900 outline-none sm:text-xl';
                        $hintClass = 'text-sm text-zinc-600';
                        $errorClass = 'mt-2 flex items-start gap-1.5 text-sm font-medium text-red-700';
                    @endphp

                    <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="level" x-show="currentKey === 'level'" {{ new \Illuminate\View\ComponentAttributeBag($enter) }} @if ($this->activeStep !== 'level') x-cloak @endif>
                        <legend class="{{ $legendClass }}">
                            <span id="step-heading-level" tabindex="-1" class="{{ $headingClass }}">{{ __('Sekarang kamu lagi di jenjang pendidikan apa?') }}</span>
                            <span class="{{ $hintClass }}">{{ __('Ini dipakai buat nyaring beasiswa yang buka buat jenjangmu.') }}</span>
                        </legend>

                        <p id="error-level" class="{{ $errorClass }} mt-0! mb-3" role="alert" x-show="hasError('level')" x-cloak>
                            <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                            <span x-text="fieldErrors.level"></span>
                        </p>

                        <div role="radiogroup" aria-labelledby="step-heading-level" aria-describedby="error-level" class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4">
                            @foreach ($this->levelOptions as $value => $label)
                                <x-forms.selection-card
                                    grouped="single"
                                    compact
                                    model="answers.level"
                                    :value="$value"
                                    :title="$label"
                                    class="min-h-11"
                                    data-test="option-level-{{ $value }}"
                                />
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="age" x-show="currentKey === 'age'" {{ new \Illuminate\View\ComponentAttributeBag($enter) }} @if ($this->activeStep !== 'age') x-cloak @endif>
                        <legend class="{{ $legendClass }}">
                            <span id="step-heading-age" tabindex="-1" class="{{ $headingClass }}">{{ __('Berapa usiamu sekarang?') }}</span>
                            <span id="hint-age" class="{{ $hintClass }}">{{ __('Soalnya beberapa beasiswa punya batas usia maksimal pendaftar.') }}</span>
                        </legend>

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
                            x-bind:class="hasError('age') ? 'border-red-500! focus:ring-red-500!' : ''"
                            class="h-12! sm:max-w-xs"
                            :placeholder="__('Contoh: 21')"
                            data-test="input-age"
                        />

                        <p id="error-age" class="{{ $errorClass }}" role="alert" x-show="hasError('age')" x-cloak>
                            <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                            <span x-text="fieldErrors.age"></span>
                        </p>
                    </fieldset>

                    <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="gpa" x-show="currentKey === 'gpa'" {{ new \Illuminate\View\ComponentAttributeBag($enter) }} @if ($this->activeStep !== 'gpa') x-cloak @endif>
                        <legend class="{{ $legendClass }}">
                            <span id="step-heading-gpa" tabindex="-1" class="{{ $headingClass }}">{{ __('Berapa IPK terakhirmu?') }}</span>
                            <span id="hint-gpa" class="{{ $hintClass }}">{{ __('Pakai skala 0–4 ya. Kalau masih sekolah/belum ada IPK, isi perkiraan nilai rata-ratamu aja.') }}</span>
                        </legend>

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
                            class="h-12! sm:max-w-xs"
                            :placeholder="__('Contoh: 3.75')"
                            data-test="input-gpa"
                        />

                        <p id="error-gpa" class="{{ $errorClass }}" role="alert" x-show="hasError('gpa')" x-cloak>
                            <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                            <span x-text="fieldErrors.gpa"></span>
                        </p>
                    </fieldset>

                    <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="has_sktm" x-show="currentKey === 'has_sktm'" {{ new \Illuminate\View\ComponentAttributeBag($enter) }} @if ($this->activeStep !== 'has_sktm') x-cloak @endif>
                        <legend class="{{ $legendClass }}">
                            <span id="step-heading-has_sktm" tabindex="-1" class="{{ $headingClass }}">{{ __('Apakah kamu punya SKTM / KIS / KIP?') }}</span>
                            <span class="{{ $hintClass }}">{{ __('Tenang, ini cuma buat nyocokin jalur beasiswa afirmasi/bantuan biaya kalau ada.') }}</span>
                        </legend>

                        <p id="error-has_sktm" class="{{ $errorClass }} mt-0! mb-3" role="alert" x-show="hasError('has_sktm')" x-cloak>
                            <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                            <span x-text="fieldErrors.has_sktm"></span>
                        </p>

                        <div role="radiogroup" aria-labelledby="step-heading-has_sktm" aria-describedby="error-has_sktm" class="grid gap-3 sm:grid-cols-2">
                            <x-forms.selection-card
                                grouped="single"
                                model="answers.has_sktm"
                                value="1"
                                :title="__('Ya, punya')"
                                :description="__('Punya Surat Keterangan Tidak Mampu, KIS, atau sejenisnya.')"
                                icon="document-text"
                                data-test="option-sktm-1"
                            />

                            <x-forms.selection-card
                                grouped="single"
                                model="answers.has_sktm"
                                value="0"
                                :title="__('Belum / nggak ada')"
                                :description="__('Aman kok, mayoritas beasiswa tetap terbuka lebar tanpa dokumen ini.')"
                                icon="x-circle"
                                data-test="option-sktm-0"
                            />
                        </div>
                    </fieldset>

                    <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="desired_level" x-show="currentKey === 'desired_level'" {{ new \Illuminate\View\ComponentAttributeBag($enter) }} @if ($this->activeStep !== 'desired_level') x-cloak @endif>
                        <legend class="{{ $legendClass }}">
                            <span id="step-heading-desired_level" tabindex="-1" class="{{ $headingClass }}">{{ __('Jenjang apa yang pengen kamu kejar?') }}</span>
                            <span class="{{ $hintClass }}">{{ __('Pilih satu target jenjang studi tujuanmu.') }}</span>
                        </legend>

                        <p id="error-desired_level" class="{{ $errorClass }} mt-0! mb-3" role="alert" x-show="hasError('desired_level')" x-cloak>
                            <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                            <span x-text="fieldErrors.desired_level"></span>
                        </p>

                        <div role="radiogroup" aria-labelledby="step-heading-desired_level" aria-describedby="error-desired_level" class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4">
                            @foreach ($this->levelOptions as $value => $label)
                                <x-forms.selection-card
                                    grouped="single"
                                    compact
                                    model="answers.desired_level"
                                    :value="$value"
                                    :title="$label"
                                    class="min-h-11"
                                    data-test="option-desired-level-{{ $value }}"
                                />
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="desired_location" x-show="currentKey === 'desired_location'" {{ new \Illuminate\View\ComponentAttributeBag($enter) }} @if ($this->activeStep !== 'desired_location') x-cloak @endif>
                        <legend class="{{ $legendClass }}">
                            <span id="step-heading-desired_location" tabindex="-1" class="{{ $headingClass }}">{{ __('Preferensi lokasi beasiswa') }}</span>
                            <span class="{{ $hintClass }}">{{ __('Pilih tujuan kampus impianmu: di dalam negeri atau lanjut ke luar negeri.') }}</span>
                        </legend>

                        <p id="error-desired_location" class="{{ $errorClass }} mt-0! mb-3" role="alert" x-show="hasError('desired_location')" x-cloak>
                            <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                            <span x-text="fieldErrors.desired_location"></span>
                        </p>

                        <div role="radiogroup" aria-labelledby="step-heading-desired_location" aria-describedby="error-desired_location" class="grid gap-3 sm:grid-cols-2">
                            @foreach ($this->locationOptions as $value => $label)
                                <x-forms.selection-card
                                    grouped="single"
                                    model="answers.desired_location"
                                    :value="$value"
                                    :title="$label"
                                    :description="$value === 'dalam_negeri'
                                        ? __('Pengen kuliah di kampus terbaik di Indonesia.')
                                        : __('Pengen lanjut studi ke kampus luar negeri.')"
                                    :icon="$value === 'dalam_negeri' ? 'flag' : 'globe-alt'"
                                    data-test="option-desired-location-{{ $value }}"
                                />
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="cluster" x-show="currentKey === 'cluster'" {{ new \Illuminate\View\ComponentAttributeBag($enter) }} @if ($this->activeStep !== 'cluster') x-cloak @endif>
                        <legend class="{{ $legendClass }}">
                            <span id="step-heading-cluster" tabindex="-1" class="{{ $headingClass }}">{{ __('Bidang studi apa yang paling bikin kamu tertarik?') }}</span>
                            <span class="{{ $hintClass }}">{{ __('Pilih satu rumpun bidang yang paling mendekati jurusan impianmu.') }}</span>
                        </legend>

                        <p id="error-cluster" class="{{ $errorClass }} mt-0! mb-3" role="alert" x-show="hasError('cluster')" x-cloak>
                            <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />
                            <span x-text="fieldErrors.cluster"></span>
                        </p>

                        <div role="radiogroup" aria-labelledby="step-heading-cluster" aria-describedby="error-cluster" class="grid gap-3 sm:grid-cols-2">
                            @foreach ($this->clusters as $clusterOption)
                                <x-forms.selection-card
                                    grouped="single"
                                    model="answers.cluster"
                                    :value="(string) $clusterOption->id"
                                    :title="$clusterOption->label"
                                    :description="$clusterOption->description"
                                    icon="academic-cap"
                                    data-test="option-cluster-{{ $clusterOption->id }}"
                                />
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset class="m-0 flex min-w-0 flex-col border-0 p-0" data-step="phone" x-show="currentKey === 'phone'" {{ new \Illuminate\View\ComponentAttributeBag($enter) }} @if ($this->activeStep !== 'phone') x-cloak @endif>
                        <legend class="{{ $legendClass }}">
                            <span id="step-heading-phone" tabindex="-1" class="{{ $headingClass }}">{{ __('Nomor WhatsApp / telepon aktifmu') }}</span>
                            <span id="hint-phone" class="{{ $hintClass }}">{{ __('Cuma dipakai buat info penting & pengingat deadline beasiswamu, anti spam!') }}</span>
                        </legend>

                        <x-forms.input
                            name="phone"
                            x-model="answers.phone"
                            type="tel"
                            inputmode="tel"
                            aria-labelledby="step-heading-phone"
                            aria-describedby="hint-phone error-phone"
                            x-bind:aria-invalid="hasError('phone') ? 'true' : 'false'"
                            x-bind:class="hasError('phone') ? 'border-red-500! focus:ring-red-500!' : ''"
                            class="h-12! sm:max-w-sm"
                            :placeholder="__('Contoh: 081234567890')"
                            autocomplete="tel"
                            data-test="input-phone"
                        />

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
                        class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900"
                    >
                        <span class="font-medium" x-text="error"></span>
                    </div>

                    <div class="sticky bottom-[calc(5rem+env(safe-area-inset-bottom))] z-10 -mx-4 -mb-4 flex items-center justify-between gap-3 rounded-b-3xl border-t border-brand-amber/20 bg-white/95 px-4 py-3 shadow-[0_-12px_24px_-20px_rgba(39,124,147,0.5)] backdrop-blur-sm sm:static sm:mx-0 sm:mb-0 sm:rounded-none sm:bg-transparent sm:px-0 sm:pt-5 sm:pb-0 sm:shadow-none sm:backdrop-blur-none">
                        <x-actions.button
                            type="button"
                            variant="outline"
                            icon="arrow-left"
                            x-on:click="back()"
                            x-bind:disabled="step <= 1 || submitting"
                            x-bind:aria-disabled="step <= 1 ? 'true' : 'false'"
                            class="min-h-11 disabled:invisible"
                            data-test="profiling-back"
                        >
                            {{ __('Kembali') }}
                        </x-actions.button>

                        <x-actions.button
                            type="button"
                            iconTrailing="arrow-right"
                            x-on:click="next()"
                            x-show="! isLast"
                            x-bind:disabled="submitting"
                            class="min-h-11 flex-1 sm:flex-none"
                            data-test="profiling-next"
                        >
                            {{ __('Lanjut') }}
                        </x-actions.button>

                        <x-actions.button
                            type="button"
                            iconTrailing="sparkles"
                            x-on:click="finish()"
                            x-show="isLast"
                            x-cloak
                            x-bind:disabled="submitting"
                            class="min-h-11 flex-1 sm:flex-none"
                            data-test="profiling-finish"
                        >
                            <span x-show="! submitting">{{ $has_profile ? __('Simpan & Cek Rekomendasi') : __('Lihat Rekomendasi Beasiswa') }}</span>
                            <span x-show="submitting" x-cloak>{{ __('Lagi nyimpan datamu…') }}</span>
                        </x-actions.button>
                    </div>
                </form>
            </x-ui.card>

            <p class="px-1 text-xs leading-relaxed text-zinc-600">
                <x-icons.app-icon name="lock-closed" class="me-1 inline size-3.5 align-[-2px] text-brand-teal" />
                {{ __('Isianmu auto tersimpan sementara di perangkat ini kalau kamu refresh halaman, dan resmi masuk ke Profil Diri begitu kamu klik tombol simpan di langkah terakhir.') }}
            </p>
        </div>

        {{-- Onboarding coach marks for this page (opens once; replay from /panduan). --}}
        <livewire:onboarding.product-tour tour="profiling" />
    @endif
</div>
