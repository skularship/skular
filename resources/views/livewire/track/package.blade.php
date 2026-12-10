{{-- Paket Daftar (App\Livewire\Track\Package), revisi 2026-12-06 malam: step "Export hasilnya" of the how-it-works
     flow. Readiness tiles, then each part ready to copy (esai, benang merah/arah, berkas, skor, cerita jagoan), three
     export buttons (unduh semua .zip = berkas yang pernah diunggah + esai .docx (revisi 2026-12-08 malam: tanpa .txt), simpan PDF via print; revisi
     2026-12-08: "Salin semua" removed, berkas are files), the two last moves (situs resmi → tandai kirim) and
     "Daftar lagi" folded by default. Visual first, one line per idea. --}}
@php
    $berkas_total = count($berkas);
    $tiles = array_values(array_filter([
        $needs_essay ? ['icon' => 'pencil', 'label' => __('Esai'), 'ok' => $essay_open && $essay !== '', 'value' => $essay_open && $essay !== '' ? __(':n kata', ['n' => $essay_words]) : __('Belum')] : null,
        ['icon' => 'document-text', 'label' => __('Berkas'), 'ok' => $berkas_total > 0 && $berkas_ready === $berkas_total, 'value' => $berkas_ready.'/'.$berkas_total],
        $needs_test ? ['icon' => 'language', 'label' => __('Skor tes'), 'ok' => filled($test_score), 'value' => $test_score ?: __('Belum')] : null,
        ['icon' => 'trophy', 'label' => __('Cerita jagoan'), 'ok' => count($champions) > 0, 'value' => (string) count($champions)],
    ]));
@endphp

