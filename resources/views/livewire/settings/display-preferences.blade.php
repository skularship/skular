{{-- "Tampilan" card (App\Livewire\Settings\DisplayPreferences): text size slider with three stops (applied at once
     on <html data-density>, then saved) and the "Tur otomatis" switch. Used in Pengaturan and Profil Diri. --}}
{{-- Revisi 2026-12-06: "auto" (never picked) shows Kecil on phones and Sedang on wider screens, as app.css applies it. --}}
@php $index = array_search($density, array_map(fn ($stop) => $stop->value, $stops), true); @endphp

<section
    class="sk-card flex flex-col gap-4 border border-brand-line bg-white px-4 py-4"
    x-data="{
        stops: @js(array_map(fn ($stop) => $stop->value, $stops)),
        at: {{ $index === false ? "window.matchMedia('(width < 64rem)').matches ? 0 : 1" : (int) $index }},
        apply() {
            const value = this.stops[this.at];
            document.documentElement.dataset.density = value;
            $wire.$set('density', value);
        },
    }"
    data-test="display-preferences"
>
    <div>
        <div class="flex items-center justify-between gap-3">
            <label for="density-slider" class="font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ __('Ukuran tampilan') }}</label>
            <span class="flex items-center gap-1.5 text-zinc-500" aria-hidden="true">
                <span class="font-display text-xs font-black">A</span>
                <span class="font-display text-lg font-black">A</span>
            </span>
        </div>

        <input
            id="density-slider"
            type="range"
            min="0"
            max="{{ count($stops) - 1 }}"
            step="1"
            x-model.number="at"
            x-on:change="apply()"
            class="mt-3 w-full accent-brand-teal"
            data-sfx="toggle"
            data-test="density-slider"
        />

        <div class="mt-1 grid grid-cols-3 font-display text-xs font-bold text-zinc-500">
            @foreach ($stops as $stop)
                <button type="button" x-on:click="at = {{ $loop->index }}; apply()" @class(['text-start' => $loop->first, 'text-center' => ! $loop->first && ! $loop->last, 'text-end' => $loop->last]) x-bind:class="at === {{ $loop->index }} && 'text-brand-teal-deep font-black'" data-sfx="toggle">
                    {{ $stop->label() }}
                </button>
            @endforeach
        </div>
    </div>

    <label class="flex items-center justify-between gap-3 border-t border-brand-line pt-3">
        <span class="min-w-0">
            <span class="block font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ __('Tur otomatis') }}</span>
            <span class="block text-[0.8125rem] text-zinc-500">{{ __('Penjelasan singkat muncul di halaman yang baru kamu buka.') }}</span>
        </span>
        <input type="checkbox" wire:model.live="tours_enabled" class="peer sr-only" data-test="tours-toggle" />
        <span class="relative h-7 w-12 shrink-0 rounded-full bg-zinc-300 transition-colors peer-checked:bg-brand-teal peer-focus-visible:ring-2 peer-focus-visible:ring-brand-teal after:absolute after:top-1 after:left-1 after:size-5 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-5" aria-hidden="true"></span>
    </label>

    <label class="flex items-center justify-between gap-3 border-t border-brand-line pt-3">
        <span class="min-w-0">
            <span class="block font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ __('Banner promo') }}</span>
            <span class="block text-[0.8125rem] text-zinc-500">{{ __('Banner dan tawaran diskon.') }}</span>
        </span>
        <input type="checkbox" wire:model.live="promo_banner_enabled" class="peer sr-only" data-test="promo-banner-toggle" />
        <span class="relative h-7 w-12 shrink-0 rounded-full bg-zinc-300 transition-colors peer-checked:bg-brand-teal peer-focus-visible:ring-2 peer-focus-visible:ring-brand-teal after:absolute after:top-1 after:left-1 after:size-5 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-5" aria-hidden="true"></span>
    </label>

    {{-- Revisi 2026-12-10: off = "Pejuang anonim" on the leaderboards. --}}
    <label class="flex items-center justify-between gap-3 border-t border-brand-line pt-3">
        <span class="min-w-0">
            <span class="block font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ __('Nama di papan peringkat') }}</span>
            <span class="block text-[0.8125rem] text-zinc-500">{{ __('Mati: tampil sebagai Pejuang anonim.') }}</span>
        </span>
        <input type="checkbox" wire:model.live="leaderboard_visible" class="peer sr-only" data-test="leaderboard-visible-toggle" />
        <span class="relative h-7 w-12 shrink-0 rounded-full bg-zinc-300 transition-colors peer-checked:bg-brand-teal peer-focus-visible:ring-2 peer-focus-visible:ring-brand-teal after:absolute after:top-1 after:left-1 after:size-5 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-5" aria-hidden="true"></span>
    </label>
</section>
