{{-- Try Out result for a non-Pro mentee (App\Livewire\Tryout\Result, revisi 2026-12-05): the attempt is done, but the
     score, band, criteria and review are Pro. No score of any kind is rendered here (nor computed for this page).
     Revisi 2026-12-06: "Buka hasil ini" opens this attempt with Diamond (TryoutResultService::unlock()).
     Data: attempt, tryout, sections (subtest labels), unlock_cost, balance. --}}
<div class="mx-auto flex w-full max-w-3xl flex-col gap-6" data-test="tryout-result-locked">
    <a href="{{ route('tryout.index') }}" wire:navigate class="inline-flex w-fit items-center gap-1.5 text-sm font-semibold text-zinc-500 hover:text-brand-teal">
        <x-icons.app-icon name="arrow-left" class="size-4" />
        {{ __('Semua Try Out') }}
    </a>

    <section class="flex flex-col items-center gap-4 rounded-[28px] border border-brand-teal/10 bg-white p-8 text-center shadow-lift">
        <span class="sk-grad-leaf grid size-16 place-items-center rounded-2xl text-white"><x-icons.app-icon name="check-badge" class="size-8" /></span>
        <h1 class="text-2xl font-extrabold text-zinc-900 sm:text-3xl">{{ __('Kerja bagus, kamu sudah menyelesaikan :title.', ['title' => $tryout->title]) }}</h1>
        <div class="flex flex-wrap justify-center gap-2">
            @foreach ($sections as $label)
                <x-ui.pill variant="success" icon="check">{{ $label }}</x-ui.pill>
            @endforeach
        </div>
    </section>

    {{-- Revisi 2026-12-10: the whole result page is shown as a SAMPLE (fixed example rows, never this attempt's score,
         band or key) under the Pro cloud; the system that scores and explains is what Pro opens. --}}
    <x-premium.cloud-lock type="info" :title="__('Hasil dan pembahasan khusus Pro')" :text="__('Jawabanmu aman. Buka dengan Pro, atau buka hasil ini saja pakai Diamond.')" :cta="__('Lihat paket Pro')">
        <div class="flex flex-col gap-4 text-start">
            <div class="flex items-center justify-between gap-2">
                <p class="font-display text-sm font-black text-brand-ink">{{ __('Hasil per subtes') }}</p>
                <x-ui.pill variant="muted">{{ __('Contoh tampilan') }}</x-ui.pill>
            </div>
            @foreach (array_slice(array_values($sections), 0, 4) ?: [__('Listening'), __('Reading')] as $i => $label)
                <div class="flex items-center gap-3">
                    <span class="w-28 shrink-0 truncate text-sm font-semibold text-zinc-700">{{ $label }}</span>
                    <span class="h-2.5 flex-1 overflow-hidden rounded-full bg-zinc-100"><span class="block h-full rounded-full bg-brand-teal/70" style="width: {{ [72, 58, 80, 64][$i % 4] }}%"></span></span>
                </div>
            @endforeach
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ([[__('Soal 1'), __('Benar'), 'text-brand-leaf'], [__('Soal 2'), __('Perlu dicek'), 'text-brand-orange']] as [$no, $state, $tone])
                    <div class="rounded-2xl border border-brand-line p-3">
                        <p class="text-xs font-bold {{ $tone }}">{{ $no }} · {{ $state }}</p>
                        <p class="mt-1 text-sm text-zinc-600">{{ __('Pembahasan: kenapa jawaban ini tepat, kata kunci di teks, dan jebakan yang sering muncul.') }}</p>
                    </div>
                @endforeach
            </div>
        </div>
        <x-slot:actions>
            @if ($unlock_cost > 0)
                {{-- Revisi 2026-12-06: open only this attempt with Diamond; a low balance opens the top-up sheet. --}}
                <x-actions.button variant="teal" size="sm" wire:click="unlockResult" wire:loading.attr="disabled" data-sfx="unlock" data-test="tryout-unlock">
                    <span class="inline-flex items-center gap-1.5">{{ __('Buka hasil ini') }} <x-icons.diamond class="size-4" :glint="false" /><span class="num">{{ $unlock_cost }}</span></span>
                </x-actions.button>
            @endif
        </x-slot:actions>
    </x-premium.cloud-lock>

    <x-tryout.disclaimer />
</div>
