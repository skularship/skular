{{-- SAMPLE Try Out review card for locked Pro previews (study mode, theory). Fixed example text only: never a real
     question, key, explanation or transcript of a published Try Out (rule 13). --}}
<div class="flex flex-col gap-3 text-start">
    <div class="flex items-center justify-between gap-2">
        <p class="font-display text-sm font-black text-brand-ink">{{ __('Reading · Soal 4') }}</p>
        <x-ui.pill variant="muted">{{ __('Contoh tampilan') }}</x-ui.pill>
    </div>
    <p class="rounded-2xl bg-brand-cream/60 p-3 text-sm leading-relaxed text-zinc-700">{{ __('Urban gardens have grown quickly in the last decade. Many residents say the gardens make neighbours talk to each other more often...') }}</p>
    <p class="text-sm font-semibold text-zinc-800">{{ __('What is the main benefit of urban gardens mentioned by residents?') }}</p>
    <div class="grid gap-2 sm:grid-cols-2">
        @foreach (['A' => __('Cheaper vegetables'), 'B' => __('Closer neighbours'), 'C' => __('Cleaner air'), 'D' => __('More jobs')] as $letter => $option)
            <span @class(['rounded-xl border px-3 py-2 text-sm', 'border-brand-leaf bg-brand-leaf/10 font-bold text-brand-ink' => $letter === 'B', 'border-brand-line text-zinc-600' => $letter !== 'B'])>{{ $letter }}. {{ $option }}</span>
        @endforeach
    </div>
    <div class="rounded-2xl border border-brand-teal/20 bg-brand-teal-soft/50 p-3">
        <p class="text-xs font-black text-brand-teal-deep">{{ __('Pembahasan') }}</p>
        <p class="mt-1 text-sm text-zinc-700">{{ __('Kata kunci "talk to each other" adalah parafrase dari "closer neighbours". Jebakannya: opsi A terdengar masuk akal, tapi tidak disebut di teks.') }}</p>
    </div>
</div>
