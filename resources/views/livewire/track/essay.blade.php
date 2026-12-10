{{-- Essay (App\Livewire\Track\Essay), port of the ESTAFET EsaiView: word bar, mode switch (Per blok | Kanvas bebas,
     revisi 2026-12-05), "Isi dengan AI" (whole-essay draft + paraphrase checklist, opens after every experience and the
     benang merah), block list with word ranges (no percentages), block editor with AI help, real excerpts of passed
     essays per block, the pitfalls of essays that did not pass, Kata-katamu meter, sources. --}}
@php
    $keys = array_keys($essay['blocks']);
    $color = $colors[$block['color'] ?? 'sky'] ?? 'var(--color-sky)';
@endphp

<div
    class="mx-auto w-full max-w-[980px] space-y-5"
    x-data="{
        others: {{ $other_words }},
        count(text) { return String(text || '').trim().split(/\s+/u).filter(Boolean).length },
        get words() { return this.count($wire.answer) },
        get total() { return this.others + this.words },
        get checks() {
            const text = String($wire.answer || '');
            const list = [];
            if (@js($this->active) === 'kontribusi' && text && ! /\d/.test(text)) list.push(@js(__('Belum ada angka. Coba jawab: berapa orang, kapan, apa nama programnya?')));
            if (@js($this->active) === 'kontribusi' && text && ! /(bulan|tahun|semester|minggu)/i.test(text)) list.push(@js(__('Belum ada keterangan waktu')));
            if (@js($this->active) === 'bukti' && text.split(/[.!?]+\s/).filter((x) => x.trim()).length > 4 && ! /(tema|karena itu|inilah|hal ini)/i.test(text)) list.push(@js(__('Sambungkan tiap cerita jagoan ke tema dengan satu kalimat')));
            return list;
        },
    }"
