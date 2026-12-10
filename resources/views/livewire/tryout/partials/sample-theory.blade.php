{{-- SAMPLE theory page for the locked PDF frame: a fixed example outline, never the real PDF text (rule 13). --}}
<div class="flex flex-col gap-2 text-start">
    <p class="font-display text-sm font-black text-brand-ink">{{ __('Tipe soal: True / False / Not Given') }}</p>
    <ol class="flex list-decimal flex-col gap-1 ps-5 text-sm text-zinc-700">
        <li>{{ __('Baca pernyataan dulu, garis bawahi kata kuncinya.') }}</li>
        <li>{{ __('Cari parafrasenya di teks, bukan kata yang sama persis.') }}</li>
        <li>{{ __('Not Given = teks tidak membahasnya sama sekali.') }}</li>
    </ol>
    <p class="rounded-2xl bg-brand-cream/60 p-3 text-sm text-zinc-700">{{ __('Contoh: "The garden opened in 2015." Teks hanya bilang "a decade ago" → cek tahunnya dulu sebelum menjawab True.') }}</p>
</div>
