{{-- Public Profiling Kilat readiness quiz (App\Livewire\Profiling\QuickAssessment); rule based, nothing is stored.
     ESTAFET style: solid teal-deep band, one chat-bubble question per screen, single choices move on 420ms after a
     tap, and a short two-row processing screen (about 1.1s) before the answers are sent. --}}
@php
    use App\Enums\QuickProfilingAsset;
    use App\Enums\QuickProfilingGoal;
    use App\Enums\QuickProfilingStatus;
    use App\Enums\QuickProfilingTimeline;
    use App\Enums\QuickProfilingWeeklyTime;
    use App\Enums\ReadinessCategory;

    $question_count = count($this->questions);
@endphp

<section
    id="cek-kesiapan"
    class="relative scroll-mt-24 overflow-hidden bg-brand-teal-deep py-20 text-white sm:py-28"
    aria-labelledby="quick-assessment-heading"
>

    <div class="relative mx-auto grid w-full max-w-6xl gap-10 px-4 sm:px-6 lg:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] lg:items-start lg:gap-14">
        <div class="lg:sticky lg:top-24">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-gold px-3 py-1 font-display text-xs font-bold text-brand-ink">
                <x-icons.app-icon name="bolt" class="size-3.5" />
                {{ __('Profiling Kilat') }}
            </span>

            <h2 id="quick-assessment-heading" class="mt-5 text-3xl leading-[1.08] font-extrabold text-balance text-white sm:text-5xl">
                {{ __('Seberapa Siap Kamu Mengejar Beasiswa?') }}
            </h2>

            <p class="mt-5 max-w-lg text-sm leading-relaxed text-brand-cream/80 sm:text-base">
                {{ __('Jawab beberapa pertanyaan singkat dan temukan aspek persiapan yang bisa kamu tingkatkan. Gratis, tanpa perlu mendaftar.') }}
            </p>

            <ul class="mt-6 flex flex-col gap-3 text-sm text-brand-cream/85">
                @foreach ([
                    '5 pertanyaan, selesai kurang dari satu menit',
                    'Tanpa login, tanpa email, tanpa nomor telepon',
                    'Skor, hambatan, dan rekomendasi muncul langsung',
                ] as $point)
                    <li class="flex items-start gap-2">
                        <x-icons.app-icon name="check-circle" class="mt-0.5 size-4 shrink-0 text-brand-amber" />
                        <span>{{ $point }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="sk-card rounded-[28px] p-5 text-brand-ink sm:p-8">
            @if ($this->result)
                @php
                    $result = $this->result;
                    $radius = 52;
                    $circumference = 2 * M_PI * $radius;
                    $offset = $circumference * (1 - $result->score / 100);

                    $categoryVariant = match ($result->category) {
                        ReadinessCategory::StrongFoundation => 'success',
                        ReadinessCategory::BuildingReadiness => 'warning',
                        default => 'brand',
                    };
                @endphp

                <div class="flex flex-col gap-6" data-test="quick-result">
                    <div class="flex flex-col items-center gap-6 text-center sm:flex-row sm:items-center sm:text-left">
                        <div class="relative shrink-0" role="img" aria-label="{{ __('Skor kesiapan: :score dari 100', ['score' => $result->score]) }}">
                            <svg viewBox="0 0 128 128" class="size-32 -rotate-90" aria-hidden="true">
                                <circle cx="64" cy="64" r="{{ $radius }}" fill="none" stroke="currentColor" stroke-width="12" class="text-zinc-200" />
                                <circle
                                    cx="64"
                                    cy="64"
                                    r="{{ $radius }}"
                                    fill="none"
                                    stroke-width="12"
                                    stroke-linecap="round"
                                    stroke="var(--color-brand-gold)"
                                    stroke-dasharray="{{ $circumference }}"
                                    stroke-dashoffset="{{ $offset }}"
                                    class="transition-[stroke-dashoffset] duration-700 ease-out motion-reduce:transition-none"
                                />
                            </svg>

                            <div class="absolute inset-0 flex flex-col items-center justify-center" aria-hidden="true">
                                <span class="num font-display text-3xl font-extrabold text-zinc-900">{{ $result->score }}</span>
                                <span class="num font-display text-xs font-bold text-zinc-400">/ 100</span>
                            </div>
                        </div>

                        <div>
                            <x-ui.pill :variant="$categoryVariant" :icon="$result->category->icon()">
                                {{ $result->categoryLabel() }}
                            </x-ui.pill>

                            <p class="mt-3 font-display text-lg font-extrabold text-zinc-900">{{ $result->headline }}</p>
                            <p class="mt-1 text-sm text-zinc-600">{{ $result->subheadline }}</p>
                        </div>
                    </div>

                    <div class="rounded-[20px] bg-brand-amber-soft p-4">
                        <p class="sk-label flex items-center gap-2 text-brand-teal-deep">
                            <x-icons.app-icon name="exclamation-triangle" class="size-4" />
                            {{ __('Hambatan utama') }}
                        </p>
                        <p class="mt-1.5 text-sm text-zinc-700">{{ $result->blocker }}</p>
                    </div>

                    <div>
                        <p class="sk-label text-brand-teal-deep">
                            {{ __('Tiga langkah berikutnya') }}
                        </p>

                        <ol class="mt-3 flex flex-col gap-2.5">
                            @foreach ($result->recommendations as $index => $recommendation)
                                <li class="sk-pop flex items-start gap-3 rounded-2xl border-2 border-brand-line bg-white p-3" style="animation-delay: {{ $index * 70 }}ms">
                                    <span class="num mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-gold font-display text-xs font-extrabold text-brand-ink" aria-hidden="true">
                                        {{ $index + 1 }}
                                    </span>
                                    <span class="text-sm text-zinc-700">{{ $recommendation }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    <div class="rounded-[20px] bg-brand-teal-soft p-4">
                        <p class="sk-label flex items-center gap-2 text-brand-teal-deep">
                            <x-icons.app-icon name="calendar-days" class="size-4" />
                            {{ __('Ringkasan waktu') }}
                        </p>
                        <p class="mt-1.5 text-sm text-zinc-700">{{ $result->timeline_summary }}</p>
                    </div>

                    <div class="rounded-[22px] border-2 border-brand-line bg-brand-cream p-5">
                        <p class="font-display text-base font-extrabold text-zinc-900">{{ __('Bangun Kesiapanmu Bersama Skular') }}</p>
                        <p class="mt-1 text-sm text-zinc-600">
                            {{ __('Daftar untuk mulai menyusun langkah persiapan beasiswamu secara lebih terarah.') }}
                        </p>

                        <div class="mt-4 flex flex-col-reverse gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                            <x-actions.link-button :href="route('register')" iconTrailing="arrow-right" data-test="quick-cta-register">
                                {{ __('Daftar Sekarang') }}
                            </x-actions.link-button>

                            <x-actions.button type="button" variant="outline" icon="arrow-path" wire:click="restart" data-test="quick-restart">
                                {{ __('Hitung Ulang Jawaban') }}
                            </x-actions.button>
                        </div>
                    </div>

                    <p class="text-xs leading-relaxed text-zinc-500">
                        {{ __('Skor ini adalah indikator kesiapan persiapan, bukan peluang lolos beasiswa. Hasil dan jawabanmu tidak disimpan di akun mana pun.') }}
                    </p>
                </div>
            @else
                {{--
                    Temporary frontend state + batch submission.

                    Every answer stays in this Alpine object. Choosing an option
                    and moving between questions never reaches the server, so the
                    interaction is instant and no database write can happen while
                    the visitor is still answering. The whole batch is handed to
                    $wire.submit() only from finish(), and the backend re-validates
                    it before scoring.
                --}}
                <form
                    class="flex flex-col gap-5"
                    data-test="quick-form"
                    x-data="{
                        questions: @js($this->questions),
                        answers: @js($this->initialAnswers),
                        step: 1,
                        submitting: false,
                        error: '',
                        storageKey: @js(\App\Livewire\Profiling\QuickAssessment::STORAGE_KEY),
                        none: @js(QuickProfilingAsset::None->value),
                        dir: 'fwd',
                        pointerPick: 0,
                        advanceTimer: null,
                        processing: false,
                        processStage: 0,
                        init() {
                            this.restore();

                            const unanswered = this.questions.findIndex((question) => ! this.isAnswered(question.field));

                            this.step = unanswered === -1 ? this.total : unanswered + 1;
                        },
                        get total() {
                            return this.questions.length;
                        },
                        get current() {
                            return this.questions[this.step - 1] || this.questions[0];
                        },
                        get percent() {
                            return Math.round((this.step / this.total) * 100);
                        },
                        isAnswered(field) {
                            const value = this.answers[field];

                            if (Array.isArray(value)) {
                                return value.length > 0;
                            }

                            return typeof value === 'string' && value.trim() !== '';
                        },
                        toggleAsset(value) {
                            const picked = Array.isArray(this.answers.assets) ? [...this.answers.assets] : [];

                            if (value === this.none) {
                                this.answers.assets = picked.includes(value) ? [] : [value];
                            } else {
                                const withoutNone = picked.filter((item) => item !== this.none);

                                this.answers.assets = withoutNone.includes(value)
                                    ? withoutNone.filter((item) => item !== value)
                                    : withoutNone.concat([value]);
                            }

                            this.error = '';
                            this.save();
                        },
                        goTo(number) {
                            if (number < 1 || number > this.total) {
                                return;
                            }

                            clearTimeout(this.advanceTimer);
                            this.error = '';
                            this.dir = number < this.step ? 'back' : 'fwd';
                            this.step = number;
                        },
                        autoAdvance() {
                            {{-- Only after a tap or click, never while arrow keys move through the options. --}}
                            if (Date.now() - this.pointerPick > 1200 || this.step >= this.total) {
                                return;
                            }

                            const from = this.step;

                            clearTimeout(this.advanceTimer);
                            this.advanceTimer = setTimeout(() => {
                                if (this.step === from && ! this.submitting) {
                                    window.skularSfx?.play('next');
                                    this.next();
                                }
                            }, 420);
                        },
                        next() {
                            if (! this.isAnswered(this.current.field)) {
                                this.error = 'Pilih satu jawaban dulu sebelum lanjut.';

                                return;
                            }

                            if (this.step >= this.total) {
                                this.finish();

                                return;
                            }

                            this.goTo(this.step + 1);
                        },
                        back() {
                            this.goTo(this.step - 1);
                        },
                        finish() {
                            if (this.submitting) {
                                return;
                            }

                            const unanswered = this.questions.findIndex((question) => ! this.isAnswered(question.field));

                            if (unanswered !== -1) {
                                this.step = unanswered + 1;
                                this.error = 'Masih ada pertanyaan yang belum dijawab.';

                                return;
                            }

                            this.submitting = true;
                            this.error = '';
                            this.processing = true;
                            this.processStage = 0;

                            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                                this.processStage = 2;
                                this.send();

                                return;
                            }

                            setTimeout(() => {
                                this.processStage = 1;
                                window.skularSfx?.play('check');
                            }, 550);

                            setTimeout(() => {
                                this.processStage = 2;
                                window.skularSfx?.play('check');
                                this.send();
                            }, 1100);
                        },
                        send() {
                            this.$wire.submit(this.answers).then((result) => {
                                this.submitting = false;

                                if (result && result.ok) {
                                    this.clearSaved();
                                    window.skularSfx?.play('success');

                                    return;
                                }

                                this.processing = false;

                                if (result && typeof result.step === 'number') {
                                    this.step = result.step;
                                }

                                this.error = (result && result.message) ? result.message : 'Jawabanmu belum bisa diproses. Coba lagi ya.';
                            }).catch(() => {
                                this.submitting = false;
                                this.processing = false;
                                this.error = 'Koneksi bermasalah. Jawabanmu masih tersimpan di halaman ini, coba kirim ulang.';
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

                                    if (value === null || value === undefined || value === '' || (Array.isArray(value) && value.length === 0)) {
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
                        }
                    }"
                    x-on:submit.prevent="next()"
                    x-on:change="save()"
                >
                    <div x-show="! processing">
                        <div class="flex items-center justify-between font-display text-xs font-bold text-brand-teal-deep">
                            <span>
                                {{ __('Pertanyaan') }}
                                <span x-text="step" class="tabular-nums">{{ $question_count > 0 ? 1 : 0 }}</span>
                                {{ __('dari') }} {{ $question_count }}
                            </span>
                            <span x-text="percent + '%'" class="tabular-nums">{{ (int) round(1 / max(1, $question_count) * 100) }}%</span>
                        </div>

                        <div
                            class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-brand-cream-deep"
                            role="progressbar"
                            aria-valuenow="{{ (int) round(1 / max(1, $question_count) * 100) }}"
                            x-bind:aria-valuenow="percent"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-label="{{ __('Progres cek kesiapan') }}"
                        >
                            <div
                                class="h-full rounded-full bg-brand-gold transition-[width] duration-700 ease-out motion-reduce:transition-none"
                                style="width: {{ (int) round(1 / max(1, $question_count) * 100) }}%"
                                x-bind:style="'width: ' + percent + '%'"
                            ></div>
                        </div>
                    </div>

                    @foreach ($this->questions as $index => $question)
                        @php $number = $index + 1; @endphp

                        <fieldset
                            x-show="step === {{ $number }} && ! processing"
                            @if ($number > 1) x-cloak @endif
                            x-bind:class="dir === 'back' ? 'sk-step-back' : 'sk-step-fwd'"
                            class="m-0 min-w-0 border-0 p-0"
                        >
                            <legend class="block w-full">
                                @include('livewire.profiling.partials.question', ['key' => 'quick-'.$question['field'], 'question' => __($question['title']), 'hint' => __($question['description'])])
                            </legend>

                            <div
                                class="mt-4 grid gap-3 sm:grid-cols-2"
                                @if ($question['field'] !== 'assets') x-on:pointerdown="pointerPick = Date.now()" x-on:change="autoAdvance()" @endif
                            >
                                @switch($question['field'])
                                    @case('currentStatus')
                                        @foreach (QuickProfilingStatus::cases() as $option)
                                            <x-forms.selection-card
                                                grouped="single"
                                                model="answers.currentStatus"
                                                :value="$option->value"
                                                :title="$option->getLabel()"
                                                :description="$option->description()"
                                                :icon="$option->icon()"
                                                class="sk-opt-in"
                                                style="--i: {{ $loop->index }}"
                                                data-test="option-status-{{ $option->value }}"
                                            />
                                        @endforeach
                                        @break

                                    @case('target')
                                        @foreach (QuickProfilingGoal::cases() as $option)
                                            <x-forms.selection-card
                                                grouped="single"
                                                model="answers.target"
                                                :value="$option->value"
                                                :title="$option->getLabel()"
                                                :description="$option->description()"
                                                :icon="$option->icon()"
                                                class="sk-opt-in"
                                                style="--i: {{ $loop->index }}"
                                                data-test="option-target-{{ $option->value }}"
                                            />
                                        @endforeach
                                        @break

                                    @case('registerTimeline')
                                        @foreach (QuickProfilingTimeline::cases() as $option)
                                            <x-forms.selection-card
                                                grouped="single"
                                                model="answers.registerTimeline"
                                                :value="$option->value"
                                                :title="$option->getLabel()"
                                                :icon="$option->icon()"
                                                class="sk-opt-in"
                                                style="--i: {{ $loop->index }}"
                                                data-test="option-timeline-{{ $option->value }}"
                                            />
                                        @endforeach
                                        @break

                                    @case('assets')
                                        <div class="grid gap-3 sm:col-span-2 sm:grid-cols-2 lg:grid-cols-3">
                                            @foreach (QuickProfilingAsset::cases() as $option)
                                                <x-forms.selection-card
                                                    grouped="multi"
                                                    model="answers.assets"
                                                    change="toggleAsset"
                                                    :value="$option->value"
                                                    :title="$option->getLabel()"
                                                    :icon="$option->icon()"
                                                    class="sk-opt-in"
                                                    style="--i: {{ $loop->index }}"
                                                    data-test="option-asset-{{ $option->value }}"
                                                />
                                            @endforeach
                                        </div>
                                        @break

                                    @case('weeklyPrepTime')
                                        @foreach (QuickProfilingWeeklyTime::cases() as $option)
                                            <x-forms.selection-card
                                                grouped="single"
                                                model="answers.weeklyPrepTime"
                                                :value="$option->value"
                                                :title="$option->getLabel()"
                                                :icon="$option->icon()"
                                                class="sk-opt-in"
                                                style="--i: {{ $loop->index }}"
                                                data-test="option-weekly-{{ $option->value }}"
                                            />
                                        @endforeach
                                        @break
                                @endswitch
                            </div>
                        </fieldset>
                    @endforeach

                    @if ($errors->any())
                        <x-feedback.callout variant="warning" icon="exclamation-triangle" :heading="__('Periksa lagi ya')">
                            {{ $errors->first() }}
                        </x-feedback.callout>
                    @endif

                    <div
                        x-show="error"
                        x-cloak
                        role="alert"
                        class="rounded-2xl border-2 border-amber-300 bg-amber-50 p-3 text-sm text-amber-800"
                    >
                        <span class="font-medium" x-text="error"></span>
                    </div>

                    {{-- Short processing screen: two timed rows, then the answers are sent. --}}
                    <div x-show="processing" x-cloak class="sk-rise flex flex-col items-center gap-5 py-6 text-center" role="status" aria-live="polite" data-test="quick-processing">
                        <span class="flex size-16 items-center justify-center rounded-3xl bg-brand-gold text-brand-ink shadow-[0_4px_0_var(--color-brand-gold-edge)]" aria-hidden="true">
                            <x-icons.app-icon name="sparkles" class="size-8" />
                        </span>
                        <p class="font-display text-lg font-extrabold text-zinc-900">{{ __('Lagi ngitung kesiapanmu') }}</p>
                        <ol class="flex w-full max-w-xs flex-col gap-2.5 text-start">
                            @foreach ([__('Membaca jawabanmu'), __('Nyusun langkah berikutnya')] as $row_index => $row)
                                <li class="flex items-center gap-3 rounded-2xl border-2 border-brand-line bg-white px-4 py-3">
                                    <span class="flex size-7 shrink-0 items-center justify-center" aria-hidden="true">
                                        <span x-show="processStage > {{ $row_index }}" x-cloak class="sk-tick flex size-7 items-center justify-center rounded-full bg-brand-gold text-brand-ink">
                                            <x-icons.app-icon name="check" class="size-4" />
                                        </span>
                                        <span x-show="processStage <= {{ $row_index }}" class="size-6 animate-spin rounded-full border-[3px] border-brand-line border-t-brand-teal motion-reduce:animate-none"></span>
                                    </span>
                                    <span class="font-display text-sm font-bold text-zinc-900">{{ $row }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    <div x-show="! processing" class="flex flex-col-reverse gap-3 border-t border-brand-line pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <x-actions.button type="button" variant="ghost" size="lg" icon="arrow-left" x-on:click="back()" x-show="step > 1" x-cloak data-test="quick-back">
                                {{ __('Kembali') }}
                            </x-actions.button>
                        </div>

                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <x-actions.button
                                type="button"
                                size="lg"
                                iconTrailing="arrow-right"
                                x-on:click="next()"
                                x-show="step < total"
                                x-bind:disabled="! isAnswered(current.field) || submitting"
                                data-test="quick-next"
                            >
                                {{ __('Lanjut') }}
                            </x-actions.button>

                            <x-actions.button
                                type="button"
                                size="lg"
                                iconTrailing="sparkles"
                                x-on:click="finish()"
                                x-show="step >= total"
                                x-cloak
                                x-bind:disabled="submitting"
                                data-test="quick-submit"
                            >
                                <span x-show="! submitting">{{ __('Lihat Hasil Kesiapan') }}</span>
                                <span x-show="submitting" x-cloak>{{ __('Menghitung hasil…') }}</span>
                            </x-actions.button>
                        </div>
                    </div>

                    <p class="text-xs leading-relaxed text-zinc-500">
                        {{ __('Jawabanmu baru dikirim saat kamu menekan tombol hasil di pertanyaan terakhir.') }}
                    </p>
                </form>
            @endif
        </div>
    </div>
</section>
