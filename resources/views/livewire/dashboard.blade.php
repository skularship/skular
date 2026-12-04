{{-- "Daftar" (App\Livewire\Dashboard), Duolingo style (revisi 2026-12-04 malam).
     1. "Lagi kamu kejar": a switcher card of the chosen scholarships (each with its own progress); tapping one makes
        it the primary scholarship and redraws the path below.
     2. The path of that scholarship (JourneyService::path()): the shared story steps (only when the scholarship asks
        for an essay/motlet or interview), a cloud divider, then only the selection steps it needs, starting with
        "Persiapkan Berkasnya". Nodes open a sheet with the folded explanation; locked nodes can be peeked at.
     3. A slim side column (streak/XP/level, next event, Pro).
     Every copy line is editable by Admin Product (<x-edit.text>, "ui:daftar.*" and "ui:langkah.{key}.*"). --}}
@php
    $first_name = \Illuminate\Support\Str::before($user->name, ' ');
    $scholarship = $primary?->scholarship;
    $days_left = $scholarship?->daysRemaining();

    // Path geometry: a fixed-width column so the SVG line never scales. Node centre = (x, y). The nodes zigzag and
    // each label sits beside its node on the side away from the line. A cloud band sits between the two zones.
    $column_width = 340;
    $row_height = 136;
    $top_gap = 52;
    $node_size = 76;
    $cloud_gap = 150;
    $cloud_band = $row_height + $cloud_gap - $node_size - 60;
    $offsets = [-70, 70, -70, 70, -70, 70, -70, 70, -70, 70];

    $legs = [...$path['shared'], ...$path['special']];
    $shared_count = count($path['shared']);
    $points = [];

    foreach ($legs as $index => $leg) {
        $points[] = [
            'x' => $column_width / 2 + ($offsets[$index] ?? 0),
            'y' => $top_gap + $node_size / 2 + $index * $row_height + ($index >= $shared_count ? $cloud_gap : 0),
        ];
    }

    $first_special_y = $points[$shared_count]['y'] ?? ($top_gap + $node_size / 2 + $cloud_gap);
    $cloud_top = $first_special_y - $node_size / 2 - 30 - $cloud_band;
    $path_height = ($points === [] ? 0 : end($points)['y']) + $node_size / 2 + 40;

    $cloud_label = $scholarship !== null
        ? __('Khusus :name', ['name' => $scholarship->scholarship_name])
        : __('Setelah kamu pilih beasiswa');

    $node_class = [
        'done' => 'sk-grad-leaf text-white shadow-[0_6px_0_var(--color-leaf-ink)]',
        'current' => 'sk-grad-sunrise text-brand-ink shadow-[0_6px_0_var(--color-brand-gold-edge)]',
        'open' => 'bg-white text-brand-teal-deep ring-2 ring-brand-teal/30 shadow-[0_6px_0_var(--color-brand-line)]',
        'locked' => 'bg-brand-cream-deep text-zinc-400 shadow-[0_6px_0_var(--color-brand-line)]',
    ];
@endphp

