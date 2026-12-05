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
            <x-actions.link-button class="mt-6" :href="route('journey.index')" wire:navigate variant="outline">{{ __('Ke Kenali diri') }}</x-actions.link-button>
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

            <div class="mt-4 flex gap-1.5" aria-hidden="true">
                @foreach ($keys as $position => $step_key)
                    <span @class([
                        'h-2 flex-1 rounded-full',
                        'bg-current opacity-70' => $position < $index || $snapshot->answer($step_key) !== '',
                        'bg-white' => $position === $index && $snapshot->answer($step_key) === '',
                        'bg-white/50' => $position > $index && $snapshot->answer($step_key) === '',
                    ])></span>
                @endforeach
            </div>
        </x-ui.page-hero>

        @if ($index === 0 && $path_step !== null)
            <x-journey.why :step="$path_step" class="mt-4" />
        @endif

        <div class="mt-5">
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
            @if (($question['mode'] ?? 'M1') === 'M2')
                <x-actions.button variant="outline" size="lg" icon="sparkles" wire:click="requestTidy" loading="ai.tidy" data-sfx="ai" data-test="request-tidy">
                    <span class="hidden sm:inline">{{ __('Rapikan AI') }}</span><span class="sm:hidden">{{ __('AI') }}</span>
                    <x-ui.diamond-cost class="ml-1" />
                </x-actions.button>
            @endif
            <x-actions.button size="lg" class="flex-1" icon-trailing="arrow-right" wire:click="save" loading="save" data-sfx="next" data-test="save-answer">{{ $save_label }}</x-actions.button>
        </x-ui.cta-bar>
    @endif
</div>
