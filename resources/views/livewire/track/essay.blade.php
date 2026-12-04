{{-- Essay per block (App\Livewire\Track\Essay), port of the ESTAFET EsaiView: word bar, block list, block editor with
     AI help ("Minta bantuan AI" drafts from Profil Diri, "Rapikan AI" after writing), Kata-katamu meter, sources. --}}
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
                        <span class="num text-xs text-muted">{{ (int) round((($item['share'][0] ?? 0) + ($item['share'][1] ?? 0)) / 2) }}%</span>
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

            <div class="grid gap-3 sm:grid-cols-2" data-tour="source">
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
        </section>
    </div>

    <x-ui.cta-bar>
        <x-actions.button variant="outline" size="lg" icon="sparkles" wire:click="requestTidy" loading="ai.tidy" data-sfx="ai" data-test="request-tidy">
            <span class="hidden sm:inline">{{ __('Rapikan AI') }}</span><span class="sm:hidden">{{ __('AI') }}</span>
        </x-actions.button>
        <x-actions.button variant="outline" size="lg" wire:click="saveBlock(false)" loading="save" data-sfx="none" data-test="essay-save">{{ __('Simpan') }}</x-actions.button>
        <x-actions.button size="lg" class="flex-1" icon-trailing="check" wire:click="saveBlock(true)" loading="save" data-sfx="none" data-test="essay-done">{{ __('Blok :title selesai', ['title' => $block['title']]) }}</x-actions.button>
    </x-ui.cta-bar>
</div>
