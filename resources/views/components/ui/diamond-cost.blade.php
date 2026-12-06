{{-- Small "1 Diamond" pill on a paid AI shortcut (revisi 2026-12-05: writing or speaking yourself is free, the AI
     shortcut costs config('journey.ai.diamond_cost')). Renders nothing when the cost is 0. Prop: cost (optional). --}}
@props(['cost' => null])

@php
    // Revisi 2026-12-06: the default is the price the signed-in mentee pays (Pro pays less).
    $cost ??= app(\App\Contracts\EntitlementServiceInterface::class)->diamondPrice(auth()->user() instanceof \App\Models\User ? auth()->user() : null, (int) config('journey.ai.diamond_cost', 3));
@endphp

@if ($cost > 0)
    <span {{ $attributes->class('inline-flex items-center gap-0.5 rounded-full bg-white/85 px-1.5 py-0.5 text-[11px] leading-none font-extrabold text-sky-ink ring-1 ring-sky/25') }} title="{{ __(':n Diamond', ['n' => $cost]) }}" data-test="ai-diamond-cost">
        <x-icons.diamond class="size-3.5" :glint="false" /><span class="num">{{ $cost }}</span>
    </span>
@endif
