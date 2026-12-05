{{-- Pengaturan > Suara & musik (revisi 2026-12-08): SFX on/off + volume, calm ambient music on/off + volume + mood,
     and the mentee's own songs. Everything is stored in this browser only (resources/js/ambient.js, sfx.js); songs
     are never uploaded. Alpine: skAmbientSettings. --}}
<section class="sk-card flex flex-col gap-4 border border-brand-line bg-white p-4" x-data="skAmbientSettings" data-test="settings-sound-music">
    <h2 class="sk-label px-1">{{ __('Suara & musik') }}</h2>

    <div class="flex items-center justify-between gap-3">
        <span class="font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ __('Efek suara') }}</span>
        <x-ui.sound-toggle />
    </div>
    <label class="flex items-center gap-3 text-sm text-zinc-600">
        <span class="w-24 shrink-0">{{ __('Volume efek') }}</span>
        <input type="range" min="0" max="100" step="5" x-model.number="sfxVolume" x-on:change="changeSfxVolume()" class="w-full accent-brand-teal" aria-label="{{ __('Volume efek suara') }}" />
    </label>

    <div class="border-t border-brand-line pt-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ __('Musik ambience') }}</p>
                <p class="text-xs text-zinc-500">{{ __('Musik tenang biar fokus, hanya diputar di dalam langkah persiapan (Kenali diri dan Jalur).') }}</p>
            </div>
            <button type="button" x-on:click="toggle()" role="switch" x-bind:aria-checked="on ? 'true' : 'false'" data-sfx="select"
                class="relative h-7 w-12 shrink-0 rounded-full transition" x-bind:class="on ? 'bg-brand-teal' : 'bg-brand-sand'" aria-label="{{ __('Musik ambience') }}" data-test="ambient-toggle">
                <span class="absolute top-1 left-1 size-5 rounded-full bg-white shadow transition-transform" x-bind:class="on && 'translate-x-5'"></span>
            </button>
        </div>
        <label class="mt-3 flex items-center gap-3 text-sm text-zinc-600">
            <span class="w-24 shrink-0">{{ __('Volume musik') }}</span>
            <input type="range" min="0" max="100" step="5" x-model.number="volume" x-on:input="changeVolume()" class="w-full accent-brand-teal" aria-label="{{ __('Volume musik') }}" />
        </label>

        <p class="mt-4 mb-2 font-display text-sm font-extrabold text-brand-ink">{{ __('Pilih musik') }}</p>
        <div class="flex flex-wrap gap-2">
            <template x-for="mood in builtIn" :key="mood.id">
                <button type="button" x-on:click="pick(mood.id)" data-sfx="select"
                    class="rounded-full border-2 px-3 py-1.5 font-display text-sm font-extrabold transition"
                    x-bind:class="track === mood.id ? 'border-brand-teal bg-brand-teal-soft text-brand-teal-deep' : 'border-brand-line text-zinc-600 hover:border-brand-teal'"
                    x-text="mood.name"></button>
            </template>
            <template x-for="song in own" :key="song.id">
                <span class="inline-flex items-center gap-1 rounded-full border-2 py-1 ps-3 pe-1 font-display text-sm font-extrabold transition"
                    x-bind:class="track === song.id ? 'border-brand-teal bg-brand-teal-soft text-brand-teal-deep' : 'border-brand-line text-zinc-600'">
                    <button type="button" x-on:click="pick(song.id)" data-sfx="select" class="max-w-40 truncate" x-text="song.name"></button>
                    <button type="button" x-on:click="remove(song.id)" data-sfx="back" class="grid size-6 place-items-center rounded-full hover:bg-white" aria-label="{{ __('Hapus lagu') }}">
                        <x-icons.app-icon name="x-mark" class="size-3.5" />
                    </button>
                </span>
            </template>
        </div>

        <label class="mt-3 inline-flex cursor-pointer items-center gap-2 font-display text-sm font-extrabold text-brand-teal hover:underline" data-test="ambient-add">
            <x-icons.app-icon name="musical-note" class="size-4" />
            {{ __('Tambah musik sendiri') }}
            <input type="file" accept="audio/*" multiple class="sr-only" x-on:change="add($event)" />
        </label>
        <p class="mt-1 text-xs text-zinc-500" x-show="note === ''">{{ __('Lagumu cuma disimpan di browser ini, tidak diunggah ke Skular.') }}</p>
        <p class="mt-1 text-xs text-leaf-ink" x-show="note !== ''" x-text="note" x-cloak></p>
    </div>
</section>
