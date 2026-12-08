{{-- Daftar "simpel" view (keputusan Farhan 2026-12-08): the steps of the shown scholarship as numbered dropdowns, in
     their real timeline (a "Setelah kamu kirim" label before the stages that follow submitting). The "Langkah hari ini"
     step is open; #langkah-{key} or the card button opens another one. Keyed by scholarship. Step body:
     partials.daftar-step-body. --}}
<section
    class="space-y-3"
    aria-label="{{ __('Langkah persiapanmu') }}"
    data-tour="lane"
    data-test="daftar-path"
    data-view="simpel"
    data-no-reveal
    wire:key="path-{{ $primary?->id ?? 'none' }}"
    x-data="{
        open: @js($today_leg['key'] ?? null),
        show(key) {
            this.open = key;
            this.$nextTick(() => document.getElementById('langkah-' + key)?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        },
    }"
    x-init="if (location.hash.startsWith('#langkah-')) { show(location.hash.slice(9)) }
        @if ($primary) $watch('open', (key) => key && $wire.trackStep({{ $primary->id }}, key)) @endif"
    x-on:open-step.window="show($event.detail)"
    x-on:close-step.window="open = null"
    x-on:hashchange.window="if (location.hash.startsWith('#langkah-')) { show(location.hash.slice(9)) }"
>
    @php $after_label_shown = false; @endphp
    @foreach ($legs as $leg)
        @php
            $is_locked = $leg['state'] === 'locked';
            $own_steps = $special_steps->get($leg['key'], collect());
        @endphp

        @if (($leg['phase'] ?? null) === 'after' && ! $after_label_shown)
            @php $after_label_shown = true; @endphp
            {{-- Keputusan Farhan 2026-12-08: what happens after submitting follows Kirim, in the real order. --}}
            <p class="flex items-center gap-2 pt-3 font-display text-xs font-extrabold text-brand-teal-deep" data-test="after-submit-label">
                <x-icons.app-icon name="paper-airplane" class="size-4" />{{ __('Setelah kamu kirim') }}
            </p>
        @endif

        @if ($leg['key'] === 'berkas' && $scholarship !== null)
            {{-- This scholarship's selection stages follow, starting with the administrative one (berkas), in their real order. --}}
            <p class="flex items-center gap-2 pt-3 font-display text-xs font-extrabold text-brand-orange" data-test="stages-label">
                <x-icons.app-icon name="map" class="size-4" />{{ __('Tahapan seleksi :name', ['name' => $scholarship->scholarship_name]) }}
            </p>
        @endif

        <article id="langkah-{{ $leg['key'] }}" wire:key="leg-{{ $leg['key'] }}" @class(['scroll-mt-24 rounded-[22px] border-2 bg-white transition', 'border-brand-orange/50 shadow-[0_4px_0_var(--color-brand-gold-edge)]' => $leg['state'] === 'current', 'border-brand-line' => $leg['state'] !== 'current']) data-test="langkah-{{ $leg['key'] }}" data-state="{{ $leg['state'] }}">
            <button
                type="button"
                x-on:click="open = open === @js($leg['key']) ? null : @js($leg['key'])"
                x-bind:aria-expanded="open === @js($leg['key']) ? 'true' : 'false'"
                aria-controls="sheet-{{ $leg['key'] }}"
                data-sfx="select"
                class="flex w-full items-center gap-3 p-4 text-left"
            >
                <span @class(['num grid size-11 shrink-0 place-items-center rounded-2xl font-display text-base font-black', $node_class[$leg['state']]])>
                    @if ($leg['state'] === 'done')
                        <x-icons.app-icon name="check" variant="m" class="size-5" />
                    @elseif ($is_locked)
                        <x-icons.app-icon name="lock-closed" class="size-5" />
                    @else
                        {{ $leg['number'] }}
                    @endif
                </span>
                <span class="min-w-0 flex-1">
                    <span class="sr-only">{{ __('Langkah :number:', ['number' => $leg['number']]) }}</span>
                    <span @class(['block font-display text-[0.9375rem] leading-snug font-extrabold', 'text-brand-ink' => ! $is_locked, 'text-zinc-400' => $is_locked])>
                        <x-edit.text :key="'ui:langkah.'.$leg['key'].'.title'" :default="$leg['title']" :label="__('Judul langkah :title', ['title' => $leg['title']])" />
                        @if ($leg['pro'] ?? false)
                            <span class="ms-1 rounded-full bg-honey-soft px-1.5 py-0.5 align-middle text-[0.65rem] font-bold text-honey-ink" data-test="leg-pro">{{ __('Pro') }}</span>
                        @endif
                    </span>
                    @if ($leg['state'] === 'current')
                        <span class="block font-display text-xs font-bold text-brand-orange">{{ $leg['progress'] > 0 ? __('Lanjut di sini') : __('Mulai di sini') }}</span>
                    @elseif (! $is_locked && $leg['state'] !== 'done' && $leg['progress'] > 0)
                        <x-ui.cute-progress :value="$leg['progress']" size="sm" class="mt-1 w-28" :label="__('Progres langkah :number', ['number' => $leg['number']])" />
                    @endif
                </span>
                <x-icons.app-icon name="chevron-down" class="size-5 shrink-0 text-zinc-400 transition-transform" x-bind:class="open === '{{ $leg['key'] }}' && 'rotate-180'" />
            </button>

            <div id="sheet-{{ $leg['key'] }}" x-show="open === @js($leg['key'])" x-cloak x-transition.opacity class="border-t border-brand-line px-4 pt-1 pb-5 sm:px-5" data-test="sheet-{{ $leg['key'] }}">
                @include('partials.daftar-step-body')
            </div>
        </article>
    @endforeach

    @if ($analysis_pending)
        {{-- The AI is studying this "Hanya informasi" scholarship: its own stages appear when it is done. --}}
        <div class="pt-2" wire:init="analyzeScholarship" wire:poll.8s.keep-alive data-test="analysis-waiting">
            <x-ui.thinking lines="scholarship" :title="__('Lagi kepoin :name…', ['name' => $scholarship?->scholarship_name])" :note="__('Sambil nunggu, lanjut langkah lain aja.')" />
        </div>
    @endif
</section>
