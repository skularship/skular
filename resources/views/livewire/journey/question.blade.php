{{-- Kenali diri, one Langkah 2/3 question per screen (App\Livewire\Journey\Question), port of the ESTAFET
     QuestionView: coloured hero with the step progress, answer card with AI help by mode, sticky CTA bar. --}}
@php
    $question_key = fn (string $field): string => $content->key('question', $this->key, $field);
@endphp

<div class="mx-auto w-full max-w-[720px]">
    @if (! $open)
        <div class="py-16 text-center" data-test="step-locked">
            <span class="mx-auto grid size-20 place-items-center rounded-[28px] bg-surface-alt text-muted">
                <x-icons.app-icon name="lock-closed" class="size-8" />
            </span>
            <h1 class="mt-5 text-[28px] font-bold text-ink">{{ __('Langkah :number belum terbuka', ['number' => $step['number']]) }}</h1>
            <p class="mt-3 text-[15px] text-body">{{ __('Selesaikan langkah sebelumnya dulu. Jawabanmu di sana jadi bahan langkah ini.') }}</p>
            <x-actions.link-button class="mt-6" :href="match ($question['step'] ?? null) { 'l3a' => route('journey.step', ['step' => 'l2']), 'l3b' => route('journey.step', ['step' => 'l3a']), default => route('journey.index') }" wire:navigate variant="outline">{{ __('Selesaikan langkah sebelumnya') }}</x-actions.link-button>
        </div>

        {{-- A locked step can still be peeked at: what it is for and what the mentee gets. --}}
        @if ($path_step !== null)
            <x-journey.why :step="$path_step" :open="true" class="text-left" />
        @endif
    @else
        <x-ui.page-hero
            :tone="$tone"
            :back="$back"
            :center="__('Langkah :number · :index dari :total', ['number' => $step['number'], 'index' => $index + 1, 'total' => count($keys)])"
            :xp="10"
            :eyebrow="$question['group'] ?? null"
        >
            <x-slot:decor>
                @if (($question['group'] ?? '') === 'Ikigai')
                    <span class="absolute -top-8 right-16 size-28 rounded-full bg-tangerine/60"></span>
                    <span class="absolute -top-8 right-0 size-28 rounded-full bg-sky/50"></span>
                    <span class="absolute top-10 right-8 size-28 rounded-full bg-honey/60"></span>
                @else
                    <span class="absolute -top-10 -right-10 size-36 rounded-full bg-white/40"></span>
                @endif
            </x-slot:decor>

            <h1 class="mt-1 text-[26px] leading-[1.15] font-bold text-balance sm:text-[30px]">
                <x-edit.text :key="$question_key('title')" :value="$question['title']" :label="__('Judul pertanyaan')" />
            </h1>
            @if (filled($question['help'] ?? null))
                <p class="mt-1.5 max-w-xl text-[15px] leading-relaxed opacity-80">
                    <x-edit.text :key="$question_key('help')" :value="$question['help']" :label="__('Penjelasan pertanyaan')" />
                </p>
            @endif

            {{-- Revisi 2026-12-05: every segment is a link, so the mentee can jump to any sub-step. --}}
            <nav class="mt-4 flex gap-1.5" aria-label="{{ __('Bagian langkah ini') }}" data-test="question-steps">
                @foreach ($keys as $position => $step_key)
                    <a
                        href="{{ route('journey.question', ['key' => $step_key]) }}"
                        wire:navigate
                        data-sfx="select"
                        x-on:click="$dispatch('sk-slide', {{ $position < $index ? "'prev'" : "'next'" }})"
                        title="{{ $step['questions'][$step_key]['title'] ?? '' }}"
                        aria-label="{{ __('Bagian :n', ['n' => $position + 1]) }}"
                        @if ($position === $index) aria-current="step" @endif
                        class="group flex-1 py-1.5"
                    >
                        <span @class([
                            'block h-2 rounded-full transition-transform group-hover:scale-y-150',
                            'bg-current opacity-70' => $position !== $index && $snapshot->answer($step_key) !== '',
                            'bg-white ring-2 ring-current' => $position === $index,
                            'bg-white/50' => $position !== $index && $snapshot->answer($step_key) === '',
                        ])></span>
                    </a>
                @endforeach
            </nav>
        </x-ui.page-hero>

        {{-- Previous / overview / next without saving; swiping left or right on the answer area does the same. --}}
        <div class="mt-3 flex items-center justify-between gap-2 text-sm font-semibold" data-test="question-jump">
            @if ($prev_url)
                <a href="{{ $prev_url }}" wire:navigate data-sfx="back" x-on:click="sessionStorage.setItem('sk-slide', 'prev')" class="inline-flex min-h-10 items-center gap-1 rounded-full px-3 text-muted transition hover:bg-surface-alt hover:text-ink">
                    <x-icons.app-icon name="chevron-left" class="size-4" />{{ __('Sebelumnya') }}
                </a>
            @else
                <span></span>
            @endif
            <a href="{{ $overview_url }}" wire:navigate class="inline-flex min-h-10 items-center gap-1 rounded-full px-3 text-muted transition hover:bg-surface-alt hover:text-ink" data-test="question-overview">
                <x-icons.app-icon name="squares-2x2" class="size-4" />{{ __('Gambaran langkah') }}
            </a>
            @if ($next_url)
                <a href="{{ $next_url }}" wire:navigate data-sfx="skip" x-on:click="sessionStorage.setItem('sk-slide', 'next')" class="inline-flex min-h-10 items-center gap-1 rounded-full px-3 text-muted transition hover:bg-surface-alt hover:text-ink">
                    {{ __('Berikutnya') }}<x-icons.app-icon name="chevron-right" class="size-4" />
                </a>
            @else
                <span></span>
            @endif
        </div>

        @if ($index === 0 && $path_step !== null)
            <x-journey.why :step="$path_step" class="mt-4" />
        @endif

        <div
            class="mt-5"
            x-data="{
                x: 0, y: 0, saved: $wire.answer,
                init() {
                    window.skSaving = false;
                    const dir = sessionStorage.getItem('sk-slide');
                    sessionStorage.removeItem('sk-slide');
                    if (dir === 'next' || dir === 'prev') { this.$el.classList.add('sk-slide-' + dir); }
                },
                down(e) { const t = e.changedTouches[0]; this.x = t.clientX; this.y = t.clientY; },
                guard(e) {
                    {{-- Leaving a sub-step without saving asks first, so typed text is never lost by a swipe. --}}
                    if (window.skSaving || ($wire.answer || '').trim() === (this.saved || '').trim()) { return; }
                    if (! window.confirm(@js(__('Jawabanmu di bagian ini belum disimpan. Tetap pindah?')))) { e.preventDefault(); }
                },
                up(e) {
                    const t = e.changedTouches[0];
                    const dx = t.clientX - this.x;
                    const dy = t.clientY - this.y;
                    if (Math.abs(dx) < 70 || Math.abs(dy) > Math.abs(dx) * 0.6) { return; }
                    if (e.target.closest('textarea, input, [contenteditable]')) { return; }
                    const url = dx < 0 ? @js($next_url) : @js($prev_url);
                    if (! url) { return; }
                    sessionStorage.setItem('sk-slide', dx < 0 ? 'next' : 'prev');
                    window.Livewire.navigate(url);
                },
            }"
            x-on:touchstart.passive="down($event)"
            x-on:touchend="up($event)"
            x-on:sk-slide.window="sessionStorage.setItem('sk-slide', $event.detail)"
            x-on:livewire:navigate.window="guard($event)"
            data-test="question-swipe"
        >
            @include('livewire.journey.partials.answer-card', [
                'mode' => $question['mode'] ?? 'M1',
                'placeholder' => $question['placeholder'] ?? '',
                'example' => $question['example'] ?? '',
                'prompts' => $question['prompts'] ?? [],
                'rows' => $question['rows'] ?? 4,
                'prereq' => $prereq,
                'min_chars' => $question['min_chars'] ?? config('journey.ai.tidy_min_chars', 40),
                'no_numbers' => $question['no_numbers'] ?? false,
                'draft_action' => 'requestDraft',
                'tidy_action' => 'requestTidy',
                'ai_remaining' => $ai_remaining,
                'input_id' => 'q-'.str_replace('.', '-', $this->key),
            ])
        </div>

        <x-ui.cta-bar data-tour="cta">
            @if (! ($question['no_tidy'] ?? false) && (! in_array($question['mode'] ?? 'M1', ['M3', 'M4'], true) || $answer_mode === 'self'))
                <x-actions.button variant="outline" size="lg" icon="sparkles" wire:click="requestTidy" loading="ai.tidy" data-sfx="ai" data-test="request-tidy">
                    <span class="hidden sm:inline">{{ __('Rapikan AI') }}</span><span class="sm:hidden">{{ __('AI') }}</span>
                    <x-ui.diamond-cost class="ml-1" />
                </x-actions.button>
            @endif
            <x-actions.button size="lg" class="flex-1" icon-trailing="arrow-right" wire:click="save" x-on:click="window.skSaving = true" loading="save" data-sfx="next" data-test="save-answer">{{ $save_label }}</x-actions.button>
        </x-ui.cta-bar>
    @endif
</div>
