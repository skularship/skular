{{-- Essay step for a mentee without Pro (App\Livewire\Track\Essay, revisi 2026-12-05, Farhan: the essay is Pro).
     The page shows the block structure and a SAMPLE paragraph fading under the Pro cloud; no editor, no mentee data,
     and the component refuses any action while locked. Data: application, blocks (config journey.essay.blocks). --}}
<div class="mx-auto w-full max-w-[760px]" data-test="essay-pro-locked">
    <x-ui.page-hero tone="sky" :back="route('jalur.show', $application)" :center="$application->scholarship->scholarship_name" :title="__('Esaimu, per blok')">
        <p class="mt-1 text-sm font-semibold text-sky-ink/80">{{ __('Susun esai blok demi blok dari ceritamu sendiri, dibimbing struktur yang sudah teruji.') }}</p>
    </x-ui.page-hero>

    <div class="mt-5">
        <x-journey.why step="esai" />
    </div>

    <ol class="mt-5 flex flex-wrap gap-2" aria-label="{{ __('Blok esai') }}">
        @foreach ($blocks as $key => $block)
            <li class="rounded-full bg-white px-3 py-1.5 font-display text-xs font-extrabold text-ink ring-1 ring-line">{{ $loop->iteration }}. {{ $block['title'] }}</li>
        @endforeach
    </ol>

    <x-premium.cloud-lock
        class="relative mt-5 min-h-[22rem] overflow-hidden"
        :title="__('Tulis esai bareng Skular ada di Pro')"
        :text="__('Editor per blok, tips tiap blok, cek cepat isi, mode Kanvas, contoh esai asli yang disamarkan, dan bantuan AI yang tetap pakai ceritamu sendiri.')"
        :cta="__('Buka Pro')"
    >
        {{-- Sample only, never the mentee's text. --}}
        <p class="font-display text-sm font-black text-tangerine-ink">{{ __('Contoh · Hook') }}</p>
        <p class="mt-1 text-[15px] leading-relaxed text-body">{{ __('Jam lima pagi, aku sudah di depan balai desa dengan dua kardus buku bekas. Hari itu cuma tiga anak yang datang, tapi satu dari mereka bertanya, "Kak, besok ada lagi?"') }}</p>
        <p class="mt-4 font-display text-sm font-black text-sky-ink">{{ __('Contoh · Perkenalan') }}</p>
        <p class="mt-1 text-[15px] leading-relaxed text-body">{{ __('Pertanyaan itu yang bikin aku sadar, akses bacaan di kampungku bukan soal minat, tapi soal jarak. Aku mahasiswa pendidikan yang ingin...') }}</p>
        <p class="mt-4 font-display text-sm font-black text-leaf-ink">{{ __('Contoh · Kontribusi') }}</p>
        <p class="mt-1 text-[15px] leading-relaxed text-body">{{ __('Dalam dua tahun setelah lulus, aku menargetkan 12 pojok baca di 4 kecamatan...') }}</p>
    </x-premium.cloud-lock>

    <div class="mt-6">
        <x-actions.link-button variant="outline" :href="route('jalur.show', $application)" wire:navigate>{{ __('Kembali ke ringkasan jalur') }}</x-actions.link-button>
    </div>
</div>
