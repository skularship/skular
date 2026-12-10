{{-- Fortify confirm-password screen. --}}
<x-layouts::auth :title="__('Ulangi password')">
    <div class="flex flex-col gap-6">
        <x-auth.auth-header
            :title="__('Ulangi password')"
            :description="__('Ini area aman. Masukkan password kamu dulu sebelum lanjut.')"
        />

        <x-feedback.auth-session-status class="text-center" :status="session('status')" />

        <x-auth.passkey-verify
            options-route="passkey.confirm-options"
            submit-route="passkey.confirm"
            :label="__('Konfirmasi dengan passkey')"
            :loading-label="__('Mengonfirmasi...')"
            :separator="__('Atau konfirmasi dengan password')"
        />

        <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-6">
            @csrf

            <x-forms.input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="current-password"
                :placeholder="__('Password')"
                viewable
            />

            <x-actions.button type="submit" class="w-full" loading="auth.submit" data-test="confirm-password-button">
                {{ __('Konfirmasi') }}
            </x-actions.button>
        </form>
    </div>
</x-layouts::auth>
