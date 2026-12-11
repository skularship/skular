{{-- Papan peringkat on Daftar (App\Livewire\Leaderboard\Board, revisi 2026-12-10, Farhan): right after the last
     step, before "Beasiswa pilihanmu". Tabs: most Diamond ("Orang Paling Have", first since 2026-12-11), most steps done, most active days. --}}
<section class="sk-card border border-brand-line bg-white p-5" data-test="daftar-leaderboard">
    <div class="flex items-center gap-3">
        <span class="sk-grad-sunrise grid size-10 shrink-0 place-items-center rounded-2xl text-white shadow-[0_3px_0_var(--color-brand-gold-edge)]">
            <x-icons.app-icon name="trophy" class="size-5" />
        </span>
        <div class="min-w-0">
            <h2 class="font-display text-base font-extrabold text-brand-ink">{{ __('Papan peringkat') }}</h2>
            <p class="text-xs text-zinc-500">{{ $tabs[$category]['title'] }}</p>
        </div>
    </div>

    <div class="mt-3 flex gap-1 overflow-x-auto rounded-2xl bg-brand-cream p-1" role="tablist">
        @foreach ($tabs as $key => $tab)
            <button type="button" role="tab" wire:click="show('{{ $key }}')" aria-selected="{{ $category === $key ? 'true' : 'false' }}" data-sfx="select"
                @class(['inline-flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-1.5 font-display text-xs font-extrabold whitespace-nowrap transition', 'bg-white text-brand-ink shadow-sm' => $category === $key, 'text-zinc-500 hover:text-brand-ink' => $category !== $key])
                data-test="leaderboard-tab-{{ $key }}">
                @if ($key === 'diamond')
                    <x-icons.diamond class="size-3.5" :glint="false" />
                @else
                    <x-icons.app-icon :name="$tab['icon']" class="size-3.5" />
                @endif
                {{ $tab['title'] }}
            </button>
        @endforeach
    </div>

    <x-leaderboard.podium :rows="$board['rows']" :me="$board['me']" :unit="$tabs[$category]['unit']" wire:key="podium-{{ $category }}" class="mt-1" />
</section>
