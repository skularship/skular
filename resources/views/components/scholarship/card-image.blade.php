{{--
    Scholarship card image with a branded placeholder. Props: url (public image URL or null), logo (public logo URL or null),
    alt, muted (grey out a closed scholarship). The stored image is a downscaled WebP (max 512 px), loaded lazily inside a
    fixed-ratio box so the grid never shifts while loading. Revisi 2026-12-05 (AGENTS.md rule 10): when a logo is given it
    is shown contained on white, small, only to identify the scholarship, with the "tidak berafiliasi" note as its title;
    the placeholder stays a Skular illustration. A logo/image that fails to load falls back to the same placeholder.
--}}
@props([
    'url' => null,
    'logo' => null,
    'alt' => '',
    'muted' => false,
])

<div {{ $attributes->class([
    'relative h-full w-full overflow-hidden',
    'grayscale' => (bool) $muted,
]) }}>
    {{-- An image that fails to load (missing file, network) swaps itself for the placeholder instead of a blank box. --}}
    @if (filled($logo))
        <div class="flex h-full w-full items-center justify-center bg-white p-1.5 ring-1 ring-brand-line ring-inset" data-test="scholarship-logo">
            <img
                src="{{ $logo }}"
                alt="{{ $alt !== '' ? __('Logo :name', ['name' => $alt]) : __('Logo beasiswa') }}"
                title="{{ __('Logo milik penyelenggara, hanya untuk identifikasi. Skular tidak berafiliasi.') }}"
                width="256"
                height="256"
                loading="lazy"
                decoding="async"
                onerror="this.parentElement.hidden = true; this.parentElement.nextElementSibling.hidden = false"
                class="max-h-full max-w-full object-contain"
            >
        </div>
    @elseif (filled($url))
        <img
            src="{{ $url }}"
            alt="{{ $alt }}"
            width="512"
            height="512"
            loading="lazy"
            decoding="async"
            onerror="this.hidden = true; this.nextElementSibling.hidden = false"
            class="h-full w-full object-cover"
        >
    @endif

    <div class="flex h-full w-full items-center justify-center bg-brand-teal-soft" @if (filled($logo) || filled($url)) hidden data-test="scholarship-image-fallback" @else data-test="scholarship-image-placeholder" @endif aria-hidden="true">
        <span class="pointer-events-none absolute -top-6 -right-6 size-20 rounded-full bg-brand-amber/30"></span>
        <span class="pointer-events-none absolute -bottom-8 -left-4 size-16 rounded-full bg-brand-teal/15"></span>

        <span class="relative flex size-12 items-center justify-center rounded-2xl bg-white/80 text-brand-teal shadow-card sm:size-14">
            <x-icons.app-icon name="academic-cap" class="size-6 sm:size-7" />
        </span>
    </div>
</div>