<div class="mx-auto grid w-full max-w-5xl gap-8 lg:grid-cols-[minmax(0,1fr)_300px]">
    <div class="min-w-0">
        {{-- Phones: the stats sit on top, like Duolingo's top bar. --}}
        <div class="mb-4 flex flex-wrap items-center gap-2 lg:hidden" data-test="daftar-stats-mobile">
            @include('partials.daftar-stats', ['journey' => $journey])
        </div>

        @if (! $user->hasCompletedProfile() || $queue->isEmpty())
            {{-- Banner: what to do before the path can follow a scholarship. --}}
            <section class="sk-grad-ocean relative overflow-hidden rounded-[26px] px-5 py-5 text-white shadow-[0_6px_0_var(--color-brand-teal-deep)] sm:px-7" data-tour="dashboard-hero" data-test="daftar-banner">
                <span class="absolute -top-14 -right-10 size-44 rounded-full bg-white/10" aria-hidden="true"></span>
                <span class="absolute right-24 -bottom-16 size-32 rounded-full bg-white/8" aria-hidden="true"></span>

                <div class="relative flex flex-wrap items-center justify-between gap-4">
                    <div class="min-w-0">
                        @if (! $user->hasCompletedProfile())
                            <p class="font-display text-[0.8125rem] font-bold text-white/80"><x-edit.text key="ui:daftar.banner.profile.eyebrow" :default="__('Mulai dari sini')" :label="__('Daftar: label banner (belum profiling)')" /></p>
                            <h1 class="mt-1 text-[1.375rem] leading-tight font-black sm:text-2xl"><x-edit.text key="ui:daftar.banner.profile.title" :default="__('Kenalan dulu, biar beasiswanya pas')" :label="__('Daftar: judul banner (belum profiling)')" /></h1>
                            <p class="mt-1 max-w-md text-sm text-white/85"><x-edit.text key="ui:daftar.banner.profile.text" :default="__('Jawab 8 pertanyaan santai, Skular langsung carikan beasiswa yang cocok buatmu.')" :label="__('Daftar: teks banner (belum profiling)')" /></p>
                        @else
                            <p class="font-display text-[0.8125rem] font-bold text-white/80"><x-edit.text key="ui:daftar.banner.pick.eyebrow" :default="__('Satu langkah lagi')" :label="__('Daftar: label banner (belum pilih beasiswa)')" /></p>
                            <h1 class="mt-1 text-[1.375rem] leading-tight font-black sm:text-2xl"><x-edit.text key="ui:daftar.banner.pick.title" :default="__('Pilih beasiswa targetmu')" :label="__('Daftar: judul banner (belum pilih beasiswa)')" /></h1>
                            <p class="mt-1 max-w-md text-sm text-white/85"><x-edit.text key="ui:daftar.banner.pick.text" :default="__('Simpan sampai 5. Jalan di bawah langsung menyesuaikan langkah yang dibutuhkan tiap beasiswa.')" :label="__('Daftar: teks banner (belum pilih beasiswa)')" /></p>
                        @endif
                    </div>

                    @if (! $user->hasCompletedProfile())
                        <x-actions.link-button :href="route('profiling')" wire:navigate variant="primary" iconTrailing="arrow-right" class="shrink-0" data-sfx="next">{{ __('Isi Profil Diri') }}</x-actions.link-button>
                    @else
                        <x-actions.link-button :href="route('scholarships.index')" wire:navigate variant="primary" iconTrailing="arrow-right" class="shrink-0" data-sfx="next">{{ __('Lihat rekomendasi') }}</x-actions.link-button>
                    @endif
                </div>
            </section>
        @else
            {{-- "Lagi kamu kejar": switch the scholarship the path follows. --}}
            <section class="sk-grad-ocean relative overflow-hidden rounded-[26px] text-white shadow-[0_6px_0_var(--color-brand-teal-deep)]" data-tour="dashboard-hero" data-test="scholarship-switcher">
                <span class="absolute -top-14 -right-10 size-44 rounded-full bg-white/10" aria-hidden="true"></span>

                <div class="relative px-5 pt-5 sm:px-6">
                    <p class="font-display text-[0.8125rem] font-bold text-white/80"><x-edit.text key="ui:daftar.switcher.eyebrow" :default="__('Lagi kamu kejar')" :label="__('Daftar: label kartu ganti beasiswa')" /></p>
                </div>

                <div class="sk-no-scrollbar relative mt-2 flex gap-2 overflow-x-auto px-5 pb-1 sm:px-6" role="tablist" aria-label="{{ __('Beasiswa pilihanmu') }}">
                    @foreach ($queue as $application)
                        @php
                            $is_active = $application->id === $primary?->id;
                            $chip_days = $application->scholarship?->daysRemaining();
                            $chip_percent = $paths[$application->id]['percent'] ?? 0;
                        @endphp
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $is_active ? 'true' : 'false' }}"
                            wire:click="switchTo({{ $application->id }})"
                            wire:key="switch-{{ $application->id }}"
                            data-sfx="none"
                            data-test="switch-{{ $application->id }}"
                            @class([
                                'group flex w-[168px] shrink-0 flex-col gap-1.5 rounded-2xl border-2 px-3 py-2.5 text-start transition duration-200 active:scale-[0.97]',
                                'border-white bg-white text-brand-ink shadow-[0_4px_0_var(--color-brand-teal-deep)]' => $is_active,
                                'border-white/30 bg-white/10 text-white hover:bg-white/20' => ! $is_active,
                            ])
                        >
                            <span class="block truncate font-display text-sm font-extrabold">{{ $application->scholarship?->scholarship_name }}</span>
                            <span @class(['num block text-xs', 'text-zinc-500' => $is_active, 'text-white/75' => ! $is_active])>
                                @if ($chip_days !== null)
                                    {{ $chip_days > 0 ? __(':count hari lagi', ['count' => $chip_days]) : __('sudah tutup') }}
                                @else
                                    {{ __('Tanpa tenggat') }}
                                @endif
                                · {{ $chip_percent }}%
                            </span>
                            <span @class(['block h-1.5 overflow-hidden rounded-full', 'bg-brand-cream-deep' => $is_active, 'bg-white/20' => ! $is_active]) aria-hidden="true">
                                <span @class(['sk-bar-fill block h-full origin-left rounded-full', 'sk-grad-sunrise' => $is_active, 'bg-white' => ! $is_active]) style="transform: scaleX({{ $chip_percent / 100 }})"></span>
                            </span>
                        </button>
                    @endforeach

                    @if ($selected_count < $max_selections)
                        <a href="{{ route('scholarships.index') }}" wire:navigate class="grid w-14 shrink-0 place-items-center rounded-2xl border-2 border-dashed border-white/40 text-white transition hover:bg-white/10" aria-label="{{ __('Tambah beasiswa') }}" data-test="switch-add">
                            <x-icons.app-icon name="plus" class="size-5" />
                        </a>
                    @endif
                </div>

                <div class="relative mt-3 flex flex-wrap items-end justify-between gap-3 border-t border-white/15 px-5 py-4 sm:px-6" wire:key="switch-summary-{{ $primary?->id }}">
                    <div class="sk-fade-up min-w-0">
                        <h1 class="truncate text-[1.375rem] leading-tight font-black sm:text-2xl">{{ $scholarship?->scholarship_name }}</h1>
                        <p class="num mt-0.5 text-sm text-white/85">
                            {{ __(':done dari :total langkah selesai', ['done' => $path['done'], 'total' => $path['total']]) }}@if ($days_left !== null) · {{ $days_left > 0 ? __('tutup :count hari lagi', ['count' => $days_left]) : __('tutup hari ini atau sudah lewat') }}@endif
                        </p>
                    </div>
                    <a href="{{ route('jalur.show', $primary) }}" wire:navigate class="flex shrink-0 items-center gap-2 rounded-2xl border-2 border-white/40 px-4 py-2 font-display text-sm font-extrabold transition hover:bg-white/10 active:scale-[0.97]" data-test="daftar-jalur">
                        <x-icons.app-icon name="squares-2x2" class="size-4" />
                        {{ __('Ringkasan jalur') }}
                    </a>
                </div>
            </section>
        @endif

        {{-- The path of the selected scholarship. Keyed by scholarship so a switch redraws it with its entrance. --}}
        <section
            class="relative mx-auto mt-4 max-w-full"
            style="width: {{ $column_width }}px; height: {{ $path_height }}px"
            aria-label="{{ __('Langkah persiapanmu') }}"
            data-tour="lane"
            data-test="daftar-path"
            data-no-reveal
            wire:key="path-{{ $primary?->id ?? 'none' }}"
            x-data="{ sheet: null }"
        >
            <svg class="pointer-events-none absolute inset-0" width="{{ $column_width }}" height="{{ $path_height }}" viewBox="0 0 {{ $column_width }} {{ $path_height }}" fill="none" aria-hidden="true">
                <defs>
                    <linearGradient id="sk-path-done" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" style="stop-color: var(--color-brand-teal-light)" />
                        <stop offset="1" style="stop-color: var(--color-leaf)" />
                    </linearGradient>
                </defs>
                @foreach ($points as $index => $point)
                    @if (isset($points[$index + 1]))
                        @php
                            $next = $points[$index + 1];
                            $half = ($next['y'] - $point['y']) / 2;
                            $segment = sprintf('M %d %d C %d %d, %d %d, %d %d', $point['x'], $point['y'], $point['x'], $point['y'] + $half, $next['x'], $next['y'] - $half, $next['x'], $next['y']);
                            $segment_done = $legs[$index]['state'] === 'done';
                        @endphp
                        <path d="{{ $segment }}" stroke="var(--color-brand-line)" stroke-width="10" stroke-linecap="round" stroke-dasharray="2 18" />
                        @if ($segment_done)
                            <path d="{{ $segment }}" stroke="url(#sk-path-done)" stroke-width="10" stroke-linecap="round" pathLength="1" class="sk-path-draw" style="animation-delay: {{ $index * 160 }}ms" />
                        @endif
                    @endif
                @endforeach
            </svg>

            {{-- Clouds between the shared steps and this scholarship's own steps. --}}
            <x-journey.cloud-divider :label="$cloud_label" class="absolute left-1/2 w-[min(560px,100vw)] -translate-x-1/2" style="top: {{ $cloud_top }}px; height: {{ $cloud_band }}px" />

            <ol>
                @foreach ($legs as $index => $leg)
                    @php
                        $point = $points[$index];
                        $is_locked = $leg['state'] === 'locked';
                        $label_right = ($offsets[$index] ?? 0) <= 0;
                        $icon = match ($leg['state']) {
                            'done' => 'check',
                            'locked' => 'lock-closed',
                            default => $leg['icon'],
                        };
                    @endphp

                    <li class="sk-node-in absolute" style="left: {{ $point['x'] - $node_size / 2 }}px; top: {{ $point['y'] - $node_size / 2 }}px; width: {{ $node_size }}px; height: {{ $node_size }}px; animation-delay: {{ $index * 70 }}ms" data-test="langkah-{{ $leg['key'] }}" data-state="{{ $leg['state'] }}">
                        @if ($leg['state'] === 'current')
                            <span class="sk-bubble absolute -top-11 left-1/2 -translate-x-1/2 rounded-xl border-2 border-brand-line bg-white px-3 py-1 font-display text-xs font-black whitespace-nowrap text-brand-orange uppercase shadow-[0_3px_0_var(--color-brand-line)]">
                                {{ $leg['progress'] > 0 ? __('Lanjut') : __('Mulai') }}
                            </span>
                        @endif

                        <button
                            type="button"
                            x-on:click="sheet = @js($leg['key'])"
                            data-sfx="{{ $is_locked ? 'select' : 'next' }}"
                            @class([
                                'relative grid size-full place-items-center rounded-full transition-transform duration-150 hover:-translate-y-0.5 active:translate-y-1 active:shadow-none',
                                $node_class[$leg['state']],
                            ])
                            aria-haspopup="dialog"
                            aria-label="{{ __('Langkah :number: :title', ['number' => $leg['number'], 'title' => $leg['title']]) }}{{ $is_locked ? ' '.__('(terkunci, ketuk untuk intip)') : '' }}"
                        >
                            @if ($leg['state'] === 'current')
                                <span class="sk-node-pulse absolute inset-0 rounded-full" aria-hidden="true"></span>
                            @endif
                            <x-icons.app-icon :name="$icon" variant="{{ $leg['state'] === 'done' ? 'm' : 'o' }}" class="relative size-8" />
                        </button>

                        <div @class([
                            'absolute top-1/2 w-[148px] -translate-y-1/2',
                            'left-[calc(100%+14px)] text-left' => $label_right,
                            'right-[calc(100%+14px)] text-right' => ! $label_right,
                        ])>
                            <p @class(['flex items-center gap-1 font-display text-[0.75rem] font-bold text-zinc-500', 'justify-end' => ! $label_right])>
                                @if ($leg['shared'])
                                    <x-icons.app-icon name="link" class="size-3 text-brand-teal" />
                                @endif
                                <span>{{ __('Langkah :number', ['number' => $leg['number']]) }}@if (! $is_locked && $leg['state'] !== 'done' && $leg['progress'] > 0) · <span class="num">{{ $leg['progress'] }}%</span>@endif</span>
                            </p>
                            <p @class(['font-display text-[0.9375rem] leading-snug font-extrabold text-balance', 'text-brand-ink' => ! $is_locked, 'text-zinc-400' => $is_locked])>
                                <x-edit.text :key="'ui:langkah.'.$leg['key'].'.title'" :default="$leg['title']" :label="__('Judul langkah :title', ['title' => $leg['title']])" />
                            </p>
                        </div>
                    </li>
                @endforeach
            </ol>

            {{-- One sheet per leg: the subtitle and "why" stay hidden until the node is tapped; locked legs can be
                 peeked at (what is inside, what you get, how to open it). --}}
            @foreach ($legs as $leg)
                @php $is_locked = $leg['state'] === 'locked'; @endphp
                <template x-teleport="body">
                    <div
                        x-show="sheet === @js($leg['key'])"
                        x-cloak
                        x-on:keydown.escape.window="sheet = null"
                        class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="sheet-{{ $leg['key'] }}-title"
                        data-test="sheet-{{ $leg['key'] }}"
                    >
                        <div class="absolute inset-0 bg-brand-ink/45" x-show="sheet === @js($leg['key'])" x-transition.opacity x-on:click="sheet = null"></div>

                        <div
                            x-show="sheet === @js($leg['key'])"
                            x-transition:enter="transition duration-300 ease-out"
                            x-transition:enter-start="translate-y-10 opacity-0 sm:translate-y-4 sm:scale-95"
                            x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
                            x-transition:leave="transition duration-200 ease-in"
                            x-transition:leave-start="translate-y-0 opacity-100"
                            x-transition:leave-end="translate-y-8 opacity-0"
                            class="relative max-h-[88vh] w-full max-w-md overflow-y-auto rounded-t-[26px] bg-white p-6 pb-8 shadow-xl sm:rounded-[26px]"
                        >
                            <button type="button" x-on:click="sheet = null" class="absolute top-4 right-4 grid size-9 place-items-center rounded-xl text-zinc-400 hover:bg-brand-cream hover:text-brand-ink" aria-label="{{ __('Tutup') }}" data-sfx="back">
                                <x-icons.app-icon name="x-mark" class="size-5" />
                            </button>

                            <div class="flex flex-wrap items-center gap-2 pe-10">
                                <span @class(['grid size-12 place-items-center rounded-2xl', $node_class[$leg['state']]])>
                                    <x-icons.app-icon :name="$is_locked ? 'lock-closed' : $leg['icon']" class="size-6" />
                                </span>
                                <div class="min-w-0">
                                    <p class="font-display text-xs font-bold text-zinc-500">{{ __('Langkah :number', ['number' => $leg['number']]) }}</p>
                                    @if ($leg['shared'])
                                        <p class="flex items-center gap-1 font-display text-xs font-bold text-brand-teal-deep"><x-icons.app-icon name="link" class="size-3" />{{ __('Progresnya berlaku di semua beasiswamu') }}</p>
                                    @elseif ($scholarship !== null && $leg['key'] !== 'pilih')
                                        <p class="truncate font-display text-xs font-bold text-brand-orange">{{ __('Khusus :name', ['name' => $scholarship->scholarship_name]) }}</p>
                                    @endif
                                </div>
                            </div>

                            <h2 id="sheet-{{ $leg['key'] }}-title" class="mt-4 text-2xl leading-tight font-black text-brand-ink">
                                <x-edit.text :key="'ui:langkah.'.$leg['key'].'.title'" :default="$leg['title']" :label="__('Judul langkah :title', ['title' => $leg['title']])" />
                            </h2>
                            <p class="mt-1 text-[0.9375rem] text-zinc-600">
                                <x-edit.text :key="'ui:langkah.'.$leg['key'].'.subtitle'" :default="$leg['subtitle']" :label="__('Subjudul langkah :title', ['title' => $leg['title']])" />
                            </p>

                            @if (! $is_locked && $leg['progress'] > 0)
                                <div class="mt-4">
                                    <div class="flex items-center justify-between font-display text-xs font-bold text-zinc-500">
                                        <span>{{ $leg['state'] === 'done' ? __('Selesai') : __('Progresmu') }}</span>
                                        <span class="num">{{ min(100, $leg['progress']) }}%</span>
                                    </div>
                                    <span class="mt-1 block h-2.5 overflow-hidden rounded-full bg-brand-cream-deep" aria-hidden="true">
                                        <span class="sk-bar-fill sk-grad-leaf block h-full origin-left rounded-full" style="transform: scaleX({{ min(100, $leg['progress']) / 100 }})"></span>
                                    </span>
                                </div>
                            @endif

                            @if ($is_locked)
                                {{-- Peek: show what is inside before it opens. --}}
                                <div class="mt-5 rounded-[20px] border-2 border-dashed border-brand-line p-4" data-test="peek-{{ $leg['key'] }}">
                                    <p class="flex items-center gap-1.5 font-display text-sm font-extrabold text-brand-ink"><x-icons.app-icon name="eye" class="size-4 text-brand-teal" />{{ __('Intip isinya') }}</p>
                                    <p class="mt-2 text-sm text-zinc-700"><x-edit.text :key="'ui:langkah.'.$leg['key'].'.inside'" :default="$leg['inside']" :label="__('Isi langkah :title', ['title' => $leg['title']])" multiline /></p>
                                    <p class="mt-2 text-sm text-zinc-700"><span class="font-display font-bold text-leaf-ink">{{ __('Kamu dapat:') }}</span> <x-edit.text :key="'ui:langkah.'.$leg['key'].'.result'" :default="$leg['result']" :label="__('Hasil langkah :title', ['title' => $leg['title']])" multiline /></p>
                                    <p class="mt-2 text-sm text-zinc-700"><span class="font-display font-bold text-brand-teal-deep">{{ __('Kenapa penting:') }}</span> <x-edit.text :key="'ui:langkah.'.$leg['key'].'.why'" :default="$leg['why']" :label="__('Kenapa langkah :title', ['title' => $leg['title']])" multiline /></p>
                                </div>

                                <p class="mt-4 flex items-center gap-2 rounded-2xl bg-brand-cream px-4 py-3 font-display text-sm font-bold text-brand-ink">
                                    <x-icons.app-icon name="lock-closed" class="size-4 text-zinc-400" />
                                    {{ $leg['unlock'] ?? __('Langkah ini terbuka setelah langkah sebelumnya selesai.') }}
                                </p>
                            @else
                                <x-journey.why :step="$leg['key']" class="mt-5" />

                                <x-actions.link-button :href="$leg['url']" wire:navigate size="lg" iconTrailing="arrow-right" class="mt-5 w-full justify-center" data-sfx="next" data-test="sheet-go-{{ $leg['key'] }}">
                                    {{ match ($leg['state']) {
                                        'done' => __('Buka lagi'),
                                        default => $leg['progress'] > 0 ? __('Lanjutkan') : __('Mulai langkah ini'),
                                    } }}
                                </x-actions.link-button>
                            @endif
                        </div>
                    </div>
                </template>
            @endforeach
        </section>
    </div>

    {{-- Side column: small, glanceable cards only. --}}
    <aside class="flex flex-col gap-4 lg:sticky lg:top-8 lg:self-start">
        <div class="hidden flex-wrap items-center gap-2 lg:flex" data-test="daftar-stats">
            @include('partials.daftar-stats', ['journey' => $journey])
        </div>

        <section class="sk-card border border-brand-line bg-white p-5" data-test="scholarship-queue" data-tour="tracks">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-display text-base font-extrabold text-brand-ink">{{ __('Beasiswa pilihanmu') }}</h2>
                <span class="num font-display text-sm font-extrabold text-brand-teal-deep">{{ $selected_count }}/{{ $max_selections }}</span>
            </div>
            <p class="mt-1 text-sm text-zinc-600">
                <x-edit.text key="ui:daftar.queue.note" :default="__('Langkah bertanda rantai cukup kamu kerjakan sekali, progresnya ikut ke semua beasiswa.')" :label="__('Daftar: catatan kartu beasiswa')" />
            </p>
            <x-actions.link-button :href="route('scholarships.index')" wire:navigate variant="outline" size="sm" class="mt-4 w-full justify-center">{{ $queue->isEmpty() ? __('Cari beasiswa') : __('Kelola pilihan') }}</x-actions.link-button>
        </section>

        @if ($next_event)
            <a href="{{ route('events.show', $next_event) }}" wire:navigate class="sk-card sk-grad-mist block p-5 transition hover:-translate-y-0.5" data-test="dashboard-next-event">
                <p class="font-display text-xs font-bold text-brand-teal-deep">{{ __('Acara berikutnya untukmu') }}</p>
                <p class="mt-1 font-display text-base leading-snug font-extrabold text-brand-ink">{{ $next_event->title }}</p>
                <p class="mt-0.5 text-sm text-zinc-600">{{ $next_event->startsAtLabel() }}</p>
            </a>
        @endif

        @if ($premium)
            <section class="sk-card border border-brand-line bg-white p-5" data-test="dashboard-premium">
                @if ($premium['has_pro'])
                    <x-ui.pill variant="success" icon="check">{{ __('Pro aktif') }}</x-ui.pill>
                    <p class="mt-2 text-sm text-zinc-600">{{ __('Pro aktif sampai :date.', ['date' => $premium['active_until']->translatedFormat('j F Y')]) }}</p>
                    @if ($premium['days_left'] !== null && $premium['days_left'] <= 7)
                        <p class="mt-2 text-sm font-semibold text-coral-ink">
                            {{ $premium['days_left'] <= 1 ? __('Pro kamu berakhir besok.') : __('Pro kamu berakhir :days hari lagi.', ['days' => $premium['days_left']]) }}
                        </p>
                    @endif
                    <x-actions.link-button :href="route('premium')" wire:navigate variant="outline" size="sm" class="mt-3 w-full justify-center">{{ __('Perpanjang') }}</x-actions.link-button>
                @else
                    <p class="font-display text-base font-extrabold text-brand-ink">{{ __('Paket Gratis') }}</p>
                    <p class="mt-1 text-sm text-zinc-600">
                        {{ $premium['active_until'] ? __('Pro kamu sudah berakhir. Datamu tetap aman.') : __('Pro nambah alat buat nyiapin banyak beasiswa sekaligus.') }}
                    </p>
                    <x-actions.link-button :href="route('premium')" wire:navigate size="sm" iconTrailing="arrow-right" class="mt-3 w-full justify-center">
                        {{ $premium['active_until'] ? __('Aktifkan lagi') : __('Lihat paket Pro') }}
                    </x-actions.link-button>
                @endif
            </section>
        @endif
    </aside>

    <livewire:onboarding.product-tour tour="dashboard" />
</div>
