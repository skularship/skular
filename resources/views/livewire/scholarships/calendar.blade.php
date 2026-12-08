{{-- Kalender Beasiswa (App\Livewire\Scholarships\Calendar): per month, the scholarships that open, close, or usually
     open (estimate) in that month. The current month is highlighted and scrolled into view. --}}
<div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
    <a href="{{ route('scholarships.index') }}" wire:navigate class="min-h-7 inline-flex w-fit items-center gap-1.5 font-display text-sm font-extrabold text-brand-teal-deep hover:underline" data-sfx="back">
        <x-icons.app-icon name="arrow-left" class="size-4" />{{ __('Kembali ke Beasiswa') }}
    </a>

    <x-ui.page-hero tone="amber" :eyebrow="__('Rencanakan dari sekarang')" :title="__('Kalender Beasiswa')" :sub="__('Lihat beasiswa yang buka dan tutup tiap bulan.')">
        <x-slot:actions>
            <div class="flex items-center gap-2" data-test="calendar-year">
                <button type="button" wire:click="shiftYear(-1)" @disabled(! $can_back) class="grid size-10 place-items-center rounded-full border-2 border-brand-line bg-white disabled:opacity-40" aria-label="{{ __('Tahun sebelumnya') }}" data-sfx="back"><x-icons.app-icon name="chevron-left" class="size-4" /></button>
                <span class="num font-display text-xl font-black text-brand-ink">{{ $year }}</span>
                <button type="button" wire:click="shiftYear(1)" @disabled(! $can_forward) class="grid size-10 place-items-center rounded-full border-2 border-brand-line bg-white disabled:opacity-40" aria-label="{{ __('Tahun berikutnya') }}" data-sfx="next"><x-icons.app-icon name="chevron-right" class="size-4" /></button>
            </div>
        </x-slot:actions>
    </x-ui.page-hero>

    <div class="flex flex-wrap items-center gap-3 text-[0.8125rem] text-zinc-600">
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-leaf"></span>{{ __('Buka') }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-coral"></span>{{ __('Tutup') }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full border-2 border-dashed border-zinc-400"></span>{{ __('Biasanya buka') }}</span>
        <x-ui.hint>{{ __('"Biasanya buka" adalah perkiraan dari tahun sebelumnya. Selalu cek tanggal di situs resmi.') }}</x-ui.hint>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" data-test="calendar-months">
        @foreach ($months as $entry)
            @php $is_now = $current_month === $entry['month']; @endphp
            <section
                wire:key="month-{{ $year }}-{{ $entry['month'] }}"
                @if ($is_now) x-data x-init="$nextTick(() => $el.scrollIntoView({ block: 'center' }))" @endif
                @class(['sk-card flex flex-col gap-3 bg-white p-4', 'ring-2 ring-gold' => $is_now])
                data-test="calendar-month-{{ $entry['month'] }}"
            >
                <h2 class="flex items-center justify-between text-lg font-black text-brand-ink">
                    {{ $entry['label'] }}
                    @if ($is_now)<span class="rounded-full bg-gold px-2 py-0.5 font-display text-[0.6875rem] font-black text-brand-ink">{{ __('Bulan ini') }}</span>@endif
                </h2>
                @forelse ($entry['items'] as $item)
                    <a href="{{ route('scholarships.show', $item['id']) }}" wire:navigate class="flex items-start gap-2 rounded-xl px-2 py-1.5 hover:bg-brand-sand/40" data-test="calendar-item">
                        <span @class([
                            'mt-1.5 size-2.5 shrink-0 rounded-full',
                            'bg-leaf' => $item['kind'] === 'open',
                            'bg-coral' => $item['kind'] === 'close',
                            'border-2 border-dashed border-zinc-400' => $item['kind'] === 'usual',
                        ])></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-display text-sm font-bold text-brand-ink">{{ $item['name'] }}</span>
                            <span class="block text-xs text-zinc-500">
                                {{ $item['level'] }} ·
                                @if ($item['kind'] === 'open') {{ __('Buka :day :month', ['day' => $item['day'], 'month' => $entry['label']]) }}
                                @elseif ($item['kind'] === 'close') {{ __('Tutup :day :month', ['day' => $item['day'], 'month' => $entry['label']]) }}
                                @else {{ __('Biasanya buka bulan ini') }}
                                @endif
                                @if ($item['is_mine']) · <span class="font-bold text-leaf-ink">{{ __('Pilihanku') }}</span>@endif
                            </span>
                        </span>
                    </a>
                @empty
                    <p class="text-sm text-zinc-400">{{ __('Belum ada beasiswa di bulan ini.') }}</p>
                @endforelse
            </section>
        @endforeach
    </div>

    <p class="text-xs text-zinc-500">{{ __('Skular tidak berafiliasi dengan penyelenggara beasiswa. Cek tanggal pasti di situs resmi tiap beasiswa.') }}</p>
</div>
