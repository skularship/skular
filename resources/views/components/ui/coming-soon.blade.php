{{-- "Coming soon" box (revisi 2026-12-06): sample content fading behind thick clouds, with a floating badge.
     Slot: sample content (never real data). Props: title, text, badge. --}}
@props([
    'title',
    'text' => null,
    'badge' => null,
])

<div {{ $attributes->class(['relative isolate overflow-hidden rounded-[24px] border-2 border-brand-line bg-white']) }} data-test="coming-soon">
    <div class="pointer-events-none p-4 pb-1 opacity-60 select-none" aria-hidden="true">
        {{ $slot }}
    </div>
    <x-ui.cloud-veil />

    {{-- In flow below the sample (revisi 2026-12-05): an absolute caption overlapped the sample text on narrow cards. --}}
    <div class="relative z-10 flex flex-col items-center gap-1.5 px-5 pt-2 pb-5 text-center">
        <span class="sk-float inline-flex items-center gap-1.5 rounded-full sk-grad-ocean px-3 py-1 font-display text-xs font-black text-white">
            <x-icons.app-icon name="clock" variant="s" class="size-3.5" /> {{ $badge ?? __('Coming soon') }}
        </span>
        <p class="font-display text-base font-black text-brand-ink">{{ $title }}</p>
        @if ($text)
            <p class="max-w-md text-[13px] text-zinc-600">{{ $text }}</p>
        @endif
    </div>
</div>
