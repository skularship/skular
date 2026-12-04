{{--
    Answer area of one Kenali Diri / essay screen (port of the ESTAFET QuestionScreen body), used by the
    components that use App\Livewire\Concerns\WritesWithAiHelp.

    Variables: $mode (M1/M2/M3/M4), $placeholder, $example, $prompts (array), $rows, $prereq (['ok', 'missing']),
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
                                @foreach ($prereq['missing'] as $missing)
                                    <li class="flex items-start gap-2 text-sm font-semibold text-ink">
                                        <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full border-2 border-sand"></span>{{ ucfirst($missing) }}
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
                        <div wire:loading.flex wire:target="{{ $draft_action }}" class="flex-col gap-2" aria-label="{{ __('Menyusun') }}">
                            <span class="block h-3.5 w-full animate-pulse rounded-full bg-surface-alt"></span>
                            <span class="block h-3.5 w-4/5 animate-pulse rounded-full bg-surface-alt"></span>
                            <span class="block h-3.5 w-3/5 animate-pulse rounded-full bg-surface-alt"></span>
                        </div>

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
                                    {{ __('Ini bahan, bukan jawabanmu. Salin, lalu ubah dengan gaya bicaramu dan tambah satu detail yang hanya kamu tahu.') }}
                                </p>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <x-actions.button size="sm" variant="teal" icon="pencil-square" wire:click="rewriteWithOwnStyle" data-test="rewrite-own-style">{{ __('Tulis ulang dengan gayamu') }}</x-actions.button>
                                    <x-actions.button size="sm" variant="outline" icon="arrow-path" wire:click="{{ $draft_action }}" loading="ai.draft">{{ __('Buat ulang') }}</x-actions.button>
                                </div>
                            @else
                                <p class="text-sm text-body">
                                    {{ $mode === 'M4'
                                        ? __('AI menyiapkan arah bahan, misalnya jenis sumber atau pilihan yang umum. Jawabannya tetap kamu tulis sendiri.')
                                        : __('AI menyusun draf hanya dari jawaban yang sudah kamu simpan, tanpa menambah fakta.') }}
                                </p>
                                <x-actions.button class="mt-4" size="sm" variant="teal" icon="sparkles" wire:click="{{ $draft_action }}" :disabled="$ai_remaining < 1" data-sfx="ai" data-test="request-draft">
                                    {{ $mode === 'M4' ? __('Siapkan bahan') : __('Buatkan draf') }}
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
        <div class="sk-rise sk-rise-1 rounded-[24px] border border-line bg-white p-5" data-tour="answer">
            <label for="{{ $input_id }}" class="font-display text-sm font-bold text-ink">{{ $label }}</label>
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
            @if (filled($example))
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
                    <p class="font-display text-xs font-bold text-sky-ink">{{ __('Versi rapi, tanpa fakta baru') }}</p>
                    <p class="mt-1 text-[15px] leading-relaxed whitespace-pre-line text-ink">{{ $ai_text }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <x-actions.button size="xs" variant="teal" wire:click="rewriteWithOwnStyle">{{ __('Pakai sebagai dasar') }}</x-actions.button>
                        <x-actions.button size="xs" variant="ghost" wire:click="closeAiPanel">{{ __('Tetap versiku') }}</x-actions.button>
                    </div>
                </div>
            @endif

            <div wire:loading.flex wire:target="{{ $tidy_action }}" class="mt-4 flex-col gap-2 rounded-2xl bg-sky-soft p-4">
                <span class="block h-3 w-full animate-pulse rounded-full bg-white/70"></span>
                <span class="block h-3 w-2/3 animate-pulse rounded-full bg-white/70"></span>
            </div>

            @if ($ai_error && ! ($uses_toggle && $answer_mode === 'ai'))
                <p class="mt-3 rounded-xl bg-coral-soft px-3 py-2 text-[13px] font-semibold text-coral-ink" role="alert">{{ $ai_error }}</p>
            @endif
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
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
