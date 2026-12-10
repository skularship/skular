{{--
    Answer area of one Kenali Diri / essay screen (port of the ESTAFET QuestionScreen body), used by the
    components that use App\Livewire\Concerns\WritesWithAiHelp.

    Variables: $mode (M1/M2/M3/M4), $placeholder, $example, $examples (optional list, shown one at a time),
    $voice (default true: "Curhat pakai suara" button), $prompts (array), $rows, $prereq (['ok', 'missing']),
    $min_chars (tidy threshold), $no_numbers, $draft_action (wire method for "Minta bantuan AI"),
    $tidy_action (wire method for "Rapikan dengan AI"), $ai_remaining, $label, $input_id.

    Rules shown to the mentee: AI text is a starting point. "Tulis ulang dengan gayamu" copies it into the
    answer; the "Kata-katamu" meter then shows how much is already their own words. It never blocks saving.
--}}
@php
    $uses_toggle = in_array($mode, ['M3', 'M4'], true);
    $label ??= __('Jawabanmu');
    $input_id ??= 'journey-answer';
    $prompts ??= [];
    $prereq ??= ['ok' => true, 'missing' => []];
    $examples = array_values(array_filter((array) ($examples ?? []), 'filled'));
    $voice ??= true;
    $target = (int) config('journey.originality.target_percent', 60);
@endphp

<div
    class="space-y-4"
    x-data="journeyAnswer({ value: $wire.entangle('answer'), target: {{ $target }} })"
    x-effect="source = $wire.meter_source; own = $wire.meter_own"
