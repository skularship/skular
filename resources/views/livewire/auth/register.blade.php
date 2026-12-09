{{-- Fortify registration screen. After registering, mentees are sent to the profiling wizard (RegisterResponse). --}}
<x-layouts::auth :title="__('Daftar')">
    <div class="flex flex-col gap-6">
        <x-auth.auth-header :title="__('Buat akun')" :description="__('Paling cepat pakai akun Google kamu, tanpa perlu verifikasi email.')" />

        <!-- Session Status -->
        <x-feedback.auth-session-status class="text-center" :status="session('status')" />

        @php($google_ready = app(\App\Contracts\GoogleAuthServiceInterface::class)->isConfigured())

        <x-auth.google-button />

        {{-- Revisi 2026-12-07 (Farhan): Google dulu; email disembunyikan di balik satu tautan kecil (akun lama tetap bisa
             masuk). Terbuka otomatis bila Google belum dipasang atau ada error/isian lama dari form email (error Google punya key
             sendiri `google`, revisi 2026-12-09, jadi gagal Google tidak lagi membuka form email). --}}
        <div x-data="{ email: @js(! $google_ready || collect($errors->keys())->diff(['google'])->isNotEmpty() || filled(old('email'))) }" class="flex flex-col gap-6">
            <button type="button" x-show="! email" x-on:click="email = true" class="mx-auto text-sm font-medium text-zinc-500 underline underline-offset-4 hover:text-zinc-800" data-test="email-login-toggle">
                {{ __('Daftar pakai email') }}
            </button>

            <div x-show="email" x-cloak>
                <p class="mb-4 rounded-xl bg-honey-soft px-3 py-2 text-xs text-honey-ink" data-test="email-signup-disclaimer">{{ __('Daftar pakai email butuh kode verifikasi yang kadang datangnya lama. Pakai Google lebih cepat, langsung masuk.') }}</p>
                <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6">
                    @csrf
                    <!-- Name -->
                    <x-forms.input
                        name="name"
                        :label="__('Nama')"
                        :value="old('name')"
                        type="text"
                        required
                        autofocus
                        autocomplete="name"
                        :placeholder="__('Nama lengkap')"
                    />

                    <!-- Email Address -->
                    <x-forms.input
                        name="email"
                        :label="__('Alamat email')"
                        :value="old('email')"
                        type="email"
                        required
                        autocomplete="email"
                        placeholder="email@example.com"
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

                    <!-- Legal consent: both statements are validated again in CreateNewUser and logged in user_consents. -->
                    <div class="flex flex-col gap-3">
                        <div>
                            <label class="flex items-start gap-3 text-sm">
                                <input type="checkbox" name="terms" value="1" required @checked(old('terms')) class="mt-0.5 size-4 shrink-0 rounded border-zinc-300 accent-zinc-800" data-test="register-terms" />
                                <span class="text-zinc-700">
                                    {{ __('Aku setuju dengan') }}
                                    <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener" class="font-semibold text-brand-teal underline underline-offset-2">{{ __('Syarat & Ketentuan') }}</a>
                                    {{ __('dan') }}
                                    <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener" class="font-semibold text-brand-teal underline underline-offset-2">{{ __('Kebijakan Privasi') }}</a>
                                </span>
                            </label>
                            @error('terms') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="flex items-start gap-3 text-sm">
                                <input type="checkbox" name="age_confirmation" value="1" required @checked(old('age_confirmation')) class="mt-0.5 size-4 shrink-0 rounded border-zinc-300 accent-zinc-800" data-test="register-age" />
                                <span class="text-zinc-700">{{ __('Aku 18 tahun ke atas, atau orang tua/waliku sudah mengizinkan aku memakai Skular.') }}</span>
                            </label>
                            @error('age_confirmation') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-end">
                        <x-actions.button type="submit" class="w-full" loading="auth.submit" data-test="register-user-button">
                            {{ __('Buat akun') }}
                        </x-actions.button>
                    </div>
                </form>
            </div>
        </div>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-600">
            <span>{{ __('Sudah punya akun?') }}</span>
            <x-actions.link :href="route('login')" wire:navigate>{{ __('Masuk') }}</x-actions.link>
        </div>
    </div>
</x-layouts::auth>
