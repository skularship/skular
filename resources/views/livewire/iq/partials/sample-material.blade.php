{{-- SAMPLE Tes IQ Latihan preview for locked frames (material, result). Fixed example rows: never a real key,
     explanation, score of an attempt, or an IQ number (rule 15). Data: result_sample (bool, show subtest rows). --}}
<div class="flex flex-col gap-3 text-start">
    <div class="flex items-center justify-between gap-2">
        <p class="font-display text-sm font-black text-brand-ink">{{ ($result_sample ?? false) ? __('Hasil per subtes') : __('Materi: Deret angka') }}</p>
        <x-ui.pill variant="muted">{{ __('Contoh tampilan') }}</x-ui.pill>
    </div>
    @if ($result_sample ?? false)
        @foreach ([__('Verbal') => 70, __('Numerik') => 55, __('Logika') => 82, __('Visuospasial') => 60] as $label => $width)
            <div class="flex items-center gap-3">
                <span class="w-28 shrink-0 text-sm font-semibold text-zinc-700">{{ $label }}</span>
                <span class="h-2.5 flex-1 overflow-hidden rounded-full bg-zinc-100"><span class="block h-full rounded-full bg-brand-teal/70" style="width: {{ $width }}%"></span></span>
            </div>
        @endforeach
    @endif
    <p class="rounded-2xl bg-brand-cream/60 p-3 text-sm text-zinc-700">{{ __('2, 4, 8, 16, ... Polanya dikali 2. Coba cek selisih dulu, lalu rasio, lalu pola selang-seling.') }}</p>
    <div class="rounded-2xl border border-brand-teal/20 bg-brand-teal-soft/50 p-3">
        <p class="text-xs font-black text-brand-teal-deep">{{ __('Pembahasan') }}</p>
        <p class="mt-1 text-sm text-zinc-700">{{ __('Langkah cepat: tulis selisih tiap suku. Kalau selisihnya ikut berlipat, polanya perkalian.') }}</p>
    </div>
</div>
