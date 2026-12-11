{{-- Daftar "jalan" view, the default (keputusan Farhan 2026-12-08: "seperti Duolingo yang sebelumnya, tapi lebih simpel
     dan semua langkah terintegrasi"). Nodes zigzag along a dotted path (done segments drawn in green), a cloud band
     marks "Setelah kamu kirim" before the stages that follow submitting. A tap on a node opens its sheet (fixed), which holds
     the same body as the "simpel" dropdown (partials.daftar-step-body): the berkas checklist, Kirim and Catat Hasil
     are worked on right in the sheet. #langkah-{key} and "Langkah hari ini" open a sheet too. Keyed by scholarship. --}}
@php
    // Fixed-width column so the SVG line never scales. Node centre = (x, y); labels sit beside their node.
    $column_width = 340;
    $row_height = 128;
    $top_gap = 52;
    $node_size = 76;
    $cloud_gap = 132;
    $offsets = [-70, 70, -70, 70, -70, 70, -70, 70, -70, 70, -70, 70];
    $first_after = collect($legs)->search(fn (array $leg): bool => ($leg['phase'] ?? null) === 'after');
    // The scholarship's own stages start at berkas. Revisi 2026-12-10 (Farhan): the "Tahapan seleksi" label is a cloud
    // band too, like "Setelah kamu kirim", in a wider gap above it.
    $first_stage = $scholarship !== null ? collect($legs)->search(fn (array $leg): bool => $leg['key'] === 'berkas') : false;
    $stages_gap = 104;
    $points = [];

    foreach ($legs as $index => $leg) {
        $points[] = [
            'x' => $column_width / 2 + ($offsets[$index] ?? 0),
            'y' => $top_gap + $node_size / 2 + $index * $row_height
                + ($first_stage !== false && $index >= $first_stage ? $stages_gap : 0)
                + ($first_after !== false && $index >= $first_after ? $cloud_gap : 0),
        ];
    }

    $cloud_band = $row_height + $cloud_gap - $node_size - 60;
    $cloud_top = $first_after !== false ? $points[$first_after]['y'] - $node_size / 2 - 30 - $cloud_band : null;
    $stages_band = $row_height + $stages_gap - $node_size - 44;
    $stages_top = $first_stage !== false ? $points[$first_stage]['y'] - $node_size / 2 - 18 - $stages_band : null;
    $waiting_height = 260;
    $path_height = ($points === [] ? $top_gap : end($points)['y'] + $node_size / 2) + ($analysis_pending ? $waiting_height : 40);
@endphp

<section
    class="sk-lane relative mx-auto max-w-full"
    style="width: {{ $column_width }}px; height: {{ $path_height }}px"
    aria-label="{{ __('Langkah persiapanmu') }}"
    data-tour="lane"
    data-test="daftar-path"
    data-view="jalan"
    data-no-reveal
    wire:key="lane-{{ $primary?->id ?? 'none' }}"
    x-data="{ sheet: null }"
    x-init="if (location.hash.startsWith('#langkah-')) { sheet = location.hash.slice(9) }
        @if ($primary) $watch('sheet', (key) => key && $wire.trackStep({{ $primary->id }}, key)) @endif"
    x-on:open-step.window="sheet = $event.detail"
    x-on:close-step.window="sheet = null"
    x-on:hashchange.window="if (location.hash.startsWith('#langkah-')) { sheet = location.hash.slice(9) }"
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
                @endphp
                <path d="{{ $segment }}" stroke="var(--color-brand-line)" stroke-width="10" stroke-linecap="round" stroke-dasharray="2 18" />
                @if ($legs[$index]['state'] === 'done')
                    <path d="{{ $segment }}" stroke="url(#sk-path-done)" stroke-width="10" stroke-linecap="round" pathLength="1" class="sk-path-draw" style="animation-delay: {{ $index * 160 }}ms" />
                @endif
            @endif
        @endforeach
    </svg>

    @if ($cloud_top !== null)
        {{-- Keputusan Farhan 2026-12-08: what happens after submitting (wawancara, LGD, ...) follows Kirim. --}}
        <x-journey.cloud-divider :label="__('Setelah kamu kirim')" class="absolute left-1/2 w-[min(560px,100%)] -translate-x-1/2" style="top: {{ $cloud_top }}px; height: {{ $cloud_band }}px" data-test="after-submit-label" />
    @endif

    @if ($stages_top !== null)
        {{-- This scholarship's selection stages follow, starting with the administrative one (berkas), in their real order. --}}
        <x-journey.cloud-divider :label="__('Tahapan seleksi :name', ['name' => $scholarship->scholarship_name])" class="absolute left-1/2 w-[min(560px,100%)] -translate-x-1/2" style="top: {{ $stages_top }}px; height: {{ $stages_band }}px" data-test="stages-label" />
    @endif

    @if ($analysis_pending)
        {{-- The AI is studying this "Hanya informasi" scholarship: its own stages appear when it is done. --}}
        <div class="absolute inset-x-0 mx-auto w-[min(340px,100%)]" style="top: {{ ($points === [] ? $top_gap : end($points)['y'] + $node_size / 2) + 24 }}px" wire:init="analyzeScholarship" wire:poll.8s.keep-alive data-test="analysis-waiting">
            <x-ui.thinking lines="scholarship" :title="__('Lagi kepoin :name…', ['name' => $scholarship?->scholarship_name])" :note="__('Sambil nunggu, lanjut langkah lain aja.')" />
        </div>
    @endif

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


            {{-- Wide screens only: a little doodle on the empty side of the node (revisi 2026-12-10 malam). --}}
            <x-journey.lane-doodle :kind="$index" :style="'top: '.($point['y'] - 22).'px; left: '.($label_right ? $point['x'] - $node_size / 2 - 96 : $point['x'] + $node_size / 2 + 40).'px; --doodle-delay: '.($index * -0.9).'s'" />

            <li id="langkah-{{ $leg['key'] }}" class="sk-node-in absolute scroll-mt-24" style="left: {{ $point['x'] - $node_size / 2 }}px; top: {{ $point['y'] - $node_size / 2 }}px; width: {{ $node_size }}px; height: {{ $node_size }}px; animation-delay: {{ $index * 70 }}ms" data-test="langkah-{{ $leg['key'] }}" data-state="{{ $leg['state'] }}">
                @if ($leg['state'] === 'current')
                    <span class="sk-bubble absolute -top-11 left-1/2 -translate-x-1/2 rounded-xl border-2 border-brand-line bg-white px-3 py-1 font-display text-xs font-black whitespace-nowrap text-brand-orange uppercase shadow-[0_3px_0_var(--color-brand-line)]">
                        {{ $leg['progress'] > 0 ? __('Lanjut') : __('Mulai') }}
                    </span>
                @endif

                <button
                    type="button"
                    x-on:click="sheet = '{{ $leg['key'] }}'"
                    data-sfx="next"
                    @class([
                        'sk-lane-node relative grid size-full place-items-center rounded-full transition-transform duration-150 hover:-translate-y-0.5 active:translate-y-1 active:shadow-none',
                        $node_class[$leg['state']],
                    ])
                    aria-haspopup="dialog"
                    aria-label="{{ __('Langkah :number: :title', ['number' => $leg['number'], 'title' => $leg['title']]) }}"
                    data-test="node-{{ $leg['key'] }}"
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
                    <p class="font-display text-[0.75rem] font-bold text-zinc-500">{{ __('Langkah :number', ['number' => $leg['number']]) }}</p>
                    @if (! $is_locked && $leg['state'] !== 'done' && $leg['progress'] > 0)
                        <x-ui.cute-progress :value="$leg['progress']" size="sm" @class(['mt-1 w-24', 'ms-auto' => ! $label_right]) :label="__('Progres langkah :number', ['number' => $leg['number']])" />
                    @endif
                    <p class="font-display text-[0.9375rem] leading-snug font-extrabold text-balance text-brand-ink">
                        <x-edit.text :key="'ui:langkah.'.$leg['key'].'.title'" :default="$leg['title']" :label="__('Judul langkah :title', ['title' => $leg['title']])" />
                        @if ($leg['pro'] ?? false)
                            <span class="ms-1 rounded-full bg-honey-soft px-1.5 py-0.5 align-middle text-[0.65rem] font-bold text-honey-ink" data-test="leg-pro">{{ __('Pro') }}</span>
                        @endif
                    </p>
                </div>
            </li>
        @endforeach
    </ol>

    {{-- One sheet per step (fixed, not teleported: the Livewire components inside must stay in the page so a
         re-render or a view switch never loses them); it holds the same body as the "simpel" dropdown. --}}
    @foreach ($legs as $leg)
        @php
            $is_locked = $leg['state'] === 'locked';
            $own_steps = $special_steps->get($leg['key'], collect());
        @endphp
            <div
                wire:key="sheet-{{ $leg['key'] }}"
                x-show="sheet === '{{ $leg['key'] }}'"
                x-cloak
                x-on:keydown.escape.window="sheet = null"
                class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6"
                role="dialog"
                aria-modal="true"
                aria-labelledby="sheet-{{ $leg['key'] }}-title"
                data-test="sheet-{{ $leg['key'] }}"
            >
                <div class="absolute inset-0 bg-brand-ink/45" x-show="sheet === '{{ $leg['key'] }}'" x-transition.opacity x-on:click="sheet = null"></div>

                <div
                    x-show="sheet === '{{ $leg['key'] }}'"
                    x-transition:enter="transition duration-300 ease-out"
                    x-transition:enter-start="translate-y-10 opacity-0 sm:translate-y-4 sm:scale-95"
                    x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
                    x-transition:leave="transition duration-200 ease-in"
                    x-transition:leave-start="translate-y-0 opacity-100"
                    x-transition:leave-end="translate-y-8 opacity-0"
                    class="@container relative max-h-[88vh] w-full max-w-md overflow-y-auto rounded-t-[26px] bg-white p-5 pb-8 shadow-xl sm:max-w-xl sm:rounded-[26px] sm:p-6 lg:max-w-2xl"
                >
                    <button type="button" x-on:click="sheet = null" class="absolute top-4 right-4 grid size-9 place-items-center rounded-xl text-zinc-400 hover:bg-brand-cream hover:text-brand-ink" aria-label="{{ __('Tutup') }}" data-sfx="back">
                        <x-icons.app-icon name="x-mark" class="size-5" />
                    </button>

                    <div class="flex items-center gap-3 pe-10">
                        <span @class(['grid size-12 shrink-0 place-items-center rounded-2xl', $node_class[$leg['state']]])>
                            <x-icons.app-icon :name="$leg['state'] === 'done' ? 'check' : $leg['icon']" class="size-6" />
                        </span>
                        <div class="min-w-0">
                            <p class="font-display text-xs font-bold text-zinc-500">{{ __('Langkah :number', ['number' => $leg['number']]) }}@if ($scholarship !== null && $leg['key'] !== 'pilih') · <span class="text-brand-orange">{{ $scholarship->scholarship_name }}</span>@endif</p>
                            <h2 id="sheet-{{ $leg['key'] }}-title" class="text-xl leading-tight font-black text-brand-ink">
                                <x-edit.text :key="'ui:langkah.'.$leg['key'].'.title'" :default="$leg['title']" :label="__('Judul langkah :title', ['title' => $leg['title']])" />
                            </h2>
                        </div>
                    </div>

                    @if (! $is_locked && $leg['progress'] > 0 && $leg['state'] !== 'done')
                        <x-ui.cute-progress :value="$leg['progress']" class="mt-3" :label="__('Progres langkah :number', ['number' => $leg['number']])" />
                    @endif

                    @include('partials.daftar-step-body')
                </div>
            </div>
    @endforeach
</section>
