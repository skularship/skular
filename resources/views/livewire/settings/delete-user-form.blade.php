{{-- Delete account form with password confirmation. --}}
<section class="mt-10 space-y-6">
    <div class="relative mb-5">
        <x-display.heading>{{ __('Hapus akun') }}</x-display.heading>
        <x-display.subheading>{{ __('Hapus akunmu beserta semua datanya') }}</x-display.subheading>
    </div>

    <x-actions.button variant="danger" x-on:click="$dispatch('open-modal', 'confirm-user-deletion')">
        {{ __('Hapus akun') }}
    </x-actions.button>

    <x-overlay.modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
        <form method="POST" wire:submit="deleteUser" class="space-y-6">
            <div>
                <x-display.heading size="lg">{{ __('Yakin mau menghapus akunmu?') }}</x-display.heading>

                <x-display.subheading>
                    {{ __('Setelah akun dihapus, semua datamu ikut terhapus permanen. Masukkan kata sandimu untuk konfirmasi.') }}
                </x-display.subheading>
            </div>

            <x-forms.input wire:model="password" :label="__('Kata sandi')" type="password" viewable />

            <div class="flex justify-end space-x-2 rtl:space-x-reverse">
                <x-actions.button variant="filled" x-on:click="close()">{{ __('Batal') }}</x-actions.button>

                <x-actions.button variant="danger" type="submit">{{ __('Hapus akun') }}</x-actions.button>
            </div>
        </form>
    </x-overlay.modal>
</section>
