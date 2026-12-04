{{-- "Daftar" (App\Livewire\Dashboard), Duolingo style (revisi 2026-12-04): a gradient banner for the main
     scholarship, the five-Langkah path drawn as a winding line of round 3D nodes (done / current / open / locked,
     from JourneySnapshot::$legs), and a slim side column with streak/XP/level, the chosen scholarships, the next
     event and the Pro card. Every visible copy line is editable by Admin Product (<x-edit.text>, "ui:daftar.*"). --}}
@php
    $first_name = \Illuminate\Support\Str::before($user->name, ' ');
    $days_left = $primary?->scholarship?->daysRemaining();

    // Path geometry: a fixed-width column so the SVG line never scales. Node centre = (x, y). The nodes zigzag and
    // each label sits beside its node on the side away from the line, so the line never crosses text.
    $column_width = 340;
    $row_height = 136;
    $top_gap = 52;
    $node_size = 76;
    $offsets = [-70, 70, -70, 70, -70];
    $points = collect($journey->legs)->map(fn (array $leg, int $index): array => [
        'x' => $column_width / 2 + ($offsets[$index] ?? 0),
        'y' => $top_gap + $index * $row_height + $node_size / 2,
    ])->all();
    $path_height = $top_gap + count($journey->legs) * $row_height;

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

        {{-- Banner: what the path is for right now. --}}
        <section class="sk-grad-ocean relative overflow-hidden rounded-[26px] px-5 py-5 text-white shadow-[0_6px_0_var(--color-brand-teal-deep)] sm:px-7" data-tour="dashboard-hero" data-test="daftar-banner">
            <span class="absolute -top-14 -right-10 size-44 rounded-full bg-white/10" aria-hidden="true"></span>
            <span class="absolute -bottom-16 right-24 size-32 rounded-full bg-white/8" aria-hidden="true"></span>

            <div class="relative flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0">
                    @if (! $user->hasCompletedProfile())
                        <p class="font-display text-[0.8125rem] font-bold text-white/80"><x-edit.text key="ui:daftar.banner.profile.eyebrow" :default="__('Mulai dari sini')" :label="__('Daftar: label banner (belum profiling)')" /></p>
                        <h1 class="mt-1 text-[1.375rem] leading-tight font-black sm:text-2xl"><x-edit.text key="ui:daftar.banner.profile.title" :default="__('Kenalan dulu, biar beasiswanya pas')" :label="__('Daftar: judul banner (belum profiling)')" /></h1>
                        <p class="mt-1 max-w-md text-sm text-white/85"><x-edit.text key="ui:daftar.banner.profile.text" :default="__('Jawab 8 pertanyaan santai, Skular langsung carikan beasiswa yang cocok buatmu.')" :label="__('Daftar: teks banner (belum profiling)')" /></p>
                    @elseif ($primary === null)
                        <p class="font-display text-[0.8125rem] font-bold text-white/80"><x-edit.text key="ui:daftar.banner.pick.eyebrow" :default="__('Satu langkah lagi')" :label="__('Daftar: label banner (belum pilih beasiswa)')" /></p>
                        <h1 class="mt-1 text-[1.375rem] leading-tight font-black sm:text-2xl"><x-edit.text key="ui:daftar.banner.pick.title" :default="__('Pilih beasiswa targetmu')" :label="__('Daftar: judul banner (belum pilih beasiswa)')" /></h1>
                        <p class="mt-1 max-w-md text-sm text-white/85"><x-edit.text key="ui:daftar.banner.pick.text" :default="__('Simpan sampai 5 sekaligus. Ceritamu di bawah dipakai ulang untuk semuanya.')" :label="__('Daftar: teks banner (belum pilih beasiswa)')" /></p>
                    @else
                        <p class="font-display text-[0.8125rem] font-bold text-white/80">
                            {{ __('Beasiswa utama') }}@if ($days_left !== null) · <span class="num">{{ $days_left > 0 ? __(':count hari lagi', ['count' => $days_left]) : __('tutup hari ini atau sudah lewat') }}</span>@endif
                        </p>
                        <h1 class="mt-1 truncate text-[1.375rem] leading-tight font-black sm:text-2xl">{{ $primary->scholarship?->scholarship_name }}</h1>
                        <p class="mt-1 text-sm text-white/85">{{ __('Halo :name, yuk cicil satu langkah hari ini.', ['name' => $first_name]) }}</p>
                    @endif
                </div>

                @if (! $user->hasCompletedProfile())
                    <x-actions.link-button :href="route('profiling')" wire:navigate variant="primary" iconTrailing="arrow-right" class="shrink-0" data-sfx="next">{{ __('Isi Profil Diri') }}</x-actions.link-button>
                @elseif ($primary === null)
                    <x-actions.link-button :href="route('profiling.recommendation')" wire:navigate variant="primary" iconTrailing="arrow-right" class="shrink-0" data-sfx="next">{{ __('Lihat rekomendasi') }}</x-actions.link-button>
                @else
                    <a href="{{ route('jalur.show', $primary) }}" wire:navigate class="flex shrink-0 items-center gap-2 rounded-2xl border-2 border-white/40 px-4 py-2.5 font-display text-sm font-extrabold transition hover:bg-white/10" data-test="daftar-jalur">
                        <x-icons.app-icon name="squares-2x2" class="size-4" />
                        {{ __('Berkas & submit') }}
                    </a>
                @endif
            </div>
        </section>

        {{-- The path: five Langkah on one winding line. --}}
        <section class="relative mx-auto mt-4 max-w-full" style="width: {{ $column_width }}px; height: {{ $path_height }}px" aria-label="{{ __('Langkah persiapanmu') }}" data-tour="lane" data-test="daftar-path">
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
                            $segment = sprintf('M %d %d C %d %d, %d %d, %d %d', $point['x'], $point['y'], $point['x'], $point['y'] + $row_height / 2, $next['x'], $next['y'] - $row_height / 2, $next['x'], $next['y']);
                            $segment_done = $journey->legs[$index]['state'] === 'done';
                        @endphp
                        <path d="{{ $segment }}" stroke="var(--color-brand-line)" stroke-width="10" stroke-linecap="round" stroke-dasharray="2 18" />
                        @if ($segment_done)
                            <path d="{{ $segment }}" stroke="url(#sk-path-done)" stroke-width="10" stroke-linecap="round" pathLength="1" class="sk-path-draw" style="animation-delay: {{ $index * 160 }}ms" />
                        @endif
                    @endif
                @endforeach
            </svg>

            <ol>
                @foreach ($journey->legs as $index => $leg)
                    @php
                        $point = $points[$index];
                        $is_locked = $leg['state'] === 'locked';
                        $tag = $is_locked ? 'div' : 'a';
                        $icon = match ($leg['state']) {
                            'done' => 'check',
                            'locked' => 'lock-closed',
                            default => $leg['icon'],
                        };
                    @endphp

                    @php $label_right = ($offsets[$index] ?? 0) <= 0; @endphp
                    <li class="absolute" style="left: {{ $point['x'] - $node_size / 2 }}px; top: {{ $point['y'] - $node_size / 2 }}px; width: {{ $node_size }}px; height: {{ $node_size }}px" data-test="langkah-{{ $leg['key'] }}" data-state="{{ $leg['state'] }}">
                        @if ($leg['state'] === 'current')
                            <span class="sk-bubble absolute -top-11 left-1/2 -translate-x-1/2 rounded-xl border-2 border-brand-line bg-white px-3 py-1 font-display text-xs font-black whitespace-nowrap text-brand-orange uppercase shadow-[0_3px_0_var(--color-brand-line)]">
                                {{ $leg['progress'] > 0 ? __('Lanjut') : __('Mulai') }}
                            </span>
                        @endif

                        <{{ $tag }}
                            @unless ($is_locked) href="{{ $leg['url'] }}" wire:navigate data-sfx="next" @endunless
                            @class([
                                'relative grid size-full place-items-center rounded-full transition-transform duration-150',
                                'hover:-translate-y-0.5 active:translate-y-1 active:shadow-none' => ! $is_locked,
                                $node_class[$leg['state']],
                            ])
                            @if ($is_locked) aria-disabled="true" @endif
                            aria-label="{{ __('Langkah :number: :title', ['number' => $leg['number'], 'title' => $leg['title']]) }}"
                        >
                            @if ($leg['state'] === 'current')
                                <span class="sk-node-pulse absolute inset-0 rounded-full" aria-hidden="true"></span>
                            @endif
                            <x-icons.app-icon :name="$icon" variant="{{ $leg['state'] === 'done' ? 'm' : 'o' }}" class="relative size-8" />
                        </{{ $tag }}>

                        <div @class([
                            'absolute top-1/2 w-[148px] -translate-y-1/2',
                            'left-[calc(100%+14px)] text-left' => $label_right,
                            'right-[calc(100%+14px)] text-right' => ! $label_right,
                        ])>
                            <p class="font-display text-[0.75rem] font-bold text-zinc-500">
                                {{ __('Langkah :number', ['number' => $leg['number']]) }}@if (! $is_locked && $leg['state'] !== 'done' && $leg['progress'] > 0) · <span class="num">{{ $leg['progress'] }}%</span>@endif
                            </p>
                            <p @class(['font-display text-[0.9375rem] leading-snug font-extrabold text-balance', 'text-brand-ink' => ! $is_locked, 'text-zinc-400' => $is_locked])>
                                <x-edit.text :key="'ui:langkah.'.$leg['key'].'.title'" :default="$leg['title']" :label="__('Judul langkah :number', ['number' => $leg['number']])" />
                            </p>
                        </div>
                    </li>
                @endforeach
            </ol>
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

            @if ($queue->isEmpty())
                <p class="mt-2 text-sm text-zinc-600"><x-edit.text key="ui:daftar.queue.empty" :default="__('Belum ada. Pilih beberapa sekaligus, persiapannya dipakai ulang.')" :label="__('Daftar: kartu beasiswa kosong')" /></p>
            @else
                <ul class="mt-3 flex flex-col gap-2">
                    @foreach ($queue as $application)
                        @php $queue_days = $application->scholarship?->daysRemaining(); @endphp
                        <li>
                            <a href="{{ route('jalur.show', $application) }}" wire:navigate class="flex items-center gap-3 rounded-2xl px-2 py-1.5 transition-colors hover:bg-brand-cream" data-test="queue-item">
                                <span @class(['size-2.5 shrink-0 rounded-full', 'bg-brand-orange' => $application->is_primary, 'bg-brand-teal/40' => ! $application->is_primary]) aria-hidden="true"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-display text-sm font-bold text-brand-ink">{{ $application->scholarship?->scholarship_name }}</span>
                                    <span class="num block text-xs text-zinc-500">
                                        {{ $application->is_primary ? __('Utama') : $application->status->label() }}@if ($queue_days !== null) · {{ $queue_days > 0 ? __(':count hari lagi', ['count' => $queue_days]) : __('sudah tutup') }}@endif
                                    </span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-4 flex gap-2">
                <x-actions.link-button :href="route('profiling.recommendation')" wire:navigate variant="outline" size="sm" class="flex-1 justify-center">{{ __('Tambah') }}</x-actions.link-button>
                <x-actions.link-button :href="route('scholarships.tracker')" wire:navigate variant="outline" size="sm" class="flex-1 justify-center">{{ __('Kelola') }}</x-actions.link-button>
            </div>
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
