{{-- Restricted -> solusi buttons for a locked Esai/Checklist Berkas (App\Livewire\Track\UnlockApplication). Data: cost. --}}
<div class="mt-5 space-y-2 text-center">
    <x-premium.unlock-choice :cost="$cost" />
    <p class="text-xs text-muted">{{ __('Buka satu beasiswa: Esai + Checklist Berkas beasiswa ini saja.') }}</p>
    @error('unlock') <p class="text-sm font-semibold text-coral-ink" role="alert">{{ $message }}</p> @enderror
</div>
