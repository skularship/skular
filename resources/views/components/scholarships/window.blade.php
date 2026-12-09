{{-- Registration window of a scholarship (keputusan Farhan 2026-12-08): a small state chip and the range
     "1 Feb - 31 Mar 2027", or the usual month when the date is not known yet.
     Keputusan Farhan 2026-12-09: three plain chips only. "Sedang buka" is bright; "Belum dibuka" (opens later, only
     the usual month is known, or this cycle already closed) and "Belum ada kabar" are grey.
     Props: scholarship (App\Models\Scholarship). --}}
@props(['scholarship'])

@php
    $window = $scholarship->windowState();
    $label = $scholarship->windowLabel();
    $chip = $scholarship->opennessLabel();
    $tone = $window['state'] === 'open' && $scholarship->status !== \App\Enums\ScholarshipStatus::Closed ? 'bg-leaf-soft text-leaf-ink' : 'bg-zinc-100 text-zinc-500';
@endphp

<p {{ $attributes->class(['flex min-w-0 flex-wrap items-center gap-1.5 text-xs text-zinc-500']) }} data-test="scholarship-window">
    <span class="shrink-0 rounded-full px-2 py-0.5 font-display text-[0.6875rem] font-extrabold {{ $tone }}" data-test="window-chip">{{ $chip }}</span>
    @if ($label !== null)
        <span class="num min-w-0 font-display font-bold text-brand-ink">{{ $label }}</span>
    @endif
</p>
