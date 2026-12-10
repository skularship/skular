{{-- Matching animation (revisi 2026-12-06): the mentee's saved data (left) flies into the scholarship (right) while
     slang lines explain what is being compared. Props: chips (labels from Profil Diri, e.g. Jenjang S1, IPK 3,5),
     name (scholarship name). Attributes go to the root (e.g. wire:loading).
     Revisi 2026-12-10 (Farhan): the chips are files being sent, each with a send SFX and a "Mengirim berkas" counter. --}}
@props([
    'chips' => [],
    'name' => '',
])

@php
    $files = array_slice($chips, 0, 5);
@endphp

<div {{ $attributes->class(['relative overflow-hidden rounded-[24px] border-2 border-brand-line bg-white p-5 shadow-[0_5px_0_var(--color-brand-line)]']) }} role="status" aria-live="polite" data-test="matching" x-data="skSendFiles({{ count($files) }})">
    <div class="flex items-center justify-between gap-3">
        <div class="flex flex-col items-center gap-1.5">
            <span class="sk-match-pulse grid size-14 place-items-center rounded-2xl sk-grad-sunrise text-brand-ink"><x-icons.app-icon name="user-circle" variant="s" class="size-8" /></span>
            <span class="font-display text-xs font-extrabold text-zinc-500">{{ __('Datamu') }}</span>
        </div>

        <div class="relative h-24 flex-1 [container-type:inline-size]" aria-hidden="true">
            <span class="absolute inset-x-0 top-1/2 h-0.5 -translate-y-1/2 border-t-2 border-dashed border-brand-line"></span>
            @foreach ($files as $chip)
                <span
                    class="sk-match-chip absolute left-0 inline-flex items-center gap-1 rounded-lg border border-brand-teal/30 bg-brand-teal-soft py-1 ps-1.5 pe-2.5 font-display text-[0.6875rem] font-extrabold whitespace-nowrap text-brand-teal-deep"
                    style="top: {{ 6 + ($loop->index % 3) * 28 }}px; animation-delay: {{ $loop->index * 0.42 }}s; --travel: calc(100cqw - 40px); --lift: {{ ($loop->index % 3 - 1) * -10 }}px"
                ><x-icons.app-icon name="document-text" class="size-3.5 shrink-0" />{{ $chip }}</span>
            @endforeach
        </div>

        <div class="flex flex-col items-center gap-1.5">
            <span class="sk-match-pulse grid size-14 place-items-center rounded-2xl sk-grad-ocean text-white" style="animation-delay: .55s"><x-icons.app-icon name="academic-cap" variant="s" class="size-8" /></span>
            <span class="max-w-24 truncate font-display text-xs font-extrabold text-zinc-500">{{ $name !== '' ? $name : __('Beasiswa') }}</span>
        </div>
    </div>

    @if ($files !== [])
        <p class="mt-3 flex items-center justify-center gap-1.5 font-display text-xs font-extrabold text-brand-teal-deep" data-test="matching-sending">
            <x-icons.app-icon name="paper-airplane" class="size-4" />
            <span>{{ __('Mengirim berkas') }}</span>
            <span class="num tabular-nums" x-text="sent + '/' + files">0/{{ count($files) }}</span>
        </p>
    @endif

    {{-- Revisi 2026-12-08: a bar that fills in the fixed matching time (config('loading.matching_ms')). --}}
    <div class="mt-4 h-2 overflow-hidden rounded-full bg-brand-cream-deep" aria-hidden="true">
        <span class="sk-match-progress block h-full origin-left rounded-full sk-grad-ocean" style="animation-duration: {{ (int) config('loading.matching_ms', 2500) }}ms"></span>
    </div>

    <div class="mt-3 text-center" x-data="skThinking(@js(config('loading.slang.matching', [])), 1800)">
        <p class="font-display text-[0.9375rem] font-black text-brand-ink"><span class="sk-think-line" x-ref="line" x-text="line">{{ __('Lagi nyocokin profilmu sama syaratnya…') }}</span></p>
    </div>
</div>
