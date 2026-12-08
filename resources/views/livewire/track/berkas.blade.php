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
                @include('livewire.track.partials.berkas-item')
            @endforeach
        </ul>

        {{-- Keputusan Farhan 2026-12-08: berkas that are optional or only our guess sit at the bottom, folded. --}}
        @if ($optional_items !== [])
            <x-ui.fold :title="__('Opsional / dugaan kami (:n)', ['n' => count($optional_items)])" icon="question-mark-circle" tone="mist" data-test="berkas-optional">
                <p class="mb-2 text-xs text-zinc-500">{{ __('Ini cuma dugaan kami: lebih baik ada. Selalu ikuti informasi resmi.') }}</p>
                <ul class="space-y-2">
                    @foreach ($optional_items as $item)
                        @include('livewire.track.partials.berkas-item')
                    @endforeach
                </ul>
            </x-ui.fold>
        @endif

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
