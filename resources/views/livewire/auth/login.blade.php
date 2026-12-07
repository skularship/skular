{{-- Fortify login screen: email/password, Google and passkey sign-in. --}}
<x-layouts::auth :title="__('Masuk')">
    <div class="flex flex-col gap-6">
        <x-auth.auth-header :title="__('Masuk ke akunmu')" :description="__('Masukkan email dan password kamu.')" />

        <!-- Session Status -->
        <x-feedback.auth-session-status class="text-center" :status="session('status')" />

        <x-auth.passkey-verify />

        <x-auth.google-button />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            <!-- Email Address -->
            <x-forms.input
                name="email"
                :label="__('Alamat email')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <div class="relative">
                <x-forms.input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Password')"
                    viewable
                />

                @if (Route::has('password.request'))
                    <x-actions.link class="absolute top-0 text-sm end-0" :href="route('password.request')" wire:navigate>
                        {{ __('Lupa password?') }}
                    </x-actions.link>
                @endif
            </div>

            <!-- Remember Me -->
            <label class="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    name="remember"
                    @checked(old('remember'))
                    class="size-4 rounded border-zinc-300 accent-zinc-800"
                />
                <span class="font-medium text-zinc-700">{{ __('Ingat aku') }}</span>
            </label>

            <div class="flex items-center justify-end">
                <x-actions.button type="submit" class="w-full" loading="auth.submit" data-test="login-button">
                    {{ __('Masuk') }}
                </x-actions.button>
            </div>
        </form>

        <div class="space-x-1 text-sm text-center rtl:space-x-reverse text-zinc-600">
            <span>{{ __('Belum punya akun?') }}</span>
            <x-actions.link :href="route('register')" wire:navigate>{{ __('Daftar') }}</x-actions.link>
        </div>
    </div>
</x-layouts::auth>
