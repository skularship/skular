{{--
    Product tour overlay (coach marks): dims the page, spotlights the step target and shows a card with
    Kembali / Lanjut / Lewati. Logic lives in resources/js/product-tour.js (Alpine "productTour").
    Props: key (tour key), steps (list of {target, title, body}), autoStart, persist ("server" calls $wire.complete(), "local" uses localStorage for guests).
    Accessible: role="dialog", focus moves to the card, Esc skips, arrow keys step, motion respects prefers-reduced-motion.
--}}
@props([
    'key',
    'steps' => [],
    'autoStart' => false,
    'persist' => 'server',
])

<div
    x-data="productTour(@js(['key' => $key, 'steps' => $steps, 'autoStart' => (bool) $autoStart, 'persist' => $persist]))"
    x-on:keydown.escape.window="open && skip()"
    x-on:keydown.right.window="open && next()"
    x-on:keydown.left.window="open && prev()"
    data-tour-overlay="{{ $key }}"
>
    <template x-teleport="body">
        <div x-show="open" x-cloak class="sk-tour" data-test="product-tour">
            {{-- Dimmed backdrop (or the spotlight box-shadow when a target exists) and a click blocker; clicking outside never skips, so a stray tap cannot dismiss the tour for good. --}}
            <div class="sk-tour__backdrop" x-show="! rect" aria-hidden="true"></div>
            <div class="sk-tour__spotlight" x-show="rect" x-bind:style="spotlightStyle()" aria-hidden="true"></div>
            <div class="sk-tour__blocker" aria-hidden="true"></div>

            <div
                x-ref="card"
                role="dialog"
                aria-modal="true"
                x-bind:aria-labelledby="'sk-tour-title-' + key"
                x-bind:aria-describedby="'sk-tour-body-' + key"
                tabindex="-1"
                class="sk-tour__card"
                x-bind:class="{ 'sk-tour__card--centered': ! rect }"
                x-bind:style="cardStyle()"
            >
                <div class="flex items-center justify-between gap-3">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-amber-soft px-2.5 py-1 font-display text-xs font-bold text-brand-teal-deep">
                        <x-icons.app-icon name="sparkles" class="size-3.5" />
                        {{ __('Panduan') }} <span x-text="(index + 1) + '/' + steps.length"></span>
                    </span>

                    <button type="button" x-on:click="skip()" data-sfx="skip" class="font-display inline-flex min-h-9 items-center rounded-lg px-2 text-xs font-semibold text-zinc-500 transition hover:text-zinc-800 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-teal" data-test="tour-skip">
                        {{ __('Lewati') }}
                    </button>
                </div>

                <h2 x-bind:id="'sk-tour-title-' + key" class="mt-3 font-display text-lg font-extrabold text-zinc-900" x-text="step ? step.title : ''"></h2>
                <p x-bind:id="'sk-tour-body-' + key" class="mt-1.5 text-sm leading-relaxed text-zinc-600" x-text="step ? step.body : ''"></p>

                {{-- Progress dots --}}
                <div class="mt-4 flex items-center gap-1.5" aria-hidden="true">
                    <template x-for="(item, dot) in steps" x-bind:key="dot">
                        <span class="h-1.5 rounded-full transition-all" x-bind:class="dot === index ? 'w-5 bg-brand-teal' : 'w-1.5 bg-zinc-200'"></span>
                    </template>
                </div>

                <div class="mt-4 flex items-center justify-between gap-2">
                    <button
                        type="button"
                        x-on:click="prev()"
                        data-sfx="back"
                        x-bind:disabled="index === 0"
                        class="inline-flex min-h-10 items-center gap-1 rounded-xl px-3 font-display text-sm font-bold text-zinc-600 transition hover:text-brand-teal disabled:invisible focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-teal"
                    >
                        <x-icons.app-icon name="arrow-left" class="size-4" />
                        {{ __('Kembali') }}
                    </button>

                    <button
                        type="button"
                        x-on:click="next()"
                        class="sk-btn-3d sk-btn--teal inline-flex min-h-10 items-center gap-1.5 rounded-2xl px-4 font-display text-sm font-extrabold"
                        x-bind:data-sfx="isLast ? 'success' : 'next'"
                        data-test="tour-next"
                    >
                        <span x-text="isLast ? @js(__('Selesai')) : @js(__('Lanjut'))"></span>
                        <x-icons.app-icon name="arrow-right" class="size-4" x-show="! isLast" />
                        <x-icons.app-icon name="check" class="size-4" x-show="isLast" />
                    </button>
                </div>

                @if ($persist === 'server')
                    {{-- Small on/off switch (revisi 2026-12-05): off = no tour opens by itself; back on in Pengaturan. --}}
                    <label class="mt-3 flex cursor-pointer items-center justify-between gap-2 border-t border-brand-line pt-2.5 text-xs text-zinc-500">
                        <span>{{ __('Tur otomatis di halaman baru') }}</span>
                        <input type="checkbox" checked class="peer sr-only" x-on:change="if (! $event.target.checked) { $wire.disableTours(); skip(); }" data-sfx="toggle" data-test="tour-auto-toggle" />
                        <span class="relative h-5 w-9 shrink-0 rounded-full bg-zinc-300 transition-colors peer-checked:bg-brand-teal after:absolute after:top-0.5 after:left-0.5 after:size-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4" aria-hidden="true"></span>
                    </label>
                @endif
            </div>
        </div>
    </template>
</div>
