{{-- The five STAR+L letters of one experience (port of the ESTAFET StarlStrip): filled = solid colour,
     being written = ringed, empty = dashed. Props: experience (JourneyExperience), current (part key), size (md/sm). --}}
@props([
    'experience',
    'current' => '',
    'size' => 'md',
])

@php
    $letters = [
        'situasi' => ['S', 'bg-coral', 'bg-coral-soft text-coral-ink ring-coral'],
        'tugas' => ['T', 'bg-coral', 'bg-coral-soft text-coral-ink ring-coral'],
        'aksi' => ['A', 'bg-sky', 'bg-sky-soft text-sky-ink ring-sky'],
        'hasil' => ['R', 'bg-leaf', 'bg-leaf-soft text-leaf-ink ring-leaf'],
        'pelajaran' => ['L', 'bg-honey', 'bg-honey-soft text-honey-ink ring-honey'],
    ];
@endphp

<div {{ $attributes->class(['flex items-center', $size === 'sm' ? 'gap-1' : 'gap-1.5']) }} role="list" aria-label="{{ __('Kelengkapan STAR+L') }}">
    @foreach ($letters as $part => [$letter, $fill, $ring])
        @php $filled = $experience->part($part) !== ''; @endphp
        <span role="listitem" @class([
            'grid place-items-center font-display font-bold transition-colors',
            'size-[22px] rounded-full text-[11px]' => $size === 'sm',
            'size-9 rounded-xl text-sm' => $size !== 'sm',
            $fill.' text-white' => $filled,
            $ring.' ring-2 ring-offset-2 ring-offset-transparent' => ! $filled && $current === $part,
            'border-[1.5px] border-dashed border-sand bg-white text-muted' => ! $filled && $current !== $part,
        ])>{{ $letter }}<span class="sr-only">{{ $filled ? __('terisi') : __('kosong') }}</span></span>
    @endforeach
</div>
