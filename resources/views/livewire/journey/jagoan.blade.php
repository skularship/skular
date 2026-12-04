{{-- Pick 3-6 Jagoan (App\Livewire\Journey\Jagoan), port of the ESTAFET JagoanView. --}}
<div class="mx-auto w-full max-w-[720px]">
    <x-ui.page-hero
        tone="honey"
        :back="route('journey.index')"
        :center="__(':count pengalaman · :xp XP', ['count' => $items->count(), 'xp' => $snapshot->xp])"
        :badge="$snapshot->badge"
        data-tour="hero"
    >
        <h1 class="mt-4 text-[26px] leading-[1.15] font-bold sm:text-[30px]"><x-edit.text key="ui:journey.jagoan.title" :default="__('Pilih 3-6 jagoanmu')" :label="__('Judul pilih jagoan')" /></h1>
        <p class="mt-1.5 max-w-xl text-[15px] opacity-80"><x-edit.text key="ui:journey.jagoan.sub" :default="__('Cerita utama untuk esai dan wawancara. Bebas dari bidang mana saja.')" :label="__('Penjelasan pilih jagoan')" /></p>
        <div class="mt-5 flex items-center gap-1.5">
            @for ($n = 1; $n <= $max; $n++)
                <span @class(['h-2.5 flex-1 rounded-full transition-colors duration-300', 'bg-tangerine' => $n <= count($selected), 'bg-white' => $n > count($selected) && $n <= $min, 'bg-white/60' => $n > count($selected) && $n > $min])></span>
            @endfor
            <span class="num ml-2 font-display text-[13px] font-bold">{{ __(':count dari :max', ['count' => count($selected), 'max' => $max]) }}</span>
        </div>
    </x-ui.page-hero>

    <x-journey.why step="cerita" class="mt-4" />

    @error('jagoan') <p class="mt-4 rounded-xl bg-coral-soft px-3 py-2 text-sm font-semibold text-coral-ink" role="alert">{{ $message }}</p> @enderror

    <ul class="mt-5 space-y-3">
        @foreach ($items as $position => $experience)
            @php $is_on = in_array($experience->id, $selected, true); @endphp
            <li class="sk-rise sk-rise-{{ ($position % 4) + 1 }}">
                <button
                    type="button"
                    wire:click="toggle({{ $experience->id }})"
                    aria-pressed="{{ $is_on ? 'true' : 'false' }}"
                    data-sfx="none"
                    data-test="jagoan-option"
                    @class(['flex w-full items-center gap-4 rounded-[24px] border-2 bg-white p-4 text-left transition-[border-color,transform] duration-200', 'border-tangerine' => $is_on, 'border-line hover:border-sand' => ! $is_on])
                >
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-display text-base font-bold text-ink">{{ $experience->name }}</p>
                        <p class="mt-0.5 truncate text-[13px] text-muted">{{ $labels[$experience->category] ?? '' }} · {{ $experience->role }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <x-journey.starl-strip :experience="$experience" size="sm" />
                            @if (in_array($experience->id, $suggested, true))
                                <span class="inline-flex h-6 items-center gap-1 rounded-full bg-sky-soft px-2 font-display text-[11px] font-bold text-sky-ink"><x-icons.app-icon name="sparkles" class="size-3" /> {{ __('Saran') }}</span>
                            @endif
                            @foreach ($reasons[$experience->id] ?? [] as $reason)
                                <span class="inline-flex h-6 items-center gap-1 rounded-full bg-honey-soft px-2 font-display text-[11px] font-bold text-honey-ink" data-test="jagoan-reason"><x-icons.app-icon name="star" class="size-3" /> {{ $reason }}</span>
                            @endforeach
                        </div>
                    </div>
                    <span @class(['grid size-12 shrink-0 place-items-center rounded-2xl transition-[background-color,transform] duration-200', 'sk-pop bg-tangerine text-white' => $is_on, 'border-2 border-dashed border-sand text-muted' => ! $is_on])>
                        <x-icons.app-icon :name="$is_on ? 'trophy' : 'plus'" class="size-[22px]" />
                    </span>
                </button>
            </li>
        @endforeach
    </ul>

    <div class="sk-rise mt-4 rounded-[24px] bg-navy p-5 text-white">
        <p class="text-xs font-semibold text-white/60">{{ __('Benang merah sementara') }}</p>
        <p class="mt-1 font-display text-[19px] font-bold">{{ $thread }}</p>
    </div>

    <x-ui.cta-bar>
        <x-actions.button variant="outline" size="lg" icon="sparkles" wire:click="suggest" data-tour="ai">{{ __('Bantu pilih') }}</x-actions.button>
        <x-actions.button size="lg" class="flex-1" icon-trailing="arrow-right" wire:click="save" :disabled="count($selected) < $min" loading="save" data-test="save-jagoan">{{ __('Kunci jagoan') }}</x-actions.button>
    </x-ui.cta-bar>
</div>
