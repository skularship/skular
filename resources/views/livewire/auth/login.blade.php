{{-- Fortify login screen: email/password, Google and passkey sign-in. --}}
<x-layouts::auth :title="__('Masuk')">
    <div class="flex flex-col gap-6">
        <x-auth.auth-header :title="__('Masuk ke akunmu')" :description="__('Paling cepat pakai akun Google kamu.')" />

        <!-- Session Status -->
        <x-feedback.auth-session-status class="text-center" :status="session('status')" />

        <x-auth.passkey-verify />

        @php($google_ready = app(\App\Contracts\GoogleAuthServiceInterface::class)->isConfigured())

        <x-auth.google-button />

        {{-- Revisi 2026-12-07 (Farhan): Google dulu; email disembunyikan di balik satu tautan kecil (akun lama tetap bisa
             masuk). Terbuka otomatis bila Google belum dipasang atau ada error/isian lama dari form email (error Google punya key
             sendiri `google`, revisi 2026-12-09, jadi gagal Google tidak lagi membuka form email). --}}
        <div x-data="{ email: @js(! $google_ready || collect($errors->keys())->diff(['google'])->isNotEmpty() || filled(old('email'))) }" class="flex flex-col gap-6">
            <button type="button" x-show="! email" x-on:click="email = true" class="mx-auto text-sm font-medium text-zinc-500 underline underline-offset-4 hover:text-zinc-800" data-test="email-login-toggle">
                {{ __('Masuk pakai email') }}
            </button>

            <div x-show="email" x-cloak>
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
                            @checked(old('remember', true))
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
            </div>
        </div>

        <div class="space-x-1 text-sm text-center rtl:space-x-reverse text-zinc-600">
            <span>{{ __('Belum punya akun?') }}</span>
            <x-actions.link :href="route('register')" wire:navigate>{{ __('Daftar') }}</x-actions.link>
        </div>
    </div>
</x-layouts::auth>
