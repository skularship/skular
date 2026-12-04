{{-- Loading state for AI actions (optional skeleton). Props: loading (config/loading.php key), target, message, detail, skeleton, skeletonLines, active. --}}
@props([
    'loading' => 'ai.feedback',
    'target' => null,
    'message' => null,
    'detail' => null,
    'skeleton' => false,
    'skeletonLines' => 2,
    'active' => false,
])

@php
    $copy = $message;

    if (blank($copy) && filled($loading)) {
        // Dotted keys such as `ai.mentor` are literal config keys, so read the
        // array directly instead of letting dot notation drill into it.
        $copy = config('loading.copy', [])[$loading] ?? null;
    }

    $copy = filled($copy) ? __($copy) : __('Lagi diproses…');

    $detailCopy = $detail;

    if (blank($detailCopy) && filled($loading)) {
        $detailCopy = config('loading.detail', [])[$loading] ?? null;
    }

    $detailCopy = filled($detailCopy) ? __($detailCopy) : null;

    // Revisi 2026-12-06: the headline rotates through slang lines (config('loading.slang.ai')), starting with the
    // copy of this action, so a long wait keeps moving.
    $lines = array_values(array_unique([$copy, ...array_filter((array) config('loading.slang.ai', []), 'is_string')]));
@endphp

<div
    {{ $attributes->class(['rounded-3xl border border-brand-teal/15 bg-brand-amber/12 p-4']) }}
    @unless ($active)
        {{-- `.block` keeps the card full-width while Livewire toggles it. --}}
        wire:loading.block
        @if (filled($target)) wire:target="{{ $target }}" @endif
    @endunless
    role="status"
    aria-live="polite"
    data-test="ai-loading"
>
    <div class="flex items-start gap-3">
        <span class="relative flex size-10 shrink-0 items-center justify-center rounded-2xl bg-brand-gold text-brand-ink shadow-card">
            <x-icons.app-icon name="sparkles" class="sk-think-float size-5" />
            <span class="sk-think-spin absolute -inset-1 rounded-2xl border-2 border-dashed border-brand-teal/40" aria-hidden="true"></span>
        </span>

        <div class="min-w-0">
            <p class="flex flex-wrap items-center gap-2 text-sm font-bold text-zinc-900" x-data="skThinking(@js($lines))">
                <span class="sk-think-line" x-ref="line" x-text="line">{{ $copy }}</span>
                <span class="sk-loading-dots" aria-hidden="true">
                    <span class="bg-brand-amber"></span>
                    <span class="bg-brand-orange"></span>
                    <span class="bg-brand-teal"></span>
                </span>
            </p>

            @if (filled($detailCopy))
                <p class="mt-1 text-xs text-zinc-500">{{ $detailCopy }}</p>
            @endif
        </div>
    </div>

    @if ($skeleton)
        <x-ui.skeleton :lines="$skeletonLines" class="mt-3" />
    @endif
</div>
