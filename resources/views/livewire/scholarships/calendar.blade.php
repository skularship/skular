{{-- Kalender Beasiswa (App\Livewire\Scholarships\Calendar), keputusan Farhan 2026-12-08: a real month calendar.
     Desktop: Monday-Sunday grid, each day lists the scholarships that open (green) or close (red) that day.
     Phones: the same grid with dots only (light), tap a day to jump to it in the agenda below.
     Under the grid: "Biasanya buka bulan ini" (estimate) and the agenda. --}}
<div class="mx-auto flex w-full max-w-5xl flex-col gap-5" x-data="{ filters: false }">
    {{-- Revisi 2026-12-10 (Farhan): the same Daftar / Kalender switch and the same filters as the Beasiswa list. --}}
    <header class="flex flex-col gap-3">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
            <h1 class="text-[1.75rem] leading-tight font-black text-brand-ink sm:text-[2rem]">{{ __('Beasiswa') }}</h1>
            <x-scholarship.view-switch current="calendar" :list-url="$list_url" />
        </div>

        <div class="flex flex-wrap items-center gap-2" data-test="calendar-filters">
            <label class="relative min-w-0 flex-1 max-sm:basis-full">
                <span class="sr-only">{{ __('Cari beasiswa') }}</span>
                <x-icons.app-icon name="magnifying-glass" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-zinc-400" />
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Cari beasiswa') }}" class="sk-field block h-12 w-full rounded-full ps-11 pe-4" data-test="calendar-search">
            </label>
            <button
                type="button"
                x-on:click="filters = ! filters"
                x-bind:aria-expanded="filters ? 'true' : 'false'"
                @class([
                    'relative flex h-12 shrink-0 items-center gap-2 rounded-full border-2 px-4 font-display text-sm font-extrabold transition',
                    'border-brand-teal bg-brand-teal-soft text-brand-teal-deep' => $filter_count > 0,
                    'border-brand-line bg-white text-brand-ink hover:border-brand-teal/50' => $filter_count === 0,
                ])
                data-sfx="select"
                data-test="calendar-filter-toggle"
            >
                <x-icons.app-icon name="adjustments-horizontal" class="size-5" />{{ __('Filter') }}
                @if ($filter_count > 0)
                    <span class="num grid size-5 place-items-center rounded-full bg-brand-teal text-[0.6875rem] text-white">{{ $filter_count }}</span>
                @endif
            </button>
            <label class="inline-flex h-12 shrink-0 cursor-pointer items-center gap-2 rounded-full border-2 border-brand-line bg-white px-4 font-display text-sm font-extrabold text-brand-ink has-[:checked]:border-brand-teal has-[:checked]:bg-brand-teal-soft">
                <input type="checkbox" wire:model.live="only_mine" class="size-4 rounded border-zinc-300 text-brand-teal focus:ring-brand-teal" data-test="calendar-only-mine">
                {{ __('Pilihanku saja') }}
            </label>
        </div>

        <div x-show="filters" x-cloak x-transition.opacity class="sk-card border-2 border-brand-line bg-white p-4 sm:p-5" data-test="calendar-filter-panel">
            @include('livewire.scholarships.partials.filter-fields')
            <div class="mt-5 flex gap-2">
                @if ($filter_count > 0 || filled($search))
                    <x-actions.button type="button" variant="outline" icon="x-mark" wire:click="resetFilters" class="flex-1 justify-center sm:flex-none" data-test="calendar-clear-filters">{{ __('Hapus filter') }}</x-actions.button>
                @endif
                <x-actions.button type="button" x-on:click="filters = false" class="flex-1 justify-center sm:flex-none">{{ __('Lihat kalender') }}</x-actions.button>
            </div>
        </div>
    </header>

    <section class="sk-card border-2 border-brand-line bg-white p-3 sm:p-5" data-test="calendar-months">
        {{-- Header like a wall calendar: month name, arrows, "Hari ini". --}}
        <div class="flex items-center justify-between gap-2" data-test="calendar-year">
            <div class="min-w-0">
                <h2 class="truncate font-display text-xl font-black text-brand-ink sm:text-2xl" data-test="calendar-title">{{ $calendar['label'] }}</h2>
                <p class="text-xs text-zinc-500">{{ __('Kalender Beasiswa') }} · <span class="num">{{ __(':n beasiswa buka di bulan ini', ['n' => $calendar['open_now']]) }}</span></p>
            </div>
            <div class="flex shrink-0 items-center gap-1.5">
                @unless ($is_this_month)
                    <button type="button" wire:click="today" class="h-10 rounded-full border-2 border-brand-line bg-white px-3 font-display text-xs font-extrabold text-brand-ink hover:border-brand-teal/50" data-sfx="select" data-test="calendar-today">{{ __('Hari ini') }}</button>
                @endunless
                <button type="button" wire:click="shiftMonth(-1)" @disabled(! $can_back) class="grid size-10 place-items-center rounded-full border-2 border-brand-line bg-white disabled:opacity-40" aria-label="{{ __('Bulan sebelumnya') }}" data-sfx="back" data-test="calendar-prev"><x-icons.app-icon name="chevron-left" class="size-4" /></button>
                <button type="button" wire:click="shiftMonth(1)" @disabled(! $can_forward) class="grid size-10 place-items-center rounded-full border-2 border-brand-line bg-white disabled:opacity-40" aria-label="{{ __('Bulan berikutnya') }}" data-sfx="next" data-test="calendar-next"><x-icons.app-icon name="chevron-right" class="size-4" /></button>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-3 text-xs text-zinc-600">
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-leaf"></span>{{ __('Buka') }}</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-coral"></span>{{ __('Tutup') }}</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-brand-teal"></span>{{ __('Pilihanku') }}</span>
        </div>

        {{-- The grid. --}}
        <div class="mt-3 grid grid-cols-7 overflow-hidden rounded-2xl border border-brand-line" wire:loading.class="opacity-60" data-test="calendar-grid">
            @foreach ($weekdays as $weekday)
                <div class="border-b border-brand-line bg-brand-cream py-1.5 text-center font-display text-xs font-extrabold text-zinc-500">{{ $weekday }}</div>
            @endforeach

            @foreach ($calendar['weeks'] as $week)
                @foreach ($week as $cell)
                    @php $count = count($cell['items']); @endphp
                    <div
                        wire:key="day-{{ $cell['date'] }}"
                        @class([
                            'relative border-b border-e border-brand-line p-1 sm:p-2',
                            'bg-white' => $cell['in_month'],
                            'bg-zinc-50 text-zinc-300' => ! $cell['in_month'],
                        ])
                        style="min-height: 3.25rem"
                        data-test="calendar-day"
                    >
                        @if ($cell['in_month'] && $count > 0)
                            <a href="#hari-{{ $cell['date'] }}" class="absolute inset-0 sm:hidden" aria-label="{{ __(':n beasiswa tanggal :day', ['n' => $count, 'day' => $cell['day']]) }}"></a>
                        @endif
                        <span @class([
                            'num grid size-6 place-items-center rounded-full font-display text-xs font-extrabold',
                            'bg-brand-orange text-white' => $cell['is_today'],
                            'text-brand-ink' => $cell['in_month'] && ! $cell['is_today'],
                        ])>{{ $cell['day'] }}</span>

                        {{-- Phones: dots only. --}}
                        @if ($count > 0)
                            <span class="mt-1 flex flex-wrap gap-0.5 sm:hidden" aria-hidden="true">
                                @foreach (array_slice($cell['items'], 0, 4) as $item)
                                    <span @class(['size-2 rounded-full', 'bg-leaf' => $item['kind'] === 'open', 'bg-coral' => $item['kind'] === 'close', 'ring-2 ring-brand-teal' => $item['is_mine']])></span>
                                @endforeach
                            </span>
                        @endif

                        {{-- Desktop: up to 3 names, then "+N". --}}
                        <div class="mt-1 hidden space-y-1 sm:block">
                            @foreach (array_slice($cell['items'], 0, 3) as $item)
                                <a href="{{ route('scholarships.show', $item['id']) }}" wire:navigate @class([
                                    'block truncate rounded-md px-1.5 py-0.5 font-display text-xs font-bold',
                                    'bg-leaf-soft text-leaf-ink' => $item['kind'] === 'open',
                                    'bg-coral-soft text-coral-ink' => $item['kind'] === 'close',
                                    'ring-2 ring-brand-teal' => $item['is_mine'],
                                ]) title="{{ ($item['kind'] === 'open' ? __('Buka') : __('Tutup')).': '.$item['name'] }}" data-test="calendar-item">{{ $item['name'] }}</a>
                            @endforeach
                            @if ($count > 3)
                                <a href="#hari-{{ $cell['date'] }}" class="block px-1.5 font-display text-xs font-extrabold text-brand-teal-deep hover:underline">{{ __('+:n lagi', ['n' => $count - 3]) }}</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            @endforeach
        </div>
    </section>

    @if ($calendar['usual'] !== [])
        <section class="sk-card border-2 border-dashed border-brand-line bg-white p-4" data-test="calendar-usual">
            <h2 class="flex items-center gap-1.5 font-display text-sm font-black text-brand-ink">
                {{ __('Biasanya buka bulan ini') }}
                <x-ui.hint>{{ __('Perkiraan dari tahun sebelumnya. Selalu cek tanggal di situs resmi.') }}</x-ui.hint>
            </h2>
            <ul class="mt-2 grid gap-1 sm:grid-cols-2">
                @foreach ($calendar['usual'] as $item)
                    <li><a href="{{ route('scholarships.show', $item['id']) }}" wire:navigate class="flex items-center gap-2 rounded-xl px-2 py-1.5 hover:bg-brand-cream" data-test="calendar-item">
                        <span class="size-2.5 shrink-0 rounded-full border-2 border-dashed border-zinc-400"></span>
                        <span class="min-w-0 flex-1 truncate font-display text-sm font-bold text-brand-ink">{{ $item['name'] }}</span>
                        <span class="text-xs text-zinc-500">{{ $item['level'] }}</span>
                    </a></li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Agenda: every day with something, in order (the main view on phones). --}}
    <section class="flex flex-col gap-3" data-test="calendar-agenda">
        @forelse ($calendar['agenda'] as $day)
            <div id="hari-{{ $day['date'] }}" class="scroll-mt-24">
                <h2 @class(['font-display text-sm font-black', 'text-brand-orange' => $day['is_today'], 'text-brand-ink' => ! $day['is_today']])>{{ $day['label'] }}</h2>
                <ul class="mt-1.5 space-y-1.5">
                    @foreach ($day['items'] as $item)
                        <li><a href="{{ route('scholarships.show', $item['id']) }}" wire:navigate class="flex items-center gap-2 rounded-2xl border-2 border-brand-line bg-white px-3 py-2 hover:border-brand-teal/50" data-test="calendar-agenda-item">
                            <span @class(['shrink-0 rounded-full px-2 py-0.5 font-display text-xs font-extrabold', 'bg-leaf-soft text-leaf-ink' => $item['kind'] === 'open', 'bg-coral-soft text-coral-ink' => $item['kind'] === 'close'])>{{ $item['kind'] === 'open' ? __('Buka') : __('Tutup') }}</span>
                            <span class="min-w-0 flex-1 truncate font-display text-sm font-bold text-brand-ink">{{ $item['name'] }}</span>
                            <span class="text-xs text-zinc-500">{{ $item['level'] }}</span>
                            @if ($item['is_mine'])<span class="font-display text-xs font-bold text-leaf-ink">{{ __('Pilihanku') }}</span>@endif
                        </a></li>
                    @endforeach
                </ul>
            </div>
        @empty
            <p class="text-sm text-zinc-500">{{ __('Belum ada tanggal buka atau tutup di bulan ini.') }}</p>
        @endforelse
    </section>

    <p class="text-xs text-zinc-500">{{ __('Skular tidak berafiliasi dengan penyelenggara beasiswa. Cek tanggal pasti di situs resmi tiap beasiswa.') }}</p>
</div>
