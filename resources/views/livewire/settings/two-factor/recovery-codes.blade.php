{{-- Two-factor recovery codes list with regenerate action. --}}
<div
    class="py-6 space-y-6 border shadow-sm rounded-xl border-zinc-200"
    wire:cloak
    x-data="{ showRecoveryCodes: false }"
>
    <div class="px-6 space-y-2">
        <div class="flex items-center gap-2">
            <x-icons.app-icon name="lock-closed" class="size-4" />
            <x-display.heading size="lg" level="3">{{ __('Kode pemulihan 2FA') }}</x-display.heading>
        </div>
        <x-display.text variant="subtle">
            {{ __('Kode pemulihan membantumu masuk lagi kalau perangkat 2FA hilang. Simpan di pengelola kata sandi yang aman.') }}
        </x-display.text>
    </div>

    <div class="px-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <x-actions.button
                x-show="!showRecoveryCodes"
                icon="eye"
                variant="primary"
                x-on:click="showRecoveryCodes = true"
                aria-expanded="false"
                aria-controls="recovery-codes-section"
            >
                {{ __('Lihat kode pemulihan') }}
            </x-actions.button>

            <x-actions.button
                x-show="showRecoveryCodes"
                icon="eye-slash"
                variant="primary"
                x-on:click="showRecoveryCodes = false"
                aria-expanded="true"
                aria-controls="recovery-codes-section"
            >
                {{ __('Sembunyikan kode pemulihan') }}
            </x-actions.button>

            @if (filled($recoveryCodes))
                <x-actions.button
                    x-show="showRecoveryCodes"
                    icon="arrow-path"
                    variant="filled"
                    wire:click="regenerateRecoveryCodes"
                >
                    {{ __('Buat ulang kode') }}
                </x-actions.button>
            @endif
        </div>

        <div
            x-show="showRecoveryCodes"
            x-transition
            id="recovery-codes-section"
            class="relative overflow-hidden"
            x-bind:aria-hidden="!showRecoveryCodes"
        >
            <div class="mt-3 space-y-3">
                @error('recoveryCodes')
                    <x-feedback.callout variant="danger" icon="x-circle" :heading="$message" />
                @enderror

                @if (filled($recoveryCodes))
                    <div
                        class="grid gap-1 p-4 font-mono text-sm rounded-lg bg-zinc-100"
                        role="list"
                        aria-label="{{ __('Kode pemulihan') }}"
                    >
                        @foreach($recoveryCodes as $code)
                            <div
                                role="listitem"
                                class="select-text"
                                wire:loading.class="opacity-50 animate-pulse"
                            >
                                {{ $code }}
                            </div>
                        @endforeach
                    </div>
                    <x-display.text variant="subtle" class="text-xs">
                        {{ __('Tiap kode pemulihan hanya bisa dipakai sekali. Butuh lagi? Ketuk Buat ulang kode di atas.') }}
                    </x-display.text>
                @endif
            </div>
        </div>
    </div>
</div>
