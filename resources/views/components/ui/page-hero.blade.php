{{-- Coloured top panel of a page (port of the ESTAFET PageHero): optional back button, centre label, badge,
     eyebrow, title, sub line, default slot below the text, `actions` slot beside the title and a `decor` slot
     for a decorative layer behind the content.
     Props: tone (teal/teal-deep/amber/mint/peach/rose, or the ESTAFET tones navy/gold/coral/sky/leaf/honey/tangerine),
     back (url), backLabel, center, eyebrow, title, sub, badge, xp (shows "+N XP"), level (1/2, heading tag). --}}
@props([
    'tone' => 'teal',
    'back' => null,
    'backLabel' => null,
    'center' => null,
    'eyebrow' => null,
    'title' => null,
    'sub' => null,
    'badge' => null,
    'xp' => null,
    'level' => '1',
])

@php
    // One tint per area of the app (see PROGRES-UIUX.md): background, text, secondary text, back button.
    [$surface, $text, $muted, $chip] = match ($tone) {
        'navy' => ['bg-navy', 'text-white', 'text-white/70', 'bg-white/12 text-white hover:bg-white/20'],
        'gold' => ['bg-gold-light', 'text-ink', 'text-honey-ink/80', 'bg-white/80 text-ink hover:bg-white'],
        'coral' => ['bg-coral-soft', 'text-coral-ink', 'text-coral-ink/75', 'bg-white/80 text-coral-ink hover:bg-white'],
        'sky' => ['bg-sky-soft', 'text-sky-ink', 'text-sky-ink/75', 'bg-white/80 text-sky-ink hover:bg-white'],
        'leaf' => ['bg-leaf-soft', 'text-leaf-ink', 'text-leaf-ink/75', 'bg-white/80 text-leaf-ink hover:bg-white'],
        'honey' => ['bg-honey-soft', 'text-honey-ink', 'text-honey-ink/75', 'bg-white/80 text-honey-ink hover:bg-white'],
        'tangerine' => ['bg-tangerine-soft', 'text-tangerine-ink', 'text-tangerine-ink/75', 'bg-white/80 text-tangerine-ink hover:bg-white'],
        'teal-deep' => ['bg-brand-teal-deep', 'text-white', 'text-white/80', 'bg-white/12 text-white hover:bg-white/20'],
        'amber' => ['bg-brand-amber-soft', 'text-brand-ink', 'text-zinc-700', 'bg-white/80 text-brand-ink hover:bg-white'],
        'mint' => ['bg-brand-mint-soft', 'text-brand-ink', 'text-zinc-700', 'bg-white/80 text-brand-ink hover:bg-white'],
        'peach' => ['bg-brand-peach-soft', 'text-brand-ink', 'text-zinc-700', 'bg-white/80 text-brand-ink hover:bg-white'],
        'rose' => ['bg-brand-rose-soft', 'text-brand-ink', 'text-zinc-700', 'bg-white/80 text-brand-ink hover:bg-white'],
        default => ['bg-brand-teal-soft', 'text-brand-ink', 'text-brand-teal-deep/85', 'bg-white/80 text-brand-ink hover:bg-white'],
    };

    $heading_tag = (string) $level === '2' ? 'h2' : 'h1';
    $has_top_row = filled($back) || filled($center) || filled($badge) || $xp !== null;
    $is_dark = in_array($tone, ['navy', 'teal-deep'], true);
@endphp

<section {{ $attributes->class(['sk-rise relative overflow-hidden rounded-[28px] px-5 pt-4 pb-6 sm:px-7 sm:pt-5 sm:pb-7', $surface, $text]) }}>
    @isset($decor)
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">{{ $decor }}</div>
    @endisset

    @if ($has_top_row)
        <div class="relative flex min-h-10 items-center gap-3">
            @if (filled($back))
                <a
                    href="{{ $back }}"
                    wire:navigate
                    data-sfx="back"
                    aria-label="{{ $backLabel ?? __('Kembali') }}"
                    class="grid size-10 shrink-0 place-items-center rounded-xl transition-colors {{ $chip }}"
                >
                    <x-icons.app-icon name="chevron-left" variant="m" class="size-5" />
                </a>
            @endif

            @if (filled($center))
                <p class="min-w-0 flex-1 truncate text-center font-display text-sm font-bold">{{ $center }}</p>
            @else
                <span class="flex-1"></span>
            @endif

            @if ($xp !== null)
                <span @class(['num sk-pop inline-flex min-h-7 items-center rounded-full px-3 font-display text-xs font-bold text-ink', 'bg-gold' => $is_dark, 'bg-white' => ! $is_dark])>+{{ $xp }} XP</span>
            @endif

            @if (filled($badge))
                <span class="sk-pop inline-flex min-h-7 items-center gap-1 rounded-full bg-brand-gold px-3 font-display text-xs font-bold text-brand-ink">{{ $badge }}</span>
            @endif
        </div>
    @endif

    <div class="relative flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            @if (filled($eyebrow))
                <p @class(['font-display text-[0.8125rem] font-bold', $muted, 'mt-4' => $has_top_row])>{{ $eyebrow }}</p>
            @endif

            @if (filled($title))
                <{{ $heading_tag }} @class(['mt-1 text-[1.625rem] leading-[1.15] font-bold text-balance sm:text-[1.875rem]', 'mt-4' => $has_top_row && blank($eyebrow)])>{{ $title }}</{{ $heading_tag }}>
            @endif

            @if (filled($sub))
                <p class="mt-1.5 max-w-xl text-[0.9375rem] leading-relaxed {{ $muted }}">{{ $sub }}</p>
            @endif
        </div>

        @isset($actions)
            <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>

    @if ($slot->isNotEmpty())
        <div class="relative">{{ $slot }}</div>
    @endif
</section>
