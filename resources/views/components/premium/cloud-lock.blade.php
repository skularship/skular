{{-- Pro preview under a cloud (revisi 2026-12-05, "jangan disembunyikan"): the slot shows SAMPLE content of a Pro
     feature (never real keys, scores or another mentee's data), fading into an elegant cloud with the call to action
     on top. Props: title, text, cta (label), href (defaults to the Toko page). --}}
@props([
    'title',
    'text' => null,
    'cta' => null,
    'href' => null,
])

<div {{ $attributes->class(['sk-teaser rounded-[24px] border-2 border-brand-line bg-white']) }} data-test="pro-cloud">
    <div class="sk-teaser__body pointer-events-none p-4 select-none" aria-hidden="true">
        {{ $slot }}
    </div>
    {{-- Revisi 2026-12-06: thick, visible clouds instead of a thin white fade. --}}
    <x-ui.cloud-veil />

    <div class="absolute inset-x-0 bottom-0 flex flex-col items-center gap-2 px-5 pb-5 text-center">
        <span class="sk-float inline-flex items-center gap-1.5 rounded-full sk-grad-sunrise px-3 py-1 font-display text-xs font-black text-brand-ink">
            <x-icons.app-icon name="star" variant="s" class="size-3.5" /> {{ __('Pro') }}
        </span>
        <p class="font-display text-base font-black text-brand-ink">{{ $title }}</p>
        @if ($text)
            <p class="max-w-md text-[13px] text-zinc-600">{{ $text }}</p>
        @endif
        @if (config('pricing.enabled'))
            <x-actions.link-button size="sm" :href="$href ?? route('premium')" wire:navigate data-test="pro-cloud-cta">{{ $cta ?? __('Lihat Pro') }}</x-actions.link-button>
        @endif
    </div>
</div>
