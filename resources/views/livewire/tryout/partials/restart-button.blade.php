{{-- "Ulangi Sesi" button of the Try Out intro page (App\Livewire\Tryout\Show::restart()): sets the current attempt
     aside and starts a fresh one; shows the Diamond price when the plan's attempts are used up. Vars: restart_cost. --}}
<button
    type="button"
    wire:click="restart"
    wire:loading.attr="disabled"
    wire:confirm="{{ $restart_cost > 0 ? __('Ulangi sesi ini dengan :n Diamond? Progres sebelumnya tetap tersimpan sebagai riwayat.', ['n' => $restart_cost]) : __('Ulangi sesi ini dari awal? Progres sebelumnya tetap tersimpan sebagai riwayat.') }}"
    class="flex h-12 w-full items-center justify-center gap-2 rounded-2xl border-2 border-brand-teal/20 bg-white text-sm font-extrabold text-brand-teal-deep transition hover:border-brand-teal/50 disabled:opacity-50"
    data-sfx="unlock"
    data-test="tryout-restart"
>
    <x-icons.app-icon name="arrow-path" class="size-4" />
    {{ __('Ulangi Sesi') }}
    <x-ui.diamond-cost :cost="$restart_cost" />
</button>
@error('retake')
    <p class="text-sm font-semibold text-red-600">{{ $message }}</p>
@enderror
