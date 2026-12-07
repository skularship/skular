{{-- Fortify forgot-password screen (sends the reset link). --}}
<x-layouts::auth :title="__('Lupa password')">
    <div class="flex flex-col gap-6">
        <x-auth.auth-header :title="__('Lupa password')" :description="__('Masukkan email kamu, kami kirim link untuk atur ulang password.')" />

        <!-- Session Status -->
        <x-feedback.auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-6">
            @csrf

            <!-- Email Address -->
            <x-forms.input
                name="email"
                :label="__('Alamat email')"
                type="email"
                required
                autofocus
                placeholder="email@example.com"
            />

            <x-actions.button type="submit" class="w-full" loading="auth.submit" data-test="email-password-reset-link-button">
                {{ __('Kirim link atur ulang password') }}
            </x-actions.button>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-400">
            <span>{{ __('Atau, kembali ke') }}</span>
            <x-actions.link :href="route('login')" wire:navigate>{{ __('masuk') }}</x-actions.link>
        </div>
    </div>
</x-layouts::auth>
