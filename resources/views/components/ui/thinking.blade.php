{{-- "Lagi mikir" animation (revisi 2026-12-06): one of several scenes plus slang lines that swap every few seconds,
     so a long wait never feels the same twice. Props: lines (config('loading.slang') group name), scene
     (scan | orbit | bounce | fly | beam | random), title (optional fixed headline), note (small line under it),
     size (sm | md). Attributes go to the root, e.g. wire:loading. --}}
@props([
    'lines' => 'general',
    'scene' => 'random',
    'title' => null,
    'note' => null,
    'size' => 'md',
])

@php
    $copy = array_values(array_filter((array) config('loading.slang.'.$lines, config('loading.slang.general', [])), 'is_string'));
    $scenes = ['scan', 'orbit', 'bounce', 'fly', 'beam'];
    $scene = in_array($scene, $scenes, true) ? $scene : $scenes[array_rand($scenes)];
    $small = $size === 'sm';
@endphp

<div
    {{ $attributes->class(['flex items-center gap-4 rounded-[22px] border-2 border-brand-line bg-white text-start shadow-[0_5px_0_var(--color-brand-line)]', 'p-3' => $small, 'p-5' => ! $small]) }}
    x-data="skThinking(@js($copy))"
    role="status"
    aria-live="polite"
    data-test="thinking"
    data-scene="{{ $scene }}"
>
    <div @class(['relative grid shrink-0 place-items-center overflow-hidden rounded-[18px] sk-grad-ocean text-white', 'size-12' => $small, 'size-16' => ! $small]) aria-hidden="true">
        @switch ($scene)
            @case('orbit')
                <span class="sk-think-spin absolute inset-1 rounded-full border-[3px] border-dashed border-white/60"></span>
                <x-icons.app-icon name="sparkles" variant="s" class="sk-think-float relative size-6 text-brand-amber" />
                @break
            @case('bounce')
                <span class="sk-think-bounce flex items-end gap-1">
                    <span class="size-2 rounded-full bg-brand-amber"></span><span class="size-2 rounded-full bg-white"></span><span class="size-2 rounded-full bg-brand-orange"></span>
                </span>
                @break
            @case('fly')
                <x-icons.app-icon name="paper-airplane" variant="s" class="sk-think-fly size-6" />
                @break
            @case('beam')
                <x-icons.app-icon name="light-bulb" variant="s" class="sk-think-float size-6 text-brand-amber" />
                <span class="sk-think-beam absolute bottom-2 h-1 w-6 rounded-full bg-white/80"></span>
                @break
            @default
                <x-icons.app-icon name="document-magnifying-glass" class="size-7" />
                <span class="sk-scan absolute inset-x-2 top-1/2 h-1 rounded-full bg-white/85"></span>
        @endswitch
    </div>
    <div class="min-w-0 flex-1">
        @if ($title)
            <p @class(['font-display font-black text-brand-ink', 'text-sm' => $small, 'text-base' => ! $small])>{{ $title }}</p>
        @endif
        <p @class(['font-display font-bold text-brand-teal-deep', 'text-[0.8125rem]' => $small, 'text-[0.9375rem]' => ! $small])>
            <span class="sk-think-line" x-ref="line" x-text="line">{{ $copy[0] ?? __('Bentar ya…') }}</span>
        </p>
        @if ($note)
            <p class="mt-0.5 text-xs text-zinc-500">{{ $note }}</p>
        @endif
    </div>
</div>
