{{-- "Bantu cari booklet-nya" (App\Livewire\Scholarships\BookletUpload, keputusan Farhan 2026-12-08 malam): the AI found
     no booklet, so the mentee can upload last year's PDF and the system reads the selection steps and berkas from it.
     One line + Google shortcut + upload; nothing technical. --}}
<div @class(['rounded-[20px] border-2 border-dashed border-brand-teal/30 bg-brand-teal-soft/40', 'p-3' => $compact, 'p-4' => ! $compact]) data-test="booklet-upload">
    @if ($sent)
        <div class="flex items-start gap-3" data-test="booklet-sent">
            <span class="grid size-9 shrink-0 place-items-center rounded-2xl sk-grad-leaf text-white"><x-icons.app-icon name="check" variant="s" class="size-5" /></span>
            <div>
                <p class="font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ __('Makasih, booklet-nya lagi dibaca!') }}</p>
                <p class="mt-0.5 text-sm text-zinc-600">{{ __('Tahapan seleksi dan berkasnya muncul di sini 1-2 menit lagi.') }}</p>
            </div>
        </div>
    @else
        <div class="flex items-start gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-2xl sk-grad-ocean text-white"><x-icons.app-icon name="document-magnifying-glass" variant="s" class="size-5" /></span>
            <div class="min-w-0">
                <p class="font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ __('Bantu kami cari booklet-nya?') }}</p>
                <p class="mt-0.5 text-sm text-zinc-600">{{ __('Booklet :name tahun :year belum ketemu. Punya PDF-nya? Unggah, nanti sistem baca tahapan dan berkasnya.', ['name' => $scholarship->scholarship_name, 'year' => $year]) }}</p>
            </div>
        </div>

        <form wire:submit="save" class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
            <label class="flex min-h-11 min-w-0 flex-1 cursor-pointer items-center gap-2 rounded-2xl bg-white px-3 py-2 text-sm text-zinc-700 ring-1 ring-brand-line">
                <x-icons.app-icon name="paper-clip" class="size-4 shrink-0 text-brand-teal-deep" />
                <span class="truncate" wire:loading.remove wire:target="booklet">{{ $booklet ? $booklet->getClientOriginalName() : __('Pilih PDF booklet') }}</span>
                <span wire:loading wire:target="booklet">{{ __('Mengunggah...') }}</span>
                <input type="file" wire:model="booklet" accept="application/pdf,.pdf" class="sr-only" data-test="booklet-file" />
            </label>
            <div class="flex gap-2">
                <a href="{{ $search_url }}" target="_blank" rel="noopener" class="sk-btn-3d sk-btn--outline inline-flex min-h-11 items-center justify-center gap-1.5 rounded-2xl px-3 font-display text-sm font-bold" data-sfx="select">
                    <x-icons.app-icon name="magnifying-glass" class="size-4" />{{ __('Cari di Google') }}
                </a>
                <x-actions.button type="submit" icon="arrow-up-tray" data-sfx="upload" wire:loading.attr="disabled" wire:target="save,booklet" data-test="booklet-save">{{ __('Unggah') }}</x-actions.button>
            </div>
        </form>

        @error('booklet')
            <p class="mt-2 flex items-start gap-1.5 text-sm font-medium text-red-700" role="alert">
                <x-icons.app-icon name="exclamation-circle" class="mt-0.5 size-4 shrink-0" />{{ $message }}
            </p>
        @enderror
    @endif
</div>
