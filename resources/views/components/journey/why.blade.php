{{-- "Kenapa langkah ini penting?" (revisi 2026-12-04 malam): a closed fold at the start of every Daftar step that
     explains, simply and logically, what the step is for, what the mentee will do and what they get. Texts come
     from config('journey.path.{step}') and Admin Product can edit them in place (ui:langkah.{step}.*).
     Props: step (syarat | berkas | esai | tes | wawancara | lainnya | export | kirim | hasil; legacy cerita | nyambung | mimpi),
     withExample (also show the filled example; Daftar, keputusan Farhan 2026-12-08: the step's output lives in this fold). --}}
@props([
    'step',
    'open' => false,
    'withExample' => false,
])

@php
    $text = (array) config("journey.path.{$step}", []);
@endphp

@if ($text !== [])
    <x-ui.fold :title="__('Kenapa langkah ini penting?')" icon="light-bulb" :open="$open" {{ $attributes->merge(['data-test' => 'why-'.$step, 'data-tour' => 'why']) }}>
        <x-edit.text as="p" :key="'ui:langkah.'.$step.'.why'" :default="$text['why'] ?? ''" :label="__('Kenapa langkah :step', ['step' => $text['title'] ?? $step])" multiline />

        <dl class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
            <div class="rounded-2xl bg-brand-cream/70 p-3">
                <dt class="font-display text-xs font-bold text-zinc-500">{{ __('Isinya') }}</dt>
                <dd class="mt-0.5 text-sm text-brand-ink"><x-edit.text :key="'ui:langkah.'.$step.'.inside'" :default="$text['inside'] ?? ''" :label="__('Isi langkah :step', ['step' => $text['title'] ?? $step])" multiline /></dd>
            </div>
            <div class="rounded-2xl bg-leaf-soft/70 p-3">
                <dt class="font-display text-xs font-bold text-leaf-ink">{{ __('Yang kamu dapat') }}</dt>
                <dd class="mt-0.5 text-sm text-brand-ink"><x-edit.text :key="'ui:langkah.'.$step.'.result'" :default="$text['result'] ?? ''" :label="__('Hasil langkah :step', ['step' => $text['title'] ?? $step])" multiline /></dd>
            </div>
        </dl>

        @if ($withExample && filled($text['example'] ?? null))
            <div class="mt-2 rounded-2xl bg-leaf-soft/60 p-3" data-test="example-{{ $step }}">
                <p class="flex items-center gap-1.5 font-display text-xs font-extrabold text-leaf-ink"><x-icons.app-icon name="check-badge" class="size-4" />{{ __('Contoh hasil yang bagus') }}</p>
                <p class="mt-1 text-sm leading-relaxed text-brand-ink"><x-edit.text :key="'ui:langkah.'.$step.'.example'" :default="$text['example']" :label="__('Contoh hasil langkah :step', ['step' => $text['title'] ?? $step])" multiline /></p>
            </div>
        @endif
    </x-ui.fold>
@endif