<div @class(['sk-package mx-auto w-full space-y-5', 'max-w-[920px]' => ! $inline]) data-test="track-package" x-data="{
    copied: null,
    copy(text, key) {
        navigator.clipboard?.writeText(text).then(() => { this.copied = key; setTimeout(() => this.copied = null, 1800); $wire.markExported(); });
    },
}">
    @unless ($inline)
    <a href="{{ route('jalur.show', $application) }}" wire:navigate class="inline-flex min-h-7 w-fit items-center gap-1.5 font-display text-sm font-extrabold text-brand-teal-deep hover:underline print:hidden" data-sfx="back">
        <x-icons.app-icon name="arrow-left" class="size-4" />{{ __('Kembali ke jalur') }}
    </a>
    @endunless

    {{-- Hero: the package as a ticket + the three ways to take it. --}}
    <section class="sk-grad-leaf relative overflow-hidden rounded-[28px] p-5 text-white shadow-[0_6px_0_var(--color-leaf-ink)] @xl:p-7" data-test="package-hero">
        <span class="absolute -end-10 -top-12 size-44 rounded-full bg-white/10" aria-hidden="true"></span>
        <p class="relative font-display text-[0.8125rem] font-bold text-white/85">{{ __('Paket Daftar') }}</p>
        <h1 class="relative mt-1 text-2xl leading-tight font-black @xl:text-3xl">{{ $scholarship->scholarship_name }}</h1>
        <p class="relative mt-1 text-sm text-white/85">{{ __('Semua hasilmu, siap tempel ke formulir pendaftarannya.') }}</p>

        <div @class(['relative mt-5 grid gap-2 print:hidden', 'grid-cols-[1fr_auto]' => ! $inline])>
            <button type="button" wire:click="download" wire:loading.attr="disabled" wire:target="download" class="flex min-h-12 items-center justify-center gap-2 rounded-2xl bg-white px-3 py-3 font-display text-sm font-black text-leaf-ink hover:bg-white/90 disabled:opacity-70" data-sfx="upload" data-test="package-download">
                <x-icons.app-icon name="arrow-down-tray" class="size-5" />
                <span wire:loading.remove wire:target="download">{{ __('Unduh semua (.zip)') }}</span>
                <span wire:loading wire:target="download">{{ __('Menyiapkan...') }}</span>
            </button>
            {{-- Printing from the Daftar sheet would print the whole page: PDF stays on the full-screen package. --}}
            @unless ($inline)
            <button type="button" x-on:click="$wire.markExported(); window.print()" class="flex min-h-12 items-center justify-center gap-1.5 rounded-2xl bg-white/15 px-3 py-3 font-display text-xs font-black hover:bg-white/25" data-sfx="select" data-test="package-print">
                <x-icons.app-icon name="printer" class="size-5" /><span class="hidden @xl:inline">{{ __('Simpan PDF') }}</span><span class="@xl:hidden">{{ __('PDF') }}</span>
            </button>
            @endunless
        </div>
        <p class="relative mt-2 text-xs text-white/80 print:hidden">{{ __('Isinya: semua berkas yang pernah kamu unggah + esaimu (.docx), siap diunggah ke situs resmi.') }}</p>
    </section>

    {{-- Readiness at a glance. --}}
    <section class="grid grid-cols-2 gap-3 @xl:grid-cols-4" aria-label="{{ __('Kesiapan paket') }}" data-test="package-tiles">
        @foreach ($tiles as $tile)
            <div class="sk-card flex items-center gap-3 border border-brand-line bg-white p-3.5">
                <span @class(['grid size-11 shrink-0 place-items-center rounded-2xl', 'sk-grad-leaf text-white' => $tile['ok'], 'bg-brand-cream text-zinc-400' => ! $tile['ok']])>
                    <x-icons.app-icon :name="$tile['ok'] ? 'check' : $tile['icon']" class="size-5" />
                </span>
                <div class="min-w-0">
                    <p class="font-display text-xs font-bold text-zinc-500">{{ $tile['label'] }}</p>
                    <p class="num truncate font-display text-base font-black text-brand-ink">{{ $tile['value'] }}</p>
                </div>
            </div>
        @endforeach
    </section>

    @if ($needs_essay)
        <section class="sk-card border-2 border-brand-line bg-white p-5" data-test="package-essay">
            <div class="flex items-center justify-between gap-3">
                <h2 class="flex items-center gap-2 text-lg font-black text-brand-ink"><x-icons.app-icon name="pencil" class="size-5 text-coral" />{{ __('Esai') }}</h2>
                @if ($essay_open && $essay !== '')
                    <button type="button" x-on:click="copy(@js($essay), 'essay')" class="inline-flex items-center gap-1 rounded-full bg-brand-cream px-3 py-1.5 font-display text-xs font-extrabold text-brand-ink hover:bg-brand-sand print:hidden" data-sfx="select" data-test="package-copy-essay">
                        <x-icons.app-icon name="clipboard-document" class="size-4" /><span x-text="copied === 'essay' ? @js(__('Tersalin!')) : @js(__('Salin'))"></span>
                    </button>
                @endif
            </div>
            @if (! $essay_open)
                <x-premium.cloud-lock class="mt-3" compact :title="__('Esaimu tersimpan aman')" :text="__('Buka Pro untuk menulis dan mengambil esaimu.')">
                    <p class="text-sm leading-relaxed text-zinc-700">{{ __('Tiap musim hujan, jalan ke sekolahku berubah jadi sungai cokelat setinggi lutut. Di situ aku belajar kalau infrastruktur kecil bisa menentukan masa depan satu desa...') }}</p>
                </x-premium.cloud-lock>
            @elseif ($essay === '')
                <a href="{{ route('jalur.esai', $application) }}" wire:navigate class="mt-3 flex items-center gap-3 rounded-2xl border-2 border-dashed border-brand-line p-4 hover:border-brand-teal/50" data-sfx="next">
                    <x-icons.app-icon name="plus-circle" class="size-6 text-brand-teal" />
                    <span class="font-display text-sm font-extrabold text-brand-ink">{{ __('Esainya belum ada. Tulis sekarang') }}</span>
                </a>
            @else
                <p class="mt-3 max-h-72 overflow-y-auto rounded-2xl bg-brand-cream/60 p-4 text-[0.9375rem] leading-relaxed whitespace-pre-line text-brand-ink print:max-h-none">{{ $essay }}</p>
            @endif
        </section>
    @endif

    @if ($benang_merah !== '' || $arah !== '')
        <section class="grid gap-3 @xl:grid-cols-2 [&>*]:min-w-0" data-test="package-story">
            @foreach ([['key' => 'bm', 'icon' => 'light-bulb', 'title' => __('Benang merah'), 'text' => $benang_merah], ['key' => 'arah', 'icon' => 'flag', 'title' => __('Arahmu'), 'text' => $arah]] as $piece)
                @continue($piece['text'] === '')
                <div class="sk-card border border-brand-line bg-white p-4">
                    <div class="flex items-center justify-between gap-2">
                        <p class="flex items-center gap-1.5 font-display text-sm font-black text-brand-ink"><x-icons.app-icon :name="$piece['icon']" class="size-4 text-brand-teal" />{{ $piece['title'] }}</p>
                        <button type="button" x-on:click="copy(@js($piece['text']), @js($piece['key']))" class="grid size-8 place-items-center rounded-full text-zinc-400 hover:bg-brand-cream hover:text-brand-ink print:hidden" aria-label="{{ __('Salin') }}" data-sfx="select">
                            <span x-show="copied !== @js($piece['key'])"><x-icons.app-icon name="clipboard-document" class="size-4" /></span>
                            <span x-show="copied === @js($piece['key'])" x-cloak><x-icons.app-icon name="check" class="size-4 text-leaf" /></span>
                        </button>
                    </div>
                    <p class="mt-2 text-sm leading-relaxed text-zinc-700">{{ $piece['text'] }}</p>
                </div>
            @endforeach
        </section>
    @endif

    <div class="grid gap-3 @xl:grid-cols-2 [&>*]:min-w-0">
        <section class="sk-card border border-brand-line bg-white p-4" data-test="package-berkas">
            <div class="flex items-center justify-between">
                <h2 class="flex items-center gap-1.5 font-display text-base font-black text-brand-ink"><x-icons.app-icon name="document-text" class="size-5 text-brand-teal" />{{ __('Berkas') }}</h2>
                <a href="{{ route('jalur.berkas', $application) }}" @if ($inline) x-on:click.prevent="$dispatch('open-step', 'berkas')" @else wire:navigate @endif class="inline-flex min-h-7 items-center font-display text-xs font-extrabold text-brand-teal-deep hover:underline print:hidden">{{ __('Lengkapi') }}</a>
            </div>
            <ul class="mt-3 flex flex-wrap gap-1.5">
                @forelse ($berkas as $item)
                    <li @class(['inline-flex max-w-full items-center gap-1 rounded-full px-2.5 py-1 font-display text-xs font-bold break-words', 'bg-leaf-soft text-leaf-ink' => $item['status'] === 'siap', 'bg-brand-cream text-zinc-500' => $item['status'] !== 'siap'])>
                        <x-icons.app-icon :name="$item['status'] === 'siap' ? 'check' : 'minus'" class="size-3.5" />{{ $item['label'] }}
                    </li>
                @empty
                    <li class="text-sm text-zinc-500">{{ __('Daftar berkasnya belum ada.') }}</li>
                @endforelse
            </ul>
        </section>

        <section class="sk-card border border-brand-line bg-white p-4" data-test="package-champions">
            <h2 class="flex items-center gap-1.5 font-display text-base font-black text-brand-ink"><x-icons.app-icon name="trophy" class="size-5 text-brand-orange" />{{ __('Cerita jagoan') }}</h2>
            <ul class="mt-3 space-y-1.5">
                @forelse ($champions as $index => $story)
                    <li class="flex items-center gap-2 text-sm text-brand-ink">
                        <span class="num grid size-6 shrink-0 place-items-center rounded-full bg-honey-soft font-display text-xs font-black text-honey-ink">{{ $index + 1 }}</span>
                        <span class="min-w-0 truncate"><span class="font-bold">{{ $story['name'] }}</span> · {{ $story['role'] }} · {{ $story['year'] }}</span>
                    </li>
                @empty
                    <li><a href="{{ route('journey.index') }}" wire:navigate class="text-sm font-bold text-brand-teal-deep hover:underline">{{ __('Pilih jagoanmu dulu') }}</a></li>
                @endforelse
            </ul>
            @if ($needs_test)
                <p class="mt-3 flex items-center gap-1.5 border-t border-brand-line pt-3 text-sm"><x-icons.app-icon name="language" class="size-4 text-sky" /><span class="font-display font-bold">{{ __('Skor tes:') }}</span> {{ $test_score ?: __('belum dicatat') }}</p>
            @endif
        </section>
    </div>

    {{-- The last two moves, as a mini flow. --}}
    <section class="sk-card border-2 border-brand-line bg-white p-5 print:hidden" data-test="package-next">
        <div class="grid grid-cols-1 items-center gap-3 @xl:grid-cols-[1fr_auto_1fr]">
            @if ($scholarship->link)
                <a href="{{ route('scholarships.official', $scholarship) }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-2xl bg-honey-soft p-4 hover:-translate-y-0.5 transition" data-sfx="next" data-test="package-official">
                    <span class="sk-grad-dawn grid size-11 shrink-0 place-items-center rounded-2xl text-brand-ink"><x-icons.app-icon name="paper-airplane" class="size-5" /></span>
                    <span><span class="block font-display text-sm font-black text-brand-ink">{{ __('Daftar di situs resmi') }}</span><span class="block text-xs text-zinc-600">{{ __('Tempel paketmu di sana') }}</span></span>
                </a>
            @else
                <div class="flex items-center gap-3 rounded-2xl bg-honey-soft p-4">
                    <span class="sk-grad-dawn grid size-11 shrink-0 place-items-center rounded-2xl text-brand-ink"><x-icons.app-icon name="paper-airplane" class="size-5" /></span>
                    <span class="font-display text-sm font-black text-brand-ink">{{ __('Daftar di situs resmi') }}</span>
                </div>
            @endif
            <x-icons.app-icon name="arrow-right" class="mx-auto size-6 rotate-90 text-zinc-300 @xl:rotate-0" />
            <a href="{{ route('jalur.show', $application) }}" @if ($inline) x-on:click.prevent="$dispatch('open-step', 'kirim')" @else wire:navigate @endif class="flex items-center gap-3 rounded-2xl bg-leaf-soft p-4 hover:-translate-y-0.5 transition" data-sfx="next" data-test="package-mark-sent">
                <span class="sk-grad-leaf grid size-11 shrink-0 place-items-center rounded-2xl text-white"><x-icons.app-icon name="check-badge" class="size-5" /></span>
                <span><span class="block font-display text-sm font-black text-brand-ink">{{ __('Tandai sudah kirim') }}</span><span class="block text-xs text-zinc-600">{{ __('Lalu catat hasil tiap tahap') }}</span></span>
            </a>
        </div>
    </section>

    {{-- Keputusan Farhan 2026-12-08: folded by default. --}}
    <x-ui.fold :title="__('Daftar lagi ke beasiswa lain?')" icon="arrow-path" tone="ocean" class="print:hidden" data-test="reuse-fold">
        <x-guide.reuse bare />
    </x-ui.fold>

    <x-ui.disclaimer :text="__('Skular tidak berafiliasi dengan penyelenggara. Pendaftaran tetap di situs resminya.')" align="start" />
</div>
