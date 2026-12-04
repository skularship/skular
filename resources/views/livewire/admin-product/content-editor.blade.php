{{-- Admin Product content editor (App\Livewire\AdminProduct\ContentEditor): floating "Mode edit" switch and the
     side panel opened by the pencils of <x-edit.text>. Renders nothing for mentees. --}}
<div>
    @if ($can_edit)
        <div class="fixed bottom-24 left-4 z-40 flex flex-col items-start gap-2 lg:bottom-6 print:hidden" data-test="content-edit-switch">
            @if ($status)
                <p class="rounded-full bg-leaf px-3 py-1.5 font-display text-xs font-bold text-white shadow-soft" role="status">{{ $status }}</p>
            @endif
            <button
                type="button"
                wire:click="toggleMode"
                @class([
                    'inline-flex h-11 items-center gap-2 rounded-full px-4 font-display text-sm font-bold shadow-soft transition-colors',
                    'bg-gold text-ink' => $editing,
                    'bg-navy text-white' => ! $editing,
                ])
            >
                <x-icons.app-icon :name="$editing ? 'eye' : 'pencil-square'" class="size-4" />
                {{ $editing ? __('Lihat sebagai user') : __('Mode edit konten') }}
            </button>
        </div>

        @if ($open)
            <div class="fixed inset-0 z-50 flex justify-end print:hidden" role="dialog" aria-modal="true" aria-labelledby="content-editor-title" x-data x-on:keydown.escape.window="$wire.close()">
                <button type="button" class="absolute inset-0 bg-ink/40" wire:click="close" aria-label="{{ __('Tutup') }}"></button>
                <div class="relative flex h-full w-full flex-col bg-white shadow-card sm:w-[480px]">
                    <div class="flex items-center gap-3 border-b border-line px-5 py-4">
                        <span class="grid size-10 place-items-center rounded-xl bg-gold text-ink"><x-icons.app-icon name="pencil" class="size-5" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-muted">{{ __('Ubah teks') }}</p>
                            <h2 id="content-editor-title" class="truncate text-lg font-bold text-ink">{{ $label }}</h2>
                        </div>
                        <button type="button" wire:click="close" class="grid size-10 place-items-center rounded-xl hover:bg-surface-alt" aria-label="{{ __('Tutup') }}"><x-icons.app-icon name="x-mark" class="size-5" /></button>
                    </div>

                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-5">
                        <label class="block">
                            <span class="font-display text-sm font-bold text-ink">{{ __('Teks baru') }}</span>
                            @if ($multiline)
                                <textarea wire:model="value" rows="8" class="sk-field mt-1.5 px-4 py-3 text-base leading-relaxed" data-test="content-editor-value"></textarea>
                            @else
                                <input type="text" wire:model="value" class="sk-field mt-1.5 h-12 px-4 text-base" data-test="content-editor-value" />
                            @endif
                            @error('value') <span class="mt-1 block text-[13px] font-semibold text-coral-ink">{{ $message }}</span> @enderror
                        </label>
                        @if (str_ends_with($key, ':prompts'))
                            <p class="text-[13px] text-muted">{{ __('Satu pemicu ide per baris.') }}</p>
                        @endif
                        <div class="rounded-2xl bg-surface-alt p-4">
                            <p class="sk-label">{{ __('Teks bawaan') }}</p>
                            <p class="mt-1 text-sm whitespace-pre-line text-body">{{ $default !== '' ? $default : '-' }}</p>
                        </div>
                        <p class="text-[13px] text-muted">{{ __('Simpan langsung tampil untuk semua mentee. Super Admin bisa melihat riwayat dan mengembalikannya.') }}</p>
                    </div>

                    <div class="flex flex-wrap gap-2 border-t border-line px-5 py-4">
                        <x-actions.button variant="outline" size="sm" wire:click="restoreDefault" icon="arrow-uturn-left">{{ __('Kembalikan bawaan') }}</x-actions.button>
                        <x-actions.button variant="primary" size="sm" class="ml-auto" wire:click="save" loading="save" data-test="content-editor-save">{{ __('Simpan & tampilkan') }}</x-actions.button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
