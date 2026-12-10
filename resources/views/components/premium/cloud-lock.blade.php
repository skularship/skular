{{-- Pro preview under a cloud (revisi 2026-12-05 "jangan disembunyikan"; revisi 2026-12-10, Farhan: "jangan gembok
     sederhana, tampilkan keseluruhan tampilannya dengan animasi gembok & awan sederhana elegan; yang kita jual itu
     SISTEM"). The slot shows the whole look of the Pro feature with SAMPLE content (never real keys, scores or another
     mentee's data), fully readable at the top. The bottom rests on a fixed cloud band with an animated padlock, so the
     call to action never covers the preview text (the body keeps room for it).
     Revisi 2026-12-10 malam (Farhan, dua jenis kunci): type "info" = we sell the information itself (Try Out
     scores, explanations, IQ result): thicker clouds over most of the sample, only the top teases, so it stays
     curious without ever revealing a key. type "system" = we sell the system (essay builder, berkas checklist,
     Setoran Berkas): lighter clouds and a note that the structure is only an example. The button opens the Pro
     checkout pop-up on this page (Premium\QuickCheckout) when it is there, else goes to Toko.
     Props: title, text, cta (label), href (defaults to Toko), compact (smaller band), type (system|info).
     Slot "actions": extra buttons (for example open one result with Diamond). --}}
@props([
    'title',
    'text' => null,
    'cta' => null,
    'href' => null,
    'compact' => false,
    'type' => 'system',
])

@php
    $is_info = $type === 'info';
@endphp

<div {{ $attributes->class(['sk-prolock relative isolate overflow-hidden rounded-[24px] border-2 border-brand-line bg-white', 'sk-prolock--compact' => $compact, 'sk-prolock--info' => $is_info, 'sk-prolock--system' => ! $is_info]) }} data-test="pro-cloud" data-lock-type="{{ $is_info ? 'info' : 'system' }}">
    <div class="sk-prolock__body pointer-events-none select-none p-4 sm:p-5" aria-hidden="true" inert>
        {{ $slot }}
    </div>

    <x-ui.cloud-veil />
    @if ($is_info)
        {{-- Extra drifting fog over the middle: the info stays a secret, only its outline peeks through. --}}
        <span class="sk-prolock__fog" aria-hidden="true"><span></span><span></span><span></span></span>
    @endif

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
            <x-icons.app-icon :name="$is_info ? 'eye-slash' : 'star'" variant="s" class="size-3" /> {{ $is_info ? __('Info Pro') : __('Sistem Pro') }}
        </span>
        <p class="font-display text-base leading-snug font-black text-brand-ink">{{ $title }}</p>
        @if ($text)
            <p class="max-w-md text-[13px] text-zinc-600">{{ $text }}</p>
        @endif
        <div class="mt-1 flex flex-wrap items-center justify-center gap-2">
            @if (config('pricing.enabled'))
                <x-actions.link-button
                    size="sm"
                    :href="$href ?? route('premium')"
                    icon="lock-open"
                    data-sfx="unlock"
                    data-pro-checkout
                    x-data
                    x-on:click="if (window.skularProCheckout) { $event.preventDefault(); window.skularShatter?.($el.closest('[data-test=pro-cloud]')?.querySelector('.sk-prolock__lock'), { sfx: false, radius: '9999px' }); window.Livewire.dispatch('pro-checkout') }"
                    data-test="pro-cloud-cta"
                >{{ $cta ?? __('Buka dengan Pro') }}</x-actions.link-button>
            @endif
            {{ $actions ?? '' }}
        </div>
        @unless ($is_info)
            <p class="text-[11px] text-zinc-500" data-test="pro-cloud-sample-note">{{ __('Isi di atas hanya contoh struktur. Punyamu nanti dari datamu sendiri.') }}</p>
        @endunless
    </div>
</div>
