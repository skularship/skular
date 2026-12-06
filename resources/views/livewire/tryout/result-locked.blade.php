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

    <x-ui.card variant="peach" padding="lg" class="flex flex-col items-center gap-4 text-center">
        <span class="flex size-14 items-center justify-center rounded-2xl bg-white text-brand-orange shadow-card">
            <x-icons.app-icon name="lock-closed" class="size-7" />
        </span>
        <h2 class="text-xl font-extrabold text-zinc-900">{{ __('Hasil dan pembahasan khusus Pro') }}</h2>
        <p class="max-w-lg text-sm text-zinc-600">{{ __('Jawabanmu aman. Buka dengan Pro, atau buka hasil ini saja pakai Diamond.') }}</p>
        <div class="flex flex-wrap items-center justify-center gap-3">
            @if (config('pricing.enabled'))
                <x-actions.link-button :href="route('premium')" variant="primary" size="lg" icon="star">{{ __('Lihat paket Pro') }}</x-actions.link-button>
            @endif
            @if ($unlock_cost > 0)
                {{-- Revisi 2026-12-06: open only this attempt with Diamond; a low balance opens the top-up sheet. --}}
                <x-actions.button variant="teal" size="lg" wire:click="unlockResult" wire:loading.attr="disabled" data-sfx="unlock" data-test="tryout-unlock">
                    <span class="inline-flex items-center gap-1.5">{{ __('Buka hasil ini') }} <x-icons.diamond class="size-4" :glint="false" /><span class="num">{{ $unlock_cost }}</span></span>
                </x-actions.button>
            @endif
        </div>
    </x-ui.card>

    <x-tryout.disclaimer />
</div>
