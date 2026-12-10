{{-- Kalender Beasiswa (App\Livewire\Scholarships\Calendar), keputusan Farhan 2026-12-08: a real month calendar.
     Desktop: Monday-Sunday grid, each day lists the scholarships that open (green) or close (red) that day.
     Phones: the same grid with dots only (light), tap a day to jump to it in the agenda below.
     Under the grid: "Biasanya buka bulan ini" (estimate) and the agenda.
     Revisi 2026-12-10: press and hold a name (touch or mouse) for a preview sheet (fx.js skHoldPreview + preview()). --}}
<div
    class="mx-auto flex w-full max-w-5xl flex-col gap-5"
    x-data="skHoldPreview({ filters: false })"
    x-on:pointerdown="start($event)"
    x-on:pointermove="move($event)"
    x-on:pointerup="end()"
    x-on:pointercancel="end()"
    x-on:click.capture="click($event)"
    x-on:contextmenu="if ($event.target.closest('[data-hold-id]') && ! matchMedia('(pointer: fine)').matches) $event.preventDefault()"
    x-on:keydown.escape.window="close()"
>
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
                                <a href="{{ route('scholarships.show', $item['id']) }}" wire:navigate data-hold-id="{{ $item['id'] }}" draggable="false" @class([
                                    'block truncate rounded-md px-1.5 py-0.5 font-display text-xs font-bold select-none [-webkit-touch-callout:none]',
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
                    <li><a href="{{ route('scholarships.show', $item['id']) }}" wire:navigate data-hold-id="{{ $item['id'] }}" draggable="false" class="flex items-center gap-2 rounded-xl px-2 py-1.5 select-none hover:bg-brand-cream [-webkit-touch-callout:none]" data-test="calendar-item">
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
                        <li><a href="{{ route('scholarships.show', $item['id']) }}" wire:navigate data-hold-id="{{ $item['id'] }}" draggable="false" class="flex items-center gap-2 rounded-2xl border-2 border-brand-line bg-white px-3 py-2 select-none hover:border-brand-teal/50 [-webkit-touch-callout:none]" data-test="calendar-agenda-item">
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

    {{-- Revisi 2026-12-10 (Farhan): searching and not finding it? Ask the team to add it. --}}
    @if (filled($search))
        <livewire:scholarships.missing-request :search="$search" place="calendar" :key="'missing-calendar-'.md5($search)" />
    @endif

    <p class="text-xs text-zinc-500">{{ __('Skular tidak berafiliasi dengan penyelenggara beasiswa. Cek tanggal pasti di situs resmi tiap beasiswa.') }}</p>

    {{-- Press-and-hold preview (revisi 2026-12-10). --}}
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[120] flex items-end justify-center sm:items-center sm:p-6" role="dialog" aria-modal="true" data-test="calendar-preview">
            <div class="absolute inset-0 bg-brand-ink/40" x-show="open" x-transition.opacity x-on:click="dismiss()"></div>
            <div
                x-show="open"
                x-transition:enter="transition duration-300 ease-out"
                x-transition:enter-start="translate-y-8 scale-95 opacity-0"
                x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                x-transition:leave="transition duration-150 ease-in"
                x-transition:leave-end="translate-y-6 opacity-0"
                class="relative w-full rounded-t-[26px] bg-white p-5 pb-7 shadow-xl sm:max-w-sm sm:rounded-[26px]"
            >
                <button type="button" x-on:click="close()" class="absolute top-3 right-3 grid size-9 place-items-center rounded-xl text-zinc-400 hover:bg-brand-cream" aria-label="{{ __('Tutup') }}" data-sfx="back"><x-icons.app-icon name="x-mark" class="size-5" /></button>
                <template x-if="loading">
                    <div class="flex flex-col gap-2 py-4" aria-hidden="true">
                        <span class="h-5 w-2/3 animate-pulse rounded-full bg-brand-cream"></span>
                        <span class="h-4 w-1/2 animate-pulse rounded-full bg-brand-cream"></span>
                        <span class="h-16 w-full animate-pulse rounded-2xl bg-brand-cream"></span>
                    </div>
                </template>
                <template x-if="! loading && item">
                    <div class="flex flex-col gap-3">
                        <div class="flex items-start gap-3 pe-8">
                            <span class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-2xl bg-brand-cream">
                                <template x-if="item.logo"><img :src="item.logo" alt="" class="size-full object-contain p-1" /></template>
                                <template x-if="! item.logo"><x-icons.app-icon name="academic-cap" class="size-6 text-brand-teal" /></template>
                            </span>
                            <div class="min-w-0">
                                <p class="font-display text-base leading-snug font-black text-brand-ink" x-text="item.name"></p>
                                <p class="text-xs text-zinc-500" x-show="item.institution" x-text="item.institution"></p>
                            </div>
                        </div>
                        <p class="inline-flex w-fit items-center gap-1.5 rounded-xl bg-leaf-soft px-2.5 py-1 font-display text-sm font-extrabold text-leaf-ink" x-show="item.benefit"><x-icons.app-icon name="gift" class="size-4" /><span x-text="item.benefit"></span></p>
                        <dl class="grid grid-cols-2 gap-1.5 text-center">
                            <div class="rounded-xl bg-brand-cream px-1.5 py-1.5"><dt class="text-[0.6875rem] text-zinc-500">{{ __('Jenjang') }}</dt><dd class="font-display text-xs font-extrabold text-brand-ink" x-text="item.level"></dd></div>
                            <div class="rounded-xl bg-brand-cream px-1.5 py-1.5"><dt class="text-[0.6875rem] text-zinc-500">{{ __('Status') }}</dt><dd class="font-display text-xs font-extrabold text-brand-ink" x-text="item.openness"></dd></div>
                            <div class="rounded-xl bg-brand-cream px-1.5 py-1.5"><dt class="text-[0.6875rem] text-zinc-500">{{ __('Tutup') }}</dt><dd class="font-display text-xs font-extrabold text-brand-ink" x-text="item.closes ?? '-'"></dd></div>
                            <div class="rounded-xl bg-brand-cream px-1.5 py-1.5"><dt class="text-[0.6875rem] text-zinc-500">{{ __('IPK min. / usia maks.') }}</dt><dd class="font-display text-xs font-extrabold text-brand-ink" x-text="(item.gpa ?? '-') + ' / ' + (item.age ? item.age + ' th' : '-')"></dd></div>
                        </dl>
                        <a :href="item.url" wire:navigate class="sk-btn-3d sk-btn--primary inline-flex h-11 items-center justify-center gap-1.5 rounded-2xl px-4 font-display text-sm font-black" data-sfx="next" data-test="calendar-preview-open">{{ __('Lihat detail') }}<x-icons.app-icon name="arrow-right" class="size-4" /></a>
                        <p class="text-center text-[0.6875rem] text-zinc-400">{{ __('Skular tidak berafiliasi dengan penyelenggara.') }}</p>
                    </div>
                </template>
                <template x-if="! loading && ! item">
                    <p class="py-6 text-center text-sm text-zinc-500">{{ __('Beasiswa ini tidak bisa dibuka.') }}</p>
                </template>
            </div>
        </div>
    </template>
</div>
