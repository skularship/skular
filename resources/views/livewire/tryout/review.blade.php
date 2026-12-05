{{-- Try Out review (App\Livewire\Tryout\Review), like a "review jawaban" screen. Pro: subtest tabs, a number grid
     per subtest coloured by result (tap = jump to the card), result filters (benar/salah/tidak dijawab), then one card
     per question of every subtest (unanswered and never-reached ones too) with the chosen option vs the key, the
     explanation (open for wrong/blank), and "Tanya mentor soal ini". The passage / audio + script / map of a block is
     shown once above its first question. Writing/Speaking show the mentee's text (folded) and the answer outline.
     Gratis: locked card with the Pro CTA; no key, explanation or transcript is rendered.
     Data: attempt, locked, items, total, counts (benar/salah/kosong), grid (skill => label + chips), skills. --}}
<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <a href="{{ route('tryout.result', $attempt) }}" wire:navigate class="inline-flex w-fit items-center gap-1.5 text-sm font-semibold text-zinc-500 hover:text-brand-teal">
        <x-icons.app-icon name="arrow-left" class="size-4" />
        {{ __('Kembali ke hasil') }}
    </a>

    <x-ui.section-heading :eyebrow="__('Pembahasan')" eyebrow-icon="light-bulb" level="1" :title="$attempt->tryout->title" :description="__('Lihat kunci, pembahasan, dan tanya mentor AI untuk soal yang masih bikin bingung.')" />

    @unless ($locked)
        <x-premium.unlocked key="tryout-review" :title="__('Pembahasan + mentor AI Try Out')" class="-mt-3" />
    @endunless

    @if ($locked)
        <x-ui.card variant="peach" padding="lg" class="flex flex-col items-center gap-4 text-center" data-test="review-locked">
            <span class="flex size-14 items-center justify-center rounded-2xl bg-white text-brand-orange shadow-card">
                <x-icons.app-icon name="lock-closed" class="size-7" />
            </span>
            <h2 class="text-xl font-extrabold text-zinc-900">{{ __('Pembahasan tersedia untuk paket Pro') }}</h2>
            <p class="max-w-lg text-sm text-zinc-600">{{ __('Dengan Pro kamu bisa melihat kunci jawaban, pembahasan tiap soal, teori IELTS, bertanya ke mentor AI, dan mengulang Try Out.') }}</p>
            @if (config('pricing.enabled'))
                <x-actions.link-button :href="route('premium')" variant="primary" size="lg" icon="star">{{ __('Lihat paket Pro') }}</x-actions.link-button>
            @endif
        </x-ui.card>
    @else
        @php
            $status_style = [
                'benar' => 'bg-brand-mint-soft text-emerald-800 ring-emerald-600/20',
                'salah' => 'bg-brand-rose-soft text-red-800 ring-red-600/20',
                'kosong' => 'bg-zinc-100 text-zinc-500 ring-zinc-300',
                'esai' => 'bg-brand-teal-soft text-brand-teal-deep ring-brand-teal/20',
            ];
            $filters = ['' => __('Semua'), 'benar' => __('Benar'), 'salah' => __('Salah'), 'kosong' => __('Tidak dijawab')];
            $previous_unit = null;
        @endphp
        <div class="grid gap-6 lg:grid-cols-[1fr_24rem]">
            <div class="flex flex-col gap-4">
                {{-- Subtest tabs --}}
                @if (count($skills) > 1)
                    <div class="flex flex-wrap items-center gap-2" data-test="filter-skill">
                        @foreach (['' => __('Semua subtes')] + $skills as $value => $label)
                            <button type="button" wire:click="$set('skill', '{{ $value }}')" data-sfx="select" @class(['h-10 rounded-full px-4 text-sm font-bold', 'bg-brand-teal text-white' => $skill === $value, 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' => $skill !== $value])>
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                @endif

                {{-- Number grid: one chip per question, coloured by result; tap = jump to the card --}}
                <x-ui.card padding="md" class="flex flex-col gap-4" data-test="review-grid">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($filters as $value => $label)
                            <button type="button" wire:click="$set('show', '{{ $value }}')" data-sfx="select" data-test="filter-{{ $value === '' ? 'all' : $value }}" @class(['h-9 rounded-full px-3.5 text-sm font-bold', 'bg-brand-teal-soft text-brand-teal-deep ring-2 ring-brand-teal/30' => $show === $value, 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' => $show !== $value])>
                                {{ $label }}@if ($value !== '') <span class="num">({{ $counts[$value] }})</span>@endif
                            </button>
                        @endforeach
                        <span class="ms-auto text-sm text-zinc-500">{{ __(':n soal', ['n' => $total]) }}</span>
                    </div>

                    @foreach ($grid as $grid_skill => $group)
                        <div wire:key="grid-{{ $grid_skill }}">
                            <p class="sk-label mb-2 text-zinc-500">{{ $group['label'] }}</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($group['items'] as $chip)
                                    <button
                                        type="button"
                                        x-on:click="$wire.jump().then(() => document.getElementById(@js($chip['anchor']))?.scrollIntoView({ behavior: 'smooth', block: 'start' }))"
                                        @class(['num grid size-9 place-items-center rounded-xl text-sm font-extrabold ring-1 ring-inset transition-transform hover:-translate-y-0.5', $status_style[$chip['status']]])
                                        aria-label="{{ __('Soal :n', ['n' => $chip['sequence']]) }}"
                                        data-test="grid-{{ $chip['status'] }}"
                                    >{{ $chip['sequence'] }}</button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-zinc-500">
                        <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-brand-mint-soft ring-1 ring-emerald-600/20"></span>{{ __('Benar') }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-brand-rose-soft ring-1 ring-red-600/20"></span>{{ __('Salah') }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-zinc-100 ring-1 ring-zinc-300"></span>{{ __('Tidak dijawab') }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-brand-teal-soft ring-1 ring-brand-teal/20"></span>{{ __('Writing/Speaking') }}</span>
                    </div>
                </x-ui.card>

                @forelse ($items as $item)
                    @php
                        $label = ($item->skill_label ?: ucfirst($item->skill)).' · '.($item->is_productive ? \App\Enums\TryoutSkill::from($item->skill)->itemLabel($item->sequence) : __('Soal').' '.$item->sequence);
                        $status = \App\Livewire\Tryout\Review::statusOf($item);
                        $new_unit = $item->unit_code !== null && $item->unit_code !== $previous_unit;
                        $previous_unit = $item->unit_code;
                    @endphp

                    {{-- Source of the block (passage / audio + script / map), once per run of questions of the same unit --}}
                    @if ($new_unit && ! $item->is_productive && ($item->passage || $item->audio_url || $item->transcript || $item->image_url))
                        <section class="flex flex-col gap-3 rounded-3xl bg-brand-cream/70 p-4 ring-1 ring-brand-line sm:p-5" wire:key="unit-{{ $item->skill }}-{{ $item->sequence }}-{{ $item->unit_code }}" data-test="review-unit">
                            <div>
                                <p class="text-xs font-extrabold text-brand-teal">{{ $item->skill_label }}@if ($item->unit_title) · {{ $item->unit_title }}@endif</p>
                                @if ($item->unit_context)
                                    <p class="mt-0.5 text-sm text-zinc-600">{{ $item->unit_context }}</p>
                                @endif
                            </div>
                            @if ($item->audio_url)
                                <audio controls preload="none" src="{{ $item->audio_url }}" class="w-full" data-sfx="none"></audio>
                            @endif
                            @if ($item->image_url)
                                <img src="{{ $item->image_url }}" alt="{{ $item->unit_title ?? __('Gambar soal') }}" class="max-h-80 w-fit rounded-2xl bg-white object-contain" loading="lazy">
                            @endif
                            @if ($item->passage)
                                <x-ui.fold :title="__('Baca lagi teks bacaannya')" icon="book-open" tone="ocean" data-test="review-passage">
                                    <div class="max-h-[60vh] overflow-y-auto text-[15px] leading-[1.7] text-zinc-800"><x-learning.rich-content :content="$item->passage" /></div>
                                </x-ui.fold>
                            @endif
                            @if ($item->transcript)
                                <x-ui.fold :title="__('Naskah audio')" icon="document-text" tone="mist" data-test="review-transcript">
                                    <p class="max-h-[60vh] overflow-y-auto whitespace-pre-line">{{ $item->transcript }}</p>
                                </x-ui.fold>
                            @endif
                        </section>
                    @endif

                    <article id="{{ \App\Livewire\Tryout\Review::anchorOf($item) }}" class="scroll-mt-24 rounded-3xl border border-brand-teal/10 bg-white p-5 shadow-card sm:p-6" wire:key="review-{{ $item->skill }}-{{ $item->code }}" data-test="review-item">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <p class="text-xs font-extrabold text-brand-teal">{{ $label }}@unless ($item->is_productive) · {{ __('level :n', ['n' => $item->level_at_answer]) }}@endunless</p>
                            @if ($status !== 'esai')
                                <span @class(['rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset', $status_style[$status]])>
                                    @if ($status === 'benar') {{ __('Benar') }} @elseif ($status === 'salah') {{ __('Salah') }} @elseif ($item->reached) {{ __('Tidak dijawab') }} @else {{ __('Belum sempat dikerjakan') }} @endif
                                </span>
                            @endif
                        </div>
                        <h3 class="mt-2 text-base font-extrabold whitespace-pre-line text-zinc-900">{{ $item->prompt }}</h3>

                        @if ($item->options !== [])
                            <ul class="mt-3 grid gap-1.5 text-sm text-zinc-700">
                                @foreach ($item->options as $letter => $text)
                                    @php
                                        $is_key = strtoupper((string) $item->answer_key) === strtoupper((string) $letter);
                                        $is_pick = $item->answered && strtoupper((string) $item->response) === strtoupper((string) $letter);
                                    @endphp
                                    <li @class([
                                        'flex items-start gap-2 rounded-xl px-3 py-1.5',
                                        'bg-brand-mint-soft font-semibold text-emerald-900' => $is_key,
                                        'bg-brand-rose-soft text-red-900' => $is_pick && ! $is_key,
                                    ])>
                                        <strong>{{ $letter }}</strong>
                                        <span class="flex-1">{{ $text }}</span>
                                        @if ($is_pick)
                                            <span class="shrink-0 text-xs font-bold">{{ __('pilihanmu') }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($item->is_productive)
                            @if ($item->image_url)
                                <img src="{{ $item->image_url }}" alt="{{ $item->unit_title ?? __('Gambar soal') }}" class="mt-3 max-h-80 w-fit rounded-2xl object-contain" loading="lazy">
                            @endif
                            @if (filled($item->response))
                                <x-ui.fold :title="__('Jawabanmu')" icon="pencil-square" tone="mist" class="mt-3">
                                    <p class="whitespace-pre-line">{{ $item->response }}</p>
                                </x-ui.fold>
                            @else
                                <p class="mt-3 w-fit rounded-lg bg-zinc-100 px-3 py-1 text-sm text-zinc-600" data-test="review-unanswered">{{ __('Tidak dijawab') }}</p>
                            @endif
                            @if ($item->outline !== [])
                                <x-ui.fold :title="__('Poin yang sebaiknya ada di jawaban')" icon="list-bullet" tone="leaf" class="mt-3">
                                    <ul class="list-disc space-y-1 ps-5">
                                        @foreach ($item->outline as $point)
                                            <li>{{ $point }}</li>
                                        @endforeach
                                    </ul>
                                </x-ui.fold>
                            @endif
                        @else
                            <div class="mt-3 flex flex-wrap gap-2 text-sm">
                                @if ($item->answered)
                                    <span @class(['rounded-lg px-3 py-1', 'bg-brand-mint-soft text-emerald-800' => $item->is_correct, 'bg-brand-rose-soft text-red-800' => ! $item->is_correct])>
                                        {{ __('Jawabanmu:') }} <strong>{{ $item->response ?: '–' }}</strong>
                                    </span>
                                @else
                                    <span class="rounded-lg bg-zinc-100 px-3 py-1 text-zinc-700" data-test="review-unanswered">{{ __('Tidak dijawab (dihitung 0)') }}</span>
                                @endif
                                <span class="rounded-lg bg-brand-mint-soft px-3 py-1 text-emerald-800">{{ __('Kunci:') }} <strong>{{ $item->answer_key }}</strong>@if ($item->accepted_answers !== []) ({{ implode(' / ', $item->accepted_answers) }})@endif</span>
                            </div>
                        @endif

                        @if (filled($item->explanation))
                            <x-ui.fold :title="__('Lihat pembahasan')" icon="light-bulb" :open="$status !== 'benar'" class="mt-3" data-test="review-explanation">
                                <p class="whitespace-pre-line">{{ $item->explanation }}</p>
                            </x-ui.fold>
                        @endif

                        <button
                            type="button"
                            x-on:click="$dispatch('tryout-ask-mentor', { code: @js($item->code), label: @js($label) }); document.getElementById('tryout-mentor')?.scrollIntoView({ behavior: 'smooth' })"
                            class="mt-4 rounded-xl bg-brand-teal-soft px-4 py-2 text-sm font-bold text-brand-teal-deep hover:bg-brand-teal/20"
                            data-test="ask-mentor"
                        >
                            {{ __('Tanya mentor soal ini') }}
                        </button>
                    </article>
                @empty
                    @php
                        $empty_text = match ($show) {
                            'salah' => __('Tidak ada jawaban yang salah di sini. Mantap!'),
                            'kosong' => __('Semua soal di sini sudah kamu jawab.'),
                            'benar' => __('Belum ada jawaban benar di sini. Cek pembahasan soal lainnya, ya.'),
                            default => __('Soal Try Out ini belum tersedia untuk dibahas.'),
                        };
                    @endphp
                    <x-ui.empty-state icon="check-badge" :title="__('Tidak ada soal di filter ini')" :description="$empty_text" />
                @endforelse
            </div>

            <aside id="tryout-mentor" class="lg:sticky lg:top-6 lg:self-start">
                <livewire:tryout.mentor-chat :attempt_id="$attempt->id" />
            </aside>
        </div>
    @endif

    <x-tryout.disclaimer />
</div>
