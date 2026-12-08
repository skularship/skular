{{-- Registration window of a scholarship (keputusan Farhan 2026-12-08): a small state chip (Sedang buka / Buka N hari
     lagi / Biasanya buka) and the range "1 Feb - 31 Mar 2027", or the usual month when the date is not known yet.
     Props: scholarship (App\Models\Scholarship). --}}
@props(['scholarship'])

@php
    $window = $scholarship->windowState();
    $label = $scholarship->windowLabel();
    [$chip, $tone] = match ($window['state']) {
        'open' => [__('Sedang buka'), 'bg-leaf-soft text-leaf-ink'],
        'soon' => [$window['days'] <= 0 ? __('Buka hari ini') : __('Buka :n hari lagi', ['n' => $window['days']]), 'bg-honey-soft text-honey-ink'],
        'usual' => [__('Perkiraan'), 'bg-sky-soft text-sky-ink'],
        'closed' => [__('Sudah tutup'), 'bg-zinc-100 text-zinc-500'],
        default => [null, ''],
    };
@endphp

<p {{ $attributes->class(['flex min-w-0 flex-wrap items-center gap-1.5 text-xs text-zinc-500']) }} data-test="scholarship-window">
    @if ($chip !== null)
        <span class="shrink-0 rounded-full px-2 py-0.5 font-display text-[0.6875rem] font-extrabold {{ $tone }}">{{ $chip }}</span>
    @endif
    <span class="num min-w-0 font-display font-bold text-brand-ink">{{ $label ?? __('Jadwal belum diumumkan') }}</span>
</p>
