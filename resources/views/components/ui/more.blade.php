{{-- Progressive "show more" (revisi 2026-12-05): long text shows its first sentences, and every tap on "Lihat lagi"
     reveals the next few, one chunk at a time, instead of a wall of text. Short text renders as is.
     Props: text (plain text), chunk (sentences per tap, default 2), as (p | div). The text is escaped. --}}
@props([
    'text' => '',
    'chunk' => 2,
])

@php
    $sentences = preg_split('/(?<=[.!?])\s+(?=\S)/u', trim((string) $text)) ?: [];
    $chunks = array_map(fn (array $part): string => implode(' ', $part), array_chunk(array_values(array_filter($sentences, fn (string $sentence): bool => $sentence !== '')), max(1, (int) $chunk)));
@endphp

@if (count($chunks) <= 1)
    <p {{ $attributes }}>{{ $chunks[0] ?? '' }}</p>
@else
    <div x-data="{ shown: 1, total: {{ count($chunks) }} }" {{ $attributes->merge(['data-test' => 'more']) }}>
        <p>
            @foreach ($chunks as $index => $part)
                @if ($index === 0)
                    <span>{{ $part }}</span>
                @else
                    <span x-show="shown > {{ $index }}" x-cloak x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"> {{ $part }}</span>
                @endif
            @endforeach
        </p>
        <button
            type="button"
            x-show="shown < total"
            x-on:click="shown++"
            data-sfx="select"
            class="mt-1 inline-flex items-center gap-1 font-display text-sm font-extrabold text-brand-teal-deep hover:underline"
            data-test="more-button"
        >
            <span x-text="shown === total - 1 ? @js(__('Lihat sisanya')) : @js(__('Lihat lagi'))">{{ __('Lihat lagi') }}</span>
            <x-icons.app-icon name="chevron-down" class="size-3.5" />
        </button>
    </div>
@endif
