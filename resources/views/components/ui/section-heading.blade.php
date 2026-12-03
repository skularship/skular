{{-- Section heading with eyebrow pill (Nunito, sentence case). Props: eyebrow, eyebrowIcon, title, description, level, tone. --}}
@props([
    'eyebrow' => null,
    'eyebrowIcon' => null,
    'title',
    'description' => null,
    'level' => '2',
    'tone' => 'brand',
])

@php
    $eyebrowClasses = match ($tone) {
        'teal' => 'bg-brand-teal-soft text-brand-teal-deep dark:bg-brand-teal/25 dark:text-brand-teal-light',
        'peach' => 'bg-brand-peach-soft text-brand-orange dark:bg-brand-orange/20 dark:text-brand-peach',
        'mint' => 'bg-brand-mint-soft text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
        default => 'bg-brand-amber-soft text-brand-teal-deep',
    };

    $tag = match ((string) $level) {
        '1' => 'h1',
        '3' => 'h3',
        default => 'h2',
    };
@endphp

<header {{ $attributes->class(['flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="min-w-0">
        @if (filled($eyebrow))
            <span class="inline-flex min-h-7 items-center gap-1.5 rounded-full px-3 py-1 font-display text-xs font-bold {{ $eyebrowClasses }}">
                @if (filled($eyebrowIcon))
                    <x-icons.app-icon :name="$eyebrowIcon" class="size-3.5" />
                @endif
                {{ $eyebrow }}
            </span>
        @endif

        <{{ $tag }} class="mt-3 text-2xl font-bold text-zinc-900 sm:text-[1.75rem]">{{ $title }}</{{ $tag }}>

        @if (filled($description))
            <p class="mt-1.5 max-w-2xl text-[0.9375rem] leading-relaxed text-zinc-600">{{ $description }}</p>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</header>
