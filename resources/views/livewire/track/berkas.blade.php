{{-- Berkas checklist inside the "Seleksi administrasi" dropdown of Daftar (App\Livewire\Track\Berkas, 2 halaman
     2026-12-08). No page chrome: the dropdown is the frame.
     - Before the mentee has a list: the berkas the AI found on the official page, the first tick saves them all.
     - After: administrative items ticked right here (free), "Siap otomatis" items from the profile, a Pro sample
       per berkas (berkas_deep) and Setoran Berkas (Pro).
     Data: application, scholarship, items, has_list, documents, researching, research, visuals, ready, total, deep, can_setor. --}}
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
                <li wire:key="berkas-{{ $item['id'] }}" id="berkas-{{ $item['id'] }}" x-data="{ sample: false }" @class(['scroll-mt-28 rounded-2xl border-2 bg-white p-3 transition', 'border-leaf/40' => $is_ready, 'border-brand-line' => ! $is_ready]) data-test="berkas-item">
                    <div class="flex items-center gap-3">
                        @if ($item['item_id'] !== null)
                            <button type="button" wire:click="toggleItem({{ $item['item_id'] }})" data-sfx="none" aria-pressed="{{ $is_ready ? 'true' : 'false' }}" aria-label="{{ $is_ready ? __('Tandai belum siap') : __('Tandai siap') }}" @class(['grid size-10 shrink-0 place-items-center rounded-xl transition', 'sk-pop bg-leaf text-white' => $is_ready, 'border-2 border-dashed border-tangerine/50 text-tangerine hover:bg-tangerine-soft' => ! $is_ready]) data-test="berkas-toggle">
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
                                @else
                                    {{ $deep && filled($sample['detail'] ?? null) ? $sample['detail'] : __('Centang kalau sudah kamu punya') }}
                                @endif
                            </p>
                        </div>
                        @if ($has_sample)
                            <button type="button" x-on:click="sample = ! sample" data-sfx="select" class="shrink-0 rounded-full bg-honey-soft px-2.5 py-1 font-display text-[0.6875rem] font-extrabold text-honey-ink" data-test="berkas-sample">{{ __('Contoh') }}</button>
                        @endif
                        @if ($item['item_id'] !== null && ! $is_ready && $can_setor)
                            <a href="{{ route('checklist.show', $application) }}" wire:navigate class="shrink-0 font-display text-xs font-extrabold text-brand-teal-deep hover:underline" data-sfx="upload">{{ __('Setor') }}</a>
                        @elseif ($item['item_id'] === null && ! $is_ready)
                            <a href="{{ $item['id'] === 'prestasi' ? route('journey.index') : route('profiling') }}" wire:navigate class="shrink-0 font-display text-xs font-extrabold text-brand-teal-deep hover:underline">{{ __('Lengkapi') }}</a>
                        @endif
                    </div>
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
