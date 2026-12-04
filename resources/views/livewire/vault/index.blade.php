{{-- "Vault Dokumen" (App\Livewire\Vault\Index): private file storage and links to each scholarship checklist.
     Rose top panel (Vault/Paket area), sk-field inputs, upload sound on save. --}}
<div class="mx-auto flex w-full max-w-3xl flex-col gap-6 py-6">
    <x-ui.page-hero tone="rose" :title="__('Vault Dokumen')" :sub="__('Simpan berkas beasiswamu di satu tempat yang cuma bisa kamu buka.')" />

    @if ($can_upload)
        <x-ui.card class="flex flex-col gap-4" data-test="vault-upload">
            <h2 class="font-bold text-zinc-900">{{ __('Tambah dokumen') }}</h2>
            <form wire:submit="save" class="flex flex-col gap-3">
                <div>
                    <label for="vault-title" class="font-display text-sm font-bold text-zinc-800">{{ __('Nama dokumen') }}</label>
                    <input id="vault-title" type="text" wire:model="title" placeholder="{{ __('Contoh: Transkrip semester 5') }}" class="sk-field mt-1 h-11 w-full px-4" />
                    @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="vault-file" class="font-display text-sm font-bold text-zinc-800">{{ __('File') }}</label>
                    <input id="vault-file" type="file" wire:model="file" class="mt-1 w-full text-sm" />
                    @error('file') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-zinc-500">{{ __('PDF, JPG, PNG, DOC, DOCX. Maksimal :mb MB, sampai :n dokumen.', ['mb' => (int) config('plans.vault.max_kb') / 1024, 'n' => $max_files]) }}</p>
                </div>
                <x-actions.button type="submit" class="w-fit" data-sfx="upload">{{ __('Simpan ke vault') }}</x-actions.button>
            </form>
        </x-ui.card>
    @else
        <div data-test="vault-locked">
            <x-premium.cloud-lock class="min-h-72" :title="__('Simpan semua berkasmu di satu tempat')" :text="__('Dengan Pro, transkrip, CV, esai, dan surat rekomendasi tersimpan di sini, lalu tinggal ditempel ke checklist tiap beasiswa.')" :cta="__('Lihat paket Pro')">
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ([[__('Transkrip semester 7'), 'PDF'], [__('CV terbaru'), 'PDF'], [__('Sertifikat IELTS'), 'JPG'], [__('Surat rekomendasi dosen'), 'DOCX']] as [$sample, $type])
                        <div class="flex items-center gap-3 rounded-2xl border border-zinc-100 p-3">
                            <span class="grid size-10 place-items-center rounded-xl bg-brand-rose-soft font-display text-[10px] font-black text-brand-ink">{{ $type }}</span>
                            <span class="font-display text-sm font-bold text-zinc-800">{{ $sample }}</span>
                        </div>
                    @endforeach
                </div>
            </x-premium.cloud-lock>
        </div>
    @endif

    <x-ui.card padding="none" class="overflow-hidden" data-test="vault-list">
        <h2 class="border-b border-zinc-100 px-5 py-4 text-sm font-bold text-zinc-500">{{ __('Dokumenmu') }}</h2>
        @forelse ($documents as $document)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4 last:border-b-0">
                <div>
                    <p class="font-semibold text-zinc-900">{{ $document->title }}</p>
                    <p class="text-xs text-zinc-500">{{ $document->original_name }} &middot; {{ $document->size_kb }} KB</p>
                </div>
                <div class="flex items-center gap-3 text-sm font-semibold">
                    <a href="{{ route('vault.download', $document) }}" class="text-brand-teal hover:underline">{{ __('Unduh') }}</a>
                    <button type="button" wire:click="delete({{ $document->id }})" wire:confirm="{{ __('Hapus dokumen ini?') }}" class="text-red-600 hover:underline">{{ __('Hapus') }}</button>
                </div>
            </div>
        @empty
            <p class="px-5 py-6 text-sm text-zinc-500">{{ __('Belum ada dokumen.') }}</p>
        @endforelse
    </x-ui.card>

    @if ($applications->isNotEmpty())
        <x-ui.card padding="none" class="overflow-hidden" data-test="vault-checklists">
            <h2 class="border-b border-zinc-100 px-5 py-4 text-sm font-bold text-zinc-500">{{ __('Checklist berkas per beasiswa') }}</h2>
            @foreach ($applications as $application)
                <a href="{{ route('checklist.show', $application) }}" wire:navigate class="flex items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4 last:border-b-0 hover:bg-brand-cream">
                    <span class="font-display font-extrabold text-zinc-900">{{ $application->scholarship->scholarship_name }}</span>
                    <span class="shrink-0 font-display text-sm font-bold text-brand-teal">{{ __('Buka checklist') }}</span>
                </a>
            @endforeach
        </x-ui.card>
    @endif
</div>
