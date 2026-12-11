{{-- One profiling question as a chat bubble next to the Skular logo avatar (wizard and Profiling Kilat). The question
     appears word by word (55ms per word, CSS only: it restarts every time the step is shown) and the hint fades in
     after the sentence, folded behind "kenapa?" unless $hintOpen (revisi 2026-12-10); the avatar hops in on every step. Expects $key (heading id = step-heading-{key}), $question, optional $hint and $hintId. --}}
@php
    $words = preg_split('/\s+/u', trim($question)) ?: [];
    $hint_delay = count($words) * 55 + 150;
@endphp

<div class="flex items-start gap-3">
    <span class="sk-avatar-hop mt-0.5 flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white shadow-[0_3px_0_var(--color-brand-line)] ring-1 ring-brand-line" aria-hidden="true">
        <img src="/icon-192.png" alt="" width="192" height="192" class="size-9" decoding="async" />
    </span>

    <span class="flex min-w-0 flex-col gap-1.5 rounded-[22px] rounded-tl-md bg-white px-4 py-3 text-start shadow-card ring-1 ring-brand-line">
        <span id="step-heading-{{ $key }}" tabindex="-1" class="sk-say font-display text-lg leading-snug font-extrabold text-zinc-900 outline-none sm:text-xl">
            <span class="sr-only">{{ $question }}</span>
            <span aria-hidden="true">@foreach ($words as $index => $word)<span style="--i: {{ $index }}">{{ $word }}</span>@if (! $loop->last) @endif @endforeach</span>
        </span>

        {{-- Revisi 2026-12-10 (Farhan "kurangi teks"): the hint is folded behind a small "kenapa?" tap. --}}
        @if (filled($hint ?? null) && ($hintOpen ?? false))
            <span @if (filled($hintId ?? null)) id="{{ $hintId }}" @endif class="sk-say-after text-sm leading-relaxed text-zinc-600" style="--after: {{ $hint_delay }}ms">{{ $hint }}</span>
        @elseif (filled($hint ?? null))
            <span x-data="{ why: false }" class="sk-say-after" style="--after: {{ $hint_delay }}ms">
                <button type="button" x-on:click="why = ! why" x-bind:aria-expanded="why ? 'true' : 'false'" class="inline-flex items-center gap-1 font-display text-xs font-extrabold text-brand-teal hover:underline" data-sfx="select">
                    <x-icons.app-icon name="information-circle" class="size-3.5" />{{ __('kenapa?') }}
                </button>
                <span @if (filled($hintId ?? null)) id="{{ $hintId }}" @endif x-show="why" x-transition.opacity class="mt-1 block text-sm leading-relaxed text-zinc-600">{{ $hint }}</span>
            </span>
        @endif
    </span>
</div>
