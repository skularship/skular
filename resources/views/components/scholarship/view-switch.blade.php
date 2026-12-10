{{-- Daftar / Kalender switch of the Beasiswa page (revisi 2026-12-10, Farhan: "tombol kalender lebih terlihat agar
     orang tahu kita punya fitur itu"). A clear two-segment control instead of a small outline link. Both links keep
     the active filters (same URL keys on both pages).
     Props: current (list|calendar), list_url, calendar_url. --}}
@props(['current' => 'list', 'listUrl' => null, 'calendarUrl' => null])

<nav {{ $attributes->class(['inline-flex shrink-0 items-center gap-1 rounded-full border-2 border-brand-line bg-white p-1 shadow-[0_3px_0_var(--color-brand-line)]']) }} aria-label="{{ __('Tampilan beasiswa') }}" data-test="scholarship-view-switch">
    @foreach ([
        'list' => ['url' => $listUrl ?? route('scholarships.index'), 'icon' => 'squares-2x2', 'label' => __('Daftar')],
        'calendar' => ['url' => $calendarUrl ?? route('scholarships.calendar'), 'icon' => 'calendar-days', 'label' => __('Kalender')],
    ] as $key => $item)
        <a
            href="{{ $item['url'] }}"
            wire:navigate
            @if ($current === $key) aria-current="page" @endif
            @class([
                'inline-flex h-9 items-center gap-1.5 rounded-full px-3.5 font-display text-sm font-black transition sm:px-4',
                'bg-brand-ink text-white' => $current === $key,
                'text-brand-ink hover:bg-brand-cream' => $current !== $key,
            ])
            data-sfx="{{ $key === 'calendar' ? 'next' : 'back' }}"
            data-test="{{ $key === 'calendar' ? 'open-calendar' : 'open-list' }}"
        >
            <x-icons.app-icon :name="$item['icon']" class="size-4" />{{ $item['label'] }}
        </a>
    @endforeach
</nav>
