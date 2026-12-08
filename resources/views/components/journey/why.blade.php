{{-- "Kenapa langkah ini penting?" (revisi 2026-12-04 malam): a closed fold at the start of every Daftar step that
     explains, simply and logically, what the step is for, what the mentee will do and what they get. Texts come
     from config('journey.path.{step}') and Admin Product can edit them in place (ui:langkah.{step}.*).
     Props: step (syarat | berkas | esai | tes | wawancara | lainnya | export | kirim | hasil; legacy cerita | nyambung | mimpi),
     withExample (also show the filled example inside the same fold, keputusan Farhan 2026-12-08; off where the step
     already shows the mentee's own output: Cek Kecocokanmu, berkas checklist, Kirim, Hasil). --}}
@props([
    'step',
    'open' => false,
    'withExample' => false,
])

@php
    $text = (array) config("journey.path.{$step}", []);
    $show_example = $withExample && filled($text['example'] ?? null);
@endphp

@if ($text !== [])
    {{-- Keputusan Farhan 2026-12-08: "kenapa penting" and the good example are one fold, kept very short:
         one line why + the example (no "Isinya / Yang kamu dapat" overview). --}}
    <x-ui.fold :title="$show_example ? __('Kenapa penting & contoh hasilnya') : __('Kenapa langkah ini penting?')" icon="light-bulb" :open="$open" {{ $attributes->merge(['data-test' => 'why-'.$step, 'data-tour' => 'why']) }}>
        <x-edit.text as="p" class="text-sm text-zinc-700" :key="'ui:langkah.'.$step.'.why'" :default="$text['why'] ?? ''" :label="__('Kenapa langkah :step', ['step' => $text['title'] ?? $step])" multiline />

        @if ($show_example)
            <div class="mt-2 rounded-2xl bg-leaf-soft/60 p-3" data-test="example-{{ $step }}">
                <p class="flex items-center gap-1.5 font-display text-xs font-extrabold text-leaf-ink"><x-icons.app-icon name="check-badge" class="size-4" />{{ __('Contoh hasil yang bagus') }}</p>
                <p class="mt-1 text-sm leading-relaxed text-brand-ink"><x-edit.text :key="'ui:langkah.'.$step.'.example'" :default="$text['example']" :label="__('Contoh hasil langkah :step', ['step' => $text['title'] ?? $step])" multiline /></p>
            </div>
        @endif
    </x-ui.fold>
@endif
