{{-- Fortify reset-password screen. --}}
<x-layouts::auth :title="__('Atur ulang password')">
    <div class="flex flex-col gap-6">
        <x-auth.auth-header :title="__('Atur ulang password')" :description="__('Buat password baru kamu.')" />

        <!-- Session Status -->
        <x-feedback.auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-6">
            @csrf
            <!-- Token -->
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <!-- Email Address -->
            <x-forms.input
                name="email"
                value="{{ request('email') }}"
                :label="__('Email')"
                type="email"
                required
                autocomplete="email"
            />

            <!-- Password -->
            <x-forms.input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Confirm Password -->
            <x-forms.input
                name="password_confirmation"
                :label="__('Ulangi password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Ulangi password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="flex items-center justify-end">
                <x-actions.button type="submit" class="w-full" loading="auth.submit" data-test="reset-password-button">
                    {{ __('Atur ulang password') }}
                </x-actions.button>
            </div>
        </form>
    </div>
</x-layouts::auth>
