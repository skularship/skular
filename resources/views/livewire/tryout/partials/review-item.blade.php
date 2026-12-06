{{-- One question card of the Try Out review / study mode, with the source of its block (passage / audio + script /
     map) shown once above the first question of a unit run. Vars: item (TryoutReviewItemData), label, status
     (benar/salah/kosong/esai), new_unit, status_style, study (true = study mode: no "jawabanmu", no result pill). --}}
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

<article id="{{ \App\Livewire\Tryout\Review::anchorOf($item) }}" class="scroll-mt-24 rounded-3xl border border-brand-teal/10 bg-white p-5 shadow-card sm:p-6" wire:key="review-{{ $item->skill }}-{{ $item->code }}" data-mentor-focus="tryout:{{ $item->code }}" data-mentor-label="{{ $label }}" data-test="review-item">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <p class="text-xs font-extrabold text-brand-teal">{{ $label }}@unless ($item->is_productive) · {{ __('level :n', ['n' => $item->level_at_answer]) }}@endunless</p>
        @if ($status !== 'esai' && ! $study)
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
        @if ($study)
        @elseif (filled($item->response))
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
            @if ($study)
            @elseif ($item->answered)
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
        <x-ui.fold :title="__('Lihat pembahasan')" icon="light-bulb" :open="$status !== 'benar' && ! $study" class="mt-3" data-test="review-explanation">
            <p class="whitespace-pre-line">{{ $item->explanation }}</p>
        </x-ui.fold>
    @endif

    @if (! $study && ($ask_mentor ?? true))
    <button
        type="button"
        x-on:click="$dispatch('tryout-ask-mentor', { code: @js($item->code), label: @js($label) }); document.getElementById('tryout-mentor')?.scrollIntoView({ behavior: 'smooth' })"
        class="mt-4 rounded-xl bg-brand-teal-soft px-4 py-2 text-sm font-bold text-brand-teal-deep hover:bg-brand-teal/20"
        data-test="ask-mentor"
    >
        {{ __('Tanya mentor soal ini') }}
    </button>
    @endif
</article>
