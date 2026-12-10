{{-- Sinyal komunitas (P5 2026-12-08, objektif 7): anonymous counts from other Skular mentees about this scholarship
     (CommunitySignalServiceInterface, at least community.min_count mentees behind each number). Minimize by default: the
     fold title says the strongest signal, the rest opens on tap. Renders nothing when there is no signal yet.
     Props: signals (forScholarship() result). --}}
@props(['signals'])

@php
    $lines = array_values(array_filter([
        $signals['preparing'] !== null ? __(':count mentee Skular lain lagi menyiapkan beasiswa ini', ['count' => $signals['preparing']]) : null,
        $signals['same_field'] !== null ? __(':count di antaranya dari rumpun :field, sama sepertimu', ['count' => $signals['same_field']['count'], 'field' => $signals['same_field']['label']]) : null,
        $signals['submitted'] !== null ? __(':count sudah mengirim pendaftaran', ['count' => $signals['submitted']]) : null,
    ]));
    $stages = $signals['stages'];
@endphp

@if ($lines !== [] || $stages !== [])
    <x-ui.fold :title="$lines[0] ?? __('Hasil seleksi dari mentee Skular')" icon="user-group" tone="leaf" {{ $attributes }} data-test="community-signals">
        <ul class="space-y-1.5 text-sm text-zinc-700">
            @foreach (array_slice($lines, 1) as $line)
                <li class="flex items-start gap-2"><x-icons.app-icon name="check" class="mt-0.5 size-4 text-leaf" />{{ $line }}</li>
            @endforeach
            @foreach ($stages as $stage)
                <li class="flex items-start gap-2" data-test="community-stage">
                    <x-icons.app-icon name="flag" class="mt-0.5 size-4 text-brand-teal" />
                    {{ __('Tahap :stage: :passed dari :reported yang melapor lolos', ['stage' => $stage['stage'], 'passed' => $stage['passed'], 'reported' => $stage['reported']]) }}
                </li>
            @endforeach
        </ul>
        <p class="mt-3 text-xs text-zinc-500">{{ __('Angka gabungan tanpa nama, hanya tampil bila minimal :min mentee.', ['min' => max(3, (int) config('community.min_count', 5))]) }}</p>
    </x-ui.fold>
@endif
