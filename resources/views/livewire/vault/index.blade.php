{{-- "Setoran Berkas" (App\Livewire\Vault\Index; was "Vault Dokumen", revisi 2026-12-06): deposit a document once,
     reuse it in every scholarship checklist. 1. Hero with three small stats. 2. "Yang lagi ditagih": open checklist
     items across the mentee's scholarships, each with "Setor" (fills the name and jumps to the drop zone).
     3. Drop zone (Pro, or Gratis while free slots last) or the cloud lock with samples. 4. "Udah disetor": document cards (type, size, used in how many
     checklists). 5. Checklist per scholarship with its progress. --}}
@php
    $filled = $documents->count();
    $linked = array_sum($usage);
@endphp

<div class="mx-auto flex w-full max-w-3xl flex-col gap-6 py-6">
    <x-ui.page-hero tone="rose" :title="__('Setoran Berkas')" :sub="__('Setor sekali, dipakai di semua beasiswa. Cuma kamu yang bisa buka.')">
        @if ($is_pro)
            <x-premium.unlocked key="vault" :title="__('Setoran Berkas')" />
        @endif
    </x-ui.page-hero>

    <section class="grid grid-cols-3 gap-2.5" aria-label="{{ __('Ringkasan setoran') }}" data-test="vault-stats">
        @foreach ([
            ['value' => $filled.'/'.($is_pro ? $max_files : max($filled, $free_files)), 'label' => __('berkas disetor'), 'tone' => 'sk-grad-coral text-white'],
            ['value' => count($wanted), 'label' => __('lagi ditagih'), 'tone' => 'sk-grad-sunrise text-brand-ink'],
            ['value' => $linked, 'label' => __('kali dipakai ulang'), 'tone' => 'sk-grad-leaf text-white'],
        ] as $stat)
            <div class="sk-card flex flex-col items-center gap-1 border border-brand-line bg-white px-2 py-3 text-center">
                <span class="num grid min-w-12 place-items-center rounded-xl px-2 py-1 font-display text-lg font-black {{ $stat['tone'] }}">{{ $stat['value'] }}</span>
                <span class="font-display text-xs font-bold text-zinc-500">{{ $stat['label'] }}</span>
            </div>
        @endforeach
    </section>

    @if ($wanted !== [])
        <x-ui.card class="flex flex-col gap-3" data-test="vault-wanted">
            <div>
                <h2 class="text-lg font-black text-brand-ink">{{ __('Yang lagi ditagih') }}</h2>
                <p class="text-sm text-zinc-600">{{ __('Berkas yang masih dibutuhin beasiswamu. Setor sekali, beres buat semuanya.') }}</p>
            </div>
            <ul class="grid gap-2 sm:grid-cols-2">
                @foreach ($wanted as $want)
                    <li class="flex min-w-0 items-center gap-3 rounded-[18px] border-2 border-dashed border-brand-line bg-brand-cream/50 p-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-brand-orange ring-1 ring-brand-line"><x-icons.app-icon name="document-arrow-up" class="size-5" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-display text-sm font-extrabold text-brand-ink">{{ $want['label'] }}</p>
                            <p class="truncate text-xs text-zinc-500">{{ trans_choice('{1} Dipakai :name|[2,*] Dipakai :count beasiswa', count($want['scholarships']), ['name' => $want['scholarships'][0], 'count' => count($want['scholarships'])]) }}</p>
                        </div>
                        @if ($can_upload)
                            <button type="button" x-on:click="$wire.set('title', @js($want['label'])); document.getElementById('vault-drop')?.scrollIntoView({ behavior: 'smooth', block: 'center' })" data-sfx="select" class="shrink-0 rounded-full bg-brand-teal px-3 py-1.5 font-display text-xs font-extrabold text-white">{{ __('Setor') }}</button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    @if ($can_upload)
        <x-ui.card class="flex flex-col gap-4" data-test="vault-upload">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-black text-brand-ink">{{ __('Setor berkas baru') }}</h2>
                @if ($free_left !== null)
                    <span class="rounded-full bg-leaf-soft px-2.5 py-1 font-display text-xs font-bold text-leaf-ink" data-test="vault-free-left">{{ __('Gratis :n lagi', ['n' => $free_left]) }}</span>
                @endif
            </div>
            <form wire:submit="save" class="flex flex-col gap-3">
                <div>
                    <label for="vault-title" class="font-display text-sm font-bold text-zinc-800">{{ __('Nama berkas') }}</label>
                    <input id="vault-title" type="text" wire:model="title" placeholder="{{ __('Contoh: Transkrip semester 5') }}" class="sk-field mt-1 h-11 w-full px-4" />
                    @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <label
                    id="vault-drop"
                    for="vault-file"
                    x-data="{ over: false }"
                    x-on:dragover.prevent="over = true"
                    x-on:dragleave="over = false"
                    x-on:drop="over = false"
                    :class="over ? 'border-brand-teal bg-brand-teal-soft/50' : 'border-brand-line bg-brand-cream/40'"
                    class="relative flex cursor-pointer flex-col items-center gap-2 rounded-[22px] border-2 border-dashed px-4 py-8 text-center transition"
                >
                    <span class="sk-grad-ocean grid size-14 place-items-center rounded-2xl text-white"><x-icons.app-icon name="arrow-up-tray" class="size-7" /></span>
                    <span class="font-display text-sm font-extrabold text-brand-ink" wire:loading.remove wire:target="file">{{ __('Tarik file ke sini atau klik buat pilih') }}</span>
                    <span class="font-display text-sm font-extrabold text-brand-teal-deep" wire:loading wire:target="file">{{ __('Lagi upload, jangan tutup dulu ya…') }}</span>
                    @if ($file)
                        <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-brand-ink ring-1 ring-brand-line">{{ $file->getClientOriginalName() }}</span>
                    @endif
                    <span class="text-xs text-zinc-500">{{ __('PDF, JPG, PNG, DOC, DOCX. Maksimal :mb MB, sampai :n berkas.', ['mb' => (int) config('plans.vault.max_kb') / 1024, 'n' => $is_pro ? $max_files : $free_files]) }}</span>
                    <input id="vault-file" type="file" wire:model="file" class="absolute inset-0 cursor-pointer opacity-0" />
                </label>
                @error('file') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <x-actions.button type="submit" class="w-fit" icon="arrow-up-tray" data-sfx="upload">{{ __('Setor berkas') }}</x-actions.button>
            </form>
        </x-ui.card>
    @else
        <div data-test="vault-locked">
            <x-premium.cloud-lock class="min-h-72" :title="__('Setor semua berkasmu di satu tempat')" :text="$free_files > 0 ? __('Jatah :n berkas gratismu sudah kepakai. Simpan sepuasnya di Pro.', ['n' => $free_files]) : __('Setor sekali, pakai di semua beasiswa (Pro).')" :cta="__('Lihat paket Pro')">
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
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

    <section class="flex flex-col gap-3" data-test="vault-list">
        <h2 class="text-lg font-black text-brand-ink">{{ __('Udah disetor') }}</h2>
        @if ($documents->isEmpty())
            <p class="rounded-[20px] border-2 border-dashed border-brand-line bg-white/70 px-5 py-6 text-center text-sm text-zinc-500">{{ __('Belum ada berkas. Setoran pertama biasanya transkrip atau CV.') }}</p>
        @else
            <div class="grid gap-2.5 sm:grid-cols-2">
                @foreach ($documents as $document)
                    @php $extension = strtoupper(pathinfo($document->original_name, PATHINFO_EXTENSION) ?: 'FILE'); @endphp
                    <div wire:key="vault-doc-{{ $document->id }}" class="sk-card flex items-center gap-3 border border-brand-line bg-white p-3.5">
                        <span class="grid h-14 w-12 shrink-0 place-items-center rounded-lg bg-brand-rose-soft font-display text-[10px] font-black text-brand-ink ring-1 ring-brand-line">{{ $extension }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-display font-extrabold text-brand-ink">{{ $document->title }}</p>
                            <p class="truncate text-xs text-zinc-500">{{ $document->size_kb }} KB · {{ ($usage[$document->id] ?? 0) > 0 ? __('dipakai di :n checklist', ['n' => $usage[$document->id]]) : __('belum ditempel') }}</p>
                            <div class="mt-1.5 flex items-center gap-3 text-xs font-bold">
                                <a href="{{ route('vault.download', $document) }}" class="text-brand-teal-deep hover:underline">{{ __('Unduh') }}</a>
                                <button type="button" wire:click="delete({{ $document->id }})" wire:confirm="{{ __('Hapus berkas ini?') }}" class="text-red-600 hover:underline">{{ __('Hapus') }}</button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    @if ($applications->isNotEmpty())
        <x-ui.card padding="none" class="overflow-hidden" data-test="vault-checklists">
            <h2 class="border-b border-zinc-100 px-5 py-4 font-display text-sm font-extrabold text-zinc-500">{{ __('Checklist berkas per beasiswa') }}</h2>
            @foreach ($applications as $application)
                @php
                    $total_items = $application->checklistItems->count();
                    $done_items = $application->checklistItems->filter(fn ($item): bool => $item->is_done || $item->vault_document_id !== null)->count();
                @endphp
                <a href="{{ route('dashboard', ['jalur' => $application->id]).'#langkah-berkas' }}" wire:navigate class="flex items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4 last:border-b-0 hover:bg-brand-cream">
                    <span class="min-w-0">
                        <span class="block truncate font-display font-extrabold text-zinc-900">{{ $application->scholarship->scholarship_name }}</span>
                        <span class="mt-1 block h-1.5 w-40 overflow-hidden rounded-full bg-zinc-100"><span class="block h-full rounded-full bg-leaf" style="width: {{ $total_items > 0 ? (int) round($done_items / $total_items * 100) : 0 }}%"></span></span>
                    </span>
                    <span class="num shrink-0 font-display text-sm font-bold text-brand-teal">{{ $done_items }}/{{ $total_items }}</span>
                </a>
            @endforeach
        </x-ui.card>
    @endif
</div>
