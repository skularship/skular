{{-- Pro preview under a cloud (revisi 2026-12-05 "jangan disembunyikan"; revisi 2026-12-10, Farhan: "jangan gembok
     sederhana, tampilkan keseluruhan tampilannya dengan animasi gembok & awan sederhana elegan; yang kita jual itu
     SISTEM"). The slot shows the whole look of the Pro feature with SAMPLE content (never real keys, scores or another
     mentee's data), fully readable at the top. The bottom rests on a fixed cloud band with an animated padlock, so the
     call to action never covers the preview text (the body keeps room for it).
     Props: title, text, cta (label), href (defaults to Toko), compact (smaller band). Slot "actions": extra buttons
     (for example open one result with Diamond). --}}
@props([
    'title',
    'text' => null,
    'cta' => null,
    'href' => null,
    'compact' => false,
])

<div {{ $attributes->class(['sk-prolock relative isolate overflow-hidden rounded-[24px] border-2 border-brand-line bg-white', 'sk-prolock--compact' => $compact]) }} data-test="pro-cloud">
    <div class="sk-prolock__body pointer-events-none select-none p-4 sm:p-5" aria-hidden="true" inert>
        {{ $slot }}
    </div>

    <x-ui.cloud-veil />

    <div class="sk-prolock__cta absolute inset-x-0 bottom-0 z-10 flex flex-col items-center gap-1.5 px-5 pb-5 text-center">
        <span class="sk-prolock__lock" aria-hidden="true">
            <svg viewBox="0 0 48 48" class="size-full" fill="none">
                <path class="sk-prolock__shackle" d="M15 22v-6a9 9 0 0 1 18 0v6" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" />
                <rect x="9" y="21" width="30" height="22" rx="7" fill="currentColor" />
                <circle cx="24" cy="30.5" r="3.2" fill="white" />
                <path d="M24 32.5v4" stroke="white" stroke-width="3" stroke-linecap="round" />
                <path class="sk-prolock__glint" d="M14 26h6" stroke="white" stroke-opacity="0.55" stroke-width="2.5" stroke-linecap="round" />
            </svg>
        </span>
        <span class="inline-flex items-center gap-1 rounded-full sk-grad-sunrise px-2.5 py-0.5 font-display text-[11px] font-black text-brand-ink">
            <x-icons.app-icon name="star" variant="s" class="size-3" /> {{ __('Sistem Pro') }}
        </span>
        <p class="font-display text-base leading-snug font-black text-brand-ink">{{ $title }}</p>
        @if ($text)
            <p class="max-w-md text-[13px] text-zinc-600">{{ $text }}</p>
        @endif
        <div class="mt-1 flex flex-wrap items-center justify-center gap-2">
            @if (config('pricing.enabled'))
                <x-actions.link-button size="sm" :href="$href ?? route('premium')" wire:navigate icon="lock-open" data-sfx="unlock" data-test="pro-cloud-cta">{{ $cta ?? __('Buka dengan Pro') }}</x-actions.link-button>
            @endif
            {{ $actions ?? '' }}
        </div>
    </div>
</div>
