{{-- Restricted -> solusi (revisi 2026-12-06 malam, Farhan): two direct ways out of a Pro lock for one scholarship:
     Buka Pro (Toko) or open just this scholarship with Diamond (wire:click="unlockApplication" on the host
     component; a short balance opens the top-up sheet). Props: cost (Diamond, 0 = Pro only). --}}
@props(['cost' => 0])

<div {{ $attributes->class(['flex flex-col items-stretch gap-2 sm:flex-row sm:justify-center']) }} data-test="unlock-choice">
    @if (config('pricing.enabled'))
        <x-actions.link-button :href="route('premium')" wire:navigate icon="star" data-sfx="next" data-test="unlock-pro">{{ __('Buka Pro, semua beasiswa') }}</x-actions.link-button>
    @endif
    @if ($cost > 0)
        <x-actions.button type="button" variant="teal" wire:click="unlockApplication" wire:loading.attr="disabled"
            wire:confirm="{{ __('Pakai :n Diamond untuk membuka Esai dan Checklist Berkas beasiswa ini?', ['n' => number_format($cost, 0, ',', '.')]) }}"
            data-sfx="none" data-test="unlock-application">
            <span class="inline-flex items-center gap-1.5">{{ __('Buka beasiswa ini saja') }} <x-icons.diamond class="size-4" :glint="false" /><span class="num">{{ number_format($cost, 0, ',', '.') }}</span></span>
        </x-actions.button>
    @endif
</div>
