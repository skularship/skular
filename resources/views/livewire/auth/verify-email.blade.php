{{-- Fortify email verification notice: shows where the link went, the honest outcome of a resend (sent, wait, failed;
     EmailVerificationNotificationSentResponse) and a fold to fix a mistyped address (verification.email.update). --}}
@php
    $wait = (int) session('verification_wait', 0);
    $wait_label = $wait > 90 ? __(':count menit', ['count' => (int) ceil($wait / 60)]) : __(':count detik', ['count' => max(1, $wait)]);
    $status = session('status');
@endphp

<x-layouts::auth :title="__('Verifikasi email')">
    <div class="mt-4 flex flex-col gap-6">
        <x-display.text class="text-center">
            {{ __('Kami sudah kirim link verifikasi ke') }}
            <strong class="break-all text-zinc-900" data-test="verification-email">{{ auth()->user()->email }}</strong>.
            {{ __('Buka emailnya lalu ketuk linknya ya. Belum ada? Cek folder Spam atau Promosi.') }}
        </x-display.text>

        @if ($status === 'verification-link-sent')
            <x-display.text class="text-center font-medium text-green-600" data-test="verification-status">
                {{ __('Link verifikasi baru sudah dikirim.') }}
            </x-display.text>
        @elseif ($status === 'verification-email-changed')
            <x-display.text class="text-center font-medium text-green-600" data-test="verification-status">
                {{ __('Alamat email sudah diganti dan link verifikasi baru sudah dikirim.') }}
            </x-display.text>
        @elseif ($status === 'verification-email-changed-wait')
            <x-display.text class="text-center font-medium text-amber-700" data-test="verification-status">
                {{ __('Alamat email sudah diganti. Kamu bisa kirim ulang linknya dalam :wait.', ['wait' => $wait_label]) }}
            </x-display.text>
        @elseif ($status === 'verification-too-soon')
            <x-display.text class="text-center font-medium text-amber-700" data-test="verification-status">
                {{ __('Linknya baru saja dikirim. Tunggu :wait lagi sebelum kirim ulang ya.', ['wait' => $wait_label]) }}
            </x-display.text>
        @elseif ($status === 'verification-failed')
            <x-display.text class="text-center font-medium text-red-600" data-test="verification-status">
                {{ __('Emailnya belum berhasil dikirim. Coba lagi beberapa menit lagi, atau cek lagi alamat emailmu.') }}
            </x-display.text>
        @endif

        <div class="flex flex-col items-center justify-between space-y-3">
            <form method="POST" action="{{ route('verification.send') }}" class="w-full">
                @csrf
                <x-actions.button type="submit" class="w-full" data-test="resend-verification">
                    {{ __('Kirim ulang email verifikasi') }}
                </x-actions.button>
            </form>

            <x-ui.fold :title="__('Salah alamat email? Ganti di sini')" icon="pencil-square" tone="mist" :open="$errors->has('email')" class="w-full">
                <form method="POST" action="{{ route('verification.email.update') }}" class="flex flex-col gap-4">
                    @csrf
                    <x-forms.input
                        name="email"
                        :label="__('Alamat email yang benar')"
                        :value="old('email', auth()->user()->email)"
                        type="email"
                        required
                        autocomplete="email"
                    />
                    <x-actions.button type="submit" variant="outline" class="w-full" data-test="change-email">
                        {{ __('Simpan dan kirim link baru') }}
                    </x-actions.button>
                </form>
            </x-ui.fold>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-actions.button variant="ghost" type="submit" class="text-sm cursor-pointer" data-test="logout-button">
                    {{ __('Keluar') }}
                </x-actions.button>
            </form>
        </div>
    </div>
</x-layouts::auth>