>
    @if ($uses_toggle)
        <div class="sk-rise grid grid-cols-2 gap-2 rounded-[20px] bg-surface-alt p-1.5" role="radiogroup" aria-label="{{ __('Cara menjawab') }}" data-tour="mode" data-test="answer-mode">
            @foreach (['self' => [__('Jawab sendiri'), 'pencil'], 'ai' => [__('Minta bantuan AI'), 'sparkles']] as $option => [$option_label, $option_icon])
                <button
                    type="button"
                    role="radio"
                    aria-checked="{{ $answer_mode === $option ? 'true' : 'false' }}"
                    wire:click="setAnswerMode('{{ $option }}')"
                    data-sfx="select"
                    @class([
                        'inline-flex h-12 items-center justify-center gap-2 rounded-2xl font-display text-[15px] font-bold transition-[background-color,color,box-shadow] duration-200',
                        'bg-white text-ink shadow-[0_3px_0_0_var(--color-sand)]' => $answer_mode === $option,
                        'text-muted hover:text-ink' => $answer_mode !== $option,
                    ])
                >
                    <x-icons.app-icon :name="$option_icon" class="size-[18px]" /> {{ $option_label }}
                    @if ($option === 'ai')
                        <x-ui.diamond-cost />
                    @else
                        <span class="rounded-full bg-leaf-soft px-1.5 py-0.5 text-[11px] leading-none font-extrabold text-leaf-ink">{{ __('Gratis') }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    @endif

    @if ($uses_toggle && $answer_mode === 'ai')
        <div class="sk-rise" data-tour="answer">
            @if (! $prereq['ok'])
                <div class="rounded-[24px] border-2 border-dashed border-sand bg-white p-5" data-test="ai-locked">
                    <div class="flex items-start gap-4">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-surface-alt text-muted"><x-icons.app-icon name="lock-closed" class="size-[22px]" /></span>
                        <div class="min-w-0">
                            <p class="font-display text-[17px] font-bold text-ink">{{ __('AI belum bisa bantu') }}</p>
                            <p class="mt-1 text-sm text-body">{{ __('Lengkapi dulu supaya jawabannya tetap ceritamu:') }}</p>
                            <ul class="mt-3 space-y-2">
                                {{-- Revisi 2026-12-06 malam (Farhan): every restriction comes with a direct way out. --}}
                                @foreach ($prereq['missing'] as $index => $missing)
                                    <li class="flex flex-wrap items-center gap-2 text-sm font-semibold text-ink">
                                        <span class="grid size-5 shrink-0 place-items-center rounded-full border-2 border-sand"></span>
                                        <span class="min-w-0 flex-1">{{ ucfirst($missing) }}</span>
                                        @if (isset($prereq['links'][$index]))
                                            <a href="{{ $prereq['links'][$index]['url'] }}" wire:navigate data-sfx="next" class="rounded-xl sk-btn-3d sk-btn--teal shrink-0 px-3 py-1.5 text-xs" data-test="prereq-go-{{ $index }}">{{ $prereq['links'][$index]['label'] }} →</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @else
                <div class="overflow-hidden rounded-[24px] border-2 border-sky/30 bg-white" data-test="ai-panel">
                    <div class="flex items-center gap-2 bg-sky-soft px-5 py-3 text-sky-ink">
                        <x-icons.app-icon name="sparkles" class="size-4" />
                        <p class="font-display text-[13px] font-bold">{{ $mode === 'M4' ? __('Disiapkan AI') : __('Draf dari ceritamu') }}</p>
                        <span class="num ml-auto text-xs font-semibold opacity-80">{{ __('Sisa :count hari ini', ['count' => $ai_remaining]) }}</span>
                    </div>
                    <div class="p-5">
                        <x-loading.ai loading="ai.draft" :target="$draft_action" skeleton :skeleton-lines="3" />

                        <div wire:loading.remove wire:target="{{ $draft_action }}">
                            @if ($ai_text !== '' && $ai_kind === 'draft')
                                <p class="text-[17px] leading-relaxed font-semibold whitespace-pre-line text-ink" data-test="ai-text">{{ $ai_text }}</p>
                                @if ($ai_sources !== [])
                                    <div class="mt-3 flex flex-wrap gap-1.5">
                                        @foreach (array_slice($ai_sources, 0, 6) as $source)
                                            <span class="inline-flex min-h-7 items-center gap-1 rounded-full bg-navy-soft px-2.5 text-xs font-semibold text-navy">
                                                <x-icons.app-icon name="link" class="size-3" /> {{ \Illuminate\Support\Str::limit($source, 48) }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($no_numbers ?? false)
                                    <p class="mt-3 rounded-xl bg-honey-soft px-3 py-2 text-[13px] font-semibold text-honey-ink">{{ __('Angka diisi sendiri dari datamu') }}</p>
                                @endif
                                @foreach ($ai_notes as $note)
                                    <p class="mt-2 flex items-start gap-2 text-[13px] text-body"><x-icons.app-icon name="light-bulb" class="mt-0.5 size-4 text-honey" />{{ $note }}</p>
                                @endforeach
                                <p class="mt-4 rounded-xl bg-gold-light px-3 py-2 text-[13px] font-semibold text-honey-ink">
                                    {{ __('Ini bahan. Tulis ulang pakai gayamu.') }}
                                </p>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <x-actions.button size="sm" variant="teal" icon="pencil-square" wire:click="rewriteWithOwnStyle" data-test="rewrite-own-style">{{ __('Tulis ulang dengan gayamu') }}</x-actions.button>
                                    <x-actions.button size="sm" variant="outline" icon="arrow-path" wire:click="{{ $draft_action }}" loading="ai.draft">{{ __('Buat ulang') }}</x-actions.button>
                                </div>
                            @else
                                <p class="text-sm text-body">
                                    {{ $mode === 'M4'
                                        ? __('AI siapkan bahan, kamu yang menulis.')
                                        : __('Draf dari jawabanmu sendiri.') }}
                                </p>
                                <x-actions.button class="mt-4" size="sm" variant="teal" icon="sparkles" wire:click="{{ $draft_action }}" :disabled="$ai_remaining < 1" data-sfx="ai" data-test="request-draft">
                                    {{ $mode === 'M4' ? __('Siapkan bahan') : __('Buatkan draf') }}
                                    <x-ui.diamond-cost class="ml-1" />
                                </x-actions.button>
                            @endif
                        </div>

                        @if ($ai_error)
                            <p class="mt-3 rounded-xl bg-coral-soft px-3 py-2 text-[13px] font-semibold text-coral-ink" role="alert">{{ $ai_error }}</p>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif

    @if (! $uses_toggle || $answer_mode === 'self')
        <div
            class="sk-rise sk-rise-1 rounded-[24px] border border-line bg-white p-5"
            data-tour="answer"
            x-on:voice-text="value = ((value || '').trim() !== '' ? value.trimEnd() + ' ' : '') + $event.detail"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="{{ $input_id }}" class="font-display text-sm font-bold text-ink">{{ $label }}</label>

                @if ($voice)
                    {{-- "Curhat pakai suara" (revisi 2026-12-05): browser speech-to-text, free, no AI and no audio upload. --}}
                    <div x-data="voiceDictation({ lang: 'id-ID' })" class="contents">
                        <button
                            type="button"
                            x-on:click="toggle()"
                            data-sfx="none"
                            x-bind:aria-pressed="listening ? 'true' : 'false'"
                            x-bind:class="listening ? 'sk-grad-coral text-white' : 'bg-coral-soft text-coral-ink hover:bg-coral-soft/70'"
                            class="inline-flex min-h-10 items-center gap-2 rounded-full px-4 font-display text-sm font-extrabold transition-colors"
                            data-test="voice-button"
                        >
                            <span class="relative grid size-6 place-items-center">
                                <span x-show="listening" x-cloak class="absolute inset-0 animate-ping rounded-full bg-white/50 motion-reduce:animate-none" aria-hidden="true"></span>
                                <x-icons.app-icon name="microphone" variant="s" class="relative size-4" />
                            </span>
                            <span x-text="listening ? @js(__('Selesai ngomong')) : @js(__('Curhat pakai suara'))"></span>
                        </button>
                        <p x-show="listening && interim !== ''" x-cloak class="w-full rounded-xl bg-coral-soft/60 px-3 py-2 text-[13px] text-coral-ink italic" x-text="interim" aria-live="polite"></p>
                        <p x-show="error !== ''" x-cloak class="w-full text-[13px] font-semibold text-coral-ink" x-text="error" role="alert"></p>
                    </div>
                @endif
            </div>
            <textarea
                id="{{ $input_id }}"
                x-model="value"
                rows="{{ $rows ?? 4 }}"
                placeholder="{{ $placeholder }}"
                data-test="answer-input"
                class="mt-2 w-full resize-y rounded-2xl border-2 border-line bg-white px-4 py-3 text-base leading-relaxed text-ink transition-colors outline-none placeholder:text-muted focus:border-gold"
            ></textarea>
            @error('answer')
                <p class="mt-1 text-[13px] font-semibold text-coral-ink" role="alert">{{ $message }}</p>
            @enderror
            @if ($voice)
                <p class="mt-2 flex items-start gap-1.5 text-xs text-muted" data-test="voice-note">
                    <x-icons.app-icon name="microphone" class="mt-px size-3.5" />
                    {{ __('Cerita aja kayak curhat, gratis. Rapikan AI :n Diamond.', ['n' => app(\App\Contracts\EntitlementServiceInterface::class)->diamondPrice(auth()->user(), (int) config('journey.ai.diamond_cost', 3))]) }}
                </p>
            @endif

            @if ($examples !== [])
                {{-- Three full examples, revealed one at a time only when asked (revisi 2026-12-05). --}}
                <div class="mt-3" x-data="{ shown: 0, total: {{ count($examples) }} }" data-test="answer-examples">
                    <div class="space-y-2">
                        @foreach ($examples as $position => $item)
                            <div x-show="shown > {{ $position }}" x-cloak class="sk-pop-in rounded-2xl bg-leaf-soft/60 px-4 py-3" data-test="answer-example-{{ $position + 1 }}">
                                <p class="font-display text-xs font-extrabold text-leaf-ink">{{ __('Contoh :n', ['n' => $position + 1]) }}</p>
                                <p class="mt-0.5 text-[0.9375rem] leading-relaxed text-ink">{{ $item }}</p>
                            </div>
                        @endforeach
                    </div>
                    <button
                        type="button"
                        x-show="shown < total"
                        x-on:click="shown++"
                        data-sfx="select"
                        class="mt-2 inline-flex min-h-9 items-center gap-1.5 rounded-full border-2 border-line px-3.5 font-display text-[13px] font-extrabold text-leaf-ink transition hover:border-leaf/50"
                        data-test="answer-example-more"
                    >
                        <x-icons.app-icon name="light-bulb" class="size-4" />
                        <span x-text="shown === 0 ? @js(__('Lihat contoh')) : @js(__('Contoh lain')) + ' (' + (shown + 1) + '/' + total + ')'"></span>
                    </button>
                </div>
            @elseif (filled($example))
                <p class="mt-2 text-[13px] text-muted">{{ __('Contoh:') }} {{ $example }}</p>
            @endif

            {{-- "Kata-katamu" meter, only when the answer started from an AI text. --}}
            <div x-show="tracking" x-cloak class="mt-4 rounded-2xl bg-surface-alt p-4" data-test="originality-meter">
                <div class="flex items-center justify-between gap-3">
                    <p class="font-display text-sm font-bold text-ink">{{ __('Kata-katamu') }}</p>
                    <span
                        class="inline-flex min-h-7 items-center rounded-full px-3 font-display text-xs font-bold"
                        :class="{ 'bg-leaf-soft text-leaf-ink': level.tone === 'leaf', 'bg-honey-soft text-honey-ink': level.tone === 'honey', 'bg-coral-soft text-coral-ink': level.tone === 'coral' }"
                        x-text="level.label"
                    ></span>
                </div>
                <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-white" aria-hidden="true">
                    <div class="h-full rounded-full transition-[width] duration-500" :class="{ 'bg-leaf': level.tone === 'leaf', 'bg-honey': level.tone === 'honey', 'bg-coral': level.tone === 'coral' }" :style="`width: ${percent}%`"></div>
                </div>
                <template x-if="level.tone !== 'leaf'">
                    <div class="mt-3 space-y-1.5 text-[13px] text-body">
                        <p>{{ __('Biar esaimu benar-benar milikmu:') }}</p>
                        <p class="flex gap-2"><span class="text-honey">•</span>{{ __('Ganti kata yang tidak biasa kamu pakai.') }}</p>
                        <p class="flex gap-2"><span class="text-honey">•</span>{{ __('Tambah satu kejadian atau detail yang hanya kamu tahu.') }}</p>
                        <template x-for="sentence in copied" :key="sentence">
                            <p class="rounded-xl bg-white px-3 py-2 text-xs"><span class="font-bold text-coral-ink">{{ __('Masih sama:') }}</span> <span x-text="sentence"></span></p>
                        </template>
                    </div>
                </template>
                <p class="mt-2 text-xs text-muted">{{ __('Ini hanya petunjuk. Kamu tetap bisa menyimpan kapan saja.') }}</p>
            </div>

            @if ($ai_text !== '' && $ai_kind === 'tidy')
                <div class="mt-4 rounded-2xl bg-sky-soft p-4" data-test="tidy-panel">
                    @if (filled($carried_from ?? ''))
                        <p class="font-display text-xs font-bold text-sky-ink" data-test="carried-from">{{ __('Lanjutan ceritamu dari bagian :part, sudah dipilah AI', ['part' => $carried_from]) }}</p>
                    @else
                        <p class="font-display text-xs font-bold text-sky-ink">{{ __('Versi rapi, tanpa fakta baru') }}</p>
                    @endif
                    <p class="mt-1 text-[15px] leading-relaxed whitespace-pre-line text-ink">{{ $ai_text }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <x-actions.button size="xs" variant="teal" wire:click="rewriteWithOwnStyle">{{ __('Pakai sebagai dasar') }}</x-actions.button>
                        <x-actions.button size="xs" variant="ghost" wire:click="closeAiPanel">{{ __('Tetap versiku') }}</x-actions.button>
                    </div>
                </div>
            @endif

            <x-loading.ai class="mt-4" loading="ai.tidy" :target="$tidy_action" skeleton />

            @if ($ai_error && ! ($uses_toggle && $answer_mode === 'ai'))
                <p class="mt-3 rounded-xl bg-coral-soft px-3 py-2 text-[13px] font-semibold text-coral-ink" role="alert">{{ $ai_error }}</p>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="sk-rise sk-rise-2 rounded-[22px] border border-line bg-white p-4">
                <p class="font-display text-sm font-bold text-ink">{{ __('Kekuatan jawaban') }}</p>
                <ul class="mt-2 space-y-1.5">
                    <template x-for="check in strength" :key="check.label">
                        <li class="flex items-center gap-2 text-[13px]" :class="check.ok ? 'text-ink' : 'text-muted'">
                            <span class="grid size-5 shrink-0 place-items-center rounded-full transition-colors" :class="check.ok ? 'bg-leaf text-white' : 'border-2 border-line'">
                                <svg x-show="check.ok" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 12.5 5 5L20 6.5" /></svg>
                            </span>
                            <span x-text="check.label"></span><span x-show="check.bonus" class="text-[11px] font-bold text-leaf">+5 XP</span>
                        </li>
                    </template>
                </ul>
            </div>
            @if ($prompts !== [])
                <div class="sk-rise sk-rise-3 rounded-[22px] bg-sky-soft p-4 text-sky-ink">
                    <p class="flex items-center gap-1.5 font-display text-sm font-bold"><x-icons.app-icon name="light-bulb" class="size-4" /> {{ __('Pemicu ide') }}</p>
                    <ul class="mt-2 space-y-1 text-[13px]">
                        @foreach ($prompts as $prompt)
                            <li>{{ $prompt }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif
</div>
