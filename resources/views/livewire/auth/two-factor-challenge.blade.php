{{-- Fortify two-factor challenge (code or recovery code). --}}
<x-layouts::auth :title="__('Verifikasi dua langkah')">
    <div class="flex flex-col gap-6">
        <div
            class="relative w-full h-auto"
            x-cloak
            x-data="{
                showRecoveryInput: @js($errors->has('recovery_code')),
                recovery_code: '',
                focusOtp() {
                    this.$nextTick(() => this.$refs.otp?.querySelector('input')?.focus());
                },
                init() {
                    if (! this.showRecoveryInput) {
                        this.focusOtp();
                    }
                },
                toggleInput() {
                    this.showRecoveryInput = !this.showRecoveryInput;

                    this.recovery_code = '';

                    $dispatch('otp:reset');

                    $nextTick(() => {
                        this.showRecoveryInput
                            ? this.$refs.recovery_code?.focus()
                            : this.focusOtp();
                    });
                },
            }"
        >
            <div x-show="!showRecoveryInput">
                <x-auth.auth-header
                    :title="__('Kode autentikasi')"
                    :description="__('Masukkan kode dari aplikasi autentikator kamu.')"
                />
            </div>

            <div x-show="showRecoveryInput">
                <x-auth.auth-header
                    :title="__('Kode pemulihan')"
                    :description="__('Masukkan salah satu kode pemulihan darurat untuk masuk ke akunmu.')"
                />
            </div>

            <form method="POST" action="{{ route('two-factor.login.store') }}">
                @csrf

                <div class="space-y-5 text-center">
                    <div x-show="!showRecoveryInput">
                        <div class="my-5 flex items-center justify-center" x-ref="otp">
                            <x-forms.otp
                                name="code"
                                :length="6"
                                label="{{ __('Kode OTP') }}"
                                class="mx-auto"
                            />
                        </div>
                    </div>

                    <div x-show="showRecoveryInput">
                        <div class="my-5">
                            <x-forms.input
                                type="text"
                                name="recovery_code"
                                x-ref="recovery_code"
                                x-bind:required="showRecoveryInput"
                                autocomplete="one-time-code"
                                x-model="recovery_code"
                            />
                        </div>

                        @error('recovery_code')
                            <x-display.text color="red">
                                {{ $message }}
                            </x-display.text>
                        @enderror
                    </div>

                    <x-actions.button type="submit" class="w-full" loading="auth.submit">
                        {{ __('Lanjut') }}
                    </x-actions.button>
                </div>

                <div class="mt-5 space-x-0.5 text-sm leading-5 text-center">
                    <span class="opacity-50">{{ __('atau kamu bisa') }}</span>
                    <div class="inline font-medium underline cursor-pointer opacity-80">
                        <span x-show="!showRecoveryInput" x-on:click="toggleInput()">{{ __('masuk pakai kode pemulihan') }}</span>
                        <span x-show="showRecoveryInput" x-on:click="toggleInput()">{{ __('masuk pakai kode autentikasi') }}</span>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-layouts::auth>