>
    <x-ui.page-hero tone="sky" :back="route('jalur.show', $application)" :center="$application->scholarship->scholarship_name" :xp="20" :title="__('Esaimu, per blok')">
        <p class="num mt-1 text-sm font-semibold text-sky-ink/80">
            <span class="font-display text-[22px] font-bold text-sky-ink" x-text="total.toLocaleString('id-ID')">{{ $other_words }}</span>
            / {{ __('target ±:target kata · kontribusi porsi terbesar', ['target' => number_format($essay['target'], 0, ',', '.')]) }}
        </p>
        <div class="mt-4 flex h-4 gap-1 overflow-hidden rounded-full" data-tour="bar" aria-hidden="true">
            @foreach ($essay['blocks'] as $key => $item)
                <span class="h-full basis-0 rounded-full transition-opacity" style="flex-grow: {{ (($item['share'][0] ?? 0) + ($item['share'][1] ?? 0)) / 2 }}; background: {{ $colors[$item['color'] ?? 'sky'] ?? 'var(--color-sky)' }}; opacity: {{ (($blocks[$key] ?? null)?->is_done || $key === $this->active) ? 1 : 0.35 }}"></span>
            @endforeach
        </div>
    </x-ui.page-hero>

    <x-journey.why step="esai" />

    {{-- Keputusan Farhan 2026-12-10: the essay is built from the mentee's own story, strongly recommended first. --}}
    <x-journey.story-doors :parts="$story_doors" for="esai" />

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-[auto_1fr] sm:items-stretch">
        {{-- Mode switch: six guided blocks or one free canvas. --}}
        <div class="grid grid-cols-2 gap-1.5 self-start rounded-[20px] bg-surface-alt p-1.5" role="radiogroup" aria-label="{{ __('Cara menulis esai') }}" data-test="essay-mode">
            @foreach (['blocks' => [__('Per blok'), 'squares-2x2'], 'canvas' => [__('Kanvas bebas'), 'document-text']] as $option => [$option_label, $option_icon])
                <button
                    type="button"
                    role="radio"
                    aria-checked="{{ $essay_mode === $option ? 'true' : 'false' }}"
                    wire:click="setMode('{{ $option }}')"
                    data-sfx="none"
                    data-test="essay-mode-{{ $option }}"
                    @class([
                        'inline-flex h-11 items-center justify-center gap-2 rounded-2xl px-4 font-display text-sm font-bold transition-[background-color,color,box-shadow] duration-200',
                        'bg-white text-ink shadow-[0_3px_0_0_var(--color-sand)]' => $essay_mode === $option,
                        'text-muted hover:text-ink' => $essay_mode !== $option,
                    ])
                >
                    <x-icons.app-icon :name="$option_icon" class="size-4" /> {{ $option_label }}
                </button>
            @endforeach
        </div>

        {{-- "Isi dengan AI": opens once the story steps are done; the result is a draft, never the essay. --}}
        <div @class(['flex flex-wrap items-center gap-3 rounded-[20px] p-3.5', 'sk-grad-ocean text-white' => $full_ready['ok'], 'border-2 border-dashed border-sand bg-white' => ! $full_ready['ok']]) data-test="essay-full-ai">
            <span @class(['grid size-11 shrink-0 place-items-center rounded-2xl', 'bg-white/90 text-brand-teal-deep' => $full_ready['ok'], 'bg-surface-alt text-muted' => ! $full_ready['ok']])>
                <x-icons.app-icon :name="$full_ready['ok'] ? 'sparkles' : 'lock-closed'" variant="s" class="size-5" />
            </span>
            <div class="min-w-[10rem] flex-1">
                <p @class(['font-display text-[15px] font-black', 'text-ink' => ! $full_ready['ok']])>{{ __('Isi dengan AI') }}</p>
                @if ($full_ready['ok'])
                    <p class="text-[13px] text-white/85">{{ __('Draf dari ceritamu, kamu tulis ulang.') }}</p>
                @else
                    <p class="text-[13px] text-body">{{ __('Terbuka setelah:') }} {{ implode(', ', $full_ready['missing']) }}.</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($full_ready['links'] as $index => $link)
                            <a href="{{ $link['url'] }}" wire:navigate data-sfx="next" class="rounded-xl sk-btn-3d sk-btn--teal px-3 py-1.5 text-xs" data-test="full-ready-go-{{ $index }}">{{ $link['label'] }} →</a>
                        @endforeach
                    </div>
                @endif
            </div>
            @if ($full_ready['ok'])
                <x-actions.button size="sm" variant="outline" icon="sparkles" class="max-sm:w-full" wire:click="requestFullDraft" loading="ai.draft" :disabled="$ai_remaining < 1" data-sfx="ai" data-test="request-full-draft">
                    {{ __('Isi dengan AI') }}
                    <x-ui.diamond-cost class="ml-1" />
                </x-actions.button>
            @endif
        </div>
    </div>

    {{-- Waiting state while the whole essay is drafted (long request). --}}
    <div wire:loading.flex wire:target="requestFullDraft" class="items-center gap-4 rounded-[24px] bg-sky-soft p-5 text-sky-ink">
        <span class="sk-orbit grid size-12 shrink-0 place-items-center rounded-full bg-white" aria-hidden="true"><x-icons.app-icon name="sparkles" variant="s" class="size-6" /></span>
        <div>
            <p class="font-display text-[15px] font-black">{{ __('AI lagi menyusun draf esaimu...') }}</p>
            <p class="text-[13px]">{{ __('Bisa sampai satu menit. Draf ini cuma bahan, nanti kamu yang tulis ulang.') }}</p>
        </div>
    </div>

    @if ($full_draft && $ai_text !== '')
        <section class="sk-pop-in overflow-hidden rounded-[26px] border-2 border-sky/40 bg-white" data-test="full-draft-panel">
            <div class="flex flex-wrap items-center gap-2 bg-sky-soft px-5 py-3 text-sky-ink">
                <x-icons.app-icon name="sparkles" class="size-4" />
                <p class="font-display text-sm font-black">{{ __('Draf esai dari ceritamu') }}</p>
                <span class="ml-auto font-display text-xs font-bold">{{ __('Bahan, bukan esaimu') }}</span>
            </div>
            <div class="grid gap-5 p-5 lg:grid-cols-[1fr_300px]">
                <div class="max-h-[60vh] overflow-y-auto pe-2 text-[15px] leading-relaxed whitespace-pre-line text-ink" data-test="full-draft-text">{{ $ai_text }}</div>
                <div class="space-y-3">
                    <div class="rounded-2xl bg-gold-light p-4" x-data="{ done: [] }" data-test="paraphrase-checklist">
                        <p class="font-display text-sm font-black text-honey-ink">{{ __('Checklist tulis ulang') }}</p>
                        <p class="mt-0.5 text-xs text-honey-ink/80">{{ __('Centang sambil kamu ubah drafnya jadi gayamu.') }}</p>
                        <ul class="mt-2 space-y-1.5">
                            @foreach (array_values(array_unique([...$ai_suggestions, ...$paraphrase_checklist])) as $index => $item)
                                <li>
                                    <label class="flex cursor-pointer items-start gap-2 text-[13px] text-ink">
                                        <input type="checkbox" value="{{ $index }}" x-model="done" class="mt-0.5 size-4 shrink-0 rounded accent-brand-teal" data-sfx="check" />
                                        <span x-bind:class="done.includes('{{ $index }}') && 'text-muted line-through'">{{ $item }}</span>
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    @foreach ($ai_notes as $note)
                        <p class="flex items-start gap-2 text-[13px] text-body"><x-icons.app-icon name="light-bulb" class="mt-0.5 size-4 text-honey" />{{ $note }}</p>
                    @endforeach
                    <div class="flex flex-col gap-2">
                        <x-actions.button size="sm" variant="teal" icon="pencil-square" wire:click="useFullDraft" data-test="use-full-draft">{{ __('Tulis ulang di kanvas') }}</x-actions.button>
                        <x-actions.button size="sm" variant="ghost" wire:click="closeFullDraft">{{ __('Tutup draf') }}</x-actions.button>
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if ($essay_mode === 'canvas')
        <div class="grid gap-5 lg:grid-cols-[1fr_300px]" data-test="essay-canvas">
            <section class="sk-rise space-y-3">
                @include('livewire.journey.partials.answer-card', [
                    'mode' => 'M1',
                    'placeholder' => __('Tulis esaimu di sini.'),
                    'example' => '',
                    'prompts' => [],
                    'rows' => 22,
                    'prereq' => ['ok' => true, 'missing' => []],
                    'draft_action' => 'requestFullDraft',
                    'tidy_action' => 'requestTidy',
                    'ai_remaining' => $ai_remaining,
                    'label' => __('Esaimu utuh'),
                    'input_id' => 'essay-canvas',
                    'voice' => true,
                ])
                @if ($canvas_done)
                    <p class="flex items-center gap-2 rounded-2xl bg-leaf-soft px-4 py-2.5 font-display text-sm font-bold text-leaf-ink"><x-icons.app-icon name="check-badge" class="size-5" />{{ __('Esai ini sudah kamu tandai selesai. Masih bisa diubah kapan saja.') }}</p>
                @endif
            </section>

            <aside class="sk-rise sk-rise-1 space-y-2" data-test="canvas-guide">
                <p class="sk-label px-1">{{ __('Kerangka (opsional)') }}</p>
                @foreach ($essay['blocks'] as $key => $item)
                    <x-ui.fold :title="$loop->iteration.'. '.$item['title'].' · ±'.(int) round((($item['share'][0] ?? 0) + ($item['share'][1] ?? 0)) / 2 / 100 * $essay['target']).' kata'" icon="bookmark" tone="mist">
                        <p class="text-[13px] text-body">{{ $item['tip'] ?? '' }}</p>
                        @foreach (array_slice($all_examples[$key] ?? [], 0, 1) as $example)
                            <blockquote class="mt-2 rounded-xl bg-leaf-soft/60 px-3 py-2 text-[13px] leading-relaxed text-ink">
                                <x-ui.more :text="$example['text']" :chunk="2" />
                                <span class="mt-1 block font-display text-[11px] font-bold text-leaf-ink">{{ $example['from'] }}</span>
                            </blockquote>
                        @endforeach
                    </x-ui.fold>
                @endforeach
            </aside>
        </div>
    @else
    <div class="grid gap-5 lg:grid-cols-[300px_1fr]">
        <ol class="sk-rise space-y-2">
            @foreach ($essay['blocks'] as $key => $item)
                @php $saved = $blocks[$key] ?? null; @endphp
                <li>
                    <button
                        type="button"
                        wire:click="selectBlock('{{ $key }}')"
                        data-sfx="select"
                        data-test="essay-block-{{ $key }}"
                        @class(['flex w-full items-center gap-3 rounded-[18px] border-2 px-3.5 py-3 text-left transition-colors', 'border-gold bg-gold-light' => $key === $this->active, 'border-line bg-white hover:border-sand' => $key !== $this->active])
                    >
                        <span class="size-3 shrink-0 rounded-full" style="background: {{ $colors[$item['color'] ?? 'sky'] ?? 'var(--color-sky)' }}"></span>
                        <span class="min-w-0 flex-1 truncate font-display text-sm font-bold text-ink">{{ $loop->iteration }}. {{ $item['title'] }}</span>
                        <span class="num text-xs text-muted">{{ __('±:n kata', ['n' => (int) round((($item['share'][0] ?? 0) + ($item['share'][1] ?? 0)) / 2 / 100 * $essay['target'])]) }}</span>
                        @if ($saved?->is_done)
                            <span class="grid size-5 place-items-center rounded-full bg-leaf text-white"><x-icons.app-icon name="check" variant="m" class="size-3" /></span>
                        @elseif (filled($saved?->body))
                            <span class="size-5 rounded-full border-[3px] border-honey"></span>
                        @endif
                    </button>
                </li>
            @endforeach
        </ol>

        <section class="sk-rise sk-rise-1 space-y-4">
            <div class="overflow-hidden rounded-[26px] border-2 bg-white" style="border-color: {{ $color }}">
                <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3" style="background: color-mix(in oklab, {{ $color }} 14%, white)">
                    <p class="font-display text-[13px] font-bold text-ink">
                        {{ __('Blok :n ·', ['n' => $position + 1]) }}
                        <x-edit.text :key="$content->key('essay', $this->active, 'title')" :value="$block['title']" :label="__('Judul blok esai')" />
                    </p>
                    <span
                        class="num inline-flex min-h-7 items-center rounded-full px-3 font-display text-xs font-bold"
                        :class="words >= {{ $range[0] }} && words <= {{ $range[1] }} ? 'bg-leaf-soft text-leaf-ink' : 'bg-surface-alt text-ink'"
                    ><span x-text="words"></span>&nbsp;/ {{ $range[0] }}-{{ $range[1] }} {{ __('kata') }}</span>
                </div>
                <div class="p-5">
                    <p class="text-[15px] font-semibold text-ink"><x-edit.text :key="$content->key('essay', $this->active, 'tip')" :value="$block['tip'] ?? ''" :label="__('Tip blok esai')" multiline /></p>
                    @if ($reuse !== [])
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs" data-test="essay-reuse">
                            <span class="font-semibold text-muted">{{ __('Pakai dari:') }}</span>
                            @foreach ($reuse as $other)
                                <button type="button" wire:click="useFromOther({{ $other['id'] }})" class="rounded-full border border-brand-line bg-white px-2.5 py-1 font-display font-bold text-brand-ink hover:bg-brand-cream" data-sfx="select">{{ $other['name'] }}</button>
                            @endforeach
                        </div>
                    @endif
                    <div class="mt-3">
                        @include('livewire.journey.partials.answer-card', [
                            'mode' => $mode,
                            'placeholder' => __('Tulis blok :block', ['block' => mb_strtolower($block['title'])]),
                            'example' => '',
                            'prompts' => [],
                            'rows' => 10,
                            'prereq' => $prereq,
                            'draft_action' => 'requestDraft',
                            'tidy_action' => 'requestTidy',
                            'ai_remaining' => $ai_remaining,
                            'label' => __('Tulisanmu'),
                            'input_id' => 'essay-'.$this->active,
                        ])
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <template x-for="check in checks" :key="check">
                            <p class="flex items-center gap-1.5 rounded-full bg-honey-soft px-3 py-1 text-xs font-semibold text-honey-ink"><x-icons.app-icon name="information-circle" class="size-3.5" /><span x-text="check"></span></p>
                        </template>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" data-tour="source">
                <div class="rounded-[22px] bg-navy p-4 text-white">
                    <p class="font-display text-[13px] font-bold text-white/60">{{ __('Bahan dari Profil Diri') }}</p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($block['sources'] ?? [] as $source)
                            <span class="inline-flex min-h-7 items-center rounded-full bg-white/10 px-2.5 font-display text-xs font-bold">{{ $source }}</span>
                        @endforeach
                    </div>
                    @foreach (array_slice($source_texts, 0, 2) as $text)
                        <p class="mt-2 line-clamp-2 text-[13px] text-white/75">{{ $text }}</p>
                    @endforeach
                </div>
                <div class="flex gap-3 rounded-[22px] bg-gold-light p-4">
                    <x-icons.app-icon name="light-bulb" class="size-5 shrink-0 text-gold-deep" />
                    <p class="text-[13px] leading-relaxed font-semibold text-honey-ink"><x-edit.text :key="$content->key('essay', 'all', 'insight')" :value="$essay['insight']" :label="__('Insight esai')" multiline /></p>
                </div>
            </div>

            @if ($real_examples !== [])
                {{-- Real excerpts of passed essays for this block (names removed). --}}
                <x-ui.fold :title="__('Contoh asli dari esai yang lolos')" icon="check-badge" tone="leaf" data-test="essay-real-examples">
                    <div class="space-y-3">
                        @foreach ($real_examples as $example)
                            <figure class="rounded-2xl bg-leaf-soft/50 p-4">
                                <blockquote class="text-[14px] leading-relaxed text-ink">{{ $example['text'] }}</blockquote>
                                <figcaption class="mt-2 font-display text-xs font-bold text-leaf-ink">{{ $example['from'] }}</figcaption>
                                <p class="mt-1.5 flex items-start gap-1.5 text-[13px] text-body"><x-icons.app-icon name="check" class="mt-0.5 size-3.5 text-leaf" />{{ $example['why'] }}</p>
                            </figure>
                        @endforeach
                        <p class="text-xs text-muted">{{ __('Esai lolos (disamarkan). Untuk gambaran, bukan disalin.') }}</p>
                    </div>
                </x-ui.fold>
            @endif

            @if ($pitfalls !== [])
                <x-ui.fold :title="__('Yang bikin esai lain gagal')" icon="exclamation-triangle" tone="coral" data-test="essay-pitfalls">
                    <ul class="space-y-1.5">
                        @foreach ($pitfalls as $pitfall)
                            <li class="flex items-start gap-2 text-[13px] text-body"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-coral"></span>{{ $pitfall }}</li>
                        @endforeach
                    </ul>
                </x-ui.fold>
            @endif
        </section>
    </div>
    @endif

    @if ($essay_mode === 'canvas')
        <x-ui.cta-bar>
            <x-actions.button variant="outline" size="lg" wire:click="saveCanvas(false)" loading="save" data-sfx="none" data-test="canvas-save">{{ __('Simpan') }}</x-actions.button>
            @if ($canvas_done)
                <x-actions.link-button size="lg" class="flex-1" icon-trailing="arrow-right" :href="route('jalur.show', $application)" wire:navigate data-test="essay-next"><span class="lg:hidden">{{ __('Lanjut') }}</span><span class="hidden lg:inline">{{ __('Lanjut ke langkah berikutnya') }}</span></x-actions.link-button>
            @else
                <x-actions.button size="lg" class="flex-1" icon-trailing="check" wire:click="saveCanvas(true)" loading="save" data-sfx="none" data-test="canvas-done">{{ __('Esaiku selesai') }}</x-actions.button>
            @endif
        </x-ui.cta-bar>
    @else
    @php($all_blocks_done = collect($blocks)->every(fn ($saved_block): bool => (bool) $saved_block?->is_done) && count($blocks) >= count($essay['blocks']))
    <x-ui.cta-bar>
        <x-actions.button variant="outline" size="lg" icon="sparkles" wire:click="requestTidy" loading="ai.tidy" data-sfx="ai" data-test="request-tidy">
            <span class="hidden sm:inline">{{ __('Rapikan AI') }}</span><span class="sm:hidden">{{ __('AI') }}</span>
                    <x-ui.diamond-cost class="ml-1" />
        </x-actions.button>
        {{-- QC mobile 2026-12-06: once every block is done, "Simpan blok" also saves, so plain "Simpan" leaves the phone bar. --}}
        <x-actions.button variant="outline" size="lg" :class="$all_blocks_done ? 'max-sm:hidden' : ''" wire:click="saveBlock(false)" loading="save" data-sfx="none" data-test="essay-save">{{ __('Simpan') }}</x-actions.button>
        @if ($all_blocks_done)
            {{-- Revisi 2026-12-06: every block is done, so the primary button moves on to the next step. --}}
            <x-actions.button variant="outline" size="lg" icon="check" wire:click="saveBlock(true)" loading="save" data-sfx="none" data-test="essay-done" :aria-label="__('Simpan blok')"><span class="hidden sm:inline">{{ __('Simpan blok') }}</span></x-actions.button>
            <x-actions.link-button size="lg" class="flex-1" icon-trailing="arrow-right" :href="route('jalur.show', $application)" wire:navigate data-test="essay-next"><span class="lg:hidden">{{ __('Lanjut') }}</span><span class="hidden lg:inline">{{ __('Lanjut ke langkah berikutnya') }}</span></x-actions.link-button>
        @else
            <x-actions.button size="lg" class="flex-1" icon-trailing="check" wire:click="saveBlock(true)" loading="save" data-sfx="none" data-test="essay-done">{{ __('Blok :title selesai', ['title' => $block['title']]) }}</x-actions.button>
        @endif
    </x-ui.cta-bar>
    @endif
</div>
