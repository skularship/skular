{{-- Profile settings: name, email and verification. --}}
<section class="w-full">
    @include('partials.settings-heading')

    <x-display.heading level="2" class="sr-only">{{ __('Pengaturan profil') }}</x-display.heading>

    <x-settings.layout :heading="__('Profil')" :subheading="__('Ubah nama dan alamat email')">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <x-forms.input wire:model="name" :label="__('Nama')" type="text" required autofocus autocomplete="name" />

            <div>
                <x-forms.input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                @if ($this->hasUnverifiedEmail)
                    <div>
                        <x-display.text class="mt-4">
                            {{ __('Alamat emailmu belum diverifikasi.') }}

                            <x-actions.link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Ketuk di sini untuk kirim ulang email verifikasi.') }}
                            </x-actions.link>
                        </x-display.text>

                    </div>
                @endif
            </div>

            <div class="flex items-center gap-4">
                <x-actions.button type="submit">{{ __('Simpan') }}</x-actions.button>
            </div>
        </form>

        @if ($this->showDeleteUser)
            <livewire:settings.delete-user-form />
        @endif
    </x-settings.layout>
</section>
