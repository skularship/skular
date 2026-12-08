{{-- Berkas checklist inside the "Seleksi administrasi" dropdown of Daftar (App\Livewire\Track\Berkas, 2 halaman
     2026-12-08). No page chrome: the dropdown is the frame.
     - Before the mentee has a list: the berkas the AI found on the official page, the first tick saves them all.
     - After: administrative items ticked right here (free), "Siap otomatis" items from the profile, a Pro sample
       per berkas (berkas_deep). Ticking asks where the berkas is kept (keputusan Farhan 2026-12-08): "Sudah kusimpan
       sendiri" or "Taruh di Skular" (upload into Setoran Berkas or reuse one, Pro), so the next scholarship reuses it.
     Data: application, scholarship, items, has_list, documents, researching, research, visuals, ready, total, deep,
     kept, offer_store, can_store, vault_documents. --}}
<div class="space-y-3" data-test="berkas-checklist">
    @if ($has_list)
        <p class="num font-display text-xs font-bold text-zinc-500" data-test="berkas-count">{{ __(':ready dari :total berkas siap', ['ready' => $ready, 'total' => $total]) }}</p>

        <ul class="space-y-2">
            @foreach ($items as $item)
                @php
                    $sample = $research[mb_strtolower(trim($item['label']))] ?? null;
                    $visual = $visuals[$item['id']] ?? null;
                    $has_sample = $deep && (($sample !== null && filled($sample['example'] ?? null)) || $visual !== null);
                    $is_ready = $item['status'] === 'siap';
                @endphp
                @php
                    $row = $item['item_id'] !== null ? ($kept[$item['item_id']] ?? null) : null;
                    $label_key = mb_strtolower(trim($item['label']));
                    $matching_documents = $vault_documents->filter(fn ($document): bool => str_contains(mb_strtolower($document->title), $label_key) || str_contains($label_key, mb_strtolower($document->title)))->take(3);
                    $asks_place = $item['item_id'] !== null && ! $is_ready && $offer_store;
                @endphp
                <li wire:key="berkas-{{ $item['id'] }}" id="berkas-{{ $item['id'] }}" x-data="{ sample: false, choose: false, store: false }" @class(['scroll-mt-28 rounded-2xl border-2 bg-white p-3 transition', 'border-leaf/40' => $is_ready, 'border-brand-line' => ! $is_ready]) data-test="berkas-item">
                    <div class="flex items-center gap-3">
                        @if ($item['item_id'] !== null)
                            <button type="button" @if ($asks_place) x-on:click="choose = ! choose" x-bind:aria-expanded="choose ? 'true' : 'false'" @else wire:click="toggleItem({{ $item['item_id'] }})" @endif data-sfx="{{ $asks_place ? 'select' : 'none' }}" aria-pressed="{{ $is_ready ? 'true' : 'false' }}" aria-label="{{ $is_ready ? __('Tandai belum siap') : __('Tandai siap') }}" @class(['grid size-10 shrink-0 place-items-center rounded-xl transition', 'sk-pop bg-leaf text-white' => $is_ready, 'border-2 border-dashed border-tangerine/50 text-tangerine hover:bg-tangerine-soft' => ! $is_ready]) data-test="berkas-toggle">
                                <x-icons.app-icon :name="$is_ready ? 'check' : 'document-text'" class="size-5" />
                            </button>
                        @else
                            <span @class(['grid size-10 shrink-0 place-items-center rounded-xl', 'bg-leaf text-white' => $is_ready, 'bg-leaf-soft text-leaf' => ! $is_ready])>
                                <x-icons.app-icon :name="$is_ready ? 'check' : 'user'" class="size-5" />
                            </span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p @class(['font-display text-[0.9375rem] font-bold text-brand-ink', 'line-through decoration-leaf/60' => $is_ready && $item['item_id'] !== null])>{{ $item['label'] }}</p>
                            <p class="truncate text-xs text-zinc-500">
                                @if ($item['id'] === 'prestasi')
                                    {{ __('Dari cerita pengalamanmu') }}
                                @elseif ($item['item_id'] === null)
                                    {{ __('Siap otomatis dari datamu') }}
                                @elseif ($is_ready && $row?->kept_in === 'skular')
                                    <span class="text-brand-teal-deep" data-test="berkas-kept-skular">{{ __('Tersimpan di Skular') }}@if ($row->document) · {{ $row->document->title }}@endif</span>
                                @elseif ($is_ready && $row?->kept_in === 'sendiri')
                                    <span data-test="berkas-kept-own">{{ __('Kamu simpan sendiri') }}</span>
                                @elseif ($is_ready && ! ($row?->is_done ?? false) && $row?->vault_document_id === null)
                                    {{ __('Sudah siap dari beasiswa lainmu') }}
                                @else
                                    {{ $deep && filled($sample['detail'] ?? null) ? $sample['detail'] : __('Centang kalau sudah kamu punya') }}
                                @endif
                            </p>
                        </div>
                        @if ($has_sample)
                            <button type="button" x-on:click="sample = ! sample" data-sfx="select" class="shrink-0 rounded-full bg-honey-soft px-2.5 py-1 font-display text-[0.6875rem] font-extrabold text-honey-ink" data-test="berkas-sample">{{ __('Contoh') }}</button>
                        @endif
                        @if ($item['item_id'] === null && ! $is_ready)
                            <a href="{{ $item['id'] === 'prestasi' ? route('journey.index') : route('profiling') }}" wire:navigate class="shrink-0 font-display text-xs font-extrabold text-brand-teal-deep hover:underline">{{ __('Lengkapi') }}</a>
                        @endif
                    </div>
                    @if ($asks_place)
                        {{-- Where is this berkas kept? Own device, or Skular (Setoran Berkas) so the next scholarship reuses it. --}}
                        <div x-cloak x-show="choose" x-transition.opacity class="mt-3 space-y-2" data-test="berkas-choice">
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <button type="button" wire:click="keepOwn({{ $item['item_id'] }})" data-sfx="none" class="flex items-center gap-2 rounded-xl border-2 border-brand-line bg-white px-3 py-2.5 text-left font-display text-sm font-bold text-brand-ink transition hover:border-leaf/50 hover:bg-brand-cream" data-test="keep-own">
                                    <x-icons.app-icon name="device-phone-mobile" class="size-5 text-leaf" />{{ __('Sudah kusimpan sendiri') }}
                                </button>
                                <button type="button" x-on:click="store = ! store" data-sfx="select" class="flex items-center gap-2 rounded-xl border-2 border-brand-line bg-white px-3 py-2.5 text-left font-display text-sm font-bold text-brand-ink transition hover:border-brand-teal/50 hover:bg-brand-cream" data-test="keep-skular">
                                    <x-icons.app-icon name="cloud-arrow-up" class="size-5 text-brand-teal-deep" />
                                    <span class="min-w-0 flex-1">{{ __('Taruh di Skular') }}<span class="block text-[0.6875rem] font-semibold text-zinc-500">{{ __('Daftar berikutnya tinggal pakai') }}</span></span>
                                    @if (! $can_store)
                                        <span class="rounded-full bg-honey-soft px-1.5 py-0.5 text-[0.65rem] font-bold text-honey-ink">{{ __('Pro') }}</span>
                                    @elseif ($free_left !== null)
                                        <span class="shrink-0 rounded-full bg-leaf-soft px-1.5 py-0.5 text-[0.65rem] font-bold text-leaf-ink" data-test="keep-skular-free">{{ __('Gratis :n lagi', ['n' => $free_left]) }}</span>
                                    @endif
                                </button>
                            </div>

                            <div x-cloak x-show="store" class="rounded-2xl bg-sky-soft/60 p-3" data-test="keep-skular-panel">
                                {{-- Reusing a stored document is free on every plan; storing a new one needs Pro or a free slot. --}}
                                @if ($matching_documents->isNotEmpty())
                                    <p class="font-display text-xs font-extrabold text-brand-teal-deep">{{ __('Pakai yang sudah kamu simpan') }}</p>
                                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                                        @foreach ($matching_documents as $document)
                                            <button type="button" wire:click="useDocument({{ $item['item_id'] }}, {{ $document->id }})" data-sfx="none" class="rounded-full bg-white px-3 py-1 font-display text-xs font-bold text-brand-ink ring-1 ring-brand-line hover:bg-brand-cream" data-test="use-document">{{ $document->title }}</button>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($can_store)
                                    <label class="mt-2 flex cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed border-brand-teal/40 bg-white px-3 py-2.5 font-display text-sm font-bold text-brand-teal-deep hover:bg-brand-cream" data-test="upload-berkas">
                                        <x-icons.app-icon name="arrow-up-tray" class="size-5" />
                                        <span wire:loading.remove wire:target="upload, storeUpload">{{ __('Pilih file (PDF/JPG/PNG)') }}</span>
                                        <span wire:loading wire:target="upload, storeUpload">{{ __('Menyimpan…') }}</span>
                                        <input type="file" class="sr-only" wire:model="upload" x-on:livewire-upload-finish="$wire.storeUpload({{ $item['item_id'] }})" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                    </label>
                                    @error('upload') <p class="mt-1.5 text-xs font-semibold text-coral-ink" role="alert">{{ $message }}</p> @enderror
                                @else
                                    <p @class(['text-sm text-zinc-700', 'mt-2' => $matching_documents->isNotEmpty()])>{{ (int) config('plans.free.vault_files') > 0 ? __('Jatah :n berkas gratismu sudah kepakai. Simpan sepuasnya di Pro.', ['n' => (int) config('plans.free.vault_files')]) : __('Simpan sekali di Skular, beasiswa berikutnya tinggal pakai. Ada di Pro.') }}</p>
                                    <a href="{{ route('premium') }}" wire:navigate class="mt-1.5 inline-flex font-display text-sm font-extrabold text-brand-teal-deep hover:underline" data-test="keep-skular-pro">{{ __('Lihat Pro') }}</a>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($has_sample)
                        <div x-cloak x-show="sample" x-transition.opacity class="mt-3 flex flex-col gap-3 rounded-2xl bg-honey-soft/50 p-3 sm:flex-row">
                            @if ($visual !== null)
                                <a href="{{ $visual['image_url'] }}" target="_blank" rel="noopener" class="shrink-0" data-test="berkas-visual">
                                    <img src="{{ $visual['image_url'] }}" alt="{{ $visual['alt'] }}" loading="lazy" class="max-h-48 w-auto rounded-lg border border-brand-line bg-white sm:max-w-56">
                                </a>
                            @endif
                            <div class="min-w-0 text-sm text-zinc-700">
                                <p class="font-display text-xs font-extrabold text-honey-ink">{{ __('Contoh berkas yang oke') }}</p>
                                @if ($sample !== null && filled($sample['example'] ?? null))
                                    <p class="mt-0.5">{{ $sample['example'] }}</p>
                                @endif
                                @if ($visual !== null && filled($visual['note']))
                                    <p class="mt-0.5 text-xs text-zinc-500">{{ $visual['note'] }} {{ __('(Gambar fiktif, hanya contoh.)') }}</p>
                                @endif
                            </div>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>

        @unless ($deep)
            {{-- Sample only: a made-up document tip, never the mentee's data. --}}
            <x-premium.cloud-lock
                class="relative min-h-[13rem] overflow-hidden"
                :title="__('Contoh & format tiap berkas ada di Pro')"
                :text="__('Biar berkasmu langsung sesuai format.')"
                :cta="__('Buka Pro')"
            >
                <p class="font-display text-sm font-black text-honey-ink">{{ __('Contoh berkas yang oke · Transkrip nilai') }}</p>
                <p class="mt-1 text-sm text-zinc-700">{{ __('Scan berwarna, 300 dpi, legalisir basah kampus maksimal 6 bulan terakhir. Nama file: Transkrip_NamaLengkap.pdf, di bawah 2 MB.') }}</p>
            </x-premium.cloud-lock>
            <livewire:track.unlock-application :application="$application" :return_url="route('dashboard', ['jalur' => $application->id]).'#langkah-berkas'" :key="'unlock-berkas-'.$application->id" />
        @endunless
    @elseif ($documents !== [])
        {{-- No list yet: the berkas the AI found. The first tick saves the whole list. --}}
        <p class="text-sm text-zinc-700">{{ __('Ini berkas yang diminta. Centang yang sudah kamu punya.') }}</p>
        <ul class="space-y-2" data-test="document-list">
            @foreach ($documents as $document)
                <li wire:key="doc-{{ $document['key'] }}" class="flex items-center gap-3 rounded-2xl border-2 border-brand-line bg-white p-3">
                    <button type="button" wire:click="tickDocument(@js($document['key']))" data-sfx="none" aria-label="{{ __('Tandai siap') }}" class="grid size-10 shrink-0 place-items-center rounded-xl border-2 border-dashed border-tangerine/50 text-tangerine transition hover:bg-tangerine-soft" data-test="document-check">
                        <x-icons.app-icon name="document-text" class="size-5" />
                    </button>
                    <div class="min-w-0 flex-1">
                        <p class="font-display text-[0.9375rem] font-bold text-brand-ink">{{ $document['name'] }}</p>
                        @if (filled($document['detail'] ?? null))
                            <p class="text-xs text-zinc-500">{{ $document['detail'] }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        <button type="button" wire:click="saveDocuments" class="font-display text-sm font-extrabold text-brand-teal-deep hover:underline" data-sfx="check" data-test="save-documents">{{ __('Belum punya semuanya? Simpan daftarnya dulu') }}</button>
    @elseif ($researching)
        <div wire:init="runResearch" wire:poll.6s.keep-alive data-test="research-waiting">
            <x-ui.thinking lines="scholarship" :title="__('Lagi baca daftar berkasnya…')" :note="__('Sambil nunggu, buka langkah lain aja.')" />
        </div>
    @else
        <div class="rounded-2xl border-2 border-dashed border-brand-line bg-brand-cream/60 p-4 text-sm text-zinc-700" data-test="research-empty">
            {{ __('Daftar berkasnya belum ketemu.') }}
            <a href="{{ route('scholarships.show', $scholarship) }}#checklist-berkas" wire:navigate class="font-display font-extrabold text-brand-teal-deep hover:underline">{{ __('Cek lagi di info beasiswa') }}</a>
        </div>
    @endif
</div>
