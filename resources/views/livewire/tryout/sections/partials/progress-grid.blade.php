{{-- Question number panel of Listening/Reading/objective subtests. Answered questions stay locked (D9); a question
     set aside with "Lewati dulu" (exams that allow it) is marked and can be opened again with a tap.
     Data: slots (TryoutAnswerServiceInterface::questionSlots()), total, columns, can_skip. --}}
@php
    $by_sequence = collect($slots)->keyBy('sequence');
@endphp
<div class="rounded-3xl border border-brand-teal/10 bg-white p-5 shadow-card" data-test="progress-grid">
    <p class="text-sm font-extrabold text-zinc-900">{{ __('Progres soal') }}</p>
    <ol class="mt-3 grid gap-1.5" style="grid-template-columns: repeat({{ $columns }}, minmax(0, 1fr));">
        @for ($n = 1; $n <= $total; $n++)
            @php($slot = $by_sequence->get($n))
            <li>
                @if (($slot['state'] ?? null) === 'skipped')
                    <button
                        type="button"
                        wire:click="openSkipped('{{ $slot['code'] }}')"
                        class="flex aspect-square w-full items-center justify-center rounded-lg border-2 border-dashed border-brand-amber bg-brand-amber-soft text-[0.7rem] font-bold text-amber-900 hover:brightness-95"
                        title="{{ __('Buka lagi soal yang kamu lewati') }}"
                        data-sfx="back"
                        data-test="skipped-slot"
                    >{{ $n }}</button>
                @else
                    <span @class([
                        'flex aspect-square items-center justify-center rounded-lg text-[0.7rem] font-bold',
                        'bg-brand-teal text-white' => ($slot['state'] ?? null) === 'answered',
                        'border-2 border-brand-orange bg-white text-zinc-900' => ($slot['state'] ?? null) === 'current',
                        'bg-zinc-100 text-zinc-400' => $slot === null,
                    ])>{{ $n }}</span>
                @endif
            </li>
        @endfor
    </ol>
    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-zinc-500">
        <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-brand-teal"></span>{{ __('Terjawab') }}</span>
        <span class="flex items-center gap-1.5"><span class="size-3 rounded border-2 border-brand-orange"></span>{{ __('Sekarang') }}</span>
        @if ($can_skip)
            <span class="flex items-center gap-1.5"><span class="size-3 rounded border-2 border-dashed border-brand-amber bg-brand-amber-soft"></span>{{ __('Dilewati (ketuk untuk buka)') }}</span>
        @endif
    </div>
</div>
