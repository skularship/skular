{{-- Praktik step: video & collapsible theory cheat-sheet, read-only "Data dirimu" CV reference panel, dynamic practice forms (AI-evaluated or direct-save), brainstorming, AI Mentor chat, and navigation to Quick Question or Checkpoint. --}}
@php
    $submitted_forms = $forms->filter(fn ($form) => $responses->has($form->id))->count();
    $ai_evaluated = (bool) ($module->is_ai_evaluated ?? true);
    $step_keys = array_keys($steps);
    $current_step = array_search($section, $step_keys, true);
    $next_step = $current_step === false ? 'checkpoint' : ($step_keys[$current_step + 1] ?? 'checkpoint');
    $next_is_checkpoint = $next_step === 'checkpoint';
@endphp

<div class="sk-rise flex flex-col gap-6">
    <div class="flex flex-col gap-2" data-test="praktik-header">
        <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-brand-peach-soft px-2.5 py-1 text-xs font-bold text-brand-orange">
            <x-icons.app-icon name="beaker" class="size-3.5" />
            {{ __('Praktik') }}
        </span>
        <h2 class="text-xl font-extrabold tracking-tight text-zinc-900">{{ __('Langsung praktik, yuk') }}</h2>
        <p class="max-w-2xl text-sm text-zinc-500">
            @if ($ai_evaluated)
                {{ __('Cek poin penting atau buka contekan materi di bawah kapan aja kamu butuh. Begitu dikirim, AI bakal kasih masukan buat mempertajam jawabanmu.') }}
            @else
                {{ __('Cek poin penting atau buka contekan materi di bawah kapan aja kamu butuh. Tulis versimu sendiri. Jawabanmu langsung tersimpan aman.') }}
            @endif
        </p>

        @if ($forms->isNotEmpty())
            <div class="mt-1 flex items-center gap-3">
                <span class="text-xs font-semibold text-zinc-500">
                    {{ __(':done/:total latihan terkirim', ['done' => $submitted_forms, 'total' => $forms->count()]) }}
                </span>
                <x-ui.progress :value="(int) round(($submitted_forms / max($forms->count(), 1)) * 100)" :showValue="false" size="sm" class="w-40" />
            </div>
        @endif
    </div>

    @if (filled($gate_notice) && $checkpoint_block !== null)
        <x-feedback.callout variant="warning" :heading="__('Tahap akhir belum kebuka nih')" data-test="checkpoint-gate-notice">
            {{ $gate_notice }}
        </x-feedback.callout>
    @endif

    @include('livewire.learning.partials.practice-material')

    @if ($cv_sources->isNotEmpty())
        @include('livewire.learning.partials.cv-reference-panel')
    @endif

    @forelse ($forms as $form)
        @php
            $response = $responses->get($form->id);
            $schema = \App\Data\PracticeFieldData::collectFromSchema($form->fields ?? []);
        @endphp

        <x-ui.card padding="none" class="overflow-hidden" data-test="practice-form">
            <div class="flex flex-col gap-2 border-b border-brand-teal/10 bg-brand-teal/6 px-5 py-4">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.icon-badge icon="beaker" tone="peach" size="sm" />
                    <h3 class="text-base font-bold text-zinc-900">{{ $form->title }}</h3>

                    @if ($response instanceof \App\Models\UserPracticeResponse)
                        @if (! $ai_evaluated || $response->isSavedWithoutAi())
                            <x-ui.pill variant="success" data-test="evaluation-status">
                                {{ __('Tersimpan') }}
                            </x-ui.pill>
                        @else
                            <x-ui.pill :variant="$response->hasFeedback() ? 'success' : ($response->canRetryEvaluation() ? 'warning' : 'info')" data-test="evaluation-status">
                                @if ($response->hasFeedback())
                                    {{ __('Sudah dinilai') }}
                                @elseif ($response->canRetryEvaluation())
                                    {{ __('Penilaian gagal') }}
                                @else
                                    {{ __('Sedang dinilai AI') }}
                                @endif
                            </x-ui.pill>
                        @endif

                        @if ($response->attempts > 1)
                            <x-ui.pill>{{ trans_choice('Percobaan :count|Percobaan :count', $response->attempts) }}</x-ui.pill>
                        @endif
                    @endif
                </div>

                @if (filled($form->description))
                    <p class="text-sm text-zinc-500">{{ $form->description }}</p>
                @endif
            </div>

            <div class="flex flex-col gap-5 p-5">
                @if (count($schema) === 0)
                    <x-ui.empty-state
                        :contained="false"
                        size="sm"
                        icon="beaker"
                        :title="__('Latihan belum tersedia')"
                        :description="__('Tim Skular belum menambahkan kolom pertanyaan untuk latihan ini.')"
                    />
                @else
                    <form wire:submit.prevent="submitPractice({{ $form->id }})" class="flex flex-col gap-5">
                        @foreach ($schema as $field)
                            <x-forms.dynamic-field
                                :field="$field"
                                :model="'answers.'.$form->id.'.'.$field->name"
                            />
                        @endforeach

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-brand-teal/10 pt-5">
                            <p class="inline-flex items-center gap-1.5 text-xs text-zinc-500">
                                <x-icons.app-icon name="shield-check" class="size-3.5 text-brand-teal" />
                                {{ $ai_evaluated
                                    ? __('Jawabanmu disimpan aman & langsung dicek AI buat bahan evaluasi.')
                                    : __('Jawabanmu langsung tersimpan aman di akunmu.') }}
                            </p>

                            <x-actions.button
                                type="submit"
                                :icon="$ai_evaluated ? 'sparkles' : 'check'"
                                loading="ai.feedback_submit"
                                loading-target="submitPractice({{ $form->id }})"
                                :data-sfx="$ai_evaluated ? 'ai' : 'upload'"
                                data-test="submit-practice"
                            >
                                @if ($ai_evaluated)
                                    {{ $response instanceof \App\Models\UserPracticeResponse ? __('Submit ulang') : __('Submit Jawaban') }}
                                @else
                                    {{ $response instanceof \App\Models\UserPracticeResponse ? __('Perbarui Jawaban') : __('Simpan Jawaban') }}
                                @endif
                            </x-actions.button>
                        </div>

                        @if ($ai_evaluated)
                            {{-- The AI grades inside this request, so the mentee sees how long to wait while the button stays disabled. --}}
                            <x-loading.inline
                                loading="ai.feedback_grading"
                                :detail="__(config('loading.detail')['ai.feedback_grading'])"
                                target="submitPractice({{ $form->id }})"
                                :delay="false"
                                class="justify-end text-sm"
                                data-test="practice-loading"
                            />
                        @endif
                    </form>
                @endif

                @if ($ai_evaluated && $response instanceof \App\Models\UserPracticeResponse && ! in_array($response->ai_status->value, ['pending', 'skipped'], true))
                    @if ($response->hasFeedback())
                        @php
                            $feedback = is_array($response->ai_feedback) ? $response->ai_feedback : [];
                            $strengths = \App\Data\FeedbackPointData::listFrom($feedback['strengths'] ?? []);
                            $improvements = \App\Data\FeedbackPointData::listFrom($feedback['improvements'] ?? []);
                            $next_steps = \App\Data\FeedbackPointData::listFrom($feedback['next_steps'] ?? []);
                            $summary_paragraphs = array_values(array_filter(
                                preg_split('/\R{2,}/u', trim(is_string($feedback['feedback'] ?? null) ? $feedback['feedback'] : '')) ?: [],
                                fn (string $paragraph): bool => trim($paragraph) !== '',
                            ));
                        @endphp

                        <section class="flex flex-col gap-5 rounded-3xl border border-brand-teal/20 bg-brand-teal/5 p-5" data-test="ai-feedback">
                            <div class="flex flex-wrap items-center justify-between gap-4">
                                @php $score_label = \App\Enums\AiScoreLabel::tryFromScore($response->ai_score); @endphp

                                <div class="flex flex-col gap-1.5">
                                    <p class="text-xs font-bold text-brand-teal">{{ __('Feedback AI') }}</p>

                                    @if ($score_label !== null)
                                        <div class="flex flex-wrap items-center gap-2" data-test="ai-score-label">
                                            <x-ui.pill :variant="$score_label->variant()" icon="star" class="text-sm">{{ $score_label->label() }}</x-ui.pill>
                                            <span class="text-sm text-zinc-600">{{ $score_label->hint() }}</span>
                                        </div>
                                    @endif

                                    <p class="text-xs text-zinc-500">
                                        {{ $response->submitted_at?->translatedFormat('d M Y, H:i') ?? '' }}
                                    </p>
                                </div>

                                <x-ui.pill variant="info" icon="sparkles">{{ __('Dari evaluasi AI') }}</x-ui.pill>
                            </div>

                            @if ($summary_paragraphs !== [])
                                <div class="flex max-w-prose flex-col gap-3 text-[0.9375rem] leading-relaxed text-zinc-700" data-test="ai-feedback-summary">
                                    @foreach ($summary_paragraphs as $paragraph)
                                        <p class="whitespace-pre-line">{{ trim($paragraph) }}</p>
                                    @endforeach
                                </div>
                            @endif

                            <div class="flex flex-col gap-4">
                                @if ($strengths !== [])
                                    @include('livewire.learning.partials.feedback-points', ['items' => $strengths, 'title' => __('Yang udah keren dari jawabanmu'), 'icon' => 'check-circle', 'marker' => 'check', 'tone' => 'emerald', 'test' => 'ai-feedback-strengths'])
                                @endif

                                @if ($improvements !== [])
                                    @include('livewire.learning.partials.feedback-points', ['items' => $improvements, 'title' => __('Yang bisa kamu pertajam lagi'), 'icon' => 'arrow-path', 'marker' => 'arrow-right', 'tone' => 'amber', 'test' => 'ai-feedback-improvements'])
                                @endif

                                @if ($next_steps !== [])
                                    @include('livewire.learning.partials.feedback-points', ['items' => $next_steps, 'title' => __('Langkah selanjutnya'), 'icon' => 'flag', 'marker' => 'arrow-right', 'tone' => 'teal', 'test' => 'ai-feedback-next-steps'])
                                @endif
                            </div>
                        </section>
                    @elseif ($response->canRetryEvaluation())
                        <x-feedback.callout variant="warning" :heading="__('Feedback AI belum tersedia')" data-test="ai-failed">
                            @if ($response->ai_status->value === 'failed' && filled($response->ai_error))
                                {{ $response->ai_error }}
                            @elseif ($response->ai_status->value === 'failed')
                                {{ __('Layanan AI lagi sibuk atau belum terjangkau. Tenang, jawabanmu tetap aman tersimpan. Coba nilai ulang sebentar lagi ya.') }}
                            @else
                                {{ __('Penilaian AI sempat terhenti sebelum beres. Jawabanmu tetap aman tersimpan, klik nilai ulang ya.') }}
                            @endif

                            <div class="mt-3">
                                <x-actions.button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    icon="arrow-path"
                                    wire:click="retryFeedback({{ $form->id }})"
                                    data-sfx="ai"
                                    loading="ai.feedback_retry"
                                    data-test="retry-feedback"
                                >
                                    {{ __('Nilai ulang') }}
                                </x-actions.button>

                                <x-loading.inline
                                    loading="ai.feedback_grading"
                                    :detail="__(config('loading.detail')['ai.feedback_retry'])"
                                    target="retryFeedback({{ $form->id }})"
                                    :delay="false"
                                    class="mt-2 text-sm"
                                    data-test="retry-loading"
                                />
                            </div>
                        </x-feedback.callout>
                    @else
                        <div class="flex flex-col gap-2" role="status" aria-live="polite">
                            <p class="text-sm font-semibold text-brand-teal">{{ __('Jawabanmu lagi dinilai AI. Halaman ini bakal update otomatis.') }}</p>
                            <p class="text-sm text-zinc-600" data-test="feedback-pending-estimate">{{ __('Biasanya kelar dalam 10–30 detik. Tunggu sebentar ya, hasilnya muncul sendiri di sini.') }}</p>
                            <x-loading.ai loading="ai.feedback" :active="true" skeleton :skeleton-lines="2" data-test="feedback-pending" />
                        </div>
                    @endif
                @endif

                @php
                    $has_writable_field = collect($schema)->contains(
                        fn ($field): bool => in_array($field->type, [\App\Enums\PracticeFieldType::Text, \App\Enums\PracticeFieldType::Textarea], true),
                    );
                @endphp

                @if ($has_writable_field)
                    <livewire:learning.brainstorming
                        :module="$module"
                        :form_id="$form->id"
                        :key="'brainstorm-'.$form->id"
                    />
                @endif
            </div>
        </x-ui.card>
    @empty
        <x-ui.empty-state
            icon="beaker"
            :title="__('Nggak ada form latihan di modul ini')"
            :description="__('Kalau udah selesai menyimak video atau materi di atas, kamu bisa langsung lanjut ke tahap berikutnya.')"
            data-test="practice-empty"
        >
            <x-actions.button type="button" iconTrailing="arrow-right" wire:click="nextSection" loading="module.section">
                {{ $next_is_checkpoint ? __('Lanjut ke Checkpoint') : __('Lanjut ke Quick Question') }}
            </x-actions.button>
        </x-ui.empty-state>
    @endforelse

    @if ($forms->isNotEmpty())
        <livewire:learning.mentor-chat
            :module="$module"
            :form_id="$forms->first()->id"
        />
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-actions.button type="button" variant="outline" icon="arrow-left" wire:click="previousSection" loading="module.section">
            {{ __('Kembali') }}
        </x-actions.button>

        <div class="flex flex-col items-end gap-1.5">
            <x-actions.button
                type="button"
                iconTrailing="arrow-right"
                wire:click="nextSection"
                loading="module.section"
                :disabled="$next_is_checkpoint && $checkpoint_block !== null"
                aria-describedby="checkpoint-gate-status"
                data-test="next-section"
            >
                {{ $next_is_checkpoint ? __('Lanjut ke Checkpoint') : __('Lanjut ke Quick Question') }}
            </x-actions.button>

            @if ($checkpoint_block_message !== null)
                <p id="checkpoint-gate-status" class="max-w-xs text-end text-xs font-medium text-zinc-500" data-test="checkpoint-gate-status">
                    {{ $checkpoint_block_message }}
                </p>
            @endif
        </div>
    </div>
</div>
