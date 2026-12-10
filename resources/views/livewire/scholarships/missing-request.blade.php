{{-- "Beasiswa yang kamu cari tidak ada?" (App\Livewire\Scholarships\MissingRequest, revisi 2026-12-10): one quiet
     button under the search; a tap opens a short form prefilled with the search. The team reviews it in Filament
     (Beasiswa > Permintaan beasiswa). --}}
<div x-data="{ open: @js($place === 'empty') }" class="w-full" data-test="missing-request" data-place="{{ $place }}">
    @if ($sent)
        <p class="flex items-center justify-center gap-2 rounded-2xl bg-leaf-soft px-4 py-3 text-center font-display text-sm font-extrabold text-leaf-ink" data-test="missing-request-sent">
            <x-icons.app-icon name="check-circle" variant="s" class="size-5 shrink-0" />
            {{ __('Terkirim! Tim Skular bakal cek dan menambahkannya.') }}
        </p>
    @else
        <button
            type="button"
            x-show="! open"
            x-on:click="open = true; $nextTick(() => $refs.name?.focus())"
            class="mx-auto flex items-center gap-2 rounded-full border-2 border-dashed border-brand-line bg-white/80 px-4 py-2 font-display text-sm font-extrabold text-brand-teal-deep hover:border-brand-teal/50"
            data-sfx="select"
            data-test="missing-request-open"
        >
            <x-icons.app-icon name="flag" class="size-4" />
            {{ __('Beasiswa yang kamu cari tidak ada?') }}
        </button>

        <form
            x-show="open"
            x-cloak
            x-transition.opacity
            wire:submit="send"
            class="mx-auto flex w-full max-w-xl flex-col gap-3 rounded-[22px] border-2 border-brand-line bg-white p-4 text-start sm:p-5"
        >
            <div class="flex items-start justify-between gap-3">
                <p class="font-display text-base font-black text-brand-ink">{{ __('Beasiswa apa yang kamu cari?') }}</p>
                @if ($place !== 'empty')
                    <button type="button" x-on:click="open = false" class="grid size-8 shrink-0 place-items-center rounded-xl text-zinc-400 hover:bg-brand-cream" aria-label="{{ __('Tutup') }}" data-sfx="back"><x-icons.app-icon name="x-mark" class="size-4" /></button>
                @endif
            </div>

            <label class="flex flex-col gap-1">
                <span class="text-sm">{{ __('Nama beasiswa') }}</span>
                <input type="text" x-ref="name" wire:model="name" maxlength="200" required class="sk-field h-11 w-full rounded-2xl px-4" placeholder="{{ __('Mis. Beasiswa Unggulan') }}" data-test="missing-request-name" />
                @error('name') <span class="text-xs font-semibold text-brand-coral">{{ $message }}</span> @enderror
            </label>

            <div class="grid gap-3 sm:grid-cols-[9rem_1fr]">
                <label class="flex flex-col gap-1">
                    <span class="text-sm">{{ __('Jenjang') }}</span>
                    <select wire:model="level" class="sk-field h-11 w-full rounded-2xl px-3">
                        <option value="">{{ __('Semua') }}</option>
                        @foreach ($levels as $option)
                            <option value="{{ $option->value }}">{{ $option->getLabel() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1">
                    <span class="text-sm">{{ __('Tautan (kalau ada)') }}</span>
                    <input type="url" wire:model="link" maxlength="500" class="sk-field h-11 w-full rounded-2xl px-4" placeholder="https://" />
                    @error('link') <span class="text-xs font-semibold text-brand-coral">{{ $message }}</span> @enderror
                </label>
            </div>

            <label class="flex flex-col gap-1">
                <span class="text-sm">{{ __('Catatan (opsional)') }}</span>
                <textarea wire:model="note" rows="2" maxlength="{{ \App\Contracts\ScholarshipRequestServiceInterface::MAX_NOTE_LENGTH }}" class="sk-field w-full rounded-2xl px-4 py-2.5" placeholder="{{ __('Mis. buat S2 luar negeri, biasanya buka Maret') }}"></textarea>
            </label>

            <x-actions.button type="submit" variant="teal" icon="paper-airplane" class="w-full sm:w-auto sm:self-end" data-sfx="none" data-test="missing-request-send" wire:loading.attr="disabled" wire:target="send">
                {{ __('Kirim ke tim Skular') }}
            </x-actions.button>
        </form>
    @endif
</div>
