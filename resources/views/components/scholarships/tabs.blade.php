{{-- Tabs of the "Beasiswa" main menu (revisi 2026-12-04): Rekomendasi, Semua beasiswa and Pilihanku, so the three
     scholarship pages read as one place. Prop: active (recommendation | all | mine). --}}
@props([
    'active' => 'all',
])

@php
    $tabs = [
        ['key' => 'recommendation', 'label' => __('Rekomendasi'), 'url' => route('profiling.recommendation'), 'icon' => 'sparkles'],
        ['key' => 'all', 'label' => __('Semua beasiswa'), 'url' => route('scholarships.index'), 'icon' => 'magnifying-glass'],
        ['key' => 'mine', 'label' => __('Pilihanku'), 'url' => route('scholarships.tracker'), 'icon' => 'bookmark'],
    ];
@endphp

<nav {{ $attributes->class(['sk-no-scrollbar -mx-1 flex gap-2 overflow-x-auto px-1 pb-1']) }} aria-label="{{ __('Menu beasiswa') }}" data-test="scholarship-tabs">
    @foreach ($tabs as $tab)
        @php $is_active = $tab['key'] === $active; @endphp
        <a
            href="{{ $tab['url'] }}"
            wire:navigate
            @if ($is_active) aria-current="page" @endif
            @class([
                'flex h-10 shrink-0 items-center gap-2 rounded-full border-2 px-4 font-display text-sm transition-colors',
                'border-brand-teal/35 bg-brand-teal-soft font-black text-brand-teal-deep' => $is_active,
                'border-brand-line bg-white font-extrabold text-zinc-600 hover:text-brand-ink' => ! $is_active,
            ])
        >
            <x-icons.app-icon :name="$tab['icon']" variant="s" class="size-4" />
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>
